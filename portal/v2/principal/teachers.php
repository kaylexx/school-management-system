<?php
declare(strict_types=1);

/*
 * P-08 Teachers (frames 119:11628 at 1440, 119:12484 at 390): the teachers of reviewed lessons at the
 * principal's school. Deferred, recorded in the handoff: Invite teacher (staff accounts belong to the
 * Administrator portal, V2-06) and the employee number (no verified source yet).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$search = principal_search_term($_GET['q'] ?? null);
$subject = is_string($_GET['subject'] ?? null) && $_GET['subject'] !== '' ? mb_substr($_GET['subject'], 0, 96, 'UTF-8') : null;
$account = in_array($_GET['account'] ?? null, ['confirmed', 'unconfirmed'], true) ? $_GET['account'] : null;

try {
    $list = principal_teachers($context['db'], $context, $search, $subject);
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Teachers', 'teachers');
    shell_state(['kind' => 'denied', 'title' => 'School records are closed', 'text' => 'Your school assignment changed. Sign in again or contact the district office.']);
    principal_page_end();
    exit;
} catch (Throwable $error) {
    error_log('[principal] Teachers unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Teachers', 'teachers');
    shell_state(['kind' => 'error', 'title' => 'The teacher list is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}
$rows = array_values(array_filter($list['rows'], static fn(array $t): bool =>
    $account === null || ((int) $t['email_verified'] === 1) === ($account === 'confirmed')));

principal_page_start($context, 'Teachers', 'teachers', ['description' => 'Teaching staff at ' . $context['school_name']]);
?>
<form class="ui-filters" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('teachers')) ?>" role="search">
<?php
echo '<div class="ui-filters__search">';
ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search teachers', 'placeholder' => 'Name', 'value' => $search, 'maxlength' => 80]);
echo '</div>';
if ($list['subjects'] !== []) {
    echo '<div class="ui-filters__select">';
    ui_select(['id' => 'subject', 'name' => 'subject', 'label' => 'Subject', 'placeholder' => 'All subjects',
        'options' => array_combine($list['subjects'], array_map('bs2_subject_label', $list['subjects'])), 'selected' => in_array($subject, $list['subjects'], true) ? $subject : null]);
    echo '</div>';
}
echo '<div class="ui-filters__select">';
ui_select(['id' => 'account', 'name' => 'account', 'label' => 'Account', 'placeholder' => 'All accounts',
    'options' => ['confirmed' => 'Email confirmed', 'unconfirmed' => 'Not confirmed'], 'selected' => $account]);
echo '</div>';
?>
<?php ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']); ?>
</form>
<p class="ui-filters__count" role="status"><?= $rows === [] ? 'No teachers found' : bs2_e('Showing ' . count($rows) . ' ' . (count($rows) === 1 ? 'teacher' : 'teachers')) ?></p>
<?php if ($rows === []): ?>
<?php ui_state($search !== '' || $subject !== null || $account !== null
    ? ['kind' => 'no_results', 'heading_level' => 2, 'title' => 'No teacher matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => principal_url('teachers'), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'heading_level' => 2, 'title' => 'No teacher has a reviewed lesson yet', 'text' => 'Teachers appear here after the district office reviews their timetable for your school.']); ?>
<?php else: ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Teachers of <?= bs2_e($context['school_name']) ?></caption>
    <thead><tr><th scope="col">Teacher</th><th scope="col">Subject</th><th scope="col">Classes</th><th scope="col" class="ui-num">Students</th><th scope="col">Account</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($rows as $t): $name = principal_person_name($t['first_name'], $t['last_name']); ?>
      <tr>
        <th scope="row"><?php ui_identity(['name' => $name]); ?></th>
        <td data-label="Subject"><?= bs2_e(implode(', ', array_map('bs2_subject_label', $t['subjects']))) ?></td>
        <td data-label="Classes"><?= bs2_e(implode(', ', array_map('bs2_class_name', $t['classes']))) ?></td>
        <td class="ui-num" data-label="Students"><?= bs2_e(number_format($t['students'])) ?></td>
        <td data-label="Account"><?php ui_status((int) $t['email_verified'] === 1 ? ['kind' => 'success', 'label' => 'Active'] : ['kind' => 'warning', 'label' => 'Not confirmed']); ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('teacher', ['id' => $t['teacher_id']])) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($name) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php
principal_page_end();
