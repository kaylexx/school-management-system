<?php
declare(strict_types=1);

/*
 * T-06 student record (frames 122:11956 at 1440, 122:12512 at 390). Only a student in this teacher's
 * classes who is still placed at the school; attendance only from the teacher's own lessons this week.
 * Each saved mark links to its lesson, where the teacher can ask the principal for a correction.
 * Deviations, recorded in the handoff: grades, the printed student number, the grade level and the
 * family's name and number have no verified source for teachers and are left out or shown as
 * unavailable; "Message family" waits for Messages (V2-09).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$id = auth_positive_id($_GET['id'] ?? null);
[$monday, $friday] = teacher_week($context['today']);

$record = null;
if ($id !== null) {
    try {
        $record = teacher_student($context['db'], $context, $id, $monday, $friday);
    } catch (SchoolScopeDenied) {
        $record = null;
    } catch (Throwable $error) {
        error_log('[teacher] Student unavailable (' . get_class($error) . ').');
        http_response_code(503);
        teacher_page_start($context, 'Student', 'student');
        shell_state(['kind' => 'error', 'title' => 'This record is temporarily unavailable', 'text' => 'Try again in a few minutes.',
            'action' => ['href' => teacher_url('students'), 'label' => 'Back to roster']]);
        teacher_page_end();
        exit;
    }
}
if ($record === null) {
    http_response_code(403);
    teacher_page_start($context, 'Student', 'student');
    shell_state(['kind' => 'denied', 'title' => 'You cannot open this student', 'text' => 'You can see only students in your own classes.',
        'action' => ['href' => teacher_url('overview'), 'label' => 'Go to overview']]);
    teacher_page_end();
    exit;
}
$name = principal_person_name($record['first_name'], $record['last_name']);

teacher_page_start($context, $name, 'student', [
    'hidden' => true,
    'breadcrumbs' => [['label' => 'Overview', 'href' => teacher_url('overview')], ['label' => 'Roster', 'href' => teacher_url('students')], ['label' => $name, 'href' => null]],
]);
?>
<?php ui_card_start(['class' => 'ui-record']); ?>
  <div class="ui-record__top">
    <div class="ui-identity ui-identity--large"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($name)) ?></span>
      <div><h1 class="ui-record__title"><?= bs2_e($name) ?></h1><p class="ui-record__sub">Student · <?= bs2_e(bs2_class_label($record['class_ref'])) ?></p></div></div>
  </div>
<?php ui_facts(['Class' => bs2_class_label($record['class_ref']), 'Subject' => $record['lesson_label'], 'Average' => null,
    'Family contact' => $record['no_sms'] ? 'No phone number' : 'Phone on file'], 'ui-facts--row'); ?>
<?php ui_card_end(); ?>
<div class="ui-grid ui-grid--main-aside">
  <div class="ui-stack">
<?php
ui_card_start(['title' => $record['lesson_label'] . ' grades', 'id' => 'grades']);
ui_state(['kind' => 'unavailable', 'title' => 'Grades are not connected yet', 'text' => 'Scores arrive with a later update.', 'heading_level' => 3]);
ui_card_end();

ui_card_start(['title' => 'Attendance in ' . $record['lesson_label'], 'id' => 'attendance', 'sub' => 'Your lessons, ' . principal_range_label($monday, $friday)]);
echo '<div class="ui-counts ui-counts--three">';
foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent'] as $key => $label) {
    echo '<div class="ui-count ui-count--' . $key . '"><p class="ui-count__value">' . $record['counts'][$key] . '</p><p class="ui-count__label">' . $label . '</p></div>';
}
echo '</div>';
if ($record['lessons'] === []) {
    echo '<p class="ui-text-muted">No lesson of yours with this student has started this week.</p>';
} else {
    echo '<ul class="ui-list">';
    foreach ($record['lessons'] as $l) {
        $saved = in_array($l['change_kind'], ['finalized', 'correction'], true);
        echo '<li class="ui-list__row"><a class="ui-list__link" href="' . bs2_e(teacher_url('attendance', ['session' => (int) $l['session_id']])) . '">'
            . '<span class="ui-list__text"><strong>' . bs2_e(principal_day_label($l['school_day'], 'long') . ', ' . $l['period_label']) . '</strong>'
            . '<small>' . bs2_e(bs2_class_label($l['class_ref'])) . ' · ' . bs2_e(teacher_lesson_time($l)) . '</small></span>';
        if ($saved) {
            ui_mark($l['mark']);
        } else {
            ui_status(['kind' => 'warning', 'label' => $l['change_kind'] === 'draft' ? 'Not finished' : 'Not taken']);
        }
        echo '<span class="ui-list__chevron" aria-hidden="true">' . bs2_icon_svg('chevron-right', null, 16) . '</span></a></li>';
    }
    echo '</ul>';
}
ui_card_end();
?>
  </div>
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'Family', 'id' => 'family']);
echo '<p>' . ($record['no_sms'] ? 'No verified family phone number is on file. Text messages cannot reach this family.' : 'A verified family phone number is on file.') . '</p>';
echo '<p class="ui-text-muted">The school office keeps family names and numbers.</p>';
ui_card_end();
ui_card_start(['title' => 'What you see here', 'id' => 'scope']);
echo '<p>Your own subject, your own lessons and whether the family can be reached. Grades of other subjects stay with their teachers.</p>';
ui_card_end();
?>
  </div>
</div>
<?php
teacher_page_end();
