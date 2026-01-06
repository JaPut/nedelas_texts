<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function ensure_session(): void {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name(APP_SESSION_NAME);
    session_start();
  }
}

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
  ensure_session();
  if (empty($_SESSION[CSRF_KEY])) {
    $_SESSION[CSRF_KEY] = bin2hex(random_bytes(32));
  }
  return $_SESSION[CSRF_KEY];
}

function csrf_verify(): void {
  ensure_session();
  $token = $_POST['csrf_token'] ?? '';
  if (!$token || empty($_SESSION[CSRF_KEY]) || !hash_equals($_SESSION[CSRF_KEY], $token)) {
    http_response_code(400);
    exit('CSRF error');
  }
}

function redirect(string $url): void {
  header('Location: ' . $url);
  exit;
}

function setting(string $key, string $default = ''): string {
  try {
    $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    if ($row && isset($row['setting_value'])) return (string)$row['setting_value'];
  } catch (Throwable $e) {
    // ignore if settings table not ready yet
  }
  return $default;
}

function base_url(): string {
  $dbUrl = setting('base_url', '');
  if ($dbUrl) return rtrim($dbUrl, '/');
  return rtrim(BASE_URL_FALLBACK, '/');
}

function footer_text(): string {
  return setting('footer_text', FOOTER_TEXT_FALLBACK);
}

function iso_year_week(DateTimeInterface $dt): array {
  return [
    'year' => (int)$dt->format('o'), // ISO year
    'week' => (int)$dt->format('W')  // 01..53
  ];
}

function monday_of_iso_week(int $isoYear, int $isoWeek): DateTimeImmutable {
  // ISO week date: Year + week + day 1 (Monday)
  return (new DateTimeImmutable())->setISODate($isoYear, $isoWeek, 1)->setTime(0, 0, 0);
}

function fmt_week(int $week): string {
  return str_pad((string)$week, 2, '0', STR_PAD_LEFT);
}
