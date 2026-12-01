<?php
// includes/YoutubeWorshipServicesSync.php

class YoutubeWorshipServicesSync
{
  private const HTTP_TIMEOUT_SECONDS = 15;

  public static function run(PDO $pdo): void
  {
    $items = self::fetchPlaylistItems();
    if ($items === []) {
      echo 'No playlist items returned; nothing to sync.' . PHP_EOL;
      return;
    }

    $detailsLookup = self::fetchVideoDetails($items);
    $tz = new DateTimeZone('America/New_York');

    $upsertStmt = $pdo->prepare("
      INSERT INTO youtube_worship_services (
        video_id, title, preacher, worship_type, is_upcoming,
        privacy_status, upload_status, scheduled_start, thumbnail, published_at
      ) VALUES (
        :video_id, :title, :preacher, :worshipType, :is_upcoming,
        :privacy_status, :upload_status, :scheduled_start, :thumbnail, :published_at
      )
      ON DUPLICATE KEY UPDATE
        title = VALUES(title),
        preacher = VALUES(preacher),
        worship_type = VALUES(worship_type),
        is_upcoming = VALUES(is_upcoming),
        privacy_status = VALUES(privacy_status),
        upload_status = VALUES(upload_status),
        scheduled_start = VALUES(scheduled_start),
        thumbnail = VALUES(thumbnail)
    ");
    $deleteStmt = $pdo->prepare('DELETE FROM youtube_worship_services WHERE video_id = :video_id');

    // Oldest published first, so inserts happen in a stable, readable order.
    $items = array_reverse($items);

    $pdo->beginTransaction();
    try {
      foreach ($items as $item) {
        self::upsertVideo($item, $detailsLookup, $upsertStmt, $deleteStmt, $tz);
      }

      $updateSyncStmt = $pdo->prepare(
        "UPDATE site_settings SET setting_value = :current_time WHERE setting_key = 'last_youtube_worship_services_sync'"
      );
      $updateSyncStmt->execute([':current_time' => time()]);

      $pdo->commit();
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }

    echo 'Synced ' . count($items) . ' playlist items.' . PHP_EOL;
  }

  /**
   * Pages through the full playlist via playlistItems.list.
   */
  private static function fetchPlaylistItems(): array
  {
    $nextPageToken = '';
    $allItems = [];

    do {
      $tokenParam = $nextPageToken !== '' ? '&pageToken=' . rawurlencode($nextPageToken) : '';
      $apiUrl = 'https://www.googleapis.com/youtube/v3/playlistItems?part=snippet&maxResults=50'
        . $tokenParam . '&playlistId=' . rawurlencode(YT_PLAYLIST) . '&key=' . rawurlencode(YT_API_KEY);

      $data = self::fetchJson($apiUrl);
      if ($data === null) {
        error_log('YoutubeSync: playlist page fetch failed, stopping pagination early');
        break;
      }

      if (!empty($data['items'])) {
        array_push($allItems, ...$data['items']);
      }

      $nextPageToken = (string) ($data['nextPageToken'] ?? '');
    } while ($nextPageToken !== '');

    return $allItems;
  }

  /**
   * Batches video IDs into groups of 50 and fetches snippet/liveStreamingDetails/status via videos.list.
   */
  private static function fetchVideoDetails(array $items): array
  {
    $detailsLookup = [];

    foreach (array_chunk($items, 50) as $chunk) {
      $videoIds = array_map(
        static fn(array $item): string => (string) $item['snippet']['resourceId']['videoId'],
        $chunk
      );

      $url = 'https://www.googleapis.com/youtube/v3/videos?part=snippet,liveStreamingDetails,status&id='
        . implode(',', $videoIds) . '&key=' . rawurlencode(YT_API_KEY);

      $data = self::fetchJson($url);
      if ($data === null) {
        error_log('YoutubeSync: video details fetch failed for a batch, skipping it');
        continue;
      }

      foreach ($data['items'] ?? [] as $videoItem) {
        $detailsLookup[$videoItem['id']] = [
          'tags'                 => $videoItem['snippet']['tags'] ?? [],
          'liveBroadcastContent' => $videoItem['snippet']['liveBroadcastContent'] ?? 'none',
          'scheduledStartTime'   => $videoItem['liveStreamingDetails']['scheduledStartTime'] ?? null,
          'privacyStatus'        => $videoItem['status']['privacyStatus'] ?? 'public',
          'uploadStatus'         => $videoItem['status']['uploadStatus'] ?? 'processed',
        ];
      }
    }

    return $detailsLookup;
  }

  private static function upsertVideo(
    array $item,
    array $detailsLookup,
    PDOStatement $upsertStmt,
    PDOStatement $deleteStmt,
    DateTimeZone $tz
  ): void {
    $snippet = $item['snippet'];
    $videoId = $snippet['resourceId']['videoId'];
    $titleLower = strtolower((string) ($snippet['title'] ?? ''));

    // Scrub deleted/private placeholders or orphaned playlist items with no video details
    if (
      str_contains($titleLower, 'deleted video')
      || str_contains($titleLower, 'private video')
      || !isset($detailsLookup[$videoId])
    ) {
      $deleteStmt->execute([':video_id' => $videoId]);
      return;
    }

    $details = $detailsLookup[$videoId];
    [$preacherString, $worshipType] = self::parseTags($details['tags']);

    $scheduledStart = null;
    if (!empty($details['scheduledStartTime'])) {
      $utcDateTime = new DateTimeImmutable($details['scheduledStartTime']);
      $scheduledStart = $utcDateTime->setTimezone($tz)->format('Y-m-d H:i:s');
    }

    $upsertStmt->execute([
      ':video_id'        => $videoId,
      ':title'           => $snippet['title'],
      ':preacher'        => $preacherString,
      ':worshipType'     => $worshipType,
      ':is_upcoming'     => ($details['liveBroadcastContent'] === 'upcoming') ? 1 : 0,
      ':privacy_status'  => $details['privacyStatus'],
      ':upload_status'   => $details['uploadStatus'],
      ':scheduled_start' => $scheduledStart,
      ':thumbnail'       => $snippet['thumbnails']['high']['url'] ?? $snippet['thumbnails']['medium']['url'] ?? '',
      ':published_at'    => date('Y-m-d H:i:s', strtotime($snippet['publishedAt'])),
    ]);
  }

  /**
   * Reads preacher:/worshipType: tags off a video's tag list.
   * @return array{0: ?string, 1: ?string} [preacherString, worshipType]
   */
  public static function parseTags(array $tags): array
  {
    $preachers = [];
    $worshipType = null;

    foreach ($tags as $tag) {
      $tagLower = strtolower((string) $tag);
      if (str_starts_with($tagLower, 'preacher:')) {
        $preachers[] = trim(substr($tag, 9));
      } elseif (str_starts_with($tagLower, 'worshiptype:')) {
        $worshipType = trim(substr($tag, 12));
      }
    }

    return [
      $preachers !== [] ? implode(', ', $preachers) : null,
      $worshipType,
    ];
  }

  private static function fetchJson(string $url): ?array
  {
    $context = stream_context_create([
      'http' => [
        'timeout' => self::HTTP_TIMEOUT_SECONDS,
        'ignore_errors' => false,
      ],
    ]);

    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
      return null;
    }

    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
  }
}
