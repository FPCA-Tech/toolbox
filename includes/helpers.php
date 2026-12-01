<?php
// includes/helpers.php

/**
 * Escapes a value for safe HTML output.
 */
function e(mixed $value): string
{
  return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Builds an absolute URL using APP_URL or the current HTTP request host.
 */
function getAppUrl(string $path = ''): string
{
  static $baseUrl = null;

  if ($baseUrl === null) {
    if (defined('APP_URL') && APP_URL !== '') {
      $baseUrl = rtrim(APP_URL, '/');
    } else {
      $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
      $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
      $baseUrl = $scheme . '://' . $host;
    }
  }

  return $path === '' ? $baseUrl : $baseUrl . '/' . ltrim($path, '/');
}

/**
 * Appends non-empty query parameters to a base URL.
 */
function buildUrl(string $base, array $params = []): string
{
  $filtered = array_filter(
    $params,
    static fn($v): bool => $v !== null && $v !== ''
  );

  return $filtered === [] ? $base : $base . '?' . http_build_query($filtered);
}

/**
 * Issues an HTTP redirect and terminates script execution.
 */
function redirect(string $url, int $status = 302): never
{
  header('Location: ' . $url, true, $status);
  exit;
}

/**
 * Returns (creating if needed) a per-scope CSRF token stored in the session.
 */
function csrfToken(string $scope = 'default'): string
{
  $key = '_csrf_' . $scope;
  if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
    $_SESSION[$key] = bin2hex(random_bytes(24));
  }
  return $_SESSION[$key];
}

/**
 * Renders a hidden CSRF input field for HTML forms.
 */
function csrfField(string $scope = 'default'): string
{
  return '<input type="hidden" name="csrf_token" value="' . csrfToken($scope) . '">';
}

/**
 * Rotates the stored CSRF token for a scope.
 */
function rotateCsrf(string $scope = 'default'): void
{
  $_SESSION['_csrf_' . $scope] = bin2hex(random_bytes(24));
}

/**
 * Validates a submitted CSRF token and optionally rotates it.
 */
function verifyCsrf(string $scope, ?string $submitted, bool $rotate = false): bool
{
  $key = '_csrf_' . $scope;
  $expected = $_SESSION[$key] ?? '';
  if (!is_string($expected) || $expected === '' || !is_string($submitted)) {
    return false;
  }

  $valid = hash_equals($expected, $submitted);
  if ($valid && $rotate) {
    rotateCsrf($scope);
  }
  return $valid;
}
