<?php
// config/config.php
$version = '1.0.2-hf1';

$tools = [
  'recent-worship-services' => [
    'name' => 'Recent Worship Services',
    'path' => '/embed/recent-worship-services/',
    'desc' => 'View the embed page for recent worship services. This page is publically shareable.',
    'target' => '_blank',
    'icon' => '⛪'
  ],
  'links' => [
    'name' => 'Link Redirect Manager',
    'path' => '/tools/links/',
    'desc' => 'Schedule redirect links for things like Youtube Embeds, recurring newsletter links, etc.',
    'target' => '_self',
    'icon' => '🔗'
  ],
  'logbook' => [
    'name' => 'Tech Team Logbook',
    'path' => '/tools/logbook/',
    'desc' => 'Review service & rehearsal notes from volunteers and track flagged tech issues.',
    'target' => '_self',
    'icon' => '📋'
  ]
];
