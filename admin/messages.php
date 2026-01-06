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
  try {
    if ($action === 'update') {
      $id = (int)($_POST['id'] ?? 0);
      $text = (string)($_POST['message_text'] ?? '');
      $stmt = $pdo->prepare("UPDATE messages SET message_text=?, updated_at=NOW() WHERE id=?");
      $stmt->execute([$text, $id]);
      $msg = 'Saglabāts.';
    } elseif ($action === 'delete') {
      $id = (int)($_POST['id'] ?? 0);
      $stmt = $pdo->prepare("DELETE FROM messages WHERE id=?");
      $stmt->execute([$id]);
      $msg = 'Dzēsts.';
    }
  } catch (Throwable $e) {
    $err = $e->getMessage();
  }
}

$filterAuthor = (int)($_GET['author_id'] ?? 0);
$filterYear = (int)($_GET['year'] ?? 0);
$filterWeek = (int)($_GET['week'] ?? 0);

$where = [];
$params = [];
if ($filterAuthor) { $where[] = 'm.author_id=?'; $params[] = $filterAuthor; }
if ($filterYear)   { $where[] = 'm.iso_year=?';  $params[] = $filterYear; }
if ($filterWeek)   { $where[] = 'm.iso_week=?';  $params[] = $filterWeek; }

$sql = "SELECT m.*, a.name AS author_name
        FROM messages m
        JOIN authors a ON a.id = m.author_id";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY m.iso_year DESC, m.iso_week DESC, a.name ASC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$authors = $pdo->query("SELECT id,name FROM authors ORDER BY name")->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $stmt = $pdo->prepare("SELECT m.*, a.name AS author_name FROM messages m JOIN authors a ON a.id=m.author_id WHERE m.id=?");
  $stmt->execute([$id]);
  $edit = $stmt->fetch() ?: null;
}
?>
<div class="card">
  <h2 style="margin:0 0 10px;">Ziņojumi</h2>
  <?php if ($msg): ?><div class="notice ok"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="notice err"><?= h($err) ?></div><?php endif; ?>

  <div class="card">
    <h3 style="margin:0 0 10px;">Filtri</h3>
    <form method="get" style="display:grid;gap:10px;grid-template-columns:repeat(4,1fr);">
      <div>
        <label>Autors</label>
        <select name="author_id">
          <option value="">—</option>
          <?php foreach ($authors as $a): ?>
            <option value="<?= (int)$a['id'] ?>" <?= $filterAuthor===(int)$a['id']?'selected':'' ?>><?= h($a['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Gads</label>
        <input name="year" value="<?= $filterYear ? (int)$filterYear : '' ?>" placeholder="piem., 2025">
      </div>
      <div>
        <label>Nedēļa</label>
        <input name="week" value="<?= $filterWeek ? (int)$filterWeek : '' ?>" placeholder="1..53">
      </div>
      <div style="display:flex;align-items:end;gap:10px;">
        <button class="btn" type="submit">Meklēt</button>
        <a class="btn" href="messages.php" style="background:rgba(255,255,255,0.06);">Notīrīt</a>
      </div>
    </form>
  </div>

  <?php if ($edit): ?>
    <div class="card">
      <h3 style="margin:0 0 10px;">Rediģēt: <?= h($edit['author_name']) ?> — <?= h((string)$edit['iso_year']) ?>-W<?= h(fmt_week((int)$edit['iso_week'])) ?></h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
        <textarea name="message_text"><?= h((string)$edit['message_text']) ?></textarea>
        <div style="display:flex;gap:10px;margin-top:10px;">
          <button class="btn" type="submit">Saglabāt</button>
          <a class="btn" href="messages.php" style="background:rgba(255,255,255,0.06);">Atcelt</a>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <table class="table">
    <thead>
      <tr>
        <th>Gads-Ned.</th>
        <th>Autors</th>
        <th>Teksts</th>
        <th>Laiks</th>
        <th>Darbības</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h((string)$r['iso_year']) ?>-W<?= h(fmt_week((int)$r['iso_week'])) ?></td>
          <td><?= h($r['author_name']) ?></td>
          <td><?= h(mb_strimwidth((string)$r['message_text'], 0, 180, '…', 'UTF-8')) ?></td>
          <td><?= h((string)$r['created_at']) ?></td>
          <td class="row-actions">
            <a class="btn" href="messages.php?edit=<?= (int)$r['id'] ?>" style="background:rgba(255,255,255,0.06);">Edit</a>
            <form method="post" onsubmit="return confirm('Dzēst šo ziņojumu?');" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn--danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>
