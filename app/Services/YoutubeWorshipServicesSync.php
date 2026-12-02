<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\YoutubeWorshipService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YoutubeWorshipServicesSync
{
    /**
     * Syncs all videos from the configured YouTube playlist into youtube_worship_services.
     *
     * @return array{synced: int, deleted: int}
     */
    public function run(): array
    {
        $apiKey = trim((string) config('toolbox.youtube.api_key', ''));
        $playlistId = trim((string) config('toolbox.youtube.playlist_id', ''));

        if ($apiKey === '' || $playlistId === '') {
            throw new \RuntimeException('YT_API_KEY and YT_PLAYLIST must be configured in .env.');
        }

        $items = $this->fetchPlaylistItems($apiKey, $playlistId);
        if ($items === []) {
            return ['synced' => 0, 'deleted' => 0];
        }

        $detailsLookup = $this->fetchVideoDetails($apiKey, $items);
        $timezone = (string) config('app.timezone', 'America/New_York');

        // Process oldest published first for stable insert order.
        $items = array_reverse($items);

        $syncedCount = 0;
        $deletedCount = 0;

        DB::transaction(function () use ($items, $detailsLookup, $timezone, &$syncedCount, &$deletedCount): void {
            $now = now();
            $upsertRows = [];
            $deleteVideoIds = [];

            foreach ($items as $item) {
                $snippet = $item['snippet'] ?? [];
                $videoId = (string) ($snippet['resourceId']['videoId'] ?? '');
                if ($videoId === '') {
                    continue;
                }

                $title = (string) ($snippet['title'] ?? '');
                $titleLower = strtolower($title);

                // Scrub deleted/private placeholders or orphaned playlist items with no video details.
                if (
                    str_contains($titleLower, 'deleted video')
                    || str_contains($titleLower, 'private video')
                    || ! isset($detailsLookup[$videoId])
                ) {
                    $deleteVideoIds[] = $videoId;

                    continue;
                }

                $details = $detailsLookup[$videoId];
                [$preacherString, $worshipType] = self::parseTags($details['tags']);

                $scheduledStart = null;
                if (! empty($details['scheduledStartTime'])) {
                    $scheduledStart = Carbon::parse($details['scheduledStartTime'])
                        ->setTimezone($timezone)
                        ->format('Y-m-d H:i:s');
                }

                $publishedAt = ! empty($snippet['publishedAt'])
                    ? Carbon::parse($snippet['publishedAt'])->setTimezone($timezone)->format('Y-m-d H:i:s')
                    : $now->format('Y-m-d H:i:s');

                $upsertRows[] = [
                    'video_id' => $videoId,
                    'title' => $title,
                    'preacher' => $preacherString,
                    'worship_type' => $worshipType,
                    'is_upcoming' => ($details['liveBroadcastContent'] === 'upcoming') ? 1 : 0,
                    'privacy_status' => $details['privacyStatus'],
                    'upload_status' => $details['uploadStatus'],
                    'scheduled_start' => $scheduledStart,
                    'thumbnail' => $snippet['thumbnails']['high']['url']
                        ?? $snippet['thumbnails']['medium']['url']
                        ?? '',
                    'published_at' => $publishedAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($deleteVideoIds !== []) {
                $deletedCount = YoutubeWorshipService::query()
                    ->whereIn('video_id', $deleteVideoIds)
                    ->delete();
            }

            if ($upsertRows !== []) {
                YoutubeWorshipService::query()->upsert(
                    $upsertRows,
                    ['video_id'],
                    [
                        'title',
                        'preacher',
                        'worship_type',
                        'is_upcoming',
                        'privacy_status',
                        'upload_status',
                        'scheduled_start',
                        'thumbnail',
                        'updated_at',
                    ],
                );
                $syncedCount = count($upsertRows);
            }

            SiteSetting::setValue('last_youtube_worship_services_sync', time());
        });

        return [
            'synced' => $syncedCount,
            'deleted' => $deletedCount,
        ];
    }

    /**
     * Reads preacher:/worshipType: tags off a video's tag list.
     *
     * @param  array<int, mixed>  $tags
     * @return array{0: ?string, 1: ?string}
     */
    public static function parseTags(array $tags): array
    {
        $preachers = [];
        $worshipType = null;

        foreach ($tags as $tag) {
            $tagStr = (string) $tag;
            $tagLower = strtolower($tagStr);

            if (str_starts_with($tagLower, 'preacher:')) {
                $preacher = trim(substr($tagStr, 9));
                if ($preacher !== '') {
                    $preachers[] = $preacher;
                }
            } elseif (str_starts_with($tagLower, 'worshiptype:')) {
                $type = trim(substr($tagStr, 12));
                if ($type !== '') {
                    $worshipType = $type;
                }
            }
        }

        return [
            $preachers !== [] ? implode(', ', $preachers) : null,
            $worshipType,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPlaylistItems(string $apiKey, string $playlistId): array
    {
        $timeout = (int) config('toolbox.youtube.http_timeout', 15);
        $nextPageToken = '';
        $allItems = [];

        do {
            $query = [
                'part' => 'snippet',
                'maxResults' => 50,
                'playlistId' => $playlistId,
                'key' => $apiKey,
            ];

            if ($nextPageToken !== '') {
                $query['pageToken'] = $nextPageToken;
            }

            $response = Http::timeout($timeout)->get('https://www.googleapis.com/youtube/v3/playlistItems', $query);

            if (! $response->successful()) {
                Log::warning('YoutubeSync: playlist page fetch failed, stopping pagination early', [
                    'status' => $response->status(),
                ]);
                break;
            }

            $data = $response->json();
            if (! is_array($data)) {
                Log::warning('YoutubeSync: invalid JSON from playlistItems endpoint');
                break;
            }

            if (! empty($data['items']) && is_array($data['items'])) {
                array_push($allItems, ...$data['items']);
            }

            $nextPageToken = (string) ($data['nextPageToken'] ?? '');
        } while ($nextPageToken !== '');

        return $allItems;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, array<string, mixed>>
     */
    private function fetchVideoDetails(string $apiKey, array $items): array
    {
        $timeout = (int) config('toolbox.youtube.http_timeout', 15);
        $detailsLookup = [];

        foreach (array_chunk($items, 50) as $chunk) {
            $videoIds = array_values(array_filter(array_map(
                static fn (array $item): string => (string) ($item['snippet']['resourceId']['videoId'] ?? ''),
                $chunk,
            )));

            if ($videoIds === []) {
                continue;
            }

            $response = Http::timeout($timeout)->get('https://www.googleapis.com/youtube/v3/videos', [
                'part' => 'snippet,liveStreamingDetails,status',
                'id' => implode(',', $videoIds),
                'key' => $apiKey,
            ]);

            if (! $response->successful()) {
                Log::warning('YoutubeSync: video details fetch failed for a batch, skipping it', [
                    'status' => $response->status(),
                ]);

                continue;
            }

            $data = $response->json();
            if (! is_array($data)) {
                continue;
            }

            foreach ($data['items'] ?? [] as $videoItem) {
                $detailsLookup[$videoItem['id']] = [
                    'tags' => $videoItem['snippet']['tags'] ?? [],
                    'liveBroadcastContent' => $videoItem['snippet']['liveBroadcastContent'] ?? 'none',
                    'scheduledStartTime' => $videoItem['liveStreamingDetails']['scheduledStartTime'] ?? null,
                    'privacyStatus' => $videoItem['status']['privacyStatus'] ?? 'public',
                    'uploadStatus' => $videoItem['status']['uploadStatus'] ?? 'processed',
                ];
            }
        }

        return $detailsLookup;
    }
}
