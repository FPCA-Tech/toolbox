<?php
// config/bootstrap.php

// Lock runtime timezone to FPCA local time for consistent date/time operations
date_default_timezone_set('America/New_York');

if (!defined('REQUIRE_AUTH')) {
  define('REQUIRE_AUTH', true);
}
if (!defined('START_SESSION')) {
  define('START_SESSION', REQUIRE_AUTH);
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/config.php';

// Load environment variables from project root .env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

define('DB_HOST', $_ENV['DB_HOST'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? '');
define('DB_USER', $_ENV['DB_USER'] ?? '');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

define('YT_API_KEY', $_ENV['YT_API_KEY'] ?? '');
define('YT_PLAYLIST', $_ENV['YT_PLAYLIST'] ?? '');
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

// --- SESSION, DATABASE & AUTHENTICATION INITIALIZATION ---

// Only start sessions for web requests that need auth or CSRF state (skip CLI & stateless public routes)
if (PHP_SAPI !== 'cli' && START_SESSION && session_status() === PHP_SESSION_NONE) {
  session_start();
}

try {
  $pdo = Database::getConnection();
} catch (Throwable $e) {
  if (PHP_SAPI === 'cli') {
    fwrite(STDERR, 'Database connection failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
  }
  http_response_code(503);
  die('Application setup failed: ' . e($e->getMessage()));
}

$auth = null;
if (REQUIRE_AUTH) {
  $auth = new Auth($pdo);
  if (!$auth->isLoggedIn()) {
    redirect('/login.php');
  }
}

// --- PAGE METADATA RESOLUTION ---

$currentPath = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
$currentToolKey = null;
$currentTool = null;

foreach ($tools as $toolKey => $tool) {
  $toolPath = rtrim($tool['path'], '/');
  if ($toolPath !== '' && ($currentPath === $toolPath || str_starts_with($currentPath, $toolPath . '/'))) {
    $currentToolKey = $toolKey;
    $currentTool = $tool;
    break;
  }
}

$pageTitle = $currentTool['name'] ?? 'FPCA Tech Tools';
$pageDescription = $currentTool['desc'] ?? 'FPCA Tech Tools Dashboard';
$pageIcon = $currentTool['icon'] ?? '🛠️';

function getVersion(): string
{
  global $version;
  return (string) $version;
}

function getPageTitle(): string
{
  global $pageTitle;
  return $pageTitle;
}

function getPageDescription(): string
{
  global $pageDescription;
  return $pageDescription;
}

function getPageIcon(): string
{
  global $pageIcon;
  return $pageIcon;
}
