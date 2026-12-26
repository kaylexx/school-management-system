<?php
declare(strict_types=1);

/*
 * P-06 Reports (frames 159:48013 at 1440, 159:48458 at 390; V2-14, portal/lib/academic_reports.php).
 *   Academic reports  the newest term that has begun: how many classes are ready, published or still missing
 *                     a subject. Review and publish opens academic.php.
 *   Make a report     Attendance by class, Students absent often and Lessons without attendance read the
 *                     reviewed attendance periods through the P-03 service (principal_period_view), so the
 *                     figures are the same as on Attendance. Grades by subject reads approved V2-13 work.
 *                     Show report builds the table on the same page and moves focus to its title.
 * Deviation, recorded in the V2-14 handoff: the frame's From and To dates are a "Reporting period" select of
 * reviewed periods, because only a reviewed, closed period has verified attendance figures (as on P-03).
 * Downloads (Excel, CSV) and weekly emails stay hidden; Print uses the plain print layout.
 * Layout (2026-12-24): the page opens with the report shown, and uses the T-09 report layout (ui-t09: 752/392
 * columns, 78 px list rows, 42 px table rows, plain total, the compact phone table of 159:48458).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/academic_reports.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$self = principal_url('reports');
$kinds = ['attendance' => 'Attendance by class', 'absent' => 'Students absent often', 'missing' => 'Lessons without attendance', 'grades' => 'Grades by subject'];
$kind = is_string($_GET['report'] ?? null) && isset($kinds[$_GET['report']]) ? $_GET['report'] : 'attendance';
$show = true; // frame 159:48013: the page opens with the report of the newest reviewed period shown

try {
    $terms = report_terms($db, (int) $context['school']);
    $term = report_pick_term($terms, null);
    $classes = $term !== null ? report_school_classes($db, $context, $term) : [];
    $periods = principal_periods($db, (int) $context['school']);
    $period = principal_pick_period($periods, $_GET['period'] ?? null);
    $schoolClasses = $term !== null ? report_school_class_names($db, (int) $context['school'], $term) : [];
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Reports', 'reports');
    shell_state(['kind' => 'denied', 'title' => 'You cannot open these reports', 'text' => 'You can only see the schools you are responsible for.',
        'action' => ['href' => principal_url('dashboard'), 'label' => 'Go to dashboard']]);
    principal_page_end();
    exit;
} catch (Throwable $e) {
    error_log('[principal] Reports unavailable (' . get_class($e) . ').');
    http_response_code(503);
    principal_page_start($context, 'Reports', 'reports');
    shell_state(['kind' => 'error', 'title' => 'Report not available', 'text' => 'We could not make the report. Try again in a few minutes.', 'action' => ['href' => $self, 'label' => 'Try again']]);
    principal_page_end();
    exit;
}

// The report asked for.
$result = null;
$failed = false;
$classRef = is_string($_GET['class'] ?? null) && $_GET['class'] !== '' ? $_GET['class'] : null;
$classId = auth_positive_id($_GET['grade_class'] ?? null);
$view = null;
$refs = [];
try {
    if (in_array($kind, ['attendance', 'absent', 'missing'], true)) {
        $view = principal_period_view($db, $context, $period);
        $refs = array_values(array_unique(array_map(static fn(array $l): string => (string) $l['class_ref'], $view['lessons'])));
        natsort($refs);
        if ($classRef !== null && !in_array($classRef, $refs, true)) {
            $classRef = null;
        }
        if ($show) {
            $result = principal_period_breakdown($view, $classRef) + ['state' => $view['state']];
        }
    } elseif ($show) {
        $classId = $classId !== null && isset($schoolClasses[$classId]) ? $classId : null;
        $result = ['subjects' => report_school_grades($db, $context, $classId)];
    }
} catch (Throwable $e) {
    error_log('[principal] Report not made (' . get_class($e) . ').');
    http_response_code(503);
    $failed = true;
}
$made = (new DateTimeImmutable('now', timetable_zone()))->format('j F, g:i A');
$periodLabel = $period !== null ? principal_range_label($period['start_day'], $period['end_day']) : null;
$notice = principal_flash();

principal_page_start($context, 'Reports', 'reports', [
    'description' => 'Ready-made answers for ' . $context['school_name'], 'css' => ['css/bs2-principal-reports.css'],
    'alerts' => array_values(array_filter([$notice !== null ? ['kind' => 'success', 'title' => $notice] : null])),
]);
echo '<div class="ui-grid ui-grid--main-aside-wide ui-t09"><div class="ui-stack">';

// Academic reports.
ui_card_start(['title' => 'Academic reports', 'id' => 'academic', 'sub' => 'Teachers send their parts. You publish', 'class' => 'ui-report-list']);
if ($term === null) {
    ui_state(['kind' => 'empty', 'title' => 'No report in progress', 'text' => 'Reports appear here when the term is set up.']);
} else {
    $sum = report_term_summary($classes);
    $status = $sum['classes'] === 0 ? ['kind' => 'neutral', 'label' => 'No classes']
        : ($sum['published'] === $sum['classes'] ? ['kind' => 'success', 'label' => 'Published']
        : ($sum['ready'] + $sum['missing'] + $sum['published'] + $sum['changed'] > 0 ? ['kind' => 'info', 'label' => 'In progress'] : ['kind' => 'neutral', 'label' => 'Not started']));
    $detail = $sum['classes'] === 0 ? 'No class has students yet'
        : $sum['ready'] . ' of ' . $sum['classes'] . ($sum['classes'] === 1 ? ' class is' : ' classes are') . ' ready to publish'
            . ($sum['published'] > 0 ? ' · ' . $sum['published'] . ' published' : '') . ($sum['changed'] > 0 ? ' · ' . $sum['changed'] . ' with changed grades' : '');
    echo '<ul class="ui-list">';
    ui_list_row(['title' => report_title($term), 'detail' => $detail, 'status' => $status, 'href' => principal_url('academic', ['term' => $term['term_id']])]);
    echo '</ul><div class="ui-card__foot">';
    ui_link_button(['href' => principal_url('academic', ['term' => $term['term_id']]), 'label' => 'Review and publish', 'variant' => 'secondary']);
    echo '</div>';
}
ui_card_end();

// Make a report.
ui_card_start(['title' => 'Make a report', 'id' => 'make', 'class' => 'ui-report-form']);
?>
<form method="get" action="<?= bs2_e($self) ?>" class="ui-stack" novalidate>
  <input type="hidden" name="show" value="1">
<?php
ui_select(['id' => 'report', 'label' => 'Report', 'options' => $kinds, 'selected' => $kind]);
if ($periods !== []) {
    $options = [];
    foreach ($periods as $p) {
        $options[(string) $p['period_id']] = principal_range_label($p['start_day'], $p['end_day']);
    }
    ui_select(['id' => 'period', 'label' => 'Reporting period', 'options' => $options, 'selected' => (string) $period['period_id'],
        'hint' => $kind === 'grades' ? 'Grades by subject covers the whole school year.' : 'Only reviewed periods have attendance figures.']);
} else {
    echo '<p class="ui-card__foot">No reviewed attendance period yet. Attendance reports start when the first period is reviewed.</p>';
}
if ($kind === 'grades' && $schoolClasses !== []) {
    ui_select(['id' => 'grade_class', 'label' => 'Only for (optional)', 'placeholder' => 'All classes', 'options' => array_map(static fn(string $n): string => 'Class ' . $n, $schoolClasses), 'selected' => $classId]);
} elseif ($kind !== 'grades' && $refs !== []) {
    ui_select(['id' => 'class', 'label' => 'Only for (optional)', 'placeholder' => 'All classes',
        'options' => array_combine($refs, array_map(static fn(string $c): string => bs2_class_label($c), $refs)), 'selected' => $classRef]);
}
?>
  <div><?php ui_button(['label' => 'Show report']); ?></div>
</form>
<?php
ui_card_end();

// The report.
$head = static function (string $title, string $sub): void {
    echo '<section class="ui-card ui-report" id="report-result" aria-labelledby="report-title">';
    echo '<div class="ui-card__head"><div><h2 class="ui-card__title" id="report-title" tabindex="-1" data-report-focus>' . bs2_e($title) . '</h2><p class="ui-card__sub">' . bs2_e($sub) . '</p></div></div>';
};
if ($show && $failed) {
    ui_alert(['kind' => 'error', 'title' => 'Report not available', 'text' => 'We could not make the report. Your choices are still here. Try again.']);
} elseif ($show && $result !== null && $kind !== 'grades') {
    $head($kinds[$kind], ($periodLabel ?? 'No reviewed period') . ' · made ' . $made);
    $only = $classRef !== null ? bs2_class_label($classRef) : 'All classes';
    if ($period === null || $result['state'] === 'none') {
        ui_state(['kind' => 'empty', 'title' => 'Nothing in this period', 'text' => 'No reviewed attendance period exists yet.']);
    } elseif ($result['state'] === 'unavailable') {
        ui_state(['kind' => 'error', 'title' => 'Report not available', 'text' => 'The reviewed figures of this period cannot be confirmed. Your choices are still here.',
            'action' => ['href' => $self . '?show=1&report=' . $kind, 'label' => 'Try again']]);
    } elseif ($kind === 'attendance') {
        if ($result['classes'] === []) {
            ui_state(['kind' => 'no_results', 'title' => 'Nothing in this period', 'text' => 'Choose another period or class.', 'action' => ['href' => $self . '?show=1&report=attendance', 'label' => 'Clear filters']]);
        } else {
            ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-t09-att p06-att">
    <caption class="bs2-visually-hidden"><?= bs2_e('Attendance by class, ' . $periodLabel) ?></caption>
    <thead><tr><th scope="col">Class</th><th scope="col" class="ui-num ui-t09-desk">Recorded marks</th><th scope="col" class="ui-num ui-t09-desk">Present or late</th><th scope="col" class="ui-num ui-t09-phone">Present / recorded</th><th scope="col" class="ui-num">Rate</th></tr></thead>
    <tbody>
<?php foreach ($result['classes'] as $ref => $c): ?>
      <tr><th scope="row"><?= bs2_e(bs2_class_label((string) $ref)) ?></th><td class="ui-num ui-t09-desk"><?= (int) $c['recorded'] ?></td>
        <td class="ui-num ui-t09-desk"><?= (int) $c['attended'] ?></td><td class="ui-num ui-t09-phone"><?= (int) $c['attended'] . ' / ' . (int) $c['recorded'] ?></td><td class="ui-num"><strong><?= bs2_e(report_rate_label($c['rate']) ?? BS2_NOT_AVAILABLE) ?></strong></td></tr>
<?php endforeach; ?>
      <tr class="ui-table__total"><th scope="row"><?= bs2_e($only) ?></th><td class="ui-num ui-t09-desk"><?= (int) $result['recorded'] ?></td>
        <td class="ui-num ui-t09-desk"><?= (int) $result['attended'] ?></td><td class="ui-num ui-t09-phone"><?= (int) $result['attended'] . ' / ' . (int) $result['recorded'] ?></td><td class="ui-num"><strong><?= bs2_e(report_rate_label($result['recorded'] > 0 ? $result['attended'] / $result['recorded'] : null) ?? BS2_NOT_AVAILABLE) ?></strong></td></tr>
    </tbody>
  </table>
</div>
<?php
            $left = (int) $result['expected'] - (int) $result['recorded'];
            echo '<p class="ui-card__foot">' . bs2_e($left === 0 ? 'Every expected mark was recorded.' : $left . ' of ' . $result['expected'] . ' expected marks were not recorded and are left out.') . '</p>';
        }
    } elseif ($kind === 'absent') {
        if ($result['absences'] === []) {
            ui_state(['kind' => 'no_results', 'title' => 'Nobody was absent three or more times', 'text' => 'In this period no student has three or more absent marks.']);
        } else {
            ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden"><?= bs2_e('Students absent three or more times, ' . $periodLabel) ?></caption>
    <thead><tr><th scope="col">Student</th><th scope="col">Class</th><th scope="col" class="ui-num">Absent marks</th></tr></thead>
    <tbody>
<?php foreach ($result['absences'] as $a): ?>
      <tr><th scope="row"><?php ui_identity(['name' => $a['name'], 'href' => principal_url('student', ['id' => $a['student_id']])]); ?></th>
        <td data-label="Class"><?= bs2_e(bs2_class_label((string) $a['class'])) ?></td><td class="ui-num" data-label="Absent marks"><strong><?= (int) $a['count'] ?></strong></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="ui-card__foot">Three or more absent marks in the period. Late counts as attending.</p>
<?php
        }
    } else {
        if ($result['missing'] === []) {
            ui_state(['kind' => 'no_results', 'title' => 'Every lesson has attendance', 'text' => 'Teachers recorded attendance for every lesson of this period.']);
        } else {
            ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden"><?= bs2_e('Lessons without attendance, ' . $periodLabel) ?></caption>
    <thead><tr><th scope="col">Lesson</th><th scope="col">Teacher</th><th scope="col" class="ui-num">Marks not recorded</th></tr></thead>
    <tbody>
<?php foreach ($result['missing'] as $m): $l = $m['lesson']; ?>
      <tr><th scope="row"><span class="ui-identity__text"><strong><a href="<?= bs2_e(principal_url('lesson', ['session' => $l['session_id']])) ?>"><?= bs2_e(bs2_class_label((string) $l['class_ref']) . ' · ' . bs2_subject_label((string) $l['subject_ref'])) ?></a></strong>
        <small><?= bs2_e(principal_day_label((string) $l['school_day']) . ' · ' . principal_lesson_time($l)) ?></small></span></th>
        <td data-label="Teacher"><?= bs2_e(principal_person_name($l['teacher_first'] ?? null, $l['teacher_last'] ?? null)) ?></td>
        <td class="ui-num" data-label="Marks not recorded"><strong><?= (int) $m['count'] ?></strong></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
        }
    }
    echo '</section>';
} elseif ($show && $result !== null) {
    $head('Grades by subject', ($classId !== null ? 'Class ' . $schoolClasses[$classId] : 'All classes') . ' · approved work of this school year · made ' . $made);
    if ($result['subjects'] === []) {
        ui_state(['kind' => 'no_results', 'title' => 'No grades for this choice', 'text' => 'Choose another class, or wait for approved work.', 'action' => ['href' => $self . '?show=1&report=grades', 'label' => 'Clear filters']]);
    } else {
        ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Grades by subject, approved work of this school year</caption>
    <thead><tr><th scope="col">Subject</th><th scope="col" class="ui-num">Approved work</th><th scope="col" class="ui-num">Average</th><th scope="col" class="ui-num">Not approved yet</th></tr></thead>
    <tbody>
<?php foreach ($result['subjects'] as $s): ?>
      <tr><th scope="row"><?= bs2_e($s['subject']) ?></th><td class="ui-num" data-label="Approved work"><?= (int) $s['approved'] ?></td>
        <td class="ui-num" data-label="Average"><?= $s['mean'] !== null ? '<strong>' . bs2_e(grade_percent_label((float) $s['mean'])) . '</strong>'
            : '<span class="ui-text-muted">' . ($s['small'] ? 'Hidden, fewer than ' . REPORT_MIN_GROUP . ' scores' : 'No approved scores') . '</span>' ?></td>
        <td class="ui-num" data-label="Not approved yet"><?= (int) $s['waiting'] ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="ui-card__foot">The average is the mean of all approved scores. Averages of fewer than <?= REPORT_MIN_GROUP ?> scores are hidden, so nobody can be recognised.</p>
<?php
    }
    echo '</section>';
}
echo '</div><div class="ui-stack">';
ui_card_start(['title' => 'Reports you can make', 'id' => 'kinds', 'class' => 'ui-report-list']);
echo '<ul class="ui-list">';
ui_list_row(['title' => 'Attendance by class', 'detail' => 'Rates and marks for each class', 'href' => $self . '?show=1&report=attendance']);
ui_list_row(['title' => 'Students absent often', 'detail' => 'Three or more absent marks in a period', 'href' => $self . '?show=1&report=absent']);
ui_list_row(['title' => 'Grades by subject', 'detail' => 'Averages and work not approved yet', 'href' => $self . '?show=1&report=grades']);
ui_list_row(['title' => 'Lessons without attendance', 'detail' => 'What teachers still need to record', 'href' => $self . '?show=1&report=missing']);
echo '</ul>';
ui_card_end();
ui_card_start(['title' => 'Print or save', 'id' => 'print']);
echo '<p class="ui-card__foot">Use Print in your browser to save the report as a PDF. Excel and CSV files are not available yet.</p>';
ui_card_end();
echo '</div></div>';
principal_page_end(['bs2-reports.js']);
