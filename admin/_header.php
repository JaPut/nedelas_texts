<?php
require_once __DIR__ . '/../php/auth.php';
admin_require_login();
?>
<!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin</title>
  <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
  <header class="adm-top">
    <div class="adm-top__inner">
      <div class="adm-brand">Admin</div>
      <nav class="adm-nav">
       <a href="index.php">Dashboard</a>
<a href="authors.php">Autori</a>
<a href="messages.php">Ziņojumi</a>
<a href="settings.php">Settings</a>
<a href="logout.php">Iziet</a>
      </nav>
    </div>
  </header>
  <main class="adm-wrap">
