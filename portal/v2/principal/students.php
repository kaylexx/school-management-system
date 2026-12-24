<?php
declare(strict_types=1);

/*
 * P-07 Students (frames 120:31561 at 1440, 120:32645 at 390): students with a current verified
 * placement at the principal's school. Deferred, recorded in the handoff: Add student (V2-06/V2-09),
 * the Grade filter and column and the Family link column (no verified source yet).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$search = principal_search_term($_GET['q'] ?? null);
$class = is_string($_GET['class'] ?? null) && $_GET['class'] !== '' ? mb_substr($_GET['class'], 0, 96, 'UTF-8') : null;
$page = auth_positive_id($_GET['page'] ?? null) ?? 1;
$grade = auth_positive_id($_GET['grade'] ?? null);

try {
    $list = principal_students($context['db'], $context, $search, $class, $page, $grade);
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Students', 'students');
    shell_state(['kind' => 'denied', 'title' => 'School records are closed', 'text' => 'Your school assignment changed. Sign in again or contact the district office.']);
    principal_page_end();
    exit;
} catch (Throwable $error) {
    error_log('[principal] Students unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Students', 'students');
    shell_state(['kind' => 'error', 'title' => 'The student list is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}
if ($class !== null && !in_array($class, $list['classes'], true)) {
    $class = null;
}
if ($grade !== null && !isset($list['grades'][$grade])) {
    $grade = null;
}
$query = static fn(int $p): string => principal_url('students', ['q' => $search, 'grade' => $grade, 'class' => $class, 'page' => $p > 1 ? $p : null]);
$first = $list['total'] === 0 ? 0 : ($list['page'] - 1) * PRINCIPAL_STUDENT_PAGE + 1;
$last = min($list['total'], $list['page'] * PRINCIPAL_STUDENT_PAGE);
$filtered = $grade !== null || $class !== null;
// The grade column shows the short form of the grade ("7" for "Grade 7"), as the frame does.
$gradeShort = static fn(?string $g): ?string => $g === null ? null : (preg_match('/\bGrade\s+(\d{1,2})\b/i', $g, $m) === 1 ? $m[1] : $g);
$family = [
    'approved' => ['kind' => 'success', 'label' => 'Approved'],
    'waiting' => ['kind' => 'warning', 'label' => 'Request waiting'],
    'none' => ['kind' => 'neutral', 'label' => 'No family linked', 'icon' => 'info'],
];

principal_page_start($context, 'Students', 'students', ['description' => 'Everyone enrolled at ' . $context['school_name'], 'css' => ['css/bs2-principal-directory.css']]);
?>
<form class="ui-worktools" id="work-tools" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('students')) ?>" role="search">
  <div class="ui-field ui-worktools__search">
    <label class="ui-field__label" for="q">Search students</label>
    <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="q" name="q" type="search" placeholder="Name" maxlength="80" autocomplete="off" value="<?= bs2_e($search) ?>"></div>
  </div>
<?php if ($list['grades'] !== [] || $list['classes'] !== []): ?>
  <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" data-work-filters-open data-bs2-js hidden aria-haspopup="dialog" aria-controls="work-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($filtered): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
  <dialog class="ui-worktools__filters" id="work-filters" aria-labelledby="work-filters-title">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-work-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
    <div class="ui-worktools__fields">
<?php
    if ($list['grades'] !== []) {
        echo '<div class="ui-worktools__select">';
        ui_select(['id' => 'grade', 'label' => 'Grade', 'placeholder' => 'All grades', 'selected' => $grade, 'options' => $list['grades']]);
        echo '</div>';
    }
    if ($list['classes'] !== []) {
        echo '<div class="ui-worktools__select">';
        ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All classes', 'selected' => $class,
            'options' => array_combine($list['classes'], array_map(static fn(string $c): string => 'Class ' . bs2_class_name($c), $list['classes']))]);
        echo '</div>';
    }
?>
    </div>
    <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="<?= bs2_e(principal_url('students', ['q' => $search])) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show students</button></div>
  </dialog>
<?php endif; ?>
  <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit"><?= bs2_icon_svg('search', null, 18) ?>Search</button>
  <p class="ui-worktools__count" role="status" data-work-count data-total="<?= (int) $list['total'] ?>"><?= $list['total'] === 0 ? 'No students found'
      : bs2_e('Showing ' . $first . '–' . $last . ' of ' . number_format($list['total']) . ' ' . ($list['total'] === 1 ? 'student' : 'students')) ?></p>
</form>
<div class="ui-worklist__loading" data-work-loading hidden>
<?php ui_state(['kind' => 'loading', 'title' => 'Loading students', 'text' => 'Fetching the list for your school.']); ?>
</div>
<div class="ui-worklist">
<?php if ($list['total'] === 0): ?>
<?php ui_state($search !== '' || $filtered
    ? ['kind' => 'no_results', 'title' => 'No student matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => principal_url('students'), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'title' => 'No students yet', 'text' => 'Ask the district office to import a list.']); ?>
<?php else:
    $people = [];
    foreach ($list['rows'] as $s) {
        $people[] = $s + [
            'name' => principal_person_name($s['first_name'], $s['last_name']),
            'href' => principal_url('student', ['id' => $s['student_id']]),
            'class_label' => $s['class_ref'] !== null ? bs2_class_name($s['class_ref']) : null,
            'grade_label' => $gradeShort($s['grade']),
        ];
    }
?>
  <div class="ui-worktable ui-dirtable ui-dirtable--students" role="table" aria-label="Students of <?= bs2_e($context['school_name']) ?>">
    <div role="rowgroup">
      <div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Student</span><span role="columnheader">Grade</span><span role="columnheader">Class</span><span role="columnheader">Family link</span><span role="columnheader" class="ui-end">Actions</span></div>
    </div>
    <div role="rowgroup">
<?php foreach ($people as $s): ?>
      <div class="ui-worktable__row" role="row">
        <span role="rowheader" class="ui-dirtable__person"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($s['name'])) ?></span><span class="ui-worktable__name"><a href="<?= bs2_e($s['href']) ?>"><?= bs2_e($s['name']) ?></a></span></span>
        <span role="cell"><?= $s['grade_label'] !== null ? bs2_e($s['grade_label']) : '<span class="ui-text-muted">' . BS2_NOT_AVAILABLE . '</span>' ?></span>
        <span role="cell"><?= $s['class_label'] !== null ? bs2_e($s['class_label']) : 'Not assigned' ?></span>
        <span role="cell"><?php ui_status($family[$s['family']]); ?></span>
        <span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="<?= bs2_e($s['href']) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($s['name']) ?></span></a></span>
      </div>
<?php endforeach; ?>
    </div>
  </div>
  <ul class="ui-workcards" aria-label="Students of <?= bs2_e($context['school_name']) ?>">
<?php foreach ($people as $s): ?>
    <li><a class="ui-workcards__link" href="<?= bs2_e($s['href']) ?>">
      <span class="ui-workcards__text"><strong><?= bs2_e($s['name']) ?></strong><span><?= bs2_e($s['class_label'] !== null ? 'Class ' . $s['class_label'] : 'No class') ?></span></span>
      <?php ui_status($family[$s['family']]); ?>
      <?= bs2_icon_svg('chevron-right', null, 18) ?>
    </a></li>
<?php endforeach; ?>
  </ul>
<?php ui_pager(['page' => $list['page'], 'pages' => $list['pages'], 'prev' => $query($list['page'] - 1), 'next' => $query($list['page'] + 1)]); ?>
<?php endif; ?>
</div>
<?php
principal_page_end(['bs2-assignments.js']);
