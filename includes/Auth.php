<?php
// includes/Auth.php

class Auth
{
  private PDO $pdo;

  public function __construct(PDO $pdo)
  {
    $this->pdo = $pdo;
  }

  public function login(string $username, string $password): bool
  {
    $stmt = $this->pdo->prepare('SELECT id, password_hash, role FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
      if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
      }
      $_SESSION['user_id'] = (int) $user['id'];
      $_SESSION['user_role'] = $user['role'];
      return true;
    }

    return false;
  }

  public function isLoggedIn(): bool
  {
    return isset($_SESSION['user_id']);
  }

  public function hasRole(string $role): bool
  {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
  }

  public static function logout(): void
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
      $params = session_get_cookie_params();
      setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
      );
    }

    session_destroy();
  }
}
