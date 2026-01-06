<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function author_find_or_create_by_name(string $name): int {
  $name = trim($name);
  if ($name === '') {
    throw new RuntimeException('Autors nav norādīts.');
  }

  $pdo = db();
  $stmt = $pdo->prepare('SELECT id FROM authors WHERE name = ? LIMIT 1');
  $stmt->execute([$name]);
  $row = $stmt->fetch();
  if ($row) return (int)$row['id'];

  $stmt = $pdo->prepare('INSERT INTO authors(name, email, is_active) VALUES(?, NULL, 0)');
  $stmt->execute([$name]);
  return (int)$pdo->lastInsertId();
}

function message_get(int $authorId, int $isoYear, int $isoWeek): ?array {
  $stmt = db()->prepare('SELECT * FROM messages WHERE author_id=? AND iso_year=? AND iso_week=? LIMIT 1');
  $stmt->execute([$authorId, $isoYear, $isoWeek]);
  $row = $stmt->fetch();
  return $row ?: null;
}

function message_upsert(int $authorId, int $isoYear, int $isoWeek, string $text): void {
  $text = trim($text);
  if ($text === '') {
    throw new RuntimeException('Ziņojums ir tukšs.');
  }
  if ($isoWeek < 1 || $isoWeek > 53) {
    throw new RuntimeException('Nedēļas numurs nav korekts.');
  }

  $pdo = db();
  $pdo->beginTransaction();
  try {
    $existing = message_get($authorId, $isoYear, $isoWeek);
    if ($existing) {
      $stmt = $pdo->prepare('UPDATE messages SET message_text=?, updated_at=NOW() WHERE id=?');
      $stmt->execute([$text, $existing['id']]);
    } else {
      $stmt = $pdo->prepare('INSERT INTO messages(author_id, iso_year, iso_week, message_text) VALUES(?,?,?,?)');
      $stmt->execute([$authorId, $isoYear, $isoWeek, $text]);
    }
    $pdo->commit();
  } catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
  }
}

function authors_active_with_email(): array {
  $stmt = db()->query("SELECT * FROM authors WHERE is_active=1 AND email IS NOT NULL AND email<>'' ORDER BY name");
  return $stmt->fetchAll();
}

function author_all(): array {
  $stmt = db()->query("SELECT * FROM authors ORDER BY name");
  return $stmt->fetchAll();
}

function messages_for_author(int $authorId): array {
  $stmt = db()->prepare("SELECT iso_year, iso_week FROM messages WHERE author_id=?");
  $stmt->execute([$authorId]);
  $rows = $stmt->fetchAll();
  $set = [];
  foreach ($rows as $r) {
    $set[(int)$r['iso_year'] . '-' . (int)$r['iso_week']] = true;
  }
  return $set;
}
