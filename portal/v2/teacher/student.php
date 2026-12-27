<?php
declare(strict_types=1);

/*
 * T-06 student record (frames 122:11956 at 1440, 122:12512 at 390). Only a student in this teacher's
 * classes who is still placed at the school; attendance only from the teacher's own lessons this week.
 * Each saved mark links to its lesson, where the teacher can ask the principal for a correction.
 * Finishing pass 2026-12-23 (notes 122:12864 read first): grades are the teacher's own scores in
 * their subject (teacher_student_scores()); Message family opens Messages with this student chosen.
 * Deviations, recorded in PROGRESS: the printed student number and the grade level have no verified
 * source, so the class stands in their place; the family's name and number are never shown (roadmap
 * V2-04: only the sign that no phone number is on file); lesson rows give class and time, not a room.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/teacher_roster.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$id = auth_positive_id($_GET['id'] ?? null);
[$monday, $friday] = teacher_week($context['today']);

$record = null;
if ($id !== null) {
    try {
        $record = teacher_student($context['db'], $context, $id, $monday, $friday);
        $scores = teacher_student_scores($context['db'], $context, [$id], true)[$id] ?? ['average' => null, 'works' => []];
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
$subject = $record['lesson_label'];
$classLabel = bs2_class_label($record['class_ref']);
$average = $scores['average'] === null ? null : grade_percent_label(round($scores['average']));
$family = $record['no_sms'] ? 'No phone number' : 'Phone on file';
$message = teacher_url('messages', ['write' => 1, 'student' => $record['student_id']]);

teacher_page_start($context, $name, 'student', [
    'hidden' => true,
    'breadcrumbs' => [['label' => 'Overview', 'href' => teacher_url('overview')], ['label' => 'Roster', 'href' => teacher_url('students')], ['label' => $name, 'href' => null]],
]);
?>
<a class="ui-studentrec__back" href="<?= bs2_e(teacher_back_href('student', teacher_url('students'))) ?>"><?= bs2_icon_svg('chevron-left', null, 16) ?>Back</a>
<section class="ui-studentrec__summary" aria-labelledby="student-title">
  <div class="ui-studentrec__head">
    <div class="ui-studentrec__identity"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($name)) ?></span>
      <div><h1 class="ui-studentrec__title" id="student-title"><?= bs2_e($name) ?></h1><p class="ui-studentrec__sub">Student · <?= bs2_e($classLabel) ?></p></div></div>
    <?php ui_status(['kind' => 'success', 'label' => 'Active']); ?>
    <a class="ui-btn ui-btn--secondary" href="<?= bs2_e($message) ?>">Message family</a>
  </div>
  <dl class="ui-studentrec__facts">
    <div><dt>Class</dt><dd><?= bs2_e($classLabel) ?></dd></div>
    <div><dt>Subject</dt><dd><?= bs2_e($subject) ?></dd></div>
    <div><dt><?= bs2_e($subject) ?> average</dt><dd><?= $average === null ? 'No scores yet' : bs2_e($average) ?></dd></div>
    <div><dt>Family contact</dt><dd><?= bs2_e($family) ?></dd></div>
  </dl>
</section>
<div class="ui-studentrec__cols">
  <div class="ui-studentrec__main">
    <section class="ui-studentrec__card" id="grades" aria-labelledby="grades-title">
      <h2 class="ui-studentrec__cardtitle" id="grades-title"><?= bs2_e($subject) ?> grades</h2>
<?php if ($scores['works'] === []): ?>
      <p class="ui-studentrec__muted">No assignments for this student yet.</p>
<?php else: ?>
      <ul class="ui-studentrec__grades">
<?php foreach ($scores['works'] as $w): ?>
        <li><span><?= bs2_e($w['title']) ?></span><?= $w['percent'] === null
            ? '<span class="ui-gv ui-gv--pending">' . bs2_icon_svg('clock', null, 16) . '<span>Not graded yet</span></span>'
            : '<span class="ui-gv"><strong>' . bs2_e(grade_percent_label(round($w['percent']))) . '</strong>' . ($w['letter'] !== null ? '<span>' . bs2_e($w['letter']) . '</span>' : '') . '</span>' ?></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>
    <section class="ui-studentrec__card" id="attendance" aria-labelledby="attendance-title">
      <h2 class="ui-studentrec__cardtitle" id="attendance-title">Attendance in <?= bs2_e($subject) ?></h2>
      <p class="ui-studentrec__muted">Your lessons, <?= bs2_e(principal_range_label($monday, $friday)) ?></p>
      <div class="ui-studentrec__counts">
<?php foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent'] as $key => $label): ?>
        <div class="ui-studentrec__count ui-studentrec__count--<?= $key ?>"><p><?= (int) $record['counts'][$key] ?></p><p><?= $label ?></p></div>
<?php endforeach; ?>
      </div>
<?php if ($record['lessons'] === []): ?>
      <p class="ui-studentrec__muted">No lesson of yours with this student has started this week.</p>
<?php else: ?>
      <ul class="ui-studentrec__lessons">
<?php foreach ($record['lessons'] as $l):
        $saved = in_array($l['change_kind'], ['finalized', 'correction'], true);
        $day = (new DateTimeImmutable($l['school_day']))->format('l j F');
?>
        <li><a href="<?= bs2_e(teacher_url('attendance', ['session' => (int) $l['session_id']])) ?>">
          <span class="ui-studentrec__lesson"><strong><?= bs2_e($day . ', ' . $l['period_label']) ?></strong><span><?= bs2_e(bs2_class_label($l['class_ref']) . ' · ' . teacher_lesson_time($l)) ?></span></span>
          <?php $saved ? ui_mark($l['mark']) : ui_status(['kind' => 'warning', 'label' => $l['change_kind'] === 'draft' ? 'Not finished' : 'Not taken']); ?>
        </a></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>
  </div>
  <div class="ui-studentrec__aside">
    <section class="ui-studentrec__card" id="family" aria-labelledby="family-title">
      <h2 class="ui-studentrec__cardtitle" id="family-title">Family</h2>
      <div class="ui-studentrec__family">
        <p><?= $record['no_sms'] ? 'No verified family phone number is on file. Text messages cannot reach this family.' : 'A verified family phone number is on file.' ?></p>
        <p class="ui-studentrec__muted">The school office keeps family names and numbers.</p>
        <?php ui_status($record['no_sms'] ? ['kind' => 'warning', 'label' => 'No phone number'] : ['kind' => 'success', 'label' => 'Phone on file']); ?>
      </div>
    </section>
    <section class="ui-studentrec__card" id="scope" aria-labelledby="scope-title">
      <h2 class="ui-studentrec__cardtitle" id="scope-title">What you see here</h2>
      <p class="ui-studentrec__muted">Your own subject, your own lessons and whether the family can be reached. Grades of other subjects stay with their teachers.</p>
    </section>
  </div>
</div>
<?php
teacher_page_end();
