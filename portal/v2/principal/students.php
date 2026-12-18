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

try {
    $list = principal_students($context['db'], $context, $search, $class, $page);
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
$query = static fn(int $p): string => principal_url('students', ['q' => $search, 'class' => $class, 'page' => $p > 1 ? $p : null]);
$first = $list['total'] === 0 ? 0 : ($list['page'] - 1) * PRINCIPAL_LIST_PAGE + 1;
$last = min($list['total'], $list['page'] * PRINCIPAL_LIST_PAGE);

principal_page_start($context, 'Students', 'students', ['description' => 'Everyone enrolled at ' . $context['school_name']]);
?>
<form class="ui-filters" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('students')) ?>" role="search">
<?php
echo '<div class="ui-filters__search">';
ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search students', 'placeholder' => 'Name', 'value' => $search, 'maxlength' => 80]);
echo '</div>';
if ($list['classes'] !== []) {
    echo '<div class="ui-filters__select">';
    ui_select(['id' => 'class', 'name' => 'class', 'label' => 'Class', 'placeholder' => 'All classes',
        'options' => array_combine($list['classes'], array_map(static fn(string $c): string => 'Class ' . $c, $list['classes'])), 'selected' => $class]);
    echo '</div>';
}
?>
<?php ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']); ?>
</form>
<p class="ui-filters__count" role="status"><?= $list['total'] === 0 ? 'No students found'
    : bs2_e('Showing ' . $first . '–' . $last . ' of ' . number_format($list['total']) . ' ' . ($list['total'] === 1 ? 'student' : 'students')) ?></p>
<?php if ($list['total'] === 0): ?>
<?php ui_state($search !== '' || $class !== null
    ? ['kind' => 'no_results', 'heading_level' => 2, 'title' => 'No student matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => principal_url('students'), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'heading_level' => 2, 'title' => 'No students are placed at your school yet', 'text' => 'Students appear here after the district office confirms their placement.']); ?>
<?php else: ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Students of <?= bs2_e($context['school_name']) ?></caption>
    <thead><tr><th scope="col">Student</th><th scope="col">Class</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($list['rows'] as $s): $name = principal_person_name($s['first_name'], $s['last_name']); ?>
      <tr>
        <th scope="row"><?php ui_identity(['name' => $name]); ?></th>
        <td data-label="Class"><?= $s['class_ref'] !== null ? bs2_e(bs2_class_name($s['class_ref'])) : '<span class="ui-text-muted">' . BS2_NOT_AVAILABLE . '</span>' ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('student', ['id' => $s['student_id']])) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($name) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_pager(['page' => $list['page'], 'pages' => $list['pages'], 'prev' => $query($list['page'] - 1), 'next' => $query($list['page'] + 1)]); ?>
<?php endif; ?>
<?php
principal_page_end();
