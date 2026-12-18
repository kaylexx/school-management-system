<?php
declare(strict_types=1);

/*
 * P-07 student record (frames 159:37096 at 1440, 159:37479 at 390). Only a student with a current
 * verified placement at the principal's school opens; any other id answers "not found".
 * Deferred, recorded in the handoff: Edit details, Change class, Help with sign-in, the Grades tab
 * (V2-13) and the Family tab and card (V2-09).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$id = auth_positive_id($_GET['id'] ?? null);
$student = null;
try {
    $student = $id !== null ? principal_student($context['db'], $context, $id) : null;
} catch (SchoolScopeDenied) {
    $student = null;
} catch (Throwable $error) {
    error_log('[principal] Student record unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Student', 'student');
    shell_state(['kind' => 'error', 'title' => 'This record is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}
if ($student === null) {
    http_response_code(404);
    principal_page_start($context, 'Student not found', 'student');
    shell_state(['kind' => 'not_found', 'title' => 'This student is not available', 'text' => 'The student is not placed at your school.',
        'action' => ['href' => principal_url('students'), 'label' => 'Back to students']]);
    principal_page_end();
    exit;
}

$name = principal_person_name($student['first_name'], $student['last_name']);
$lessons = $student['lessons'];
$counts = ['present' => 0, 'late' => 0, 'absent' => 0];
foreach ((array) $lessons as $l) {
    if ($l['mark'] !== null) {
        ++$counts[$l['mark']];
    }
}

principal_page_start($context, $name, 'student', [
    'hidden' => true,
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Students', 'href' => principal_url('students')], ['label' => $name, 'href' => null]],
]);
ui_card_start(['class' => 'ui-record']);
?>
<div class="ui-record__top">
  <div class="ui-identity">
    <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($name)) ?></span>
    <span class="ui-identity__text">
      <h1 class="ui-record__title"><?= bs2_e($name) ?></h1>
      <span class="ui-record__sub"><?= bs2_e('Student' . ($student['class_ref'] !== null ? ' · ' . bs2_class_label($student['class_ref']) : '')) ?></span>
    </span>
  </div>
  <?php ui_status(['kind' => 'success', 'label' => 'Placed at this school']); ?>
</div>
<?php
ui_facts(['Student ID' => null, 'School year' => null, 'Class' => $student['class_ref'] !== null ? bs2_class_label($student['class_ref']) : null,
    'Email' => (string) $student['email'] !== '' ? $student['email'] : null], 'ui-facts--row');
ui_card_end();
ui_tabs(['label' => 'Student record', 'items' => [['label' => 'Summary', 'href' => principal_url('student', ['id' => $id]), 'current' => true]]]);
?>
<div class="ui-grid ui-grid--main-aside">
  <div class="ui-stack">
<?php
$period = $student['period'];
ui_card_start(['title' => 'Attendance', 'id' => 'attendance',
    'sub' => $period !== null ? principal_range_label($period['start_day'], $period['end_day']) : 'No reviewed period yet']);
if ($period === null || $lessons === []) {
    echo '<p class="ui-text-muted">' . ($period === null ? 'Attendance appears after the district office reviews a period.' : 'This student had no reviewed lesson in the newest period.') . '</p>';
} elseif ($lessons === null) {
    ui_state(['kind' => 'unavailable', 'heading_level' => 3, 'title' => 'Attendance is not available', 'text' => 'A lesson of this period does not match its review.']);
} else {
    echo '<div class="ui-grid ui-grid--4">';
    ui_metric(['label' => 'Present', 'value' => bs2_count($counts['present']), 'icon' => 'check', 'tone' => 'success']);
    ui_metric(['label' => 'Late', 'value' => bs2_count($counts['late']), 'icon' => 'clock', 'tone' => 'warning']);
    ui_metric(['label' => 'Absent', 'value' => bs2_count($counts['absent']), 'icon' => 'close', 'tone' => 'danger']);
    ui_metric(['label' => 'Not recorded', 'value' => bs2_count(count($lessons) - array_sum($counts)), 'icon' => 'alert-triangle', 'tone' => 'warning']);
    echo '</div>';
    echo '<div class="ui-table-wrap"><table class="ui-table ui-table--stack"><caption class="bs2-visually-hidden">Lessons of ' . bs2_e($name) . '</caption>'
        . '<thead><tr><th scope="col">Lesson</th><th scope="col">School day</th><th scope="col">Mark</th></tr></thead><tbody>';
    foreach ($lessons as $l) {
        echo '<tr><th scope="row"><a href="' . bs2_e(principal_url('lesson', ['session' => $l['session_id']])) . '">' . bs2_e($l['label'] . ', ' . $l['period']) . '</a></th>'
            . '<td data-label="School day">' . bs2_e(principal_day_label($l['school_day'])) . '</td><td data-label="Mark">';
        ui_mark($l['mark']);
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}
ui_card_end();
?>
  </div>
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'Account', 'id' => 'account']);
ui_facts(['Email' => (int) $student['email_verified'] === 1 ? 'Confirmed' : 'Not confirmed', 'Last signed in' => null]);
ui_card_end();
?>
  </div>
</div>
<?php
principal_page_end();
