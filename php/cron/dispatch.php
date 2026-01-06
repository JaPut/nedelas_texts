<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../messages.php';
require_once __DIR__ . '/../tokens.php';
require_once __DIR__ . '/../mailer.php';
require_once __DIR__ . '/../backup.php';

function logline(string $s): void {
  echo '[' . date('Y-m-d H:i:s') . '] ' . $s . PHP_EOL;
}

$pdo = db();

$now = new DateTimeImmutable('now');
$yw = iso_year_week($now);
$curYear = (int)$yw['year'];
$curWeek = (int)$yw['week'];

$reminderEnabled = setting('reminder_enabled', '1') === '1';
$reminderWeekday = (int)setting('reminder_weekday', '1'); // 1=Mon .. 7=Sun
$reminderHour = (int)setting('reminder_hour', '9'); // 0..23
$warningsEnabled = setting('warnings_enabled', '1') === '1';

$backupEnabled = setting('backup_enabled', '1') === '1';
$backupDom = (int)setting('backup_dom', '1');
$backupHour = (int)setting('backup_hour', '2');
$backupTo = setting('backup_to_email', 'lazdu@lazdu.com');

$weekdayNow = (int)$now->format('N'); // 1..7
$hourNow = (int)$now->format('G'); // 0..23

$authors = authors_active_with_email();
logline('Authors active with email: ' . count($authors));
logline('Current ISO: ' . $curYear . '-W' . fmt_week($curWeek));

/**
 * Insert email log; returns true if inserted (i.e., not sent today already).
 */
function email_log_try_insert(PDO $pdo, int $authorId, int $isoYear, int $isoWeek, string $type): bool {
  $stmt = $pdo->prepare("INSERT IGNORE INTO email_log(author_id, iso_year, iso_week, email_type, sent_on) VALUES(?,?,?,?,CURDATE())");
  $stmt->execute([$authorId, $isoYear, $isoWeek, $type]);
  return $stmt->rowCount() === 1;
}

/**
 * Check if weekly reminder already sent for that author/week at any day.
 */
function weekly_already_sent(PDO $pdo, int $authorId, int $isoYear, int $isoWeek): bool {
  $stmt = $pdo->prepare("SELECT 1 FROM email_log WHERE author_id=? AND iso_year=? AND iso_week=? AND email_type='weekly_reminder' LIMIT 1");
  $stmt->execute([$authorId, $isoYear, $isoWeek]);
  return (bool)$stmt->fetchColumn();
}

$baseUrl = base_url();

if ($reminderEnabled && $weekdayNow === $reminderWeekday && $hourNow === $reminderHour) {
  logline('Weekly reminders: RUN');
  foreach ($authors as $a) {
    $authorId = (int)$a['id'];
    $authorName = (string)$a['name'];
    $email = (string)$a['email'];

    // Only remind if current week message missing
    $existing = message_get($authorId, $curYear, $curWeek);
    if ($existing) continue;

    if (weekly_already_sent($pdo, $authorId, $curYear, $curWeek)) continue;

    // log insert also prevents duplicates if cron called multiple times same day
    if (!email_log_try_insert($pdo, $authorId, $curYear, $curWeek, 'weekly_reminder')) continue;

    $token = token_create($authorId, $curYear, $curWeek);
    $link = $baseUrl . '/?token=' . $token;

    $subject = "Atgādinājums: nedēļas ziņojums {$curYear}-W" . fmt_week($curWeek);
    $html = "<p>Sveiki, <b>" . h($authorName) . "</b>!</p>"
          . "<p>Atgādinājums: lūdzu ieraksti šīs nedēļas tekstu par Annu!!! (<b>{$curYear}-W" . fmt_week($curWeek) . "</b>).</p>"
          . "<p><a href='" . h($link) . "'>Atvērt lapu teksts ierakstīšanai</a></p>"
          . "<p style='color:#666;font-size:12px;'>Ja links nestrādā, nokopē: " . h($link) . "</p>";

    $ok = send_mail($email, $subject, $html);
    logline("Weekly reminder to {$authorName} <{$email}>: " . ($ok ? 'OK' : 'FAIL'));
  }
} else {
  logline('Weekly reminders: skip (not scheduled hour/day)');
}

