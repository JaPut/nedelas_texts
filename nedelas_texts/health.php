<?php
declare(strict_types=1);
require_once __DIR__ . '/php/helpers.php';
header('Content-Type: text/plain; charset=utf-8');
try {
  $pdo = db();
  $pdo->query('SELECT 1');
  echo "OK\n";
  echo "ISO now: " . (new DateTimeImmutable('now'))->format('o-\WW') . "\n";
  echo "Base URL: " . base_url() . "\n";
} catch (Throwable $e) {
  http_response_code(500);
  echo "DB ERROR: " . $e->getMessage() . "\n";
}
