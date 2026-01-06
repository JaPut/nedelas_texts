<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Create SQL dump (structure + data) for this app.
 * Returns: ['path'=>..., 'mime'=>..., 'filename'=>...]
 *
 * Works on shared hosting without needing mysqldump.
 */
function create_sql_backup_file(string $targetDir): array {
  $pdo = db();

  if (!is_dir($targetDir)) {
    if (!mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
      throw new RuntimeException('Cannot create backup dir: ' . $targetDir);
    }
  }

  $stamp = (new DateTimeImmutable('now'))->format('Y-m-d_His');
  $sqlFile = rtrim($targetDir, '/\\') . "/backup_{$stamp}.sql";

  $fh = fopen($sqlFile, 'wb');
  if (!$fh) throw new RuntimeException('Cannot write backup file.');

  fwrite($fh, "-- Weekly Message App backup\n");
  fwrite($fh, "-- Generated at: " . date('c') . "\n\n");
  fwrite($fh, "SET NAMES utf8mb4;\n");
  fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n\n");

  // Only this app tables
  $tables = ['authors','messages','settings','link_tokens','email_log','backup_log'];

  foreach ($tables as $t) {
    // Structure
    $stmt = $pdo->query("SHOW CREATE TABLE `{$t}`");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) continue;
    $create = $row['Create Table'] ?? '';
    fwrite($fh, "DROP TABLE IF EXISTS `{$t}`;\n");
    fwrite($fh, $create . ";\n\n");

    // Data
    $stmt = $pdo->query("SELECT * FROM `{$t}`");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
      fwrite($fh, "-- (no rows)\n\n");
      continue;
    }

    fwrite($fh, "-- Data for {$t}\n");
    foreach ($rows as $r) {
      $cols = array_keys($r);
      $vals = [];
      foreach ($cols as $c) {
        $v = $r[$c];
        if ($v === null) $vals[] = "NULL";
        else $vals[] = $pdo->quote((string)$v);
      }
      $colList = '`' . implode('`,`', $cols) . '`';
      $valList = implode(',', $vals);
      fwrite($fh, "INSERT INTO `{$t}` ({$colList}) VALUES ({$valList});\n");
    }
    fwrite($fh, "\n");
  }

  fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
  fclose($fh);

  // Compress if > 4MB
  $size = filesize($sqlFile) ?: 0;
  if ($size > 4 * 1024 * 1024) {
    $gzFile = $sqlFile . ".gz";
    $data = file_get_contents($sqlFile);
    if ($data !== false) {
      file_put_contents($gzFile, gzencode($data, 9));
      @unlink($sqlFile);
      return ['path' => $gzFile, 'mime' => 'application/gzip', 'filename' => basename($gzFile)];
    }
  }

  return ['path' => $sqlFile, 'mime' => 'application/sql', 'filename' => basename($sqlFile)];
}
