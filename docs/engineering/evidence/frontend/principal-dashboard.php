<?php
declare(strict_types=1);
require_once __DIR__.'/pilot-shell.php';

$rows = [
    ['Monday', 'Mon', 7, 97, 100],
    ['Tuesday', 'Tue', 8, 96, 100],
    ['Wednesday', 'Wed', 9, 98, 100],
    ['Thursday', 'Thu', 10, 94, 100],
    ['Friday', 'Fri', 11, 95, 100],
];
$icons = [
    'home' => 'Home', 'attendance' => 'Check', 'people' => 'People',
    'date' => 'Calendar1', 'period' => 'Calendar', 'trend' => 'Chart',
    'review' => 'Chart1', 'overview' => 'Check1', 'signout' => 'Logout',
    'school' => 'School', 'workspace' => 'School1', 'absent' => 'Minus',
    'missing' => 'Note', 'arrow' => 'Arrow', 'chevron' => 'Chevron',
    'info' => 'Info', 'clock' => 'Clock', 'menu' => 'Menu',
    'error' => 'AlertTriangle', 'loading' => 'LoadingClock',
];
$icon = static fn (string $key): string => '<img class="pilot-icon" alt="" src="?principal-icon='.$icons[$key].'">';
$navigation = static function () use ($icon): void { ?>
<nav aria-label="Principal navigation">
  <p>Workspace</p>
  <a href="#main" aria-current="page"><?= $icon('home') ?>Overview</a>
  <a href="?view=principal#daily-records"><?= $icon('attendance') ?>Attendance</a>
  <p>School management</p>
  <a href="?view=principal#daily-attendance"><?= $icon('trend') ?>Analytics</a>
</nav>
<a class="signout" href="development_preview.php"><?= $icon('signout') ?>Sign out</a>
<?php };
$states = [
    'loading' => ['Loading attendance', 'Fetching attendance for the selected reporting period.'],
    'empty' => ['No recorded attendance', 'There are no recorded marks for the selected period.'],
    'unavailable' => ['Attendance unavailable', 'Reporting data is unavailable for the selected school and period.'],
    'error' => ['Attendance could not load', 'Your reporting context is unchanged. Try again.'],
];
$state = is_string($_GET['state'] ?? null) && isset($states[$_GET['state']]) ? $_GET['state'] : 'ready';
$attended = array_sum(array_column($rows, 3));
$recorded = array_sum(array_column($rows, 4));
$expected = 505;
$rate = static fn (int $n, int $d): int => (int)round(100 * $n / $d);
$lowest = min(array_map(static fn ($row) => $rate($row[3], $row[4]), $rows));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Principal Dashboard | Fictional pilot</title>
<link rel="stylesheet" href="?asset=tokens"><link rel="stylesheet" href="?asset=principal-css">
</head>
<body>
<?php pilot_shell_open('Principal','Morgan Reed','MR',$icon,$navigation); ?>
    <div class="title-row">
      <div><h1>Principal Dashboard</h1><p>Weekly attendance and recording coverage for North Harbor Middle School.</p></div>
      <div class="period"><span>Reporting period</span><div class="outline"><?= $icon('period') ?> <time datetime="2026-12-07">7–11 December 2026</time></div></div>
    </div>
    <section aria-label="Attendance data" aria-busy="<?= $state === 'loading' ? 'true' : 'false' ?>">
    <?php if ($state !== 'ready'): ?>
      <section class="panel state-panel" role="<?= $state === 'error' ? 'alert' : 'status' ?>">
      <span class="state-symbol state-<?= $state ?>">
        <?= $icon(match ($state) {'error'=>'error','loading'=>'loading',default=>'info'}) ?>
      </span>
      <h2><?= $states[$state][0] ?></h2><p><?= $states[$state][1] ?></p>
      <?php if ($state === 'loading'): ?><div class="skeleton" aria-hidden="true"></div><div class="skeleton short" aria-hidden="true"></div><?php endif; ?>
      <?php if ($state === 'error'): ?><a class="outline" href="?view=principal">Retry</a><?php endif; ?>
      </section>
    <?php else: ?>
      <div class="top-grid">
        <section class="panel overview">
          <h2>Attendance overview <span class="detail-icon"><?= $icon('overview') ?></span></h2>
          <div class="featured"><p>Weekly attendance rate</p><strong><?= $rate($attended,$recorded) ?>%</strong><span><?= $attended ?> of <?= $recorded ?> recorded marks</span></div>
          <div class="coverage"><div class="coverage-title"><strong>Recording coverage</strong><b><span class="coverage-separator" aria-hidden="true">&middot;</span><?= $recorded ?> / <?= $expected ?></b></div>
            <progress value="<?= $recorded ?>" max="<?= $expected ?>" aria-label="Recording coverage"></progress>
            <p class="detail-copy"><?= $recorded ?> of <?= $expected ?> expected marks recorded.</p><p>Missing marks are excluded from the rate.</p>
          </div>
        </section>
        <div class="stat-pair">
          <?php foreach ([['Absent marks',$recorded-$attended,$recorded,'recorded','absent'],['Missing marks',$expected-$recorded,$expected,'expected','missing']] as [$label,$value,$count,$countLabel,$symbol]): ?>
            <section class="panel stat"><h3><?= $label ?></h3><span class="stat-icon <?= $symbol ?>"><?= $icon($symbol) ?></span><strong><?= $value ?></strong><p>Of <?= $count ?> <?= $countLabel ?> marks</p></section>
          <?php endforeach; ?>
        </div>
        <section class="panel daily" id="daily-attendance">
          <div class="section-head"><h2>Daily attendance</h2><span class="legend">Lowest day</span></div>
          <p>Present or late as a share of recorded marks</p>
          <div class="chart" aria-hidden="true">
            <div class="ticks"><?php foreach ([100,75,50,25,0] as $tick): ?><span style="--tick:<?= $tick ?>%"><?= $tick ?>%</span><?php endforeach; ?></div>
            <div class="plot">
            <?php foreach ($rows as [, $short, ,$n,$d]): $pct=$rate($n,$d); ?>
              <div class="column <?= $pct===$lowest?'lowest':'' ?>" style="--rate:<?= $pct ?>"><div class="bar-track"><div class="bar"><b><?= $pct ?>%</b></div></div><span><?= $short ?></span></div>
            <?php endforeach; ?>
            </div>
          </div>
        </section>
      </div>
      <div class="bottom-grid">
        <section class="panel records" id="daily-records">
          <div class="section-head"><h2>Daily records</h2><p>5 school days</p></div>
          <div class="table-shell"><table aria-label="Daily attendance records"><thead><tr><th scope="col">School day</th><th scope="col"><span class="desktop-only">Present or late</span><span class="compact-only">Present / recorded</span></th><th scope="col" class="desktop-only">Recorded marks</th><th scope="col">Rate</th></tr></thead><tbody>
            <?php foreach ($rows as [$name,$short,$day,$n,$d]): $pct=$rate($n,$d); ?>
              <tr class="<?= $pct===$lowest?'lowest':'' ?>"><th scope="row"><span class="wide-only"><?= $name ?></span><span class="not-wide"><?= $short ?></span> · <?= $day ?> Dec</th><td><?= $n ?><span class="compact-only"> / <?= $d ?></span></td><td class="desktop-only"><?= $d ?></td><td><?= $pct ?>%<?php if($pct===$lowest): ?><span class="sr-only">, lowest recorded day</span><?php endif; ?></td></tr>
            <?php endforeach; ?>
          </tbody></table></div>
          <p class="detail-copy footnote"><?= $icon('info') ?> Attendance rate counts present and late marks in this example.</p>
        </section>
        <section class="panel review">
          <h2>Week in review <span class="detail-icon icon-tile"><?= $icon('review') ?></span></h2>
          <div class="insight"><p><span class="wide-only"><?= $icon('clock') ?></span> Lowest recorded day</p><strong><?= $lowest ?>%</strong><b>Thursday, 10 December</b><p>94 present or late out of 100 recorded marks.</p></div>
          <h3 class="detail-copy">Weekly recording coverage</h3>
          <p><span class="missing-copy">Five expected marks are missing.</span> Review attendance for the selected reporting period.</p>
          <a class="primary" href="#daily-records">View attendance <span class="detail-icon"><?= $icon('arrow') ?></span></a>
        </section>
      </div>
    <?php endif; ?>
    </section>
  <?php pilot_shell_close('Principal',$icon,$navigation); ?>
</body>
</html>
