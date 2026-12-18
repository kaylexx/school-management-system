<?php
declare(strict_types=1);

/*
 * T-01 Overview (frames 119:17306 at 1440, 119:18238 at 390; notes 119:18626).
 * What needs doing now, then the day: today's reviewed lessons of this teacher and the attendance
 * that is not saved yet. Grades and family messages have no service yet (V2-09, V2-10): their cards
 * say so instead of showing numbers.
 * Deviation, recorded in the handoff: free periods are not listed, because no verified bell schedule
 * exists (V2-08); the list holds the teacher's reviewed lessons.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];

try {
    $lessons = teacher_lessons($db, $context, $context['today'], $context['today']);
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
        'text' => bs2_class_label($l['class_ref']) . ' · ' . $l['lesson_label'] . ' · started at ' . teacher_clock($l['starts_at'], $l['timezone'])];
}
$nextText = static function (?array $n): string {
    if ($n === null) {
        return 'No more lessons are reviewed yet.';
    }
    return 'Your next lesson is on ' . (new DateTimeImmutable($n['school_day']))->format('l') . ' at ' . teacher_clock($n['starts_at'], $n['timezone']) . '.';
};

teacher_page_start($context, 'Overview', 'overview', [
    'description' => principal_day_label($context['today'], 'full'),
    'actions' => [['label' => 'Take attendance', 'href' => teacher_url('attendance', ['session' => ($open[0] ?? $target)['session_id'] ?? null]), 'variant' => 'primary']],
    'alerts' => $alerts,
]);
?>
<div class="ui-grid ui-grid--4">
<?php
ui_metric(['label' => 'Lessons today', 'icon' => 'calendar', 'value' => (string) count($lessons),
    'detail' => $upcoming !== [] ? 'Next: ' . $upcoming[0]['period_label'] . ', ' . teacher_clock($upcoming[0]['starts_at'], $upcoming[0]['timezone']) : 'No more lessons today']);
ui_metric(['label' => 'Students', 'icon' => 'people', 'value' => number_format($reach['students']),
    'detail' => 'In ' . $reach['classes'] . ($reach['classes'] === 1 ? ' class' : ' classes') . ' this week']);
ui_metric(['label' => 'Not graded yet', 'icon' => 'file-text', 'value' => BS2_NOT_AVAILABLE, 'detail' => 'Grades are not connected yet']);
ui_metric(['label' => 'New messages', 'icon' => 'message', 'value' => BS2_NOT_AVAILABLE, 'detail' => 'Messages are not connected yet']);
?>
</div>
<div class="ui-grid ui-grid--main-aside">
  <div class="ui-stack">
<?php ui_card_start(['title' => "Today's lessons", 'id' => 'lessons', 'sub' => 'Your reviewed lessons for today']); ?>
<?php if ($lessons === []): ?>
<?php ui_state(['kind' => 'empty', 'title' => 'No lessons today', 'text' => $nextText($next), 'heading_level' => 3,
    'action' => ['href' => teacher_url('schedule'), 'label' => 'Open schedule']]); ?>
<?php else: ?>
    <ol class="ui-lessons">
<?php foreach ($lessons as $l): ?>
      <li class="ui-lesson<?= $l['now'] ? ' ui-lesson--now' : '' ?>">
        <a class="ui-lesson__link" href="<?= bs2_e(teacher_url('attendance', ['session' => $l['session_id']])) ?>">
          <span class="ui-lesson__when"><strong><?= bs2_e($l['period_label']) ?></strong><small><?= bs2_e(teacher_lesson_time($l)) ?></small></span>
          <span class="ui-lesson__what">
<?php if ($l['now']): ?>
            <span class="ui-lesson__now"><?= bs2_icon_svg('clock', null, 14) ?>Now</span>
<?php endif; ?>
            <strong><?= bs2_e($l['lesson_label']) ?></strong><small><?= bs2_e(bs2_class_label($l['class_ref'])) ?> · <?= $l['students'] ?> students</small>
          </span>
          <?php ui_status(teacher_lesson_status($l)); ?>
        </a>
      </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
<?php ui_card_end(); ?>
  </div>
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'Messages', 'id' => 'messages']);
ui_state(['kind' => 'unavailable', 'title' => 'Messages not available yet', 'text' => 'Family messages arrive with a later update. The rest of the page works.', 'heading_level' => 3]);
ui_card_end();
ui_card_start(['title' => 'Grades to finish', 'id' => 'grades']);
ui_state(['kind' => 'unavailable', 'title' => 'Grades are not connected yet', 'text' => 'Assignments and scores arrive with a later update.', 'heading_level' => 3]);
ui_card_end();
?>
  </div>
</div>
<?php
teacher_page_end();
