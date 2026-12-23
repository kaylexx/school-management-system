<?php
declare(strict_types=1);

/*
 * T-06 Roster (frame 122:10676 at 1440, 122:11773 at 390; notes 122:12864). IB-22: the class list
 * outside a lesson. The students of this teacher's classes (roster of the newest reviewed lesson of
 * each class, still placed at the school), with this week's attendance in the teacher's own lessons.
 * Finishing pass 2026-12-23 (notes read first): the subject average is the teacher's own scores
 * (teacher_student_scores()); a table at 1440 and linked record items on phones, Class and Sort by in
 * the T-05 side panel on phones. Deviations, recorded in PROGRESS: the family contact shows only
 * whether a verified family phone exists, never a name or number (roadmap V2-04: the sign, without the
 * number); the printed student number has no verified source, so the class stands under the name and
 * search is by name only; pages hold 20 students (the frame shows 8).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/teacher_roster.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$search = principal_search_term($_GET['q'] ?? null);
$class = is_string($_GET['class'] ?? null) && $_GET['class'] !== '' ? mb_substr($_GET['class'], 0, 96, 'UTF-8') : null;
$sort = ($_GET['sort'] ?? '') === 'class' ? 'class' : 'name';
$page = auth_positive_id($_GET['page'] ?? null) ?? 1;
[$monday, $friday] = teacher_week($context['today']);

try {
    $list = teacher_students($context['db'], $context, $class, $search, $sort, $page, $monday, $friday);
    $scores = teacher_student_scores($context['db'], $context, array_column($list['rows'], 'student_id'));
    $subjects = array_values(array_unique(array_column(grade_teacher_classes($context['db'], (int) $context['viewer']['userID'], (int) $context['school']), 'subject_name')));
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
$averageLabel = count($subjects) === 1 ? $subjects[0] . ' average' : 'Average';
$classOptions = [];
foreach (array_keys($list['classes']) as $ref) {
    $classOptions[$ref] = bs2_class_label((string) $ref);
}
$filtered = $class !== null || $sort === 'class';
$countText = $list['total'] === 0 ? 'No students found'
    : 'Showing ' . $first . '–' . $last . ' of ' . $list['total'] . ' ' . ($list['total'] === 1 ? 'student' : 'students') . ($class !== null ? ' in ' . bs2_class_label($class) : '');

teacher_page_start($context, 'Roster', 'students', [
    'description' => $class === null && $search === ''
        ? $list['total'] . ($list['total'] === 1 ? ' student' : ' students') . ' in ' . $classCount . ($classCount === 1 ? ' class' : ' classes')
        : 'Your classes at ' . $context['school_name'],
]);
?>
<form class="ui-worktools" id="work-tools" data-bs2-autosubmit method="get" action="<?= bs2_e(teacher_url('students')) ?>" role="search">
  <div class="ui-field ui-worktools__search">
    <label class="ui-field__label" for="q">Search students</label>
    <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="q" name="q" type="search" placeholder="Name" maxlength="80" autocomplete="off" value="<?= bs2_e($search) ?>"></div>
  </div>
<?php if ($classOptions !== []): ?>
  <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" data-work-filters-open data-bs2-js hidden aria-haspopup="dialog" aria-controls="work-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($filtered): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
  <dialog class="ui-worktools__filters" id="work-filters" aria-labelledby="work-filters-title">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-work-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
    <div class="ui-worktools__fields">
<?php
    echo '<div class="ui-worktools__select">';
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All classes', 'selected' => $class, 'options' => $classOptions]);
    echo '</div><div class="ui-worktools__select">';
    ui_select(['id' => 'sort', 'label' => 'Sort by', 'selected' => $sort, 'options' => ['name' => 'Name', 'class' => 'Class']]);
    echo '</div>';
?>
    </div>
    <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="<?= bs2_e(teacher_url('students', ['q' => $search])) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show students</button></div>
  </dialog>
<?php endif; ?>
  <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit"><?= bs2_icon_svg('search', null, 18) ?>Search</button>
  <p class="ui-worktools__count" role="status" data-work-count data-total="<?= (int) $list['total'] ?>"><?= bs2_e($countText) ?></p>
</form>
<div class="ui-worklist__loading" data-work-loading hidden>
<?php ui_state(['kind' => 'loading', 'title' => 'Loading students', 'text' => 'Fetching your classes.']); ?>
</div>
<?php if ($list['total'] === 0): ?>
<div class="ui-worklist">
<?php ui_state($search !== '' || $class !== null
    ? ['kind' => 'no_results', 'title' => 'No student matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => teacher_url('students'), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'title' => 'No students in your classes', 'text' => 'Ask the school office to add students.']); ?>
</div>
<?php else:
    $people = [];
    foreach ($list['rows'] as $s) {
        $w = $s['week'];
        $avg = $scores[$s['student_id']]['average'] ?? null;
        $people[] = $s + [
            'name' => principal_person_name($s['first_name'], $s['last_name']),
            'href' => teacher_url('student', ['id' => $s['student_id']]),
            'classes_label' => implode(', ', array_map(static fn(string $r): string => bs2_class_label($r), $s['classes'])),
            'average' => $avg === null ? null : grade_percent_label(round($avg)),
            'week_text' => $w['lessons'] === 0 ? 'No lessons yet' : $w['lessons'] . ($w['lessons'] === 1 ? ' lesson' : ' lessons')
                . ($w['absent'] > 0 ? ' · ' . $w['absent'] . ' absent' : '') . ($w['late'] > 0 ? ' · ' . $w['late'] . ' late' : ''),
            'week_short' => $w['lessons'] === 0 ? 'no lessons yet this week' : (implode(' · ', array_filter([
                $w['absent'] > 0 ? $w['absent'] . ' absent' : '', $w['late'] > 0 ? $w['late'] . ' late' : ''])) ?: 'always present'),
        ];
    }
?>
<div class="ui-worklist">
  <div class="ui-worktable ui-rostertable" role="table" aria-label="Students in your classes, with your scores and attendance in your lessons this week">
    <div role="rowgroup">
      <div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Student</span><span role="columnheader" class="ui-num"><?= bs2_e($averageLabel) ?></span><span role="columnheader" class="ui-rostertable__inset">Attendance this week</span><span role="columnheader">Family contact</span><span role="columnheader" class="ui-end">Actions</span></div>
    </div>
    <div role="rowgroup">
<?php foreach ($people as $s): ?>
      <div class="ui-worktable__row" role="row">
        <span role="rowheader" class="ui-rostertable__student"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($s['name'])) ?></span><span class="ui-worktable__name"><a href="<?= bs2_e($s['href']) ?>"><?= bs2_e($s['name']) ?></a><small><?= bs2_e($s['classes_label']) ?></small></span></span>
        <span role="cell" class="ui-num ui-rostertable__average"><?= $s['average'] === null ? '<span class="ui-text-muted" aria-label="No scores yet">—</span>' : bs2_e($s['average']) ?></span>
        <span role="cell" class="ui-rostertable__inset"><?= bs2_e($s['week_text']) ?></span>
        <span role="cell" class="ui-rostertable__family"><?= $s['no_sms'] ? 'No phone number' : 'Phone on file' ?></span>
        <span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="<?= bs2_e($s['href']) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($s['name']) ?></span></a></span>
      </div>
<?php endforeach; ?>
    </div>
  </div>
  <ul class="ui-workcards" aria-label="Students in your classes">
<?php foreach ($people as $s): ?>
    <li><a class="ui-workcards__link" href="<?= bs2_e($s['href']) ?>">
      <span class="ui-workcards__text"><strong><?= bs2_e($s['name']) ?></strong><span><?= bs2_e(($s['average'] !== null ? 'Average ' . $s['average'] : 'No scores yet') . ' · ' . $s['week_short']) ?></span></span>
      <?= bs2_icon_svg('chevron-right', null, 18) ?>
    </a></li>
<?php endforeach; ?>
  </ul>
</div>
<?php ui_pager(['page' => $list['page'], 'pages' => $list['pages'], 'prev' => $query($list['page'] - 1), 'next' => $query($list['page'] + 1)]); ?>
<?php endif; ?>
<?php
teacher_page_end(['bs2-assignments.js']);
