<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function admin_require_login(): void {
  ensure_session();
  if (empty($_SESSION['admin_logged_in'])) {
    redirect('login.php');
  }
}

function admin_login(string $username, string $password): bool {
  if ($username !== ADMIN_USERNAME) return false;
  if (!password_verify($password, ADMIN_PASSWORD_HASH)) return false;
  ensure_session();
  $_SESSION['admin_logged_in'] = true;
  $_SESSION['admin_username'] = $username;
  return true;
}

function admin_logout(): void {
  ensure_session();
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
      $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
  }
  session_destroy();
}
