<?php
// public/redirect/index.php

define('REQUIRE_AUTH', false);

require_once __DIR__ . '/../../config/bootstrap.php';

$slug = rtrim(trim((string) ($_GET['slug'] ?? '')), '/');
$fallbackUrl = 'https://fpcallentown.org/';

if ($slug === '') {
  redirect($fallbackUrl);
}

try {
  $stmt = $pdo->prepare("
    SELECT target_url FROM redirect_links
    WHERE slug = ?
      AND active_at <= ?
    ORDER BY active_at DESC
    LIMIT 1
  ");
  $stmt->execute([$slug, date('Y-m-d H:i:s')]);
  $link = $stmt->fetchColumn();

  if ($link) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Wed, 11 Jan 1984 05:00:00 GMT');
    redirect((string) $link, 302);
  }
} catch (PDOException $e) {
  error_log('Public Redirect Engine Error: ' . $e->getMessage());
}

redirect($fallbackUrl);
