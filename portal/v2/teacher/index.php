<?php
declare(strict_types=1);

/*
 * T-01 Overview (frames 119:17306 at 1440, 119:18238 at 390; notes 119:18626).
 * What needs doing now, then the day: the warning for attendance that is not saved comes first after the title;
 * four numbers; today's lessons with the free periods of the bell schedule; the newest family messages; work with
 * scores still missing.
 * Notes: Take attendance opens the current lesson, outside lesson time the next one. A lesson opens Take attendance
 * for that class and period, a message its conversation, an assignment Grades with its class and work chosen.
 * States: no lessons today (with the next lesson); messages not available (the rest of the page still works);
 * signed out goes to the sign-in page (teacher_precheck). The page is rendered on the server, so there is no
 * separate loading state.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/grade_work.php';
require_once dirname(__DIR__, 3) . '/portal/lib/communications.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$teacher = (int) $context['viewer']['userID'];
$zone = $context['timezone'];

try {
    $lessons = teacher_lessons($db, $context, $context['today'], $context['today']);
    $plan = teacher_day_plan($db, $context, $lessons);
    [$monday, $friday] = teacher_week($context['today']);
    $reach = teacher_reach($db, $context, $monday, $friday);
    $next = $lessons === [] || array_filter($lessons, static fn(array $l): bool => !$l['started']) === []
        ? teacher_next_lesson($db, $context, $context['today']) : null;
} catch (Throwable $error) {
    error_log('[teacher] Overview unavailable (' . get_class($error) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Overview', 'overview');
    shell_state(['kind' => 'error', 'title' => 'Your day is temporarily unavailable', 'text' => 'Try again in a few minutes.',
        'action' => ['href' => teacher_url('overview'), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
// Messages and grades fail on their own: the rest of the page still works.
try {
    $conversations = comm_list($db, $teacher);
    $unread = count(array_filter($conversations, static fn(array $c): bool => $c['unread'] > 0));
} catch (Throwable $error) {
    error_log('[teacher] Overview messages unavailable (' . get_class($error) . ').');
    $conversations = null;
    $unread = null;
}
try {
    $toFinish = array_values(array_filter(grade_teacher_works($db, $context)['works'], static fn(array $w): bool => grade_stage($w) === 'draft'
        && $w['returned'] === null && $w['scored'] > 0 && $w['missing'] > 0));
} catch (Throwable $error) {
    error_log('[teacher] Overview grades unavailable (' . get_class($error) . ').');
    $toFinish = null;
}

$current = array_values(array_filter($lessons, static fn(array $l): bool => $l['now']))[0] ?? null;
$upcoming = array_values(array_filter($lessons, static fn(array $l): bool => !$l['started']));
$open = array_values(array_filter($lessons, static fn(array $l): bool => $l['started'] && $l['state'] !== 'finalized'));
$target = $current ?? $upcoming[0] ?? null;

$alerts = [];
if ($open !== []) {
    $l = $open[0];
    $alerts[] = ['kind' => 'warning',
        'title' => 'Attendance for ' . $l['period_label'] . ' is ' . ($l['state'] === 'draft' ? 'not finished' : 'not saved')
            . (count($open) > 1 ? ' (and ' . (count($open) - 1) . ' more)' : ''),
        'text' => bs2_class_label($l['class_ref']) . ' · ' . $l['lesson_label'] . ' · started at ' . teacher_time($l['starts_at'], $l['timezone'])];
}
$nextText = static function (?array $n): string {
    if ($n === null) {
        return 'No more lessons are planned yet.';
    }
    return 'Your next lesson is on ' . (new DateTimeImmutable($n['school_day']))->format('l') . ' at ' . teacher_time($n['starts_at'], $n['timezone']) . '.';
};
$missing = $toFinish === null ? null : array_sum(array_column($toFinish, 'missing'));
$plural = static fn(int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);

teacher_page_start($context, 'Overview', 'overview', [
    'description' => principal_day_label($context['today'], 'full'),
    'actions' => [['label' => 'Take attendance', 'href' => teacher_url('attendance', ['session' => $target['session_id'] ?? null]), 'variant' => 'primary']],
    'alerts' => $alerts,
]);
?>
<div class="ui-grid ui-grid--4 ui-teacher-today">
<?php
ui_metric(['label' => 'Lessons today', 'icon' => 'calendar', 'value' => (string) count($lessons),
    'detail' => $upcoming !== [] ? 'Next: ' . $upcoming[0]['period_label'] . ', ' . teacher_time($upcoming[0]['starts_at'], $upcoming[0]['timezone']) : 'No more lessons today']);
ui_metric(['label' => 'Students', 'icon' => 'people', 'value' => number_format($reach['students']),
    'detail' => 'In ' . $plural($reach['classes'], 'class', 'classes')]);
ui_metric(['label' => 'Not graded yet', 'icon' => 'file-text', 'value' => $missing === null ? BS2_NOT_AVAILABLE : (string) $missing,
    'detail' => $toFinish === null ? 'Grades could not be loaded' : ($toFinish === [] ? 'Every score is in' : 'In ' . $plural(count($toFinish), 'assignment', 'assignments'))]);
ui_metric(['label' => 'New messages', 'icon' => 'message', 'value' => $unread === null ? BS2_NOT_AVAILABLE : (string) $unread,
    'detail' => $unread === null ? 'Messages could not be loaded' : ($unread === 0 ? 'Nothing new' : 'From families')]);
?>
</div>
<div class="ui-grid ui-grid--main-aside ui-teacher-cols">
  <div class="ui-stack">
<?php ui_card_start(['title' => 'Today’s lessons', 'id' => 'lessons', 'sub' => 'Free periods are shown too']); ?>
<?php if ($lessons === []): ?>
<?php ui_state(['kind' => 'empty', 'title' => 'No lessons today', 'text' => $nextText($next), 'heading_level' => 3,
    'action' => ['href' => teacher_url('schedule'), 'label' => 'Open schedule']]); ?>
<?php else: ?>
    <ol class="ui-lessons ui-teacher-day">
<?php foreach ($plan as $row): ?>
<?php if (isset($row['free'])): ?>
      <li class="ui-lesson ui-lesson--free">
        <div class="ui-lesson__link">
          <span class="ui-lesson__when"><strong><?= bs2_e($row['free']['period_label']) ?></strong><small><?= bs2_e($row['free']['time']) ?></small></span>
          <span class="ui-lesson__what"><span class="ui-lesson__free">No class</span></span>
        </div>
      </li>
<?php else: $l = $row['lesson']; ?>
      <li class="ui-lesson<?= $l['now'] ? ' ui-lesson--now' : '' ?>">
        <a class="ui-lesson__link" href="<?= bs2_e(teacher_url('attendance', ['session' => $l['session_id']])) ?>">
          <span class="ui-lesson__when"><strong><?= bs2_e($l['period_label']) ?></strong><small><?= bs2_e(teacher_lesson_time($l)) ?></small></span>
          <span class="ui-lesson__what">
<?php if ($l['now']): ?>
            <span class="ui-lesson__now"><?= bs2_icon_svg('clock', null, 14) ?>Now</span>
<?php endif; ?>
            <strong><?= bs2_e($l['lesson_label']) ?></strong><small><?= bs2_e(bs2_class_label($l['class_ref'])) ?><?= $row['room'] !== null ? ' · ' . bs2_e($row['room']) : '' ?></small>
          </span>
        </a>
      </li>
<?php endif; ?>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
<?php ui_card_end(); ?>
  </div>
  <div class="ui-stack">
<?php ui_card_start(['title' => 'Messages', 'id' => 'messages']); ?>
<?php if ($conversations === null): ?>
<?php ui_state(['kind' => 'unavailable', 'title' => 'Messages not available', 'text' => 'The rest of the page still works.', 'heading_level' => 3,
    'action' => ['href' => teacher_url('overview') . '#messages', 'label' => 'Try again']]); ?>
<?php elseif ($conversations === []): ?>
<?php ui_state(['kind' => 'empty', 'title' => 'No messages yet', 'text' => 'Messages from families appear here.', 'heading_level' => 3]); ?>
<?php else:
    // Unread conversations first, newest first within each group; at most three.
    $shown = $conversations;
    usort($shown, static fn(array $a, array $b): int => [$b['unread'] > 0, $b['last_at']] <=> [$a['unread'] > 0, $a['last_at']]);
    $shown = array_slice($shown, 0, 3);
    ?>
    <ul class="ui-msglist ui-overview-msgs" aria-label="Newest messages">
<?php foreach ($shown as $c): $who = implode(', ', $c['others']) ?: 'Family'; ?>
      <li class="ui-msglist__row">
        <a class="ui-msglist__link" href="<?= bs2_e(teacher_url('messages', ['c' => $c['conversation_id']])) ?>">
          <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($who)) ?></span>
          <span class="ui-msglist__text">
            <span class="ui-msglist__top"><strong><?= bs2_e($who) ?></strong><time datetime="<?= bs2_e(str_replace(' ', 'T', substr($c['last_at'], 0, 19)) . 'Z') ?>"><?= bs2_e(comm_when($c['last_at'], $zone)) ?></time></span>
            <small>About <?= bs2_e($c['student_name']) ?> · <?= bs2_e($c['topic_label']) ?></small>
            <span class="ui-msglist__preview"><?= $c['last_from_me'] ? '<span class="bs2-visually-hidden">You: </span>' : '' ?><?= bs2_e($c['last_body']) ?></span>
            <?php if ($c['unread'] > 0) { echo '<span class="ui-msglist__new">New</span>'; } ?>
          </span>
        </a>
      </li>
<?php endforeach; ?>
    </ul>
    <div class="ui-card__actions"><?php ui_button(['label' => 'View all messages', 'href' => teacher_url('messages'), 'variant' => 'secondary']); ?></div>
<?php endif; ?>
<?php ui_card_end(); ?>
<?php ui_card_start(['title' => 'Grades to finish', 'id' => 'grades']); ?>
<?php if ($toFinish === null): ?>
<?php ui_state(['kind' => 'unavailable', 'title' => 'Grades not available', 'text' => 'The rest of the page still works.', 'heading_level' => 3,
    'action' => ['href' => teacher_url('overview') . '#grades', 'label' => 'Try again']]); ?>
<?php elseif ($toFinish === []): ?>
<?php ui_state(['kind' => 'empty', 'title' => 'Every score is in', 'text' => 'Work with missing scores appears here.', 'heading_level' => 3]); ?>
<?php else: ?>
    <ul class="ui-list ui-overview-grades">
<?php foreach ($toFinish as $w): ?>
      <li class="ui-list__row">
        <a class="ui-list__link" href="<?= bs2_e(teacher_url('grades', ['class' => $w['class_id'], 'subject' => $w['subject_id'], 'work' => $w['work_id']])) ?>">
          <span class="ui-list__text"><strong><?= bs2_e($w['title']) ?></strong><small>Class <?= bs2_e($w['class_name']) ?> · <?= (int) $w['missing'] ?> of <?= (int) $w['roster'] ?> without a score</small></span>
          <span class="ui-list__chevron" aria-hidden="true"><?= bs2_icon_svg('chevron-right', null, 18) ?></span>
        </a>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php ui_card_end(); ?>
  </div>
</div>
<?php
teacher_page_end();
