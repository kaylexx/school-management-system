<?php
declare(strict_types=1);

/*
 * P-04 Schedule (frames 118:3600 at 1440, 118:4357 at 390; specification "P-04 Schedule" and its
 * shared-room update 161:18901). One timetable at a time: a teacher, a class or a room; the choice
 * stays in the address. Adding or changing a lesson checks teacher, class, students and room before
 * saving and generates the lessons through the current term (portal/lib/principal_timetable.php).
 * ?add=1 opens the Add lesson panel; ?lesson=<slot> opens it with Change and Remove;
 * ?lesson=<slot>&remove=1 asks before removing. ?day=1..5 picks the day on phones.
 * Deviations, recorded in the V2-08 handoff:
 *  - Shared rooms (owner decision of 2026-12-18): a room clash offers "Allow a shared room?" (P-04 update
 *    161:18901: reason, first and last day, places) only when the room is confirmed for shared use (P-10)
 *    and both classes fit; otherwise the clash is refused with the reason. Teacher, class and student
 *    clashes are never shareable.
 *  - Calendar: when the school calendar reopens a day whose lessons were taken off (Codex's closure
 *    reconciliation), an alert offers Restore lessons, which runs timetable_sync().
 *  - Bell periods come from the schedule in force today (P-10, bell_schedule.php); without one the page says so
 *    and adds nothing. A period that does not run on a weekday shows "No period" there.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_timetable.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];

$kinds = ['teacher' => 'Teacher', 'class' => 'Class', 'room' => 'Room'];
$kind = is_string($_GET['view'] ?? null) && isset($kinds[$_GET['view']]) ? $_GET['view'] : 'teacher';
$entity = auth_positive_id($_GET['id'] ?? null);
$slotParam = auth_positive_id($_GET['lesson'] ?? null);
$panel = $slotParam !== null ? (isset($_GET['remove']) ? 'remove' : 'change') : (isset($_GET['add']) ? 'add' : null);
$errors = [];
$form = [];
$roomClash = null;
$shareAsked = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if (!in_array($action, ['save-lesson', 'remove-lesson', 'sync-lessons'], true) || !principal_csrf_valid('timetable', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        principal_page_start($context, 'Schedule', 'schedule');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open the schedule again and repeat the change.']);
        principal_page_end();
        exit;
    }
    $slot = auth_positive_id($_POST['slot'] ?? null);
    $version = (int) ($_POST['version'] ?? -1);
    $back = principal_url('schedule', ['view' => $kind, 'id' => $entity]);
    $form = array_map(static fn($v): string => is_string($v) ? $v : '', array_intersect_key($_POST, array_flip(['subject', 'teacher', 'class', 'day', 'period', 'room',
        'share_reason', 'share_first', 'share_last', 'clash_with', 'together'])));
    $shareAsked = ($_POST['share'] ?? null) === '1';
    $panel = $action === 'remove-lesson' ? 'remove' : ($slot !== null ? 'change' : 'add');
    $slotParam = $slot;
    try {
        if ($action === 'sync-lessons') {
            $sync = timetable_sync($db, $context, $version);
            principal_redirect($back . '#timetable', $sync['created'] === 1 ? '1 lesson was added back to the timetable.'
                : $sync['created'] . ' lessons were added back to the timetable.');
        }
        if ($action === 'remove-lesson') {
            if ($slot === null) {
                throw new SchoolScopeDenied();
            }
            $revoked = timetable_remove_lesson($db, $context, $slot, $version);
            principal_redirect($back . '#timetable', 'Lesson removed. ' . ($revoked === 1 ? '1 planned lesson was' : $revoked . ' planned lessons were')
                . ' taken off the timetable. Saved attendance stays.');
        }
        $saved = timetable_save_lesson($db, $context, $slot, $_POST, $version);
        principal_redirect($back . '#timetable', ($slot === null ? 'Lesson added: ' : 'Lesson changed: ') . $saved['name'] . ', ' . $saved['when'] . '. '
            . ($saved['lessons'] === 1 ? '1 lesson is' : $saved['lessons'] . ' lessons are') . ' planned to the end of the term.');
    } catch (InvalidArgumentException $error) {
        http_response_code(422);
        $errors[$shareAsked ? 'share' : 'form'] = $error->getMessage();
    } catch (TimetableConflict $error) {
        http_response_code(409);
        $errors[$error->kind === 'room' ? 'room' : 'form'] = $error->getMessage();
        if ($error->kind === 'room' && isset($error->detail['room'], $error->detail['with'])) {
            $roomClash = $error->detail;
        }
        $shareAsked = false;
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $errors['form'] = 'This change is not available to you.';
    } catch (Throwable $error) {
        error_log('[principal] Timetable change failed (' . get_class($error) . ').');
        http_response_code(503);
        $errors['form'] = 'Nothing was changed. Try again in a few minutes.';
    }
}

try {
    $view = timetable_view($db, $context);
} catch (Throwable $error) {
    error_log('[principal] Timetable unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Schedule', 'schedule');
    shell_state(['kind' => 'error', 'title' => 'Timetable not available', 'text' => 'We could not load the lessons. Try again in a few minutes.',
        'action' => ['href' => principal_url('schedule'), 'label' => 'Try again']]);
    principal_page_end();
    exit;
}
if ($view['state'] !== 'ready') {
    principal_page_start($context, 'Schedule', 'schedule');
    shell_state($view['state'] === 'no_year'
        ? ['kind' => 'unavailable', 'title' => 'Timetable not available', 'text' => 'The school year is not set up yet. The district office sets up the year and its terms.']
        : ['kind' => 'unavailable', 'title' => 'The school\'s periods are not confirmed yet',
            'text' => 'Lessons are planned in the school\'s bell periods. When the district default or your school\'s own periods for ' . $view['year']['year_name'] . ' are set (Administration, Bell periods), you can add lessons here.']);
    principal_page_end();
    exit;
}

// The people, classes and rooms to choose from, and the one shown.
$subjectsOf = [];
foreach ($view['assignments'] as $a) {
    $subjectsOf[(int) $a['teacher_id']][$a['subject_name']] = true;
}
$choices = match ($kind) {
    'teacher' => array_combine(array_map(static fn(array $t): int => (int) $t['teacher_id'], $view['teachers']), array_map(static fn(array $t): string =>
        timetable_teacher_name($t) . (isset($subjectsOf[(int) $t['teacher_id']]) ? ' · ' . implode(', ', array_keys($subjectsOf[(int) $t['teacher_id']])) : ''), $view['teachers'])),
    'class' => array_combine(array_map(static fn(array $c): int => (int) $c['class_id'], $view['classes']), array_map(static fn(array $c): string => 'Class ' . $c['class_name'], $view['classes'])),
    'room' => array_combine(array_map(static fn(array $r): int => (int) $r['room_id'], $view['rooms']), array_map(static fn(array $r): string => $r['room_name'], $view['rooms'])),
};
if ($entity === null || !isset($choices[$entity])) {
    $entity = $choices !== [] ? (int) array_key_first($choices) : null;
}
$field = ['teacher' => 'teacher_id', 'class' => 'class_id', 'room' => 'room_id'][$kind];
$shown = $entity === null ? [] : array_values(array_filter($view['slots'], static fn(array $s): bool => (int) $s[$field] === $entity));
$entityName = $entity !== null ? match ($kind) {
    'teacher' => explode(' · ', $choices[$entity])[0],
    default => $choices[$entity],
} : null;
$here = principal_url('schedule', ['view' => $kind, 'id' => $entity]);
$grid = [];
foreach ($shown as $s) {
    $grid[(int) $s['period_id']][(int) $s['weekday']][] = $s;
}
$time = static fn(array $p): string => ltrim((new DateTimeImmutable($p['starts_time']))->format('g:i'), '0') . '–' . ltrim((new DateTimeImmutable($p['ends_time']))->format('g:i'), '0');
$todayWeekday = (int) (new DateTimeImmutable($view['today']))->format('N');
$day = auth_positive_id($_GET['day'] ?? null);
$day = $day !== null && $day <= 5 ? $day : ($todayWeekday <= 5 ? $todayWeekday : 1);
$roomOf = static fn(array $s): string => $s['room_name'] !== null ? ' · ' . $s['room_name'] : '';
/** What a cell says under the subject, for the view in use. */
$detail = static fn(array $s): string => match ($kind) {
    'teacher' => 'Class ' . $s['class_name'] . $roomOf($s),
    'class' => $s['teacher_name'] . $roomOf($s),
    'room' => 'Class ' . $s['class_name'] . ' · ' . $s['teacher_name'],
};
$lessonUrl = static fn(array $s): string => principal_url('schedule', ['view' => $kind, 'id' => $entity, 'lesson' => $s['slot_id']]) . '#lesson-dialog';
$cell = static function (array $list) use ($detail, $lessonUrl): void {
    foreach ($list as $s) {
        echo '<div class="ui-slot"><a href="' . bs2_e($lessonUrl($s)) . '">' . bs2_e($s['subject_name']) . '</a><small>' . bs2_e($detail($s)) . '</small></div>';
    }
};

