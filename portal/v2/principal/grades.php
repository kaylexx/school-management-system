<?php
declare(strict_types=1);

/*
 * Principal Grades: authorized design extension of V2-13 (owner decision 2026-12-18; V2-13 handoff).
 * There is no frozen frame; the page is built from the P-03/P-08 list pattern (tabs, filters, stacked
 * table, status chips) and the library's components. Teachers prepare grades; the principal reviews,
 * approves and publishes them (portal/lib/grade_work.php). Tabs: To review (sent by teachers),
 * Approved (not yet published) and Published (including withdrawn). Each row opens grade.php.
 * Drafts the teacher has not sent never appear here.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/grade_work.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$tabs = ['review' => 'To review', 'approved' => 'Approved', 'published' => 'Published'];
$show = is_string($_GET['show'] ?? null) && isset($tabs[$_GET['show']]) ? $_GET['show'] : 'review';
$search = principal_search_term($_GET['q'] ?? null);

try {
    $all = grade_review_list($context['db'], $context);
} catch (Throwable $error) {
    error_log('[principal] Grade review unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Grades', 'grades');
    shell_state(['kind' => 'error', 'title' => 'Grades not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => principal_url('grades'), 'label' => 'Try again']]);
    principal_page_end();
    exit;
}
$inTab = static fn(array $w, string $t): bool => match ($t) {
    'review' => $w['stage'] === 'submitted',
    'approved' => $w['stage'] === 'approved',
    default => in_array($w['stage'], ['published', 'withdrawn'], true),
};
$counts = array_map(static fn(string $t): int => count(array_filter($all, static fn(array $w): bool => $inTab($w, $t))), array_combine(array_keys($tabs), array_keys($tabs)));
$needle = mb_strtolower($search, 'UTF-8');
$rows = array_values(array_filter($all, static fn(array $w): bool => $inTab($w, $show)
    && ($needle === '' || str_contains(mb_strtolower($w['title'] . ' ' . $w['class_name'] . ' ' . $w['subject_name'] . ' ' . $w['teacher_first'] . ' ' . $w['teacher_last'], 'UTF-8'), $needle))));

principal_page_start($context, 'Grades', 'grades', [
    'description' => $counts['review'] === 0 ? 'Nothing waiting for review' : ($counts['review'] === 1 ? '1 assignment waits for review' : $counts['review'] . ' assignments wait for review'),
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
]);
ui_tabs(['label' => 'Grades', 'items' => array_map(static fn(string $t, string $label): array => [
    'label' => $label . ' (' . $counts[$t] . ')', 'href' => principal_url('grades', ['show' => $t]), 'current' => $t === $show,
], array_keys($tabs), $tabs)]);
?>
<form class="ui-filters" method="get" action="<?= bs2_e(principal_url('grades')) ?>" role="search">
  <input type="hidden" name="show" value="<?= bs2_e($show) ?>">
<?php
echo '<div class="ui-filters__search">';
ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search assignments', 'placeholder' => 'Title, class, subject or teacher', 'value' => $search, 'maxlength' => 80]);
echo '</div>';
ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']);
?>
</form>
<?php
if ($rows === []) {
    ui_state($search !== ''
        ? ['kind' => 'no_results', 'title' => 'No assignment matches', 'text' => 'Check the spelling or clear the search.', 'action' => ['href' => principal_url('grades', ['show' => $show]), 'label' => 'Clear search']]
        : ['kind' => 'empty'] + match ($show) {
            'review' => ['title' => 'Nothing to review', 'text' => 'Assignments appear here when a teacher sends complete scores for review.'],
            'approved' => ['title' => 'No approved grades waiting', 'text' => 'Approved assignments wait here until you publish them to families.'],
            default => ['title' => 'Nothing published yet', 'text' => 'Published grades are visible to the students and their families.'],
        });
} else {
?>
<p class="ui-filters__count" role="status"><?= bs2_e(count($rows) . (count($rows) === 1 ? ' assignment' : ' assignments')) ?></p>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden"><?= bs2_e($tabs[$show]) ?>: assignments with their class, teacher and results</caption>
    <thead><tr><th scope="col">Assignment</th><th scope="col">Teacher</th><th scope="col"><?= $show === 'review' ? 'Sent' : 'Due' ?></th><th scope="col" class="ui-num">Graded</th><th scope="col" class="ui-num">Average</th><th scope="col">Status</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($rows as $w): ?>
      <tr>
        <th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($w['title']) ?></strong><small><?= bs2_e(GRADE_WORK_TYPES[$w['work_type']] . ' · Class ' . $w['class_name'] . ' · ' . $w['subject_name']) ?></small></span></th>
        <td data-label="Teacher"><?= bs2_e($w['teacher_first'] !== null ? principal_person_name($w['teacher_first'], $w['teacher_last']) : BS2_NOT_AVAILABLE) ?></td>
        <td data-label="<?= $show === 'review' ? 'Sent' : 'Due' ?>"><?= bs2_e($show === 'review' && $w['submitted_at'] !== null
            ? (new DateTimeImmutable($w['submitted_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j M') : grade_day_label($w['due_day'])) ?></td>
        <td class="ui-num" data-label="Graded"><?= bs2_e($w['scored'] . ' of ' . $w['roster']) ?></td>
        <td class="ui-num" data-label="Average"><?= bs2_e($w['average'] !== null ? grade_percent_label($w['average']) : BS2_NOT_AVAILABLE) ?></td>
        <td data-label="Status"><?php ui_status(grade_work_status($w)); ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('grade', ['work' => $w['work_id']])) ?>"><?= $show === 'review' ? 'Review' : 'View' ?><span class="bs2-visually-hidden"> <?= bs2_e($w['title'] . ', Class ' . $w['class_name']) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
}
principal_page_end();
