<?php
declare(strict_types=1);

/*
 * T-09 Reports (frames 159:45311 at 1440, 159:45760 at 390; V2-14, portal/lib/academic_reports.php).
 *   Academic reports  the part of each class and subject this teacher teaches now, for the newest term that
 *                     has begun (?term= for an earlier one), with Not sent / Sent / Returned. Each row opens
 *                     Prepare reports (report.php).
 *   Make a report     Attendance of my lessons (own reviewed lessons that have ended; only final marks count)
 *                     or Grades by assignment (own open work). The form keeps its values; Show report builds
 *                     the table on the same page and moves focus to its title. Print uses the plain print layout.
 * Left out on purpose: PDF and Excel buttons (not built), behaviour reports (no records) and "Replies from
 * families" (messages arrive with V2-15). Nothing here is invented: a figure without records is "Not available".
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/academic_reports.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$self = teacher_url('reports');
$kinds = ['attendance' => 'Attendance of my lessons', 'grades' => 'Grades by assignment'];
$kind = is_string($_GET['report'] ?? null) && isset($kinds[$_GET['report']]) ? $_GET['report'] : 'attendance';
$show = isset($_GET['show']);
$today = $context['today'];
$us = static fn(string $d): string => (new DateTimeImmutable($d))->format('m/d/Y');
$fromRaw = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : $us((new DateTimeImmutable($today))->modify('-6 days')->format('Y-m-d'));
$toRaw = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : $us($today);
$classFilter = auth_positive_id($_GET['class'] ?? null);

try {
    $terms = report_terms($db, (int) $context['school']);
    $term = report_pick_term($terms, $_GET['term'] ?? null);
    $parts = $term !== null ? report_teacher_parts($db, $context, $term) : [];
    $pairs = grade_teacher_classes($db, (int) $context['viewer']['userID'], (int) $context['school']);
} catch (Throwable $e) {
    error_log('[teacher] Reports unavailable (' . get_class($e) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Reports', 'reports');
    shell_state(['kind' => 'error', 'title' => 'Report not available', 'text' => 'Your choices are still here. Try again in a few minutes.',
        'action' => ['href' => $self, 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
$classes = [];
foreach ($pairs as $p) {
    $classes[(int) $p['class_id']] = 'Class ' . $p['class_name'];
}
$subjects = array_values(array_unique(array_column($pairs, 'subject_name')));
if ($classFilter !== null && !isset($classes[$classFilter])) {
    $classFilter = null;
}

// The report asked for.
$result = null;
$errors = [];
if ($show) {
    try {
        if ($kind === 'attendance') {
            [$from, $to] = report_range($fromRaw, $toRaw);
            $result = report_teacher_attendance($db, $context, $from, $to, $classFilter !== null ? 'academic-class:' . $classFilter : null);
            $result['from'] = $from;
            $result['to'] = $to;
        } else {
            $result = ['works' => report_teacher_grades($db, $context, $classFilter)];
        }
    } catch (ReportInputInvalid $e) {
        http_response_code(422);
        $errors[$e->field] = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[teacher] Report not made (' . get_class($e) . ').');
        http_response_code(503);
        $errors['report'] = 'We could not make the report. Your choices are still here. Try again.';
    }
}

$range = static function (string $from, string $to): string {
    $a = new DateTimeImmutable($from);
    $b = new DateTimeImmutable($to);
    return $a->format('Y') !== $b->format('Y') ? $a->format('j F Y') . ' – ' . $b->format('j F Y')
        : ($a->format('F') === $b->format('F') ? $a->format('j') . '–' . $b->format('j F Y') : $a->format('j F') . ' – ' . $b->format('j F Y'));
};

teacher_page_start($context, 'Reports', 'reports', [
    'description' => 'Your classes' . ($subjects !== [] ? ', ' . implode(', ', $subjects) : ''),
    'alerts' => array_values(array_filter([teacher_flash()])),
]);
echo '<div class="ui-grid ui-grid--main-aside-wide">';
echo '<div class="ui-stack">';

// Academic reports.
ui_card_start(['title' => 'Academic reports', 'id' => 'academic', 'sub' => $term !== null ? 'Prepare the part of your subject · ' . report_title($term) : 'Prepare the part of your subject']);
if ($term === null) {
    ui_state(['kind' => 'empty', 'title' => 'No report to prepare', 'text' => 'Reports appear here when the term is set up.']);
} elseif ($parts === []) {
    ui_state(['kind' => 'empty', 'title' => 'No report to prepare', 'text' => 'Reports start when the principal assigns you a subject in a class.']);
} else {
    echo '<ul class="ui-list">';
    foreach ($parts as $p) {
        $detail = $p['state'] === 'sent'
            ? $term['term_name'] . ' report · sent ' . (new DateTimeImmutable((string) $p['sent_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F')
            : ($p['state'] === 'returned' ? $term['term_name'] . ' report · returned, change and send again'
                : $term['term_name'] . ' report · ' . $p['ready'] . ' of ' . $p['students'] . ' ready');
        ui_list_row(['title' => 'Class ' . $p['class_name'] . ' · ' . $p['subject_name'], 'detail' => $detail, 'status' => report_part_status($p),
            'href' => teacher_url('report', ['term' => $term['term_id'], 'class' => $p['class_id'], 'subject' => $p['subject_id']])]);
    }
    echo '</ul>';
}
if (count($terms) > 1) {
    echo '<form method="get" action="' . bs2_e($self) . '" class="ui-inline-form ui-report-term" data-bs2-autosubmit>';
    $termOptions = [];
    foreach ($terms as $t) {
        $termOptions[(int) $t['term_id']] = report_title($t);
    }
    ui_select(['id' => 'term', 'label' => 'Term', 'options' => $termOptions, 'selected' => $term['term_id'] ?? null]);
    ui_button(['label' => 'Show', 'variant' => 'secondary']);
    echo '</form>';
}
ui_card_end();

// Make a report.
ui_card_start(['title' => 'Make a report', 'id' => 'make', 'class' => 'ui-report-form']);
?>
<form method="get" action="<?= bs2_e($self) ?>#report-result" class="ui-stack" novalidate>
  <input type="hidden" name="show" value="1">
<?php if ($term !== null && count($terms) > 1): ?>
  <input type="hidden" name="term" value="<?= (int) $term['term_id'] ?>">
<?php endif; ?>
  <div class="ui-form-pair">
<?php
ui_select(['id' => 'report', 'label' => 'Report', 'options' => $kinds, 'selected' => $kind]);
if ($classes !== []) {
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All my classes', 'options' => $classes, 'selected' => $classFilter]);
} else {
    echo '<div></div>';
}
ui_field(['id' => 'from', 'name' => 'from', 'label' => 'From', 'value' => $fromRaw, 'placeholder' => 'MM/DD/YYYY', 'error' => $errors['from'] ?? null,
    'hint' => $kind === 'grades' ? 'Grades by assignment shows all open work.' : null]);
ui_field(['id' => 'to', 'name' => 'to', 'label' => 'To', 'value' => $toRaw, 'placeholder' => 'MM/DD/YYYY', 'error' => $errors['to'] ?? null]);
?>
  </div>
  <div><?php ui_button(['label' => 'Show report']); ?></div>
</form>
<?php
ui_card_end();

// The report.
if ($show && isset($errors['report'])) {
    ui_alert(['kind' => 'error', 'title' => 'Report not available', 'text' => $errors['report']]);
} elseif ($show && $result !== null && $kind === 'attendance') {
    $sub = $range($result['from'], $result['to']) . ' · ' . $result['lessons'] . ($result['lessons'] === 1 ? ' lesson' : ' lessons');
    echo '<section class="ui-card ui-report" id="report-result" aria-labelledby="report-title">';
    echo '<div class="ui-card__head"><div><h2 class="ui-card__title" id="report-title" tabindex="-1" data-report-focus>Attendance of my lessons</h2><p class="ui-card__sub">' . bs2_e($sub) . '</p></div></div>';
    if ($result['classes'] === []) {
        ui_state(['kind' => 'no_results', 'title' => 'Nothing in this period', 'text' => 'Choose other dates or another class.',
            'action' => ['href' => $self . '?show=1&report=attendance', 'label' => 'Clear filters']]);
    } else {
        ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden"><?= bs2_e('Attendance of my lessons, ' . $range($result['from'], $result['to'])) ?></caption>
    <thead><tr><th scope="col">Class</th><th scope="col" class="ui-num">Recorded marks</th><th scope="col" class="ui-num">Present or late</th><th scope="col" class="ui-num">Rate</th></tr></thead>
    <tbody>
<?php foreach ($result['classes'] as $c): ?>
      <tr><th scope="row"><?= bs2_e($c['class']) ?></th><td class="ui-num" data-label="Recorded marks"><?= (int) $c['recorded'] ?></td>
        <td class="ui-num" data-label="Present or late"><?= (int) $c['attended'] ?></td><td class="ui-num" data-label="Rate"><strong><?= bs2_e(report_rate_label($c['rate']) ?? BS2_NOT_AVAILABLE) ?></strong></td></tr>
<?php endforeach; ?>
      <tr class="ui-table__total"><th scope="row"><?= $classFilter !== null ? bs2_e($classes[$classFilter]) : 'All my classes' ?></th><td class="ui-num" data-label="Recorded marks"><?= (int) $result['totals']['recorded'] ?></td>
        <td class="ui-num" data-label="Present or late"><?= (int) $result['totals']['attended'] ?></td><td class="ui-num" data-label="Rate"><strong><?= bs2_e(report_rate_label($result['totals']['rate']) ?? BS2_NOT_AVAILABLE) ?></strong></td></tr>
    </tbody>
  </table>
</div>
<?php
        $left = $result['totals']['expected'] - $result['totals']['recorded'];
        echo '<p class="ui-card__foot">' . bs2_e($left === 0 ? 'Every expected mark was recorded.'
            : $left . ' of ' . $result['totals']['expected'] . ' expected marks were not recorded and are left out.') . '</p>';
    }
    echo '</section>';
} elseif ($show && $result !== null) {
    echo '<section class="ui-card ui-report" id="report-result" aria-labelledby="report-title">';
    echo '<div class="ui-card__head"><div><h2 class="ui-card__title" id="report-title" tabindex="-1" data-report-focus>Grades by assignment</h2><p class="ui-card__sub">'
        . bs2_e(($classFilter !== null ? $classes[$classFilter] : 'All my classes') . ' · open work of this school year') . '</p></div></div>';
    if ($result['works'] === []) {
        ui_state(['kind' => 'no_results', 'title' => 'Nothing in this period', 'text' => 'Choose another class, or add work on Assignments.',
            'action' => ['href' => $self . '?show=1&report=grades', 'label' => 'Clear filters']]);
    } else {
        ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Grades by assignment</caption>
    <thead><tr><th scope="col">Assignment</th><th scope="col">Class</th><th scope="col" class="ui-num">Average</th><th scope="col" class="ui-num">Not graded yet</th><th scope="col">Status</th></tr></thead>
    <tbody>
<?php foreach ($result['works'] as $w): ?>
      <tr><th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($w['title']) ?></strong><small><?= bs2_e($w['subject_name'] . ' · due ' . (new DateTimeImmutable($w['due_day']))->format('j F')) ?></small></span></th>
        <td data-label="Class"><?= bs2_e('Class ' . $w['class_name']) ?></td>
        <td class="ui-num" data-label="Average"><?= $w['average'] !== null ? '<strong>' . bs2_e(grade_percent_label((float) $w['average'])) . '</strong>'
            : '<span class="ui-text-muted">' . ($w['small'] ? 'Hidden, fewer than ' . REPORT_MIN_GROUP . ' scores' : 'No scores yet') . '</span>' ?></td>
        <td class="ui-num" data-label="Not graded yet"><?= (int) $w['missing'] ?></td>
        <td data-label="Status"><?php ui_status($w['status']); ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="ui-card__foot">Averages of fewer than <?= REPORT_MIN_GROUP ?> scores are hidden, so nobody can be recognised.</p>
<?php
    }
    echo '</section>';
}
echo '</div>';

// Aside.
echo '<div class="ui-stack">';
ui_card_start(['title' => 'Reports you can make', 'id' => 'kinds']);
echo '<ul class="ui-list">';
ui_list_row(['title' => 'Attendance of my lessons', 'detail' => 'Rates and marks for each class', 'href' => $self . '?show=1&report=attendance']);
ui_list_row(['title' => 'Grades by assignment', 'detail' => 'Averages and work not graded yet', 'href' => $self . '?show=1&report=grades']);
echo '</ul>';
ui_card_end();
ui_card_start(['title' => 'Print or save', 'id' => 'print']);
echo '<p class="ui-card__foot">Use Print in your browser to save the report as a PDF. Excel files are not available yet.</p>';
ui_card_end();
echo '</div>';
echo '</div>';
teacher_page_end(['bs2-reports.js']);