$alerts = [];
if (($notice = principal_flash()) !== null) {
    $alerts[] = ['kind' => 'success', 'title' => $notice];
}
$decisions = $view['decisions'];
// Keep lessons from a superseded bell schedule reachable without guessing a new time.
$visiblePeriods = array_column($view['periods'], null, 'period_id');
$pending = array_column(array_column($decisions, 'slot'), null, 'slot_id');
foreach ($view['slots'] as $lesson) {
    if (!isset($visiblePeriods[$lesson['period_id']]) && !isset($pending[$lesson['slot_id']])) {
        $decisions[] = ['kind' => 'period_changed', 'slot' => $lesson,
            'text' => 'This lesson is outside the current bell schedule.'];
    }
}
// The decision of each lesson, for the note in its Change panel.
$pending = [];
foreach ($decisions as $d) {
    $pending[(int) $d['slot']['slot_id']] = $d;
}
principal_page_start($context, 'Schedule', 'schedule', [
    'description' => 'School year ' . $view['year']['year_name'],
    'actions' => [['label' => 'Add lesson', 'href' => principal_url('schedule', ['view' => $kind, 'id' => $entity, 'add' => 1]) . '#lesson-dialog', 'variant' => 'primary']],
    'alerts' => $alerts,
    'css' => ['css/bs2-principal-schedule.css'],
]);

