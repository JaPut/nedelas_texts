<?php
declare(strict_types=1);

require_once __DIR__ . '/_header.php';
require_once __DIR__ . '/../php/helpers.php';

$pdo = db();
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  $action = (string)($_POST['action'] ?? '');
  $name = trim((string)($_POST['name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $active = isset($_POST['is_active']) ? 1 : 0;

  try {
    if ($action === 'create') {
      $stmt = $pdo->prepare("INSERT INTO authors(name,email,is_active) VALUES(?,?,?)");
      $stmt->execute([$name, $email ?: null, $active]);
      $msg = 'Autors pievienots.';
    } elseif ($action === 'update') {
      $id = (int)($_POST['id'] ?? 0);
      $stmt = $pdo->prepare("UPDATE authors SET name=?, email=?, is_active=? WHERE id=?");
      $stmt->execute([$name, $email ?: null, $active, $id]);
      $msg = 'Saglabāts.';
    } elseif ($action === 'delete') {
      $id = (int)($_POST['id'] ?? 0);
      $stmt = $pdo->prepare("DELETE FROM authors WHERE id=?");
      $stmt->execute([$id]);
      $msg = 'Dzēsts.';
    }
  } catch (Throwable $e) {
    $err = $e->getMessage();
  }
}

$authors = $pdo->query("SELECT * FROM authors ORDER BY name")->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $stmt = $pdo->prepare("SELECT * FROM authors WHERE id=?");
  $stmt->execute([$id]);
  $edit = $stmt->fetch() ?: null;
}
?>
<div class="card">
  <h2 style="margin:0 0 10px;">Autori</h2>
  <?php if ($msg): ?><div class="notice ok"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="notice err"><?= h($err) ?></div><?php endif; ?>

  <div class="grid">
    <div class="card">
      <h3 style="margin:0 0 10px;"><?= $edit ? 'Rediģēt autoru' : 'Pievienot autoru' ?></h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>

        <div style="display:grid;gap:10px;">
          <div>
            <label>Vārds</label>
            <input name="name" value="<?= h((string)($edit['name'] ?? '')) ?>" required>
          </div>
          <div>
            <label>E-pasts</label>
            <input name="email" value="<?= h((string)($edit['email'] ?? '')) ?>" placeholder="piem., vards@domena.lv">
          </div>
          <div>
            <label><input type="checkbox" name="is_active" <?= (!isset($edit) || (int)($edit['is_active'] ?? 0) === 1) ? 'checked' : '' ?>> Aktīvs</label>
          </div>
          <button class="btn" type="submit">Saglabāt</button>
          <?php if ($edit): ?><a class="btn" href="authors.php" style="background:rgba(255,255,255,0.06);">Atcelt</a><?php endif; ?>
        </div>
      </form>
    </div>

    <div class="card" style="grid-column: span 2;">
      <h3 style="margin:0 0 10px;">Saraksts</h3>
      <table class="table">
        <thead>
          <tr>
            <th>Vārds</th>
            <th>E-pasts</th>
            <th>Aktīvs</th>
            <th>Darbības</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($authors as $a): ?>
          <tr>
            <td><?= h($a['name']) ?></td>
            <td><?= h((string)$a['email']) ?></td>
            <td><?= (int)$a['is_active'] ? 'Jā' : 'Nē' ?></td>
            <td class="row-actions">
              <a class="btn" href="authors.php?edit=<?= (int)$a['id'] ?>" style="background:rgba(255,255,255,0.06);">Edit</a>
              <form method="post" onsubmit="return confirm('Dzēst?');" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button class="btn btn--danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>
