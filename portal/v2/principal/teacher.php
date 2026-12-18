<?php
declare(strict_types=1);

/*
 * P-08 teacher record (frames 161:21937 at 1440, 161:22342 at 390): a teacher of reviewed lessons at
 * the principal's school, with those lessons. Any other id answers "not found".
 * Deferred, recorded in the handoff: account help and assignment changes (Administrator portal).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$id = auth_positive_id($_GET['id'] ?? null);
$teacher = null;
try {
    $teacher = $id !== null ? principal_teacher($context['db'], $context, $id) : null;
} catch (SchoolScopeDenied) {
    $teacher = null;
} catch (Throwable $error) {
    error_log('[principal] Teacher record unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Teacher', 'teacher');
    shell_state(['kind' => 'error', 'title' => 'This record is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}
if ($teacher === null) {
    http_response_code(404);
    principal_page_start($context, 'Teacher not found', 'teacher');
    shell_state(['kind' => 'not_found', 'title' => 'This teacher is not available', 'text' => 'The teacher has no reviewed lesson at your school.',
        'action' => ['href' => principal_url('teachers'), 'label' => 'Back to teachers']]);
    principal_page_end();
    exit;
}

$name = principal_person_name($teacher['first_name'], $teacher['last_name']);
principal_page_start($context, $name, 'teacher', [
    'hidden' => true,
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Teachers', 'href' => principal_url('teachers')], ['label' => $name, 'href' => null]],
]);
ui_card_start(['class' => 'ui-record']);
?>
<div class="ui-record__top">
  <div class="ui-identity">
    <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($name)) ?></span>
    <span class="ui-identity__text">
      <h1 class="ui-record__title"><?= bs2_e($name) ?></h1>
      <span class="ui-record__sub"><?= bs2_e('Teacher · ' . implode(', ', $teacher['subjects'])) ?></span>
    </span>
  </div>
  <?php ui_status((int) $teacher['email_verified'] === 1 ? ['kind' => 'success', 'label' => 'Active'] : ['kind' => 'warning', 'label' => 'Not confirmed']); ?>
</div>
<?php
ui_facts(['Employee ID' => null, 'Classes' => implode(', ', $teacher['classes']), 'Students' => number_format($teacher['students']),
    'Email' => (string) $teacher['email'] !== '' ? $teacher['email'] : null], 'ui-facts--row');
ui_card_end();

ui_card_start(['title' => 'Reviewed lessons', 'id' => 'lessons', 'sub' => 'The newest 20 lessons at ' . $context['school_name']]);
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Lessons of <?= bs2_e($name) ?></caption>
    <thead><tr><th scope="col">Lesson</th><th scope="col">School day</th><th scope="col" class="ui-num">Students</th><th scope="col">Marks</th></tr></thead>
    <tbody>
<?php foreach ($teacher['lessons'] as $l): ?>
      <tr>
        <th scope="row"><a href="<?= bs2_e(principal_url('lesson', ['session' => $l['session_id']])) ?>"><?= bs2_e('Class ' . $l['class_ref'] . ' · ' . $l['lesson_label'] . ', ' . $l['period_label']) ?></a></th>
        <td data-label="School day"><?= bs2_e(principal_day_label($l['school_day'])) ?></td>
        <td class="ui-num" data-label="Students"><?= bs2_e(number_format((int) $l['students'])) ?></td>
        <td data-label="Marks"><?php ui_status(match ($l['head']) {
            'finalized', 'correction' => ['kind' => 'success', 'label' => 'Saved'],
            'draft' => ['kind' => 'warning', 'label' => 'Draft'],
            default => ['kind' => 'neutral', 'label' => 'Not recorded'],
        }); ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
ui_card_end();
principal_page_end();
