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
 * no verified bell schedule exists (V2-08). Each lesson shows its class and the room of its timetable slot (D-051);
 * the description names the current school year from its dates ("2026–27", as on the parent pages), or the week when none is current.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_timetable.php';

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

// Room and school year are extras: without them the timetable still shows.
try {
    $rooms = teacher_lesson_rooms($context['db'], $context, array_column($lessons, 'session_id'));
    $year = timetable_year($context['db'], $context['school'], $context['today']);
} catch (Throwable $error) {
    error_log('[teacher] Rooms or school year unavailable (' . get_class($error) . ').');
    [$rooms, $year] = [[], null];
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
$cell = static function (array $list) use ($dayParam, $rooms): void {
    foreach ($list as $l) {
        echo '<div class="ui-slot' . ($l['now'] ? ' ui-slot--now' : '') . '">';
        if ($l['now']) {
            echo '<span class="ui-lesson__now">' . bs2_icon_svg('clock', null, 14) . 'Now</span>';
        }
        echo '<a href="' . bs2_e(teacher_url('schedule', ['day' => $dayParam, 'lesson' => $l['session_id']])) . '">' . bs2_e($l['lesson_label']) . '</a>';
        echo '<small>' . bs2_e(bs2_class_label($l['class_ref']) . (isset($rooms[$l['session_id']]) ? ' · ' . $rooms[$l['session_id']] : '')) . '</small></div>';
    }
};

teacher_page_start($context, 'Schedule', 'schedule', ['description' => $name . ' · ' . ($year !== null ? 'School year ' . substr((string) $year['begins'], 0, 4) . (substr((string) $year['begins'], 0, 4) === substr((string) $year['ends'], 0, 4) ? '' : '–' . substr((string) $year['ends'], 2, 2)) : principal_range_label($monday, $friday)), 'css' => ['css/bs2-teacher-schedule.css']]);
$lessonCount = static fn(int $n): string => $n . ($n === 1 ? ' lesson' : ' lessons');
if ($lessons === []) {
    ui_card_start(['title' => 'This week', 'id' => 'week', 'sub' => principal_range_label($monday, $friday) . ' · ' . $lessonCount(0)]);
    ui_state(['kind' => 'empty', 'title' => 'No lessons in your timetable', 'heading_level' => 3,
        'text' => ($next !== null ? 'Your next lesson is on ' . principal_day_label($next['school_day'], 'long') . ' at ' . teacher_clock($next['starts_at'], $next['timezone']) . '. ' : '')
            . 'Ask the principal if this is not right.']);
    ui_card_end();
} else {
    ui_card_start(['title' => 'This week', 'id' => 'week', 'class' => 'ui-wide-only', 'sub' => principal_range_label($monday, $friday) . ' · ' . $lessonCount(count($lessons))]);
?>
  <div class="ui-timetable">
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
<?php
    ui_card_end();
    // Phone (frame 120:9022): the day tabs under the page header, then one card for the chosen day with
    // Lesson block rows (116:13333, as on T-01). A lesson row opens the lesson dialog.
    $count = count(array_filter($lessons, static fn(array $l): bool => $l['school_day'] === $chosen));
    echo '<div class="ui-narrow-block t07-tabs">';
    ui_tabs(['label' => 'Days', 'items' => array_map(static fn(string $day): array => [
        'label' => (new DateTimeImmutable($day))->format('D'), 'href' => teacher_url('schedule', ['day' => $day]) . '#day-title', 'current' => $day === $chosen,
    ], $days)]);
    echo '</div>';
    ui_card_start(['title' => principal_day_label($chosen, 'long'), 'id' => 'day', 'class' => 'ui-narrow-block',
        'sub' => ($chosen === $context['today'] ? 'Today · ' : '') . $lessonCount($count)]);
?>
    <ol class="ui-lessons ui-teacher-day">
<?php foreach ($periods as $label => $p): $list = $grid[$label][$chosen] ?? []; $when = '<span class="ui-lesson__when"><strong>' . bs2_e($label) . '</strong><small>' . bs2_e($p['time']) . '</small></span>'; ?>
<?php if ($list === []): ?>
      <li class="ui-lesson ui-lesson--free"><div class="ui-lesson__link"><?= $when ?><span class="ui-lesson__what"><span class="ui-lesson__free">No class</span></span></div></li>
<?php else: foreach ($list as $l): ?>
      <li class="ui-lesson<?= $l['now'] ? ' ui-lesson--now' : '' ?>">
        <a class="ui-lesson__link" href="<?= bs2_e(teacher_url('schedule', ['day' => $dayParam, 'lesson' => $l['session_id']])) ?>"><?= $when ?>
          <span class="ui-lesson__what"><?= $l['now'] ? '<span class="ui-lesson__now">' . bs2_icon_svg('clock', null, 14) . 'Now</span>' : '' ?><strong><?= bs2_e($l['lesson_label']) ?></strong><small><?= bs2_e(bs2_class_label($l['class_ref']) . (isset($rooms[$l['session_id']]) ? ' · ' . $rooms[$l['session_id']] : '')) ?></small></span>
        </a>
      </li>
<?php endforeach; endif; ?>
<?php endforeach; ?>
    </ol>
<?php
    ui_card_end();
}

if ($open !== null) {
    $isToday = $open['school_day'] === $context['today'];
    $room = $rooms[$open['session_id']] ?? null;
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
