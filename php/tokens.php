<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function token_ttl_days(): int {
  $v = (int)setting('token_ttl_days', '30');
  return $v > 0 ? $v : 30;
}

function token_create(int $authorId, int $isoYear, int $isoWeek): string {
  $token = bin2hex(random_bytes(32));
  $expiresAt = (new DateTimeImmutable('now'))->modify('+' . token_ttl_days() . ' days')->format('Y-m-d H:i:s');

  $stmt = db()->prepare('INSERT INTO link_tokens(token, author_id, iso_year, iso_week, expires_at) VALUES(?,?,?,?,?)');
  $stmt->execute([$token, $authorId, $isoYear, $isoWeek, $expiresAt]);
  return $token;
}

function token_lookup(?string $token): ?array {
  if (!$token || !preg_match('/^[a-f0-9]{64}$/', $token)) return null;
  $stmt = db()->prepare('SELECT t.*, a.name AS author_name, a.email AS author_email
                         FROM link_tokens t
                         JOIN authors a ON a.id = t.author_id
                         WHERE t.token = ? LIMIT 1');
  $stmt->execute([$token]);
  $row = $stmt->fetch();
  if (!$row) return null;
  $now = new DateTimeImmutable('now');
  $exp = new DateTimeImmutable($row['expires_at']);
  if ($exp < $now) return null;
  return $row;
}
