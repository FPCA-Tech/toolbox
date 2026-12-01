<?php
// public/embed/recent-worship-services/index.php

define('REQUIRE_AUTH', false);

require_once __DIR__ . '/../../../config/bootstrap.php';
require_once __DIR__ . '/../../../includes/WorshipRepository.php';

$all_videos = [];
$loadError = false;

try {
  $all_videos = WorshipRepository::getDisplayableServices($pdo);
} catch (Throwable $e) {
  error_log('Worship Services Gallery Error: ' . $e->getMessage());
  $loadError = true;
}

require __DIR__ . '/../../../templates/pages/worship-services-gallery.php';