ui_card_start(['title' => 'Show timetable for', 'id' => 'show']);
// One form: the segmented control (library 3.5) and the select apply at once with script; Show without.
echo '<form method="get" action="' . bs2_e(principal_url('schedule')) . '#timetable" class="ui-schedule-pick" data-bs2-autosubmit>';
ui_segmented(['name' => 'view', 'legend' => 'Show timetable for', 'legend_hidden' => true, 'options' => $kinds, 'selected' => $kind]);
if ($choices !== []) {
    echo '<div class="ui-filters"><div class="ui-filters__select">';
    ui_select(['id' => 'id', 'name' => 'id', 'label' => $kinds[$kind], 'options' => $choices, 'selected' => $entity]);
    echo '</div></div>';
}
ui_button(['label' => 'Show', 'variant' => 'secondary']);
echo '</form>';
ui_card_end();

if ($decisions !== []) {
    $first = $decisions[0]['slot'];
    ui_alert(['kind' => 'warning', 'title' => count($decisions) === 1 ? '1 lesson needs a decision' : count($decisions) . ' lessons need a decision',
        'text' => $first['period_label'] . ' on ' . TIMETABLE_DAYS[(int) $first['weekday']] . ': ' . $decisions[0]['text'] . ' See the list below.']);
}

if ($view['reopened'] !== []) {
    $n = count($view['reopened']);
    ui_alert(['kind' => 'warning', 'id' => 'reopened', 'title' => $n === 1 ? 'The school calendar reopened 1 day' : 'The school calendar reopened ' . $n . ' days',
        'text' => 'Lessons on ' . implode(', ', array_map('timetable_day_label', array_slice($view['reopened'], 0, 3))) . ($n > 3 ? ' and more' : '')
            . ' were taken off when the day closed. Restore them to plan them again in the same periods.']);
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
    ui_csrf_input('csrf', principal_csrf_token('timetable'));
    echo '<input type="hidden" name="action" value="sync-lessons"><input type="hidden" name="version" value="' . (int) $view['version'] . '">';
    ui_button(['label' => 'Restore lessons', 'variant' => 'secondary']);
    echo '</form>';
}
if ($entity === null) {
    ui_card_start(['title' => $kinds[$kind], 'id' => 'timetable']);
    ui_state(['kind' => 'empty', 'heading_level' => 3] + match ($kind) {
        'teacher' => ['title' => 'No teachers yet', 'text' => 'Teachers of the school appear here when they are assigned to subjects and classes on their record.'],
        'class' => ['title' => 'No classes yet', 'text' => 'Classes of this school year appear here when the district office adds them.'],
        'room' => ['title' => 'No rooms yet', 'text' => 'Rooms appear here when the school\'s room list is confirmed.'],
    });
    ui_card_end();
} else {
    $count = count($shown);
    if ($shown !== []) {
        // Phones (118:4357): the day tabs sit between the alert and the card; the card is titled with the day.
        echo '<div class="ui-narrow-block p04-daytabs">';
        ui_tabs(['label' => 'Days', 'items' => array_map(static fn(int $n, string $name): array => [
            'label' => substr($name, 0, 3), 'href' => principal_url('schedule', ['view' => $kind, 'id' => $entity, 'day' => $n]) . '#timetable', 'current' => $n === $day,
        ], array_keys(TIMETABLE_DAYS), TIMETABLE_DAYS)]);
        echo '</div>';
    }
    ui_card_start(['title' => $entityName, 'id' => 'timetable', 'sub' => $count === 1 ? '1 lesson a week' : $count . ' lessons a week']);
    if ($shown === []) {
        ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No lessons yet', 'text' => match ($kind) {
            'teacher' => 'Add the first lesson for this teacher.',
            'class' => 'Add the first lesson for this class.',
            'room' => 'No lesson uses this room yet.',
        }]);
    } else {
?>
  <div class="ui-timetable ui-wide-only">
    <table class="ui-table ui-timetable__table">
      <caption class="bs2-visually-hidden">Weekly lessons of <?= bs2_e($entityName) ?>, by period and day.</caption>
      <thead><tr><th scope="col">Period<small>Time</small></th>
<?php foreach (TIMETABLE_DAYS as $n => $name): ?>
        <th scope="col"<?= $n === $todayWeekday ? ' class="ui-timetable__today"' : '' ?>><?= bs2_e($name) ?><small><?= $n === $todayWeekday ? 'Today' : '&#8203;' ?></small></th>
<?php endforeach; ?>
      </tr></thead>
      <tbody>
<?php foreach ($view['periods'] as $p): ?>
        <tr>
          <th scope="row"><?= bs2_e($p['period_label']) ?><small><?= bs2_e($time($p)) ?></small></th>
<?php foreach (TIMETABLE_DAYS as $n => $name): ?>
          <td><?php if (isset($grid[(int) $p['period_id']][$n])) { $cell($grid[(int) $p['period_id']][$n]); } elseif (!bell_has_day((int) $p['weekdays'], $n)) { echo '<span class="ui-slot ui-slot--free">No period</span>'; } else { echo '<span class="ui-slot ui-slot--free">No class</span>'; } ?></td>
<?php endforeach; ?>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="ui-narrow-block p04-day">
<?php
        $onDay = count(array_filter($shown, static fn(array $s): bool => (int) $s['weekday'] === $day));
?>
    <h3 class="ui-day__title"><?= bs2_e(TIMETABLE_DAYS[$day]) ?></h3>
    <p class="ui-day__sub"><?= $onDay === 1 ? '1 lesson' : $onDay . ' lessons' ?></p>
    <ol class="ui-lessons">
<?php foreach ($view['periods'] as $p): $list = $grid[(int) $p['period_id']][$day] ?? []; if ($list === [] && !bell_has_day((int) $p['weekdays'], $day)) { continue; } ?>
      <li class="ui-lesson<?= $list === [] ? ' ui-lesson--free' : '' ?>">
        <div class="ui-lesson__link">
          <span class="ui-lesson__when"><strong><?= bs2_e($p['period_label']) ?></strong><small><?= bs2_e($time($p)) ?></small></span>
          <span class="ui-lesson__what"><?php if ($list === []) { echo '<span class="ui-text-muted">No class</span>'; } else { $cell($list); } ?></span>
        </div>
      </li>
<?php endforeach; ?>
    </ol>
  </div>
<?php
    }
    ui_card_end();
}

