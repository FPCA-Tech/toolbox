<?php
// cron/purge_expired_links.php

define('REQUIRE_AUTH', false);

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  echo 'CLI access only.';
  exit;
}

require_once __DIR__ . '/../config/bootstrap.php';

$now = date('Y-m-d H:i:s');
$retentionCutoff = date('Y-m-d H:i:s', strtotime('-14 days'));

echo '[' . $now . "] Initializing automated data pruning pass...\n";

try {
  // Single-query lookup for the active live record ID per slug so current live routes are never pruned.
  $protectStmt = $pdo->prepare("
    SELECT MAX(r1.id) AS active_id
    FROM redirect_links r1
    INNER JOIN (
      SELECT slug, MAX(active_at) AS max_active_at
      FROM redirect_links
      WHERE active_at <= ?
      GROUP BY slug
    ) r2 ON r1.slug = r2.slug AND r1.active_at = r2.max_active_at
    GROUP BY r1.slug
  ");
  $protectStmt->execute([$now]);
  $protectedIds = array_map('intval', $protectStmt->fetchAll(PDO::FETCH_COLUMN));

  if ($protectedIds === []) {
    $protectedIds = [0];
  }

  $placeholders = implode(', ', array_fill(0, count($protectedIds), '?'));
  $queryParams = array_merge([$retentionCutoff], $protectedIds);

  // Locate physical PDF uploads attached to rows about to be deleted
  $findFilesStmt = $pdo->prepare("
    SELECT target_url FROM redirect_links
    WHERE active_at < ?
      AND id NOT IN ({$placeholders})
      AND target_url LIKE '%/uploads/%'
  ");
  $findFilesStmt->execute($queryParams);

  $uploadsDir = __DIR__ . '/../public/uploads/';
  $purgedFilesCount = 0;

  foreach ($findFilesStmt->fetchAll(PDO::FETCH_COLUMN) as $linkUrl) {
    $urlPath = parse_url((string) $linkUrl, PHP_URL_PATH) ?: '';
    $fileName = basename($urlPath);
    $physicalFilePath = $uploadsDir . $fileName;

    if ($fileName !== '' && is_file($physicalFilePath) && @unlink($physicalFilePath)) {
      $purgedFilesCount++;
    }
  }

  // Delete expired rows outside the protected active set
  $purgeStmt = $pdo->prepare("
    DELETE FROM redirect_links
    WHERE active_at < ?
      AND id NOT IN ({$placeholders})
  ");
  $purgeStmt->execute($queryParams);
  $deletedRows = $purgeStmt->rowCount();

  echo '[' . date('Y-m-d H:i:s') . "] Success! Purged {$deletedRows} expired records and {$purgedFilesCount} uploaded files.\n";
} catch (Throwable $e) {
  fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] CRITICAL PRUNING EXCEPTION: ' . $e->getMessage() . "\n");
  exit(1);
}
