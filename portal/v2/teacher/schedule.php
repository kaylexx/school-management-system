<?php
declare(strict_types=1);

/*
 * T-07 Schedule (frames 120:8365 at 1440, 120:9022 at 390; notes 120:9212). A new protected route
 * on the verified timetable service: the teacher's reviewed lessons of this week, one real table with
 * day and period headers on a large screen, one day at a time on a phone (?day=).
 * States: empty (no lessons this week), unavailable (503), denied (teacher_context()).
 * Attendance opens only for today's lessons (notes: "Take attendance only for today").
 * ?lesson=<session> opens the lesson dialog (notes 120:9315): class, day, period and time; Room, Students and
 * Attendance; Open roster, and Take attendance for today's lessons only. Only a lesson of this week's list opens.
 * Deviations, recorded in the handoff: rows are the periods that hold a lesson this week, because
 * no verified bell schedule exists (V2-08); room and school year have no verified source and are left out.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
[$monday, $friday] = teacher_week($context['today']);
try {
    $lessons = teacher_lessons($context['db'], $context, $monday, $friday);
    $next = $lessons === [] ? teacher_next_lesson($context['db'], $context, $friday) : null;
} catch (Throwable $error) {
    error_log('[teacher] Timetable unavailable (' . get_class($error) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Schedule', 'schedule');
    shell_state(['kind' => 'error', 'title' => 'Timetable not available', 'text' => 'Try again in a few minutes.',
        'action' => ['href' => teacher_url('schedule'), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}

$days = [];
for ($d = new DateTimeImmutable($monday), $i = 0; $i < 5; ++$i, $d = $d->modify('+1 day')) {
    $days[] = $d->format('Y-m-d');
}
// Rows: each period label that holds a lesson this week, in the order of its earliest time of day.
$periods = [];
$grid = [];
foreach ($lessons as $l) {
    $time = (new DateTimeImmutable($l['starts_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($l['timezone']))->format('H:i');
    if (!isset($periods[$l['period_label']]) || $time < $periods[$l['period_label']]['order']) {
        $periods[$l['period_label']] = ['order' => $time, 'time' => teacher_lesson_time($l)];
    }
    $grid[$l['period_label']][$l['school_day']][] = $l;
}
uasort($periods, static fn(array $a, array $b): int => $a['order'] <=> $b['order']);
$chosen = is_string($_GET['day'] ?? null) && in_array($_GET['day'], $days, true) ? $_GET['day'] : (in_array($context['today'], $days, true) ? $context['today'] : $monday);
$name = principal_person_name($context['viewer']['firstName'] ?? '', $context['viewer']['surName'] ?? '');

$dayParam = isset($_GET['day']) && in_array($_GET['day'], $days, true) ? (string) $_GET['day'] : null;
$here = teacher_url('schedule', ['day' => $dayParam]);
$openId = auth_positive_id($_GET['lesson'] ?? null);
$open = null;
foreach ($lessons as $l) {
    if ($openId !== null && $l['session_id'] === $openId) {
        $open = $l;
    }
}

/** One cell: the lesson opens its dialog; Now as a word. */
$cell = static function (array $list) use ($dayParam): void {
    foreach ($list as $l) {
        echo '<div class="ui-slot' . ($l['now'] ? ' ui-slot--now' : '') . '">';
        if ($l['now']) {
            echo '<span class="ui-lesson__now">' . bs2_icon_svg('clock', null, 14) . 'Now</span>';
        }
        echo '<a href="' . bs2_e(teacher_url('schedule', ['day' => $dayParam, 'lesson' => $l['session_id']])) . '">' . bs2_e($l['lesson_label']) . '</a>';
        echo '<small>' . bs2_e(bs2_class_label($l['class_ref'])) . ' · ' . $l['students'] . ' students</small></div>';
    }
};