if ($decisions === []) {
    ui_card_start(['title' => 'Needs a decision', 'id' => 'decisions', 'sub' => 'No lessons need a decision.']);
    ui_card_end();
} else {
    $subtitle = count($decisions) === 1 && $decisions[0]['kind'] === 'room_clash'
        ? 'Both lessons stay as they are until someone decides'
        : 'The lessons stay as they are until someone decides';
    ui_card_start(['title' => 'Needs a decision', 'id' => 'decisions', 'sub' => $subtitle]);
    echo '<ul class="ui-list p04-decisions">';
    foreach ($decisions as $d) {
        $s = $d['slot'];
        if ($d['kind'] === 'period_changed') {
            ui_list_row(['title' => $s['subject_name'] . ', Class ' . $s['class_name'],
                'detail' => TIMETABLE_DAYS[(int) $s['weekday']] . ', ' . $s['period_label'] . ' · ' . $time($s),
                'href' => $lessonUrl($s), 'status' => ['kind' => 'warning', 'label' => 'Choose a period']]);
            continue;
        }
        ui_list_row(['title' => $d['kind'] === 'room_clash' ? $s['room_name'] . ' is booked twice' : $s['room_name'] . ' is no longer in use',
            'detail' => TIMETABLE_DAYS[(int) $s['weekday']] . ', ' . $s['period_label'] . ' · ' . $s['subject_name'] . ', Class ' . $s['class_name'],
            'href' => principal_url('schedule', ['view' => $kind, 'id' => $entity, 'lesson' => $s['slot_id']]) . '#lesson-dialog',
            'status' => ['kind' => 'warning', 'label' => $d['kind'] === 'room_clash' ? 'Room clash' : 'Room closed']]);
    }
    echo '</ul>';
    ui_card_end();
}

