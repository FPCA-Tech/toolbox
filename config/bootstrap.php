<?php
// config/bootstrap.php

// Force server's runtime environment to match FPCA Timezone for consistent date/time operations
date_default_timezone_set('America/New_York');


if (!defined('REQUIRE_AUTH')) {
  define('REQUIRE_AUTH', true);
}
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/config.php';

// PHP dotenv library
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// GLOBAL TIMEZONE LOCK
date_default_timezone_set('America/New_York');

define('DB_HOST', $_ENV['DB_HOST']);
define('DB_NAME', $_ENV['DB_NAME']);
define('DB_USER', $_ENV['DB_USER']);
define('DB_PASS', $_ENV['DB_PASS']);

define('YT_API_KEY', $_ENV['YT_API_KEY']);
define('YT_PLAYLIST', $_ENV['YT_PLAYLIST']);

// FIXED: Removed the extra '$' and ensured clean cast
define('CACHE_TIME', (int) ($_ENV['CACHE_TIME'] ?? 3600));

// Optional App URL & Mailer / Logbook Notification settings
define('APP_URL', rtrim($_ENV['APP_URL'] ?? '', '/'));
define('LOGBOOK_NOTIFY_EMAIL', trim($_ENV['LOGBOOK_NOTIFY_EMAIL'] ?? ''));
define('MAIL_FROM', trim($_ENV['MAIL_FROM'] ?? ''));
define('MAIL_FROM_NAME', trim($_ENV['MAIL_FROM_NAME'] ?? 'FPCA Tech Toolbox'));
define('SMTP_HOST', trim($_ENV['SMTP_HOST'] ?? ''));
define('SMTP_PORT', (int) ($_ENV['SMTP_PORT'] ?? 587));
define('SMTP_USER', trim($_ENV['SMTP_USER'] ?? ''));
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? '');
define('SMTP_ENCRYPTION', strtolower(trim($_ENV['SMTP_ENCRYPTION'] ?? 'tls')));

// --- AUTHENTICATION & DATABASE INITIALIZATION ---

// 1. Initialize Session
session_start();

try {
  // 2. Initialize Database and Auth using the new class structure
  $pdo = Database::getConnection();
  $auth = new Auth($pdo);
} catch (Exception $e) {
  die("Application setup failed: " . $e->getMessage());
}

// 3. Conditional Authentication Guard
if (defined('REQUIRE_AUTH') && REQUIRE_AUTH === true) {
  if (!$auth->isLoggedIn()) {
    header('Location: /login.php');
    exit;
  }
}

function getVersion()
{
  global $version;
  return $version;
}

// Get Page Details for the current tool based on the request URI path
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$currentTool = null;

foreach ($tools as $tool) {
  $toolPath = rtrim($tool['path'], '/');
  $normalizedCurrent = rtrim($currentPath, '/');
  if ($toolPath !== '' && ($normalizedCurrent === $toolPath || strpos($normalizedCurrent, $toolPath . '/') === 0)) {
    $currentTool = $tool;
    break;
  }
}

$pageTitle = $currentTool ? $currentTool['name'] : 'FPCA Tech Tools';
$pageDescription = $currentTool ? $currentTool['desc'] : 'FPCA Tech Tools Dashboard';
$pageIcon = $currentTool ? $currentTool['icon'] : '🛠️';

function getPageTitle()
{
  global $pageTitle;
  return $pageTitle;
}

function getPageDescription()
{
  global $pageDescription;
  return $pageDescription;
}

function getPageIcon()
{
  global $pageIcon;
  return $pageIcon;
}