if ($warningsEnabled) {
  logline('Daily warnings: RUN');

  $currentWeekMonday = (new DateTimeImmutable('now'))->modify('monday this week')->setTime(0,0,0);

  foreach ($authors as $a) {
    $authorId = (int)$a['id'];
    $authorName = (string)$a['name'];
    $email = (string)$a['email'];

    $set = messages_for_author($authorId);

    $start = new DateTimeImmutable($a['created_at']);
    $start = $start->modify('monday this week')->setTime(0,0,0);

    // warnings only for weeks strictly before current week
    $tmp = $start;
    while ($tmp < $currentWeekMonday) {
      $yw2 = iso_year_week($tmp);
      $iy = (int)$yw2['year'];
      $iw = (int)$yw2['week'];
      $key = $iy . '-' . $iw;

      if (!isset($set[$key])) {
        // send 1 warning per missing week per day
        if (email_log_try_insert($pdo, $authorId, $iy, $iw, 'daily_warning')) {
          $token = token_create($authorId, $iy, $iw);
          $link = $baseUrl . '/?token=' . $token;

          $subject = "Brīdinājums: nav ziņojuma {$iy}-W" . fmt_week($iw);
          $html = "<p>Sveiki, <b>" . h($authorName) . "</b>!</p>"
                . "<p>Nav ierakstīts ziņojums par nedēļu <b>{$iy}-W" . fmt_week($iw) . "</b>.</p>"
                . "<p>Lūdzu ieraksti to, izmantojot šo linku:</p>"
                . "<p><a href='" . h($link) . "'>Ierakstīt ziņojumu {$iy}-W" . fmt_week($iw) . "</a></p>"
                . "<p style='color:#666;font-size:12px;'>Links: " . h($link) . "</p>";

          $ok = send_mail($email, $subject, $html);
          logline("Warning {$iy}-W" . fmt_week($iw) . " to {$authorName} <{$email}>: " . ($ok ? 'OK' : 'FAIL'));
        }
      }

      $tmp = $tmp->modify('+1 week');
    }
  }
} else {
  logline('Daily warnings: skip (disabled)');
}


// --------------------
// Monthly backup to lazdu@lazdu.com
// Runs only on selected day-of-month + hour and only once per month.
// --------------------
if ($backupEnabled) {
  $domNow = (int)$now->format('j'); // 1..31
  if ($domNow === $backupDom && $hourNow === $backupHour) {
    $sentMonth = $now->format('Y-m');

    // Ensure log table exists (in case schema not applied yet)
    $pdo->exec("CREATE TABLE IF NOT EXISTS backup_log (
      sent_month CHAR(7) NOT NULL,
      sent_on DATE NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (sent_month)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $stmt = $pdo->prepare("INSERT IGNORE INTO backup_log(sent_month, sent_on) VALUES(?, CURDATE())");
    $stmt->execute([$sentMonth]);

    if ($stmt->rowCount() === 1) {
      logline('Monthly backup: RUN for ' . $sentMonth);
      try {
        $targetDir = __DIR__ . '/_backups';
        $fileInfo = create_sql_backup_file($targetDir);
        $path = $fileInfo['path'];

        $attachment = [
          'filename' => $fileInfo['filename'],
          'mime' => $fileInfo['mime'],
          'content' => file_get_contents($path) ?: '',
        ];

        $subject = "SQL backup " . $sentMonth;
        $html = "<p>Automātiska datubāzes rezerves kopija (mēneša).</p>"
              . "<p>Mēnesis: <b>" . h($sentMonth) . "</b></p>"
              . "<p>Pielikumā: " . h($fileInfo['filename']) . "</p>";

        $ok = send_mail_advanced($backupTo, $subject, $html, [$attachment]);
        logline('Monthly backup email to ' . $backupTo . ': ' . ($ok ? 'OK' : 'FAIL'));

        // keep only last 6 backup files
        $files = glob($targetDir . '/backup_*.sql*') ?: [];
        rsort($files);
        foreach (array_slice($files, 6) as $old) @unlink($old);

      } catch (Throwable $e) {
        logline('Monthly backup ERROR: ' . $e->getMessage());
      }
    } else {
      logline('Monthly backup: skip (already sent this month)');
    }
  } else {
    logline('Monthly backup: skip (not scheduled day/hour)');
  }
} else {
  logline('Monthly backup: disabled');
}


logline('Done.');
