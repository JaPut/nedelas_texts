<?php
declare(strict_types=1);

require_once __DIR__ . '/_header.php';
require_once __DIR__ . '/../php/messages.php';

$authors = author_all();

$now = new DateTimeImmutable('now');
$yw = iso_year_week($now);
$curYear = $yw['year'];
$curWeek = $yw['week'];

$stats = [];
foreach ($authors as $a) {
  $authorId = (int)$a['id'];
  $set = messages_for_author($authorId);

  // count messages current ISO year
  $countYear = 0;
  $missingPast = 0;

  // iterate from author created week to current week-1 for missing
  $start = new DateTimeImmutable($a['created_at']);
  $start = $start->modify('monday this week')->setTime(0,0,0);
  $end = (new DateTimeImmutable('now'))->modify('monday this week')->setTime(0,0,0); // current week monday
  $tmp = $start;
  while ($tmp < $end) {
    $yw2 = iso_year_week($tmp);
    $key = $yw2['year'] . '-' . $yw2['week'];
    if (!isset($set[$key])) $missingPast++;
    if ((int)$yw2['year'] === (int)$curYear && isset($set[$key])) $countYear++;
    $tmp = $tmp->modify('+1 week');
  }

  $curKey = $curYear . '-' . $curWeek;
  $hasCur = isset($set[$curKey]);

  $stats[] = [
    'name' => $a['name'],
    'email' => $a['email'],
    'active' => (int)$a['is_active'],
    'hasCur' => $hasCur,
    'countYear' => $countYear,
    'missingPast' => $missingPast,
  ];
}
?>
<div class="card">
  <h2 style="margin:0 0 10px;">Dashboard</h2>
  <div style="color:var(--muted);margin-bottom:10px;">
    Tekošā ISO nedēļa: <b><?= h((string)$curYear) ?>-W<?= h(fmt_week((int)$curWeek)) ?></b>
  </div>
  <table class="table">
    <thead>
      <tr>
        <th>Autors</th>
        <th>E-pasts</th>
        <th>Aktīvs</th>
        <th>Šonedēļ ierakstīts?</th>
        <th>Ziņojumi šogad</th>
        <th>Trūkst pagājušās nedēļas</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($stats as $s): ?>
        <tr>
          <td><?= h($s['name']) ?></td>
          <td><?= h((string)$s['email']) ?></td>
          <td><?= $s['active'] ? 'Jā' : 'Nē' ?></td>
          <td><?= $s['hasCur'] ? '✅' : '—' ?></td>
          <td><?= (int)$s['countYear'] ?></td>
          <td><?= (int)$s['missingPast'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>
