<?php
declare(strict_types=1);

/*
 * P-01 Principal Dashboard (frames 116:8198 at 1440, 116:9065 at 390).
 * Figures come only from a reviewed, closed period of the principal's school
 * (reviewed_session_period_report). Without one, the page says so and shows no number.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];

try {
    $periods = principal_periods($db, $context['school']);
    $period = principal_pick_period($periods, $_GET['period'] ?? null);
    $view = principal_period_view($db, $context, $period);
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Principal Dashboard', 'dashboard');
    shell_state(['kind' => 'denied', 'title' => 'School records are closed', 'text' => 'Your school assignment changed. Sign in again or contact the district office.']);
    principal_page_end();
    exit;
} catch (Throwable $error) {
    error_log('[principal] Dashboard unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Principal Dashboard', 'dashboard');
    shell_state(['kind' => 'error', 'title' => 'Attendance is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}

$report = $view['report'];
$ready = $report['state'] === 'ready';
$totals = $ready ? $report['totals'] : null;
$days = $ready ? $report['days'] : [];
$lowest = null;
foreach ($days as $day => $figures) {
    if ($figures['rate'] !== null && ($lowest === null || $figures['rate'] < $days[$lowest]['rate'])) {
        $lowest = $day;
    }
}
if ($lowest !== null && count(array_unique(array_map(static fn($d) => $d['rate'], $days))) < 2) {
    $lowest = null; // every day has the same rate: nothing to single out
}

$tools = static function () use ($periods, $period): void {
    if ($periods === []) {
        return;
    }
    $options = [];
    foreach ($periods as $p) {
        $options[(string) $p['period_id']] = principal_range_label($p['start_day'], $p['end_day']);
    }
    echo '<form class="ui-period" data-bs2-autosubmit method="get" action="' . bs2_e(principal_url('dashboard')) . '">';
    ui_select(['id' => 'period', 'name' => 'period', 'label' => 'Reporting period', 'options' => $options, 'selected' => (string) $period['period_id']]);
    ui_button(['label' => 'Show', 'variant' => 'secondary', 'type' => 'submit']);
    echo '</form>';
};

principal_page_start($context, 'Principal Dashboard', 'dashboard', [
    'description' => 'Weekly attendance and recording coverage for ' . $context['school_name'] . '.',
    'tools' => $tools,
]);

if ($period === null) {
    ui_state(['kind' => 'empty', 'title' => 'No reviewed attendance yet',
        'text' => 'Figures appear here after the district office reviews a closed reporting period for your school.']);
    principal_page_end();
    exit;
}
if (!$ready) {
    ui_state($report['state'] === 'empty'
        ? ['kind' => 'empty', 'title' => 'No attendance was expected in this period', 'text' => 'The reviewed period has no lessons or school days with expected marks.']
        : ['kind' => 'unavailable', 'title' => 'Figures are not available for this period',
            'text' => 'The records of this period do not match their review, so no figure is shown. The district office has been asked to check them.']);
    principal_page_end();
    exit;
}

$rate = $totals['rate'];
?>
<div class="ui-grid ui-grid--dashboard-top">
<?php ui_card_start(['title' => 'Attendance overview', 'id' => 'overview']); ?>
  <div class="ui-stack">
<?php
ui_feature_metric([
    'label' => 'Weekly attendance rate',
    'value' => bs2_percent($rate),
    'detail' => number_format($totals['attended']) . ' of ' . number_format($totals['recorded']) . ' recorded marks',
]);
ui_meter([
    'label' => 'Recording coverage',
    'value' => number_format($totals['recorded']) . ' / ' . number_format($totals['expected']),
    'ratio' => $totals['coverage'],
    'notes' => [
        number_format($totals['recorded']) . ' of ' . number_format($totals['expected']) . ' expected marks recorded.',
        'Missing marks are excluded from the rate.',
    ],
]);
?>
  </div>
<?php ui_card_end(); ?>
  <div class="ui-stack">
<?php
ui_metric(['label' => 'Absent marks', 'value' => bs2_count($totals['absent']), 'icon' => 'minus-circle', 'tone' => 'neutral',
    'detail' => 'Of ' . number_format($totals['recorded']) . ' recorded marks']);
ui_metric(['label' => 'Missing marks', 'value' => bs2_count($totals['missing']), 'icon' => 'note', 'tone' => 'warning',
    'detail' => 'Of ' . number_format($totals['expected']) . ' expected marks']);
?>
  </div>
<?php
ui_card_start([
    'title' => 'Daily attendance',
    'sub' => 'Present or late as a share of recorded marks',
    'id' => 'daily-chart',
    'aside' => $lowest !== null ? static fn() => ui_status(['kind' => 'warning', 'label' => 'Lowest day']) : null,
]);
$bars = [];
foreach ($days as $day => $figures) {
    $bars[] = ['label' => (new DateTimeImmutable($day))->format('D'), 'name' => principal_day_label($day),
        'ratio' => $figures['rate'], 'highlight' => $day === $lowest];
}
ui_column_chart(['caption' => 'Daily attendance, ' . principal_range_label($period['start_day'], $period['end_day']), 'bars' => $bars]);
ui_card_end();
?>
</div>

<div class="ui-grid ui-grid--dashboard-bottom">
<?php ui_card_start(['title' => 'Daily records', 'id' => 'daily-records',
    'aside' => static fn() => print('<span class="ui-text-muted">' . count($days) . ' school ' . (count($days) === 1 ? 'day' : 'days') . '</span>')]); ?>
  <div class="ui-table-wrap">
    <table class="ui-table">
      <caption class="bs2-visually-hidden">Attendance by school day</caption>
      <thead><tr><th scope="col">School day</th><th scope="col" class="ui-num ui-wide-cell">Present or late</th><th scope="col" class="ui-num ui-wide-cell">Recorded marks</th><th scope="col" class="ui-num ui-narrow-only">Present / recorded</th><th scope="col" class="ui-num">Rate</th></tr></thead>
      <tbody>
<?php foreach ($days as $day => $figures): ?>
        <tr<?= $day === $lowest ? ' class="ui-row--exception"' : '' ?>>
          <th scope="row"><span class="ui-wide-cell"><?= bs2_e(principal_day_label($day)) ?></span><span class="ui-narrow-only"><?= bs2_e((new DateTimeImmutable($day))->format('D · j M')) ?></span><?= $day === $lowest ? '<span class="bs2-visually-hidden"> (lowest)</span>' : '' ?></th>
          <td class="ui-num ui-wide-cell" data-label="Present or late"><?= bs2_e(number_format($figures['attended'])) ?></td>
          <td class="ui-num ui-wide-cell" data-label="Recorded marks"><?= bs2_e(number_format($figures['recorded'])) ?></td>
          <td class="ui-num ui-narrow-only"><?= bs2_e(number_format($figures['attended']) . ' / ' . number_format($figures['recorded'])) ?></td>
          <td class="ui-num ui-text-strong" data-label="Rate"><?= bs2_e(bs2_percent($figures['rate'])) ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php ui_card_end(); ?>
<?php ui_card_start(['title' => 'Week in review', 'id' => 'week-review']); ?>
  <div class="ui-stack">
<?php if ($lowest !== null): ?>
    <div class="ui-insight">
      <p class="ui-insight__label"><?= bs2_icon_svg('clock', null, 16) ?>Lowest recorded day</p>
      <p class="ui-insight__value"><?= bs2_e(bs2_percent($days[$lowest]['rate'])) ?></p>
      <p class="ui-text-strong"><?= bs2_e(principal_day_label($lowest, 'long')) ?></p>
      <p class="ui-text-muted"><?= bs2_e(number_format($days[$lowest]['attended'])) ?> present or late out of <?= bs2_e(number_format($days[$lowest]['recorded'])) ?> recorded marks.</p>
    </div>
<?php else: ?>
    <div class="ui-insight ui-insight--neutral">
      <p class="ui-insight__label">Daily rates</p>
      <p><?= count($days) === 1 ? 'One school day is in this period.' : 'Every school day has the same rate.' ?></p>
    </div>
<?php endif; ?>
    <p class="ui-text-strong"><?= $totals['missing'] === 0 ? 'Every expected mark is recorded.'
        : bs2_e(ucfirst(principal_number_words($totals['missing'])) . ' expected ' . ($totals['missing'] === 1 ? 'mark is' : 'marks are') . ' missing.') ?></p>
    <p class="ui-text-muted">Review attendance for the selected reporting period.</p>
    <a class="ui-btn ui-btn--primary ui-btn--block" href="<?= bs2_e(principal_url('attendance', ['period' => $period['period_id']])) ?>"><span class="ui-btn__label">View attendance</span><?= bs2_icon_svg('arrow-right') ?></a>
  </div>
<?php ui_card_end(); ?>
</div>
<?php
principal_page_end();