// The Add lesson panel, the same panel with Change and Remove, and the remove question.
$open = null;
if ($slotParam !== null) {
    foreach ($view['slots'] as $s) {
        if ((int) $s['slot_id'] === $slotParam) {
            $open = $s;
        }
    }
    if ($open === null && $errors === []) {
        $panel = null;
        ui_alert(['kind' => 'info', 'title' => 'This lesson was removed or changed', 'text' => 'Look at the latest timetable.']);
    }
}
$hidden = static function (string $action, ?array $slot) use ($view): void {
    ui_csrf_input('csrf', principal_csrf_token('timetable'));
    echo '<input type="hidden" name="action" value="' . bs2_e($action) . '"><input type="hidden" name="version" value="' . (int) $view['version'] . '">';
    if ($slot !== null) {
        echo '<input type="hidden" name="slot" value="' . (int) $slot['slot_id'] . '">';
    }
};
if ($panel === 'remove' && $open !== null) {
    ui_dialog_start(['id' => 'lesson-dialog', 'title' => 'Remove this lesson?', 'return' => $here,
        'text' => $open['subject_name'] . ', Class ' . $open['class_name'] . ', ' . $open['period_label'] . ' on ' . TIMETABLE_DAYS[(int) $open['weekday']]
            . '. Planned lessons from today that have not started are taken off. Lessons that started and saved attendance stay.']);
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => 'Lesson not removed', 'text' => $errors['form']]);
    }
    echo '<form method="post" action="' . bs2_e($here) . '" class="p04-remove">';
    $hidden('remove-lesson', $open);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => principal_url('schedule', ['view' => $kind, 'id' => $entity, 'lesson' => $open['slot_id']]) . '#lesson-dialog', 'label' => 'Keep lesson', 'variant' => 'secondary']);
    ui_button(['label' => 'Remove lesson', 'variant' => 'danger']);
    echo '</div></form>';
    ui_dialog_end();
} elseif (($roomClash !== null && (int) ($roomClash['room']['shared_use_allowed'] ?? 0) === 1 && $roomClash['together'] <= (int) $roomClash['room']['places'])
    || ($shareAsked && isset($errors['share']))) {
    // "Allow a shared room?" (P-04 update 161:18901). The service checks eligibility, places and every other clash again.
    $roomRow = null;
    foreach ($view['rooms'] as $r) {
        if ((int) $r['room_id'] === (int) ($form['room'] ?? 0)) {
            $roomRow = $r;
        }
    }
    $with = $roomClash !== null ? $roomClash['with']['subject_name'] . ', Class ' . $roomClash['with']['class_name'] : mb_substr($form['clash_with'] ?? '', 0, 120);
    $together = $roomClash !== null ? (int) $roomClash['together'] : (int) ($form['together'] ?? 0);
    $periodName = '';
    foreach ($view['periods'] as $p) {
        if ((int) $p['period_id'] === (int) ($form['period'] ?? 0)) {
            $periodName = $p['period_label'];
        }
    }
    $ends = $view['year']['term']['ends'] ?? $view['year']['ends'];
    $us = static fn(string $day): string => (new DateTimeImmutable($day))->format('m/d/Y');
    // Frame 161:18901: "Room · Day, Period" under the title; Classes and "Students and places"; first and
    // last day side by side (MM/DD/YYYY in the help); the reason last, with the record note.
    $ownClass = '';
    foreach ($view['classes'] as $c) {
        if ((int) $c['class_id'] === (int) ($form['class'] ?? 0)) {
            $ownClass = 'Class ' . $c['class_name'];
        }
    }
    $otherClass = $roomClash !== null ? 'Class ' . $roomClash['with']['class_name']
        : (preg_match('/Class [^,]+$/', $with, $m) === 1 ? $m[0] : '');
    ui_dialog_start(['id' => 'lesson-dialog', 'title' => 'Allow a shared room?', 'return' => $here,
        'text' => ($roomRow['room_name'] ?? 'Room') . ' · ' . (TIMETABLE_DAYS[(int) ($form['day'] ?? 0)] ?? '') . ', ' . $periodName]);
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack p04-share">';
    ui_facts(array_filter(['Classes' => implode(' and ', array_filter([$ownClass, $otherClass])) ?: $with,
        'Students and places' => $together . ' of ' . (int) ($roomRow['places'] ?? 0)], static fn($v) => $v !== ''), 'p04-share__facts');
    if (isset($errors['share'])) {
        // The frame's two states; any other refusal keeps a plain title.
        $title = str_contains($errors['share'], 'places') ? ($roomRow['room_name'] ?? 'The room') . ' has too few places'
            : (preg_match('/\b(first|last) day\b|MM\/DD\/YYYY/', $errors['share']) === 1 ? 'Check the dates' : 'Shared use not allowed');
        ui_alert(['kind' => 'error', 'title' => $title, 'text' => $errors['share']]);
    }
    $hidden('save-lesson', $open);
    foreach (['subject', 'teacher', 'class', 'day', 'period', 'room'] as $key) {
        echo '<input type="hidden" name="' . $key . '" value="' . bs2_e($form[$key] ?? '') . '">';
    }
    echo '<input type="hidden" name="share" value="1"><input type="hidden" name="clash_with" value="' . bs2_e($with) . '">'
        . '<input type="hidden" name="together" value="' . $together . '">';
    echo '<div class="ui-form-pair">';
    ui_field(['id' => 'share_first', 'label' => 'First day', 'required' => true, 'placeholder' => 'MM/DD/YYYY', 'hint' => 'MM/DD/YYYY', 'inputmode' => 'numeric', 'maxlength' => 10,
        'value' => ($form['share_first'] ?? '') !== '' ? $form['share_first'] : $us($view['today'])]);
    ui_field(['id' => 'share_last', 'label' => 'Last day', 'required' => true, 'placeholder' => 'MM/DD/YYYY', 'hint' => 'MM/DD/YYYY', 'inputmode' => 'numeric', 'maxlength' => 10,
        'value' => ($form['share_last'] ?? '') !== '' ? $form['share_last'] : $us($ends)]);
    echo '</div>';
    ui_textarea(['id' => 'share_reason', 'label' => 'Reason', 'required' => true, 'maxlength' => 240, 'placeholder' => 'For example: joint reading project',
        'value' => $form['share_reason'] ?? '', 'hint' => 'Your name, the time and the reason are kept.']);
    echo '<div class="ui-dialog__actions">';
    $backParams = ['view' => $kind, 'id' => $entity] + ($open !== null ? ['lesson' => $open['slot_id']] : ['add' => 1]);
    ui_link_button(['href' => principal_url('schedule', $backParams) . '#lesson-dialog', 'label' => 'Choose another room', 'variant' => 'secondary']);
    ui_button(['label' => 'Allow shared use']);
    echo '</div></form>';
    ui_dialog_end();
} elseif ($panel === 'add' || ($panel === 'change' && $open !== null)) {
    $value = static fn(string $key, $fallback) => isset($form[$key]) && $form[$key] !== '' ? $form[$key] : $fallback;
    $default = $open ?? match ($kind) {
        'teacher' => ['teacher_id' => $entity],
        'class' => ['class_id' => $entity],
        'room' => ['room_id' => $entity],
    };
    // Side panel (notes 118:4959): header and actions with dividers, 440 px from the right.
    echo '<dialog class="ui-dialog ui-sidepanel p04-panel" id="lesson-dialog" aria-labelledby="lesson-dialog-title" open data-bs2-modal data-bs2-return="' . bs2_e(bs2_href($here)) . '">';
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-sidepanel__form">';
    echo '<div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="lesson-dialog-title">' . ($open !== null ? 'Change lesson' : 'Add lesson') . '</h2>'
        . '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e(bs2_href($here)) . '" aria-label="Close">' . bs2_icon_svg('close') . '</a></div>';
    echo '<div class="ui-sidepanel__body">';
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => $open !== null ? 'Lesson not changed' : 'Lesson not saved', 'text' => $errors['form']]);
    }
    $hidden('save-lesson', $open);
    ui_select(['id' => 'subject', 'label' => 'Subject', 'required' => true, 'placeholder' => 'Choose a subject',
        'options' => array_combine(array_map(static fn(array $s): int => (int) $s['subject_id'], $view['subjects']) ?: [0], array_map(static fn(array $s): string => $s['subject_name'], $view['subjects']) ?: ['No subjects yet']),
        'selected' => $value('subject', $default['subject_id'] ?? null)]);
    ui_select(['id' => 'teacher', 'label' => 'Teacher', 'required' => true, 'placeholder' => 'Choose a teacher',
        'options' => array_combine(array_map(static fn(array $t): int => (int) $t['teacher_id'], $view['teachers']) ?: [0], array_map('timetable_teacher_name', $view['teachers']) ?: ['No teachers yet']),
        'selected' => $value('teacher', $default['teacher_id'] ?? null)]);
    ui_select(['id' => 'class', 'label' => 'Class', 'required' => true, 'placeholder' => 'Choose a class',
        'options' => array_combine(array_map(static fn(array $c): int => (int) $c['class_id'], $view['classes']) ?: [0],
            array_map(static fn(array $c): string => 'Class ' . $c['class_name'] . ' · ' . (int) $c['students'] . ((int) $c['students'] === 1 ? ' student' : ' students'), $view['classes']) ?: ['No classes yet']),
        'selected' => $value('class', $default['class_id'] ?? null)]);
    echo '<div class="ui-sidepanel__pair">';
    ui_select(['id' => 'day', 'label' => 'Day', 'required' => true, 'options' => TIMETABLE_DAYS, 'selected' => $value('day', $default['weekday'] ?? $day)]);
    ui_select(['id' => 'period', 'label' => 'Period', 'required' => true,
        'options' => array_combine(array_map(static fn(array $p): int => (int) $p['period_id'], $view['periods']), array_map(static fn(array $p): string => $p['period_label'], $view['periods'])),
        'selected' => $value('period', $default['period_id'] ?? null)]);
    echo '</div>';
    ui_select(['id' => 'room', 'label' => 'Room', 'placeholder' => $view['rooms'] === [] ? 'No rooms confirmed yet' : 'No room',
        'options' => array_combine(array_map(static fn(array $r): int => (int) $r['room_id'], $view['rooms']) ?: [0],
            array_map(static fn(array $r): string => $r['room_name'] . ' · ' . (int) $r['places'] . ' places', $view['rooms']) ?: ['No rooms confirmed yet']),
        'selected' => $value('room', $default['room_id'] ?? null), 'disabled' => $view['rooms'] === []]);
    if ($open !== null && $errors === [] && isset($pending[$open['slot_id']])) {
        ui_alert(['kind' => 'warning', 'title' => 'Needs a decision', 'text' => $pending[$open['slot_id']]['text']]);
    }
    if (isset($errors['room'])) {
        // Why the clash cannot be shared: the room is not confirmed for shared use (P-10), or the classes do not fit.
        $why = '';
        if ($roomClash !== null) {
            $why = (int) ($roomClash['room']['shared_use_allowed'] ?? 0) !== 1
                ? ' ' . $roomClash['room']['room_name'] . ' is not confirmed for shared use.'
                : ' Together the classes have ' . (int) $roomClash['together'] . ' students, and ' . $roomClash['room']['room_name'] . ' has ' . (int) $roomClash['room']['places'] . ' places.';
        }
        ui_alert(['kind' => 'warning', 'title' => 'This room is already in use', 'text' => $errors['room'] . $why
            . (str_ends_with($errors['room'], 'Choose another room.') ? '' : ' Choose another room.')]);
    }
    echo '</div><div class="ui-sidepanel__actions">';
    if ($open !== null) {
        ui_link_button(['href' => principal_url('schedule', ['view' => $kind, 'id' => $entity, 'lesson' => $open['slot_id'], 'remove' => 1]) . '#lesson-dialog',
            'label' => 'Remove', 'variant' => 'quiet']);
    }
    ui_link_button(['href' => $here, 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => $open !== null ? 'Change lesson' : 'Add lesson']);
    echo '</div></form></dialog>';
}

principal_page_end();
