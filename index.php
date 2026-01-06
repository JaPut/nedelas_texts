<?php
declare(strict_types=1);

require_once __DIR__ . '/php/helpers.php';
require_once __DIR__ . '/php/tokens.php';
require_once __DIR__ . '/php/messages.php';

ensure_session();

$authorsNames = [];
foreach (author_all() as $a) {
  if ((int)($a['is_active'] ?? 1) !== 1) continue; // tikai aktīvos
  $n = trim((string)($a['name'] ?? ''));
  if ($n === '') continue;
  $authorsNames[$n] = true;
}
$authorsNames = array_keys($authorsNames);
natcasesort($authorsNames);
$authorsNames = array_values($authorsNames);


$now = new DateTimeImmutable('now');
$yw = iso_year_week($now);
$isoYear = (int)($_GET['year'] ?? $yw['year']);
$isoWeek = (int)($_GET['week'] ?? $yw['week']);
$author = (string)($_GET['author'] ?? '');
$saved = isset($_GET['saved']);
$error = (string)($_GET['error'] ?? '');

$token = (string)($_GET['token'] ?? '');
$tokenRow = token_lookup($token);
$locked = false;

$prefillText = '';

if ($tokenRow) {
  $locked = true;
  $isoYear = (int)$tokenRow['iso_year'];
  $isoWeek = (int)$tokenRow['iso_week'];
  $author = (string)$tokenRow['author_name'];

  // Prefill existing message for that author/week (if already written)
  $existing = message_get((int)$tokenRow['author_id'], $isoYear, $isoWeek);
  if ($existing && isset($existing['message_text'])) {
    $prefillText = (string)$existing['message_text'];
  }
}

$displayDate = $now->format('d.m.Y');
?>
<!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ANNAi teksts ko Rakstīt</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <main class="page">
    <section class="sheet">
      <header class="sheet__header">
        <h1>Teksts ko rakstīt katru nedēļu</h1>
        <p class="subtle">īsās piezīmes — par Annu.</p>
      </header>

      <?php if ($saved): ?>
        <div class="notice success">Saglabāts ✅</div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="notice error"><?= h($error) ?></div>
      <?php endif; ?>

      <form class="form" method="post" action="save.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= h($token) ?>">

        <div class="row">
          <div class="field">
            <label>Autors</label>
            <input
              type="text"
              name="author_name"
              list="authors"
              value="<?= h($author) ?>"
              placeholder="Ieraksti autora vārdu"
              <?= $locked ? 'readonly' : '' ?>
              required
              autocomplete="off"
            >

            <datalist id="authors">
              <?php foreach ($authorsNames as $n): ?>
                <option value="<?= h($n) ?>"></option>
              <?php endforeach; ?>
            </datalist>
          </div>


          <div class="field field--small">
            <label>Datums</label>
            <input type="text" value="<?= h($displayDate) ?>" readonly>
          </div>

          <div class="field field--small">
            <label>Nedēļa</label>
            <input
              type="number"
              name="iso_week"
              value="<?= h((string)$isoWeek) ?>"
              min="1"
              max="53"
              <?= $locked ? 'readonly' : '' ?>
              required
            >
            <input type="hidden" name="iso_year" value="<?= h((string)$isoYear) ?>">
            <div class="hint">ISO: <?= h((string)$isoYear) ?>-W<?= h(fmt_week((int)$isoWeek)) ?></div>
          </div>
        </div>

        <div class="a4">
          <textarea
            name="message_text"
            placeholder="Ieraksti ziņojumu..."
            required
          ><?= h($prefillText) ?></textarea>
        </div>

        <div class="actions">
          <button class="btn" type="submit">Saglabāt</button>
          <a class="btn btn--ghost" href="admin/login.php">Admin</a>
        </div>
      </form>
    </section>
  </main>

  <footer class="footer">
    <div class="footer__inner"><?= h(footer_text()) ?></div>
  </footer>

  <script src="js/app.js"></script>
</body>
</html>