teacher_page_start($context, 'Schedule', 'schedule', ['description' => $name . ' · ' . principal_range_label($monday, $friday), 'css' => ['css/bs2-teacher-schedule.css']]);
ui_card_start(['title' => 'This week', 'id' => 'week', 'sub' => principal_range_label($monday, $friday) . ' · ' . count($lessons) . (count($lessons) === 1 ? ' lesson' : ' lessons')]);
if ($lessons === []) {
    ui_state(['kind' => 'empty', 'title' => 'No lessons in your timetable', 'heading_level' => 3,
        'text' => ($next !== null ? 'Your next lesson is on ' . principal_day_label($next['school_day'], 'long') . ' at ' . teacher_clock($next['starts_at'], $next['timezone']) . '. ' : '')
            . 'Ask the principal if this is not right.']);
} else {
?>
  <div class="ui-timetable ui-wide-only">
    <table class="ui-table ui-timetable__table">
      <caption class="bs2-visually-hidden">Your lessons from <?= bs2_e(principal_range_label($monday, $friday)) ?>. Today is <?= bs2_e(principal_day_label($context['today'], 'long')) ?>.</caption>
      <thead><tr><th scope="col">Period<small>Time</small></th>
<?php foreach ($days as $day): $isToday = $day === $context['today']; ?>
        <th scope="col"<?= $isToday ? ' class="ui-timetable__today" aria-current="date"' : '' ?>><?= bs2_e((new DateTimeImmutable($day))->format('l')) ?><small><?= $isToday ? 'Today' : bs2_e((new DateTimeImmutable($day))->format('j M')) ?></small></th>
<?php endforeach; ?>
      </tr></thead>
      <tbody>
<?php foreach ($periods as $label => $p): $nowRow = false; foreach ($grid[$label][$context['today']] ?? [] as $l) { $nowRow = $nowRow || $l['now']; } ?>
        <tr>
          <th scope="row"<?= $nowRow ? ' class="ui-timetable__today"' : '' ?>><?= bs2_e($label) ?><small><?= bs2_e($p['time']) ?></small></th>
<?php foreach ($days as $day): ?>
          <td><?php if (isset($grid[$label][$day])) { $cell($grid[$label][$day]); } else { echo '<span class="ui-slot ui-slot--free">No class</span>'; } ?></td>
<?php endforeach; ?>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="ui-narrow-block">
<?php
    ui_tabs(['label' => 'Days', 'items' => array_map(static fn(string $day): array => [
        'label' => (new DateTimeImmutable($day))->format('D'), 'href' => teacher_url('schedule', ['day' => $day]) . '#week', 'current' => $day === $chosen,
    ], $days)]);
    $count = count(array_filter($lessons, static fn(array $l): bool => $l['school_day'] === $chosen));
?>
    <h3 class="ui-day__title"><?= bs2_e(principal_day_label($chosen, 'long')) ?></h3>
    <p class="ui-day__sub"><?= $chosen === $context['today'] ? 'Today · ' : '' ?><?= $count ?> <?= $count === 1 ? 'lesson' : 'lessons' ?></p>
    <ol class="ui-lessons">
<?php foreach ($periods as $label => $p): $list = $grid[$label][$chosen] ?? []; ?>
      <li class="ui-lesson<?= $list === [] ? ' ui-lesson--free' : '' ?><?= array_filter($list, static fn(array $l): bool => $l['now']) !== [] ? ' ui-lesson--now' : '' ?>">
        <div class="ui-lesson__link">
          <span class="ui-lesson__when"><strong><?= bs2_e($label) ?></strong><small><?= bs2_e($p['time']) ?></small></span>
          <span class="ui-lesson__what"><?php if ($list === []) { echo '<span class="ui-text-muted">No class</span>'; } else { $cell($list); } ?></span>
        </div>
      </li>
<?php endforeach; ?>
    </ol>
  </div>
<?php
}
ui_card_end();

if ($open !== null) {
    $isToday = $open['school_day'] === $context['today'];
    try {
        $room = teacher_lesson_room($context['db'], $context, $open['session_id']);
    } catch (Throwable $error) {
        error_log('[teacher] Lesson room unavailable (' . get_class($error) . ').');
        $room = null;
    }
    $attendance = match ($open['state']) { 'finalized' => 'Saved', 'draft' => 'Not finished', default => 'Not saved yet' };
    ui_dialog_start(['id' => 'lesson-dialog', 'title' => $open['lesson_label'] . ', ' . bs2_class_label($open['class_ref']), 'return' => $here,
        'text' => (new DateTimeImmutable($open['school_day']))->format('l') . ', ' . $open['period_label'] . ' · ' . teacher_lesson_time($open)]);
    ui_facts(['Room' => $room ?? 'Not recorded', 'Students' => (string) $open['students'], 'Attendance' => $attendance], 't07-kv');
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => teacher_url('students', ['class' => $open['class_ref']]), 'label' => 'Open roster', 'variant' => 'secondary']);
    if ($isToday) {
        ui_link_button(['href' => teacher_url('attendance', ['session' => $open['session_id']]), 'label' => 'Take attendance']);
    }
    echo '</div>';
    ui_dialog_end();
}
teacher_page_end();
