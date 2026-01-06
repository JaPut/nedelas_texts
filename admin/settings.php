<?php
declare(strict_types=1);

require_once __DIR__ . '/_header.php';
require_once __DIR__ . '/../php/helpers.php';

$pdo = db();
$msg = '';
$err = '';

function upsert_setting(PDO $pdo, string $k, string $v): void {
  $stmt = $pdo->prepare("INSERT INTO settings(setting_key, setting_value) VALUES(?,?)
                         ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
  $stmt->execute([$k, $v]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  try {
    upsert_setting($pdo, 'base_url', trim((string)($_POST['base_url'] ?? '')));
    upsert_setting($pdo, 'footer_text', trim((string)($_POST['footer_text'] ?? '')));
    upsert_setting($pdo, 'reminder_enabled', isset($_POST['reminder_enabled']) ? '1' : '0');
    upsert_setting($pdo, 'reminder_weekday', (string)(int)($_POST['reminder_weekday'] ?? 1));
    upsert_setting($pdo, 'reminder_hour', (string)(int)($_POST['reminder_hour'] ?? 9));
    upsert_setting($pdo, 'warnings_enabled', isset($_POST['warnings_enabled']) ? '1' : '0');
    upsert_setting($pdo, 'backup_enabled', isset($_POST['backup_enabled']) ? '1' : '0');
    upsert_setting($pdo, 'backup_dom', (string)(int)($_POST['backup_dom'] ?? 1));
    upsert_setting($pdo, 'backup_hour', (string)(int)($_POST['backup_hour'] ?? 2));
    upsert_setting($pdo, 'backup_to_email', trim((string)($_POST['backup_to_email'] ?? 'lazdu@lazdu.com')));

    upsert_setting($pdo, 'token_ttl_days', (string)(int)($_POST['token_ttl_days'] ?? 30));
    $msg = 'Iestatījumi saglabāti.';
  } catch (Throwable $e) {
    $err = $e->getMessage();
  }
}

$cur = [];
foreach (['base_url','footer_text','reminder_enabled','reminder_weekday','reminder_hour','warnings_enabled','token_ttl_days','backup_enabled','backup_dom','backup_hour','backup_to_email'] as $k) {
  $cur[$k] = setting($k, '');
}
?>
<div class="card">
  <h2 style="margin:0 0 10px;">Settings</h2>
  <?php if ($msg): ?><div class="notice ok"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="notice err"><?= h($err) ?></div><?php endif; ?>

  <form method="post" class="card" style="display:grid;gap:10px;">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

    <div class="grid">
      <div>
        <label>Base URL (e-pasta linkiem)</label>
        <input name="base_url" value="<?= h((string)$cur['base_url']) ?>" placeholder="https://tavs-domens.lv">
      </div>
      <div>
        <label>Footer teksts</label>
        <input name="footer_text" value="<?= h((string)$cur['footer_text']) ?>" placeholder="© lazdu.com">
      </div>
      <div>
        <label>Token TTL (dienas)</label>
        <input name="token_ttl_days" value="<?= h((string)$cur['token_ttl_days']) ?>" type="number" min="1" max="365">
      </div>
    </div>

    <div class="card" style="margin:0;">
      <h3 style="margin:0 0 10px;">Atgādinājumi (nedēļā)</h3>
      <div class="grid">
        <div>
          <label><input type="checkbox" name="reminder_enabled" <?= ((string)$cur['reminder_enabled'] === '1')?'checked':'' ?>> Ieslēgts</label>
        </div>
        <div>
          <label>Diena (1=Mon .. 7=Sun)</label>
          <input name="reminder_weekday" value="<?= h((string)$cur['reminder_weekday']) ?>" type="number" min="1" max="7">
        </div>
        <div>
          <label>Stunda (0..23)</label>
          <input name="reminder_hour" value="<?= h((string)$cur['reminder_hour']) ?>" type="number" min="0" max="23">
        </div>
      </div>
      <div style="color:var(--muted);font-size:13px;margin-top:8px;">
        Cron skripts jāpalaiž 1x dienā; šeit tikai nosaki, kurā dienā/stundā sūtīt nedēļas atgādinājumu.
      </div>
    </div>

    <div class="card" style="margin:0;">
      <h3 style="margin:0 0 10px;">Brīdinājumi (katru dienu par neuzrakstītajām nedēļām)</h3>
      <label><input type="checkbox" name="warnings_enabled" <?= ((string)$cur['warnings_enabled'] === '1')?'checked':'' ?>> Ieslēgts</label>
    </div>

    <div class="card" style="margin:0;">
      <h3 style="margin:0 0 10px;">Mēneša SQL rezerves kopija (e-pasts)</h3>
      <div class="grid">
        <div>
          <label><input type="checkbox" name="backup_enabled" <?= ((string)$cur['backup_enabled'] === '1')?'checked':'' ?>> Ieslēgts</label>
        </div>
        <div>
          <label>Datums mēnesī (1..31)</label>
          <input name="backup_dom" value="<?= h((string)$cur['backup_dom']) ?>" type="number" min="1" max="31">
        </div>
        <div>
          <label>Stunda (0..23)</label>
          <input name="backup_hour" value="<?= h((string)$cur['backup_hour']) ?>" type="number" min="0" max="23">
        </div>
      </div>
      <div style="margin-top:10px;">
        <label>Saņēmēja e-pasts</label>
        <input name="backup_to_email" value="<?= h((string)$cur['backup_to_email']) ?>" placeholder="lazdu@lazdu.com">
      </div>
      <div style="color:var(--muted);font-size:13px;margin-top:8px;">
        Cron skripts jāpalaiž 1x dienā. Backup nosūtīsies tikai izvēlētajā dienā un stundā un tikai 1x mēnesī.
      </div>
    </div>

    <button class="btn" type="submit">Saglabāt</button>

    <div style="color:var(--muted);font-size:13px;">
      SMTP iestatījumi ir failā <code>php/config.php</code> (drošības dēļ).
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>
