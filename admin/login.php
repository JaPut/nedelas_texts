<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/auth.php';
require_once __DIR__ . '/../php/helpers.php';

ensure_session();
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  $u = (string)($_POST['username'] ?? '');
  $p = (string)($_POST['password'] ?? '');
  if (admin_login($u, $p)) {
    redirect('index.php');
  } else {
    $err = 'Nepareizs lietotājvārds vai parole.';
  }
}
?>
<!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin login</title>
  <link rel="stylesheet" href="../css/admin.css">

</head>
<body>
  <main class="adm-wrap">
    <div class="card" style="max-width:520px;margin:50px auto;">
      <h2 style="margin:0 0 14px;">Admin login</h2>
      <?php if ($err): ?><div class="notice err"><?= h($err) ?></div><?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <div style="display:grid;gap:10px;">
          <div>
            <label>Lietotājvārds</label>
            <input name="username" autocomplete="username" required>
          </div>
          <div>
            <label>Parole</label>
            <input type="password" name="password" autocomplete="current-password" required>
          </div>
          <button class="btn" type="submit">Ienākt</button>
          <a href="../index.php" style="margin-top:6px;display:inline-block;">← Atpakaļ</a>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
