<?php
declare(strict_types=1);

/*
 * T-06 Roster (frame 122:10676 at 1440, 122:11773 at 390; notes 122:12864). IB-22: the class list
 * outside a lesson. The students of this teacher's classes (roster of the newest reviewed lesson of
 * each class, still placed at the school), with this week's attendance in the teacher's own lessons.
 * Deviations, recorded in the handoff: the average shows Not available (no verified grades yet);
 * the family contact shows only whether a verified family phone exists, never a name or number
 * (roadmap V2-04: the sign, without the number); the printed student number has no verified source.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$search = principal_search_term($_GET['q'] ?? null);
$class = is_string($_GET['class'] ?? null) && $_GET['class'] !== '' ? mb_substr($_GET['class'], 0, 96, 'UTF-8') : null;
$sort = ($_GET['sort'] ?? '') === 'class' ? 'class' : 'name';
$page = auth_positive_id($_GET['page'] ?? null) ?? 1;
[$monday, $friday] = teacher_week($context['today']);

try {
    $list = teacher_students($context['db'], $context, $class, $search, $sort, $page, $monday, $friday);
} catch (Throwable $error) {
    error_log('[teacher] Roster unavailable (' . get_class($error) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Roster', 'students');
    shell_state(['kind' => 'error', 'title' => 'Roster not available', 'text' => 'Try again in a few minutes.',
        'action' => ['href' => teacher_url('students'), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
$class = $list['class'];
$query = static fn(int $p): string => teacher_url('students', ['q' => $search, 'class' => $class, 'sort' => $sort === 'class' ? 'class' : null, 'page' => $p > 1 ? $p : null]);
$first = $list['total'] === 0 ? 0 : ($list['page'] - 1) * TEACHER_LIST_PAGE + 1;
$last = min($list['total'], $list['page'] * TEACHER_LIST_PAGE);
$classCount = count($list['classes']);

teacher_page_start($context, 'Roster', 'students', [
    'description' => $class === null && $search === ''
        ? $list['total'] . ($list['total'] === 1 ? ' student' : ' students') . ' in ' . $classCount . ($classCount === 1 ? ' class' : ' classes')
        : 'Your classes at ' . $context['school_name'],
]);
?>
<form class="ui-filters" data-bs2-autosubmit method="get" action="<?= bs2_e(teacher_url('students')) ?>" role="search">
<?php
echo '<div class="ui-filters__search">';
ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search students', 'placeholder' => 'Name', 'value' => $search, 'maxlength' => 80]);
echo '</div>';
if ($list['classes'] !== []) {
    echo '<div class="ui-filters__select">';
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All classes', 'selected' => $class,
        'options' => array_combine(array_keys($list['classes']), array_map(static fn($c): string => 'Class ' . $c, array_keys($list['classes'])))]);
    echo '</div><div class="ui-filters__select">';
    ui_select(['id' => 'sort', 'label' => 'Sort by', 'selected' => $sort, 'options' => ['name' => 'Name', 'class' => 'Class']]);
    echo '</div>';
}
ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']);
?>
</form>
<p class="ui-filters__count" role="status"><?= $list['total'] === 0 ? 'No students found'
    : bs2_e('Showing ' . $first . '–' . $last . ' of ' . $list['total'] . ' ' . ($list['total'] === 1 ? 'student' : 'students') . ($class !== null ? ' in Class ' . $class : '')) ?></p>
<?php if ($list['total'] === 0): ?>
<?php ui_state($search !== '' || $class !== null
    ? ['kind' => 'no_results', 'title' => 'No student matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => teacher_url('students'), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'title' => 'No students in your classes', 'text' => 'Ask the school office to add students.']); ?>
<?php else: ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Students in your classes, with attendance in your lessons this week</caption>
    <thead><tr><th scope="col">Student</th><th scope="col">Class</th><th scope="col">Average</th><th scope="col">Attendance this week</th><th scope="col">Family contact</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($list['rows'] as $s):
    $name = principal_person_name($s['first_name'], $s['last_name']);
    $w = $s['week'];
    $week = $w['lessons'] === 0 ? 'No lessons yet' : $w['lessons'] . ($w['lessons'] === 1 ? ' lesson' : ' lessons')
        . ($w['absent'] > 0 ? ' · ' . $w['absent'] . ' absent' : '') . ($w['late'] > 0 ? ' · ' . $w['late'] . ' late' : '');
?>
      <tr>
        <th scope="row"><?php ui_identity(['name' => $name, 'href' => teacher_url('student', ['id' => $s['student_id']])]); ?></th>
        <td data-label="Class"><?= bs2_e(implode(', ', $s['classes'])) ?></td>
        <td data-label="Average"><span class="ui-text-muted"><?= BS2_NOT_AVAILABLE ?></span></td>
        <td data-label="Attendance this week"><?= bs2_e($week) ?></td>
        <td data-label="Family contact"><?= $s['no_sms'] ? '<span class="ui-text-strong">No phone number</span>' : 'Phone on file' ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(teacher_url('student', ['id' => $s['student_id']])) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($name) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_pager(['page' => $list['page'], 'pages' => $list['pages'], 'prev' => $query($list['page'] - 1), 'next' => $query($list['page'] + 1)]); ?>
<?php endif; ?>
<?php
teacher_page_end();
