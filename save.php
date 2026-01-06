<?php
declare(strict_types=1);

require_once __DIR__ . '/php/helpers.php';
require_once __DIR__ . '/php/messages.php';
require_once __DIR__ . '/php/tokens.php';

ensure_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method not allowed');
}
csrf_verify();

$token = $_POST['token'] ?? null;
$tokenRow = token_lookup($token);

$authorName = trim((string)($_POST['author_name'] ?? ''));
$isoYear = (int)($_POST['iso_year'] ?? 0);
$isoWeek = (int)($_POST['iso_week'] ?? 0);
$text = (string)($_POST['message_text'] ?? '');

if ($tokenRow) {
  // lock to token values
  $authorId = (int)$tokenRow['author_id'];
  $authorName = (string)$tokenRow['author_name'];
  $isoYear = (int)$tokenRow['iso_year'];
  $isoWeek = (int)$tokenRow['iso_week'];
} else {
  $authorId = author_find_or_create_by_name($authorName);
}

try {
  message_upsert($authorId, $isoYear, $isoWeek, $text);
  redirect('index.php?saved=1&year=' . $isoYear . '&week=' . $isoWeek . '&author=' . urlencode($authorName));
} catch (Throwable $e) {
  redirect('index.php?error=' . urlencode($e->getMessage()) . '&year=' . $isoYear . '&week=' . $isoWeek . '&author=' . urlencode($authorName));
}
