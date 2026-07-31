<?php
// config/config.php
$version = '1.0.2-hf1';

$tools = [
  'recent-worship-services' => [
    'name'        => 'Recent Worship Services',
    'path'        => '/embed/recent-worship-services/',
    'desc'        => 'View the embed page for recent worship services. This page is publically shareable.',
    'target'      => '_blank',
    'icon'        => '⛪'
  ],
  'links' => [
    'name'        => 'Link Redirect Manager',
    'path'        => '/tools/links/',
    'desc'        => 'Schedule redirect links for things like Youtube Embeds, recurring newsletter links, etc.',
    'target'      => '_self',
    'icon'        => '🔗'
  ],
  'signups' => [
    'name'        => 'Volunteer Signups',
    'path'        => '/tools/signups/admin.php',
    'desc'        => 'Manage Liturgist & Stephen Minister Sunday service signups.',
    'target'      => '_self',
    'icon'        => '📋',
  ]
];
