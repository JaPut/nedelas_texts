<?php
declare(strict_types=1);

require_once __DIR__ . '/../messages.php';

header('Content-Type: application/json; charset=utf-8');

$authors = author_all();
$out = [];

foreach ($authors as $a) {
  $out[] = [
    'name' => $a['name'],
    'email' => $a['email'],
    'active' => (int)$a['is_active']
  ];
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
