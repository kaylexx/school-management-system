<?php
declare(strict_types=1);

/*
 * P-03 Attendance and Correction Requests (frames 159:42720 at 1440, 159:43279 at 390).
 * The rate counts Present and Late as attending; marks of lessons that were not saved are left out
 * and counted as not recorded. Every figure comes from reviewed lessons of the principal's school.
 * Deviation, recorded in the handoff: the Grade filter is left out because no verified grade source exists yet.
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
    $requests = principal_waiting_requests($db, $context['school']);
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Attendance', 'attendance');
    shell_state(['kind' => 'denied', 'title' => 'School records are closed', 'text' => 'Your school assignment changed. Sign in again or contact the district office.']);
    principal_page_end();
    exit;
} catch (Throwable $error) {
    error_log('[principal] Attendance unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Attendance', 'attendance');
    shell_state(['kind' => 'error', 'title' => 'Attendance is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}

$classes = array_values(array_unique(array_map(static fn(array $l): string => (string) $l['class_ref'], $view['lessons'])));
natsort($classes);
$class = is_string($_GET['class'] ?? null) && in_array($_GET['class'], $classes, true) ? $_GET['class'] : null;
$breakdown = principal_period_breakdown($view, $class);
$ready = $view['state'] === 'ready';
$byLesson = $ready && $view['lessons'] !== [];
$report = $view['report'];
$totals = $ready ? $report['totals'] : null;

// Whole-school figures come from the reviewed report; a class filter narrows them to that class's lessons.
if ($class !== null && $byLesson) {
    $figures = ['rate' => $breakdown['recorded'] > 0 ? $breakdown['attended'] / $breakdown['recorded'] : null,
        'attended' => $breakdown['attended'], 'absent' => $breakdown['absent'], 'late' => $breakdown['late'], 'missing' => $breakdown['expected'] - $breakdown['recorded'],
        'recorded' => $breakdown['recorded'], 'expected' => $breakdown['expected']];
    $dayFigures = array_map(static fn(array $d): array => $d + ['rate' => $d['recorded'] > 0 ? $d['attended'] / $d['recorded'] : null], $breakdown['days']);
} else {
    $figures = $totals === null ? null : ['rate' => $totals['rate'], 'attended' => $totals['attended'], 'absent' => $totals['absent'],
        'late' => $byLesson ? $breakdown['late'] : null, 'missing' => $totals['missing'],
        'recorded' => $totals['recorded'], 'expected' => $totals['expected']];
    $dayFigures = $ready ? $report['days'] : [];
}

$range = $period !== null ? principal_range_label($period['start_day'], $period['end_day']) : null;
principal_page_start($context, 'Attendance', 'attendance', [
    'description' => $context['school_name'] . ($range !== null ? ', ' . $range : ''),
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
]);
?>
<form class="ui-filters ui-filters--card" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('attendance')) ?>">
  <div class="ui-filters__fields">
<?php
if ($periods !== []) {
    $options = [];
    foreach ($periods as $p) {
        $options[(string) $p['period_id']] = principal_range_label($p['start_day'], $p['end_day']);
    }
    ui_select(['id' => 'period', 'name' => 'period', 'label' => 'Reporting period', 'options' => $options, 'selected' => (string) $period['period_id']]);
}
if ($classes !== []) {
    ui_select(['id' => 'class', 'name' => 'class', 'label' => 'Class', 'placeholder' => 'All classes',
        'options' => array_combine($classes, array_map(static fn(string $c): string => bs2_class_label($c), $classes)), 'selected' => $class]);
}
?>
  </div>
<?php if ($periods !== []) { ui_button(['label' => 'Show', 'variant' => 'secondary']); } ?>
  <p class="ui-filters__note"><?= bs2_icon_svg('clock', null, 16) ?>Rate counts Present and Late as attending. Lessons without marks are left out.</p>
</form>
<?php
if ($ready) {
    echo '<div class="ui-grid ui-grid--4">';
    ui_metric(['label' => 'Attendance rate', 'value' => bs2_percent($figures['rate']), 'icon' => 'calendar-check', 'tone' => 'neutral',
        'detail' => number_format($figures['attended']) . ' of ' . number_format($figures['recorded']) . ' marks']);
    ui_metric(['label' => 'Absent', 'value' => bs2_count($figures['absent']), 'icon' => 'minus-circle', 'tone' => 'neutral',
        'detail' => 'Of ' . number_format($figures['recorded']) . ' marks']);
    ui_metric(['label' => 'Late', 'value' => bs2_count($figures['late']), 'icon' => 'clock', 'tone' => 'neutral',
        'detail' => $figures['late'] === null ? 'Not counted for this period' : 'Of ' . number_format($figures['recorded']) . ' marks']);
    ui_metric(['label' => 'Not recorded', 'value' => bs2_count($figures['missing']), 'icon' => 'note', 'tone' => 'warning',
        'detail' => 'Of ' . number_format($figures['expected']) . ' expected marks']);
    echo '</div>';
}
?>
<div class="ui-grid ui-grid--main-aside">
  <div class="ui-stack">
<?php
if ($period === null) {
    ui_state(['kind' => 'empty', 'title' => 'No reviewed attendance yet',
        'text' => 'Figures appear here after the district office reviews a closed reporting period for your school.']);
} elseif (!$ready) {
    ui_state($report['state'] === 'empty'
        ? ['kind' => 'empty', 'title' => 'No attendance was expected in this period', 'text' => 'The reviewed period has no lessons with expected marks.']
        : ['kind' => 'unavailable', 'title' => 'Figures are not available for this period',
            'text' => 'The records of this period do not match their review, so no figure is shown.']);
} else {
    ui_card_start(['title' => 'Daily attendance', 'sub' => 'Present or late as a share of recorded marks', 'id' => 'daily-chart']);
    $bars = [];
    foreach ($dayFigures as $day => $d) {
        $bars[] = ['label' => (new DateTimeImmutable($day))->format('D'), 'name' => principal_day_label($day, 'long'), 'ratio' => $d['rate']];
    }
    ui_column_chart(['caption' => 'Daily attendance, ' . $range, 'bars' => $bars]);
    ui_card_end();

    ui_card_start(['title' => $class === null ? 'By class' : 'Lessons of ' . bs2_class_label($class), 'id' => 'by-class',
        'sub' => $class === null ? 'Choose a class to see its lessons and students' : 'Open a lesson to see its marks']);
    if (!$byLesson) {
        ui_state(['kind' => 'unavailable', 'heading_level' => 3, 'title' => 'Class figures are not available',
            'text' => 'This period was reviewed as daily records, without lessons, so figures by class cannot be shown.']);
    } elseif ($class === null) { ?>
    <div class="ui-table-wrap">
      <table class="ui-table ui-table--stack">
        <caption class="bs2-visually-hidden">Attendance by class</caption>
        <thead><tr><th scope="col">Class</th><th scope="col" class="ui-num">Students</th><th scope="col" class="ui-num">Recorded marks</th><th scope="col" class="ui-num">Present or late</th><th scope="col" class="ui-num">Rate</th></tr></thead>
        <tbody>
<?php foreach ($breakdown['classes'] as $c): ?>
          <tr>
            <th scope="row"><a href="<?= bs2_e(principal_url('attendance', ['period' => $period['period_id'], 'class' => $c['class']])) ?>">Class <?= bs2_e($c['class']) ?></a></th>
            <td class="ui-num" data-label="Students"><?= bs2_e(number_format($c['students'])) ?></td>
            <td class="ui-num" data-label="Recorded marks"><?= bs2_e(number_format($c['recorded'])) ?></td>
            <td class="ui-num" data-label="Present or late"><?= bs2_e(number_format($c['attended'])) ?></td>
            <td class="ui-num ui-text-strong" data-label="Rate"><?= bs2_e(bs2_percent($c['rate'])) ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php } else { ?>
    <div class="ui-table-wrap">
      <table class="ui-table ui-table--stack">
        <caption class="bs2-visually-hidden">Lessons of class <?= bs2_e($class) ?></caption>
        <thead><tr><th scope="col">Lesson</th><th scope="col">School day</th><th scope="col" class="ui-num">Students</th><th scope="col">Marks</th></tr></thead>
        <tbody>
<?php foreach ($view['lessons'] as $l): if ($l['class_ref'] !== $class) { continue; } ?>
          <tr>
            <th scope="row"><a href="<?= bs2_e(principal_url('lesson', ['session' => $l['session_id']])) ?>"><?= bs2_e($l['label'] . ' · ' . $l['period']) ?></a></th>
            <td data-label="School day"><?= bs2_e(principal_day_label($l['school_day'])) ?></td>
            <td class="ui-num" data-label="Students"><?= bs2_e(number_format(count($l['roster']))) ?></td>
            <td data-label="Marks"><?php ui_status($l['state'] === 'finalized' ? ['kind' => 'success', 'label' => 'Saved'] : ['kind' => 'warning', 'label' => 'Not recorded']); ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php }
    ui_card_end();
}
?>
  </div>
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'Correction requests', 'id' => 'requests',
    'sub' => $requests === [] ? 'No request is waiting' : count($requests) . ' ' . (count($requests) === 1 ? 'request' : 'requests') . ' from teachers']);
if ($requests === []) {
    echo '<p class="ui-text-muted">Teachers ask for a correction from a saved lesson.</p>';
} else {
    echo '<ul class="ui-list">';
    foreach ($requests as $r) {
        ui_list_row([
            'title' => principal_person_name($r['firstName'], $r['surName']),
            'detail' => principal_mark_label($r['previous_mark']) . ' to ' . principal_mark_label($r['requested_mark']) . ' · ' . bs2_class_label($r['class_ref']) . ', ' . $r['period_label'],
            'status' => ['kind' => 'warning', 'label' => 'Waiting'],
            'href' => principal_url('lesson', ['session' => $r['session_id'], 'request' => $r['correction_id']]),
        ]);
    }
    echo '</ul>';
}
ui_card_end();

if ($byLesson) {
    $missingMarks = array_sum(array_column($breakdown['missing'], 'count'));
    $lessonsMissing = count($breakdown['missing']);
    ui_card_start(['title' => 'Not recorded', 'id' => 'not-recorded',
        'sub' => $missingMarks === 0 ? 'Every lesson has saved marks'
            : $missingMarks . ' ' . ($missingMarks === 1 ? 'mark' : 'marks') . ' in ' . $lessonsMissing . ' ' . ($lessonsMissing === 1 ? 'lesson' : 'lessons')]);
    if ($breakdown['missing'] !== []) {
        echo '<ul class="ui-list">';
        foreach ($breakdown['missing'] as $m) {
            $l = $m['lesson'];
            ui_list_row(['title' => bs2_class_label($l['class_ref']) . ' · ' . $l['period'],
                'detail' => principal_day_label($l['school_day'], 'long') . ' · ' . count($l['roster']) . ' ' . (count($l['roster']) === 1 ? 'student' : 'students'),
                'status' => ['kind' => 'neutral', 'label' => $m['count'] . ' missing'], 'href' => principal_url('lesson', ['session' => $l['session_id']])]);
        }
        echo '</ul>';
    }
    ui_card_end();

    ui_card_start(['title' => 'Absent three times or more', 'id' => 'absences', 'sub' => 'Counted in lessons, not days']);
    if ($breakdown['absences'] === []) {
        echo '<p class="ui-text-muted">No student was absent three times or more in this period.</p>';
    } else {
        echo '<ul class="ui-list">';
        foreach ($breakdown['absences'] as $s) {
            ui_list_row(['title' => $s['name'], 'detail' => 'Class ' . $s['class'] . ' · ' . $s['count'] . ' absent marks in this period',
                'href' => principal_url('student', ['id' => $s['student_id']])]);
        }
        echo '</ul>';
    }
    ui_card_end();
}
?>
  </div>
</div>
<?php
principal_page_end();
