<?php
declare(strict_types=1);

/*
 * T-02 Take attendance (frames 120:13105 at 1440, 120:15703 at 390; notes 120:16495).
 * One save for the whole class through write_attendance_revision(): all marks are saved or none, and
 * a student without a mark stays without one. Owner policy of 2026-12-17: every save is a draft; once
 * every student has a mark the page asks "Make attendance final?" (the approved dialog component, as
 * ?final=1 so it works without JavaScript too), and only that confirmation makes the lesson final.
 * A final lesson is read only (DR-18): each row offers "Ask for a correction" (IB-36, V2-05 service).
 * A day the verified calendar closes is read only (teacher_day_status(), Codex's academic_day_status()).
 *
 * Without JavaScript the page is a plain form (Post/Redirect/Get). bs2-attendance.js adds search,
 * Mark all present (unmarked rows only), Reset, the unsaved-change counts and a save that keeps the
 * marks on the page when the connection fails. If someone saved first, the server loads their marks
 * and keeps the unsaved ones on the page (409), with JavaScript and without it.
 *
 * Record source: Manual, Not marked yet, Unsaved change, or Auto-marked for an absence confirmed from a T-03
 * Auto-absence suggestion (teacher_auto_marked()); an Auto-marked row is locked, as the frame and notes say ("Read only
 * until changing it works"), and the save keeps that absence. Deviation, recorded in the handoff: the "Leave without saving?" dialog covers
 * links in the page and the class and period choice, and the browser's own prompt covers the rest.
 *
 * V2-15: a final lesson of today with Absent students shows "Tell families". Nothing goes to families unless the
 * teacher chooses it there (owner rule); each text waits 30 minutes after the last save and goes only if the mark
 * is still Absent (comm_absence_confirm(), re-checked by tools/notify_worker.php).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/communications.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$fetch = ($_SERVER['HTTP_X_BS2_REQUEST'] ?? '') === 'fetch';
$sessionId = auth_positive_id($_GET['session'] ?? $_POST['session'] ?? null);
$classChoice = is_string($_GET['class'] ?? null) && $_GET['class'] !== '' ? $_GET['class'] : null;
$errors = [];
$posted = null;      // marks sent with a save that did not go through: shown again
$conflict = null;    // ['kind', 'title', 'text'] for the alert above the roster
$form = [];

/** JSON answer to the page's own script; never used for other pages. */
$answer = static function (int $status, array $body): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
$conflictText = static function (string $code, ?array $lesson) use ($context): array {
    return match ($code) {
        'finalized' => ['kind' => 'info', 'title' => 'Attendance was already taken',
            'text' => ($lesson !== null ? teacher_saved_by($lesson) . ' ' : '') . 'Ask the principal to correct a mark.'],
        'changed' => ['kind' => 'warning', 'title' => 'Someone saved this class first',
            'text' => 'Their marks are loaded. Your unsaved marks are still on this page: check them and save again.'],
        'not_started' => ['kind' => 'info', 'title' => 'This lesson has not started',
            'text' => 'You can take attendance once it has started. Nothing was saved.'],
        'closed' => ['kind' => 'info', 'title' => 'The school is closed on this day',
            'text' => 'Attendance is not taken on a closed day. Nothing was saved.'],
        'calendar_unconfirmed' => ['kind' => 'info', 'title' => 'Attendance cannot be made final yet',
            'text' => 'The school calendar for this day is not confirmed. Your marks stay saved as a draft; make them final once the district office confirms the calendar.'],
        default => ['kind' => 'info', 'title' => 'Attendance is taken on the day of the lesson',
            'text' => 'Nothing was saved. An earlier day can be completed only while your principal allows late finalization.'],
    };
};

/** "Saved by Alex Rivera at 9:20 AM." from the first final revision. */
function teacher_saved_by(array $lesson): string
{
    $by = $lesson['finalized_by'] ?? null;
    if ($by === null) {
        return '';
    }
    return 'Saved by ' . principal_person_name($by['firstName'], $by['surName']) . ' at ' . teacher_clock($by['changed_at'], $lesson['timezone']) . '.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if (!in_array($action, ['save-attendance', 'finalize-attendance', 'ask-correction', 'withdraw-correction', 'tell-families'], true)
        || !teacher_csrf_valid($action, $_POST['csrf'] ?? null) || $sessionId === null) {
        if ($fetch) {
            $answer(400, ['ok' => false, 'title' => 'This page has expired', 'text' => 'Your marks are still on this page. Copy them down, open the page again and repeat the change.']);
        }
        http_response_code(400);
        teacher_page_start($context, 'Take attendance', 'attendance');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open the class again and repeat the change.',
            'action' => ['href' => teacher_url('attendance'), 'label' => 'Take attendance']]);
        teacher_page_end();
        exit;
    }
    $back = teacher_url('attendance', ['session' => $sessionId]);
    try {
        if ($action === 'save-attendance') {
            $posted = is_array($_POST['mark'] ?? null) ? $_POST['mark'] : [];
            $result = teacher_save_attendance($db, $context, $sessionId, (int) ($_POST['revision'] ?? -1), $posted);
            $text = $result['marked'] . ' ' . ($result['marked'] === 1 ? 'student' : 'students') . ' marked at '
                . teacher_clock(gmdate('Y-m-d H:i:s'), $context['timezone']) . '. '
                . ($result['unmarked'] > 0
                    ? $result['unmarked'] . ' still ' . ($result['unmarked'] === 1 ? 'has' : 'have') . ' no mark. '
                    : 'Every student has a mark' . (teacher_day_status($db, (int) $context['school'], $result['school_day']) === 'open'
                        ? ': make attendance final when it is right. ' : '. It can be made final once the school calendar for the day is confirmed. '))
                . 'No message was sent.';
            teacher_flash('Attendance saved as a draft', $text);
            // A complete draft opens the confirmation at once; it can also be opened later from the save bar.
            $open = teacher_day_status($db, (int) $context['school'], $result['school_day']) === 'open';
            $next = $result['unmarked'] === 0 && $open ? teacher_url('attendance', ['session' => $sessionId, 'final' => 1]) . '#final-dialog' : $back;
            if ($fetch) {
                $answer(200, ['ok' => true, 'redirect' => $next]);
            }
            header('Location: ' . $next, true, 303);
            exit;
        }
        if ($action === 'finalize-attendance') {
            $result = teacher_finalize_attendance($db, $context, $sessionId, (int) ($_POST['revision'] ?? -1));
            teacher_redirect($back, 'Attendance is final', $result['marked'] . ' students at '
                . teacher_clock(gmdate('Y-m-d H:i:s'), $context['timezone']) . ': ' . $result['present'] . ' Present, ' . $result['late'] . ' Late, '
                . $result['absent'] . ' Absent. Only the principal can change a mark now. No message was sent.');
        }
        if ($action === 'tell-families') {
            $chosen = array_map('intval', array_filter((array) ($_POST['students'] ?? []), 'is_string'));
            try {
                $queued = comm_absence_confirm($db, $context, $sessionId, $chosen);
            } catch (CommInputInvalid) {
                throw new SchoolStateConflict('Choose at least one student whose family should be told.');
            } catch (SchoolStateConflict $e) {
                throw new SchoolStateConflict(match ($e->getMessage()) {
                    'already' => 'The family of one of these students was already told. Nothing more was queued.',
                    'not_absent' => 'One of these students is no longer Absent. Nothing was queued.',
                    default => 'Families can be told only after the final save. Nothing was queued.',
                });
            }
            $due = teacher_clock(comm_absence_due($db, $sessionId), $context['timezone']);
            teacher_redirect($back, 'Families will be told',
                $queued === 0 ? 'No family of these students chose text messages or has a phone number. Nothing will be sent as a text.'
                    : $queued . ($queued === 1 ? ' text message waits' : ' text messages wait') . ' until ' . $due . ' and goes only if the mark is still Absent.'
                        . (notify_is_simulated() ? ' Test environment: nothing is sent.' : ''));
        }
        if ($action === 'ask-correction') {
            $student = auth_positive_id($_POST['student'] ?? null) ?? throw new SchoolScopeDenied();
            $form = ['ask' => $student, 'mark' => $_POST['mark'] ?? null, 'reason' => $_POST['reason'] ?? ''];
            teacher_lesson_facts($db, $context, $sessionId);
            teacher_request_correction($db, (int) $context['viewer']['userID'], $sessionId, $student, $_POST['mark'] ?? null, $_POST['reason'] ?? null);
            teacher_redirect($back, 'Your request was sent to the principal', 'The saved mark stays until the principal decides. You can take the request back while it waits.');
        }
        $request = auth_positive_id($_POST['request'] ?? null) ?? throw new SchoolScopeDenied();
        teacher_lesson_facts($db, $context, $sessionId);
        teacher_withdraw_correction($db, (int) $context['viewer']['userID'], $request);
        teacher_redirect($back, 'Your request was taken back', 'The saved mark stays as it is.');
    } catch (InvalidArgumentException $error) {
        if ($fetch) {
            $answer(422, ['ok' => false, 'title' => 'Attendance not saved', 'text' => 'Your marks are still on this page. Check them and save again.']);
        }
        http_response_code(422);
        $errors[$action === 'ask-correction' ? (str_contains($error->getMessage(), 'reason') ? 'reason' : 'mark') : 'form'] = $error->getMessage();
    } catch (SchoolStateConflict $error) {
        http_response_code(409);
        $code = $error->getMessage();
        if (in_array($action, ['save-attendance', 'finalize-attendance'], true) && in_array($code, TEACHER_SAVE_CONFLICTS, true)) {
            try {
                $fresh = teacher_lesson($db, $context, $sessionId);
            } catch (Throwable) {
                $fresh = null;
            }
            $conflict = $conflictText($code, $fresh);
            if ($fetch) {
                $answer(409, ['ok' => false, 'code' => $code, 'title' => $conflict['title'], 'text' => $conflict['text'],
                    'revision' => $fresh['revision'] ?? null, 'state' => $fresh['state'] ?? null,
                    'saved' => $fresh !== null ? array_column($fresh['roster'], 'mark', 'student_id') : null]);
            }
        } else {
            $errors['form'] = $code !== '' ? $code : 'The lesson changed. Open it again.';
        }
    } catch (SchoolScopeDenied) {
        if ($fetch) {
            $answer(403, ['ok' => false, 'title' => 'You cannot open this class', 'text' => 'You can take attendance only for your own lessons.']);
        }
        $sessionId = -1; // answered below as the denied state, without saying whether the lesson exists
    } catch (Throwable $error) {
        error_log('[teacher] Attendance change failed (' . get_class($error) . ').');
        if ($fetch) {
            $answer(503, ['ok' => false, 'title' => 'Attendance not saved', 'text' => 'Your marks are still on this page. Check the connection and save again.']);
        }
        http_response_code(503);
        $errors['form'] = $action === 'save-attendance'
            ? 'Attendance not saved. Your marks are still on this page. Check the connection and save again.'
            : 'The request was not sent. Try again later.';
    }
}

// Which lesson: the one asked for, else today's lesson of the chosen class, else now or next today.
try {
    $today = teacher_lessons($db, $context, $context['today'], $context['today']);
} catch (Throwable $error) {
    error_log('[teacher] Lessons unavailable (' . get_class($error) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Take attendance', 'attendance');
    shell_state(['kind' => 'error', 'title' => 'Class list not available', 'text' => 'Nothing has been changed. Try again in a few minutes.',
        'action' => ['href' => teacher_url('attendance'), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
$denied = static function () use ($context): never {
    http_response_code(403);
    teacher_page_start($context, 'Take attendance', 'attendance');
    shell_state(['kind' => 'denied', 'title' => 'You cannot open this class', 'text' => 'You can take attendance only for your own lessons.',
        'action' => ['href' => teacher_url('overview'), 'label' => 'Go to overview']]);
    teacher_page_end();
    exit;
};
if ($sessionId === -1) {
    $denied();
}
if ($classChoice !== null) {
    $ofClass = array_values(array_filter($today, static fn(array $l): bool => $l['class_ref'] === $classChoice));
    $inClass = array_filter($ofClass, static fn(array $l): bool => $l['session_id'] === $sessionId);
    if ($ofClass !== [] && $inClass === []) {
        $pick = array_values(array_filter($ofClass, static fn(array $l): bool => $l['now'] || !$l['started']))[0] ?? $ofClass[0];
        $sessionId = $pick['session_id'];
    }
}
if ($sessionId === null) {
    $pick = array_values(array_filter($today, static fn(array $l): bool => $l['now']))[0]
        ?? array_values(array_filter($today, static fn(array $l): bool => !$l['started']))[0]
        ?? ($today !== [] ? $today[count($today) - 1] : null);
    $sessionId = $pick['session_id'] ?? null;
}
if ($sessionId === null) {
    teacher_page_start($context, 'Take attendance', 'attendance', ['description' => principal_day_label($context['today'], 'full')]);
    shell_state(['kind' => 'empty', 'title' => 'No lessons today', 'text' => 'Your reviewed lessons are listed in your schedule.',
        'action' => ['href' => teacher_url('schedule'), 'label' => 'Open schedule']]);
    teacher_page_end();
    exit;
}
try {
    $lesson = teacher_lesson($db, $context, $sessionId);
} catch (SchoolScopeDenied) {
    $denied();
} catch (SchoolStateConflict) {
    http_response_code(409);
    teacher_page_start($context, 'Take attendance', 'attendance');
    shell_state(['kind' => 'unavailable', 'title' => 'Class list not available', 'text' => 'The class list of this lesson is being checked by the school. Nothing has been changed.',
        'action' => ['href' => teacher_url('attendance'), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
} catch (Throwable $error) {
    error_log('[teacher] Lesson unavailable (' . get_class($error) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Take attendance', 'attendance');
    shell_state(['kind' => 'error', 'title' => 'Class list not available', 'text' => 'Nothing has been changed. Try again in a few minutes.',
        'action' => ['href' => teacher_url('attendance', ['session' => $sessionId]), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}

$final = $lesson['state'] === 'finalized';
$closed = $lesson['day_status'] === 'closed';
// A previous day is editable only under the Principal's open late-finalization permission on a confirmed open day.
$late = !$lesson['today'] && $lesson['school_day'] < $context['today'] && $lesson['late'] !== null && $lesson['day_status'] === 'open';
$editable = !$final && ($lesson['today'] || $late) && $lesson['started'] && !$closed;
// Every lesson keeps the frame layout: before it can be marked, and once saved (T-02 saved lesson), the controls show locked.
$showMarks = true;
// Saved marks a correction can still be asked for: one open request for a mark at a time.
$askable = [];
if ($final) {
    foreach ($lesson['roster'] as $r) {
        if ($r['mark'] !== null && !isset($lesson['waiting'][$r['student_id']])) {
            $askable[$r['student_id']] = principal_person_name($r['first_name'], $r['last_name']) . ' · saved as ' . principal_mark_label($r['mark']);
        }
    }
}
// A complete saved draft can be made final; the confirmation opens with ?final=1 (or again after a refused attempt).
$finalizable = $editable && $lesson['state'] === 'draft' && $lesson['complete'] && $lesson['day_status'] === 'open';
// Approved calendar policy: on a day without a confirmed calendar, drafts only, with the reason shown.
$unconfirmed = $editable && $lesson['day_status'] !== 'open';
$askFinal = $finalizable && $posted === null && (($_GET['final'] ?? null) === '1' || ($_POST['action'] ?? null) === 'finalize-attendance');
$here = teacher_url('attendance', ['session' => $sessionId]);
$byStudent = array_column($lesson['roster'], null, 'student_id');
// The marks on the page: what was sent with a save that did not go through, else the saved ones.
$shown = [];
foreach ($lesson['roster'] as $r) {
    $value = $posted !== null && $editable ? ($posted[$r['student_id']] ?? $posted[(string) $r['student_id']] ?? null) : null;
    $shown[$r['student_id']] = is_string($value) && in_array($value, ATTENDANCE_MARKS, true) ? $value : ($posted !== null && $editable && $value === '' ? null : $r['mark']);
    if (isset($lesson['auto'][$r['student_id']])) {
        $shown[$r['student_id']] = $r['mark']; // Auto-marked: read only
    }
}
$counts = ['present' => 0, 'late' => 0, 'absent' => 0, 'unmarked' => 0];
foreach ($shown as $m) {
    ++$counts[$m ?? 'unmarked'];
}
$dirty = count(array_filter($lesson['roster'], static fn(array $r): bool => $shown[$r['student_id']] !== $r['mark']));
$dayLessons = $lesson['today'] ? $today : teacher_lessons($db, $context, $lesson['school_day'], $lesson['school_day']);
$classOptions = [];
foreach ($dayLessons as $l) {
    $classOptions[$l['class_ref']] ??= bs2_class_label($l['class_ref']) . ' · ' . $l['lesson_label'];
}
$periodOptions = [];
foreach ($dayLessons as $l) {
    if ($l['class_ref'] === $lesson['class_ref']) {
        $periodOptions[$l['session_id']] = $l['period_label'] . ' · ' . teacher_lesson_time($l);
    }
}
$time = teacher_lesson_time($lesson);
$context_line = bs2_class_label($lesson['class_ref']) . ' · ' . $lesson['period_label'];

$alerts = array_values(array_filter([teacher_flash()]));
if ($conflict !== null) {
    $alerts[] = $conflict;
} elseif ($final) {
    // Said by the "Attendance is saved" card under the class picker (T-02 saved lesson).
} elseif ($closed) {
    $alerts[] = $conflictText('closed', null);
    $alerts[count($alerts) - 1]['text'] = 'Attendance is not taken on a closed day. The calendar is kept by the district office.';
} elseif ($late) {
    $alerts[] = ['kind' => 'info', 'title' => 'Late finalization allowed until ' . principal_day_label($lesson['late']['valid_until'], 'long'),
        'text' => principal_person_name($lesson['late']['granted_first'], $lesson['late']['granted_last']) . ' allowed you to complete this lesson of '
            . principal_day_label($lesson['school_day'], 'long') . ' and make it final. Reason: ' . $lesson['late']['reason']];
} elseif ($lesson['school_day'] > $context['today']) {
    $alerts[] = ['kind' => 'info', 'title' => 'This lesson is on ' . principal_day_label($lesson['school_day'], 'long'),
        'text' => 'Attendance is taken once the lesson has started.'];
} elseif (!$lesson['today']) {
    $alerts[] = ['kind' => 'info', 'title' => 'Attendance is taken on the day of the lesson',
        'text' => 'This lesson was on ' . principal_day_label($lesson['school_day'], 'long') . ' and was not made final. Only your principal can allow you to complete it and make it final late.'];
} elseif (!$lesson['started']) {
    $alerts[] = ['kind' => 'info', 'title' => 'This lesson starts at ' . teacher_clock($lesson['starts_at'], $lesson['timezone']),
        'text' => 'You can take attendance once it has started.'];
}
if ($unconfirmed && $conflict === null) {
    $alerts[] = $conflictText('calendar_unconfirmed', null);
    $alerts[count($alerts) - 1]['text'] = 'The school calendar for today is not confirmed, so attendance can be saved as a draft but not made final. Ask the school office if this lasts.';
}
if (isset($errors['form']) && !isset($form['ask'])) {
    $alerts[] = ['kind' => 'error', 'title' => $errors['form']];
}

teacher_page_start($context, 'Take attendance', 'attendance', [
    'description' => principal_day_label($lesson['school_day'], 'full'),
    'alerts' => $alerts,
    'css' => ['css/bs2-teacher-attendance.css'],
]);
?>
<?php ui_card_start(['class' => 'ui-lesson-pick']); ?>
  <form method="get" action="<?= bs2_e(teacher_url('attendance')) ?>" class="ui-lesson-pick__form" data-bs2-autosubmit data-bs2-guard>
<?php
ui_select(['id' => 'class', 'label' => 'Class', 'options' => $classOptions, 'selected' => $lesson['class_ref']]);
ui_select(['id' => 'session', 'label' => 'Period', 'options' => $periodOptions, 'selected' => (string) $sessionId]);
ui_button(['label' => 'Open', 'variant' => 'secondary']);
?>
  </form>
  <p class="ui-lesson-pick__note"><?= bs2_icon_svg('clock', null, 16) ?><span>Only your own classes and lessons are listed.</span></p>
<?php ui_card_end(); ?>
<?php
// T-02 saved lesson (DR-18): who saved it, when, the waiting requests, and one way to ask for a correction.
if ($final) {
    $by = $lesson['finalized_by'] ?? null;
    ui_card_start(['title' => 'Attendance is saved', 'sub' => 'Only the principal can change a saved mark', 'id' => 'saved', 'class' => 't02-saved']);
    ui_facts([
        'Saved by' => $by !== null ? principal_person_name($by['firstName'], $by['surName']) : null,
        'Saved at' => $by !== null ? teacher_clock($by['changed_at'], $lesson['timezone']) : null,
        'Corrections waiting' => (string) count($lesson['waiting']),
    ]);
    if ($askable !== []) {
        ui_link_button(['href' => teacher_url('attendance', ['session' => $sessionId, 'ask' => 'any']) . '#ask-dialog', 'label' => 'Ask for a correction', 'variant' => 'secondary']);
    } else {
        echo '<p class="ui-text-muted">Every saved mark already has a request waiting.</p>';
    }
    ui_card_end();
}
?>

<div class="ui-counts" aria-label="Attendance counts">
<?php foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'unmarked' => 'Unmarked'] as $key => $label): ?>
  <div class="ui-count ui-count--<?= $key ?>"><p class="ui-count__value" data-count="<?= $key ?>"><?= $counts[$key] ?></p><p class="ui-count__label"><?= $label ?></p></div>
<?php endforeach; ?>
</div>

<form id="attendance-form" method="post" action="<?= bs2_e($here) ?>" novalidate<?= $editable ? ' data-bs2-attendance' : '' ?>>
<?php
ui_csrf_input('csrf', teacher_csrf_token('save-attendance'));
echo '<input type="hidden" name="action" value="save-attendance"><input type="hidden" name="session" value="' . (int) $sessionId . '">'
    . '<input type="hidden" name="revision" value="' . (int) $lesson['revision'] . '" data-revision>';
$size = count($lesson['roster']);
ui_card_start(['title' => 'Class roster', 'id' => 'roster', 'class' => 'ui-roster-card', 'aside' => static function () use ($size): void {
    echo '<p class="ui-card__count">' . $size . ($size === 1 ? ' student' : ' students') . '</p>';
}]);
if ($lesson['roster'] === []) {
    ui_state(['kind' => 'empty', 'title' => 'No students in this class', 'text' => 'Ask the school office to add students to ' . bs2_class_label($lesson['class_ref']) . '.', 'heading_level' => 3]);
} else {
?>
<?php if (!$final): ?>
    <div class="ui-roster-tools">
      <div class="ui-field ui-roster-tools__search" data-bs2-js hidden>
        <label class="ui-field__label" for="roster-search">Search students</label>
        <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="roster-search" type="search" placeholder="Search by name or ID" autocomplete="off" aria-controls="roster-rows"></div>
      </div>
<?php if ($showMarks): ?>
      <div class="ui-roster-tools__actions" data-bs2-js hidden>
        <button class="ui-btn ui-btn--secondary" type="button" data-mark-all<?= $editable ? "" : " disabled" ?>><span class="ui-btn__label">Mark all present</span></button>
        <button class="ui-btn ui-btn--secondary" type="button" data-reset<?= $editable ? "" : " disabled" ?>><span class="ui-btn__label">Reset</span></button>
      </div>
<?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($showMarks && !$final): ?>
    <p class="ui-roster-note" data-fill-note><?= $counts['unmarked'] === 0 ? 'Every student has a mark. Mark all present changes nothing.' : 'Mark all present fills the ' . $counts['unmarked'] . ($counts['unmarked'] === 1 ? ' unmarked student' : ' unmarked students') . '. Marks already chosen stay.' ?></p>
<?php endif; ?>
    <div class="ui-roster" id="roster-rows">
      <div class="ui-roster__head" aria-hidden="true"><span>Student</span><span>Attendance mark</span><span>Record source</span></div>
<?php
    foreach ($lesson['roster'] as $r):
        $sid = $r['student_id'];
        $name = principal_person_name($r['first_name'], $r['last_name']);
        $mark = $shown[$sid];
        $changed = $mark !== $r['mark'];
        $waiting = $lesson['waiting'][$sid] ?? null;
        $auto = $editable && isset($lesson['auto'][$sid]);
        $off = $auto || !$editable; // locked row: an Auto-marked absence, a saved lesson, or a lesson that cannot be marked yet
?>
      <div class="ui-roster__row<?= $changed ? ' ui-roster__row--dirty' : '' ?>" data-roster-row data-name="<?= bs2_e(mb_strtolower($name, 'UTF-8') . ' ' . $sid) ?>" data-saved="<?= bs2_e($r['mark'] ?? '') ?>">
        <div class="ui-roster__student">
          <strong id="student-<?= $sid ?>"><?= bs2_e($name) ?><?= $final ? '<span class="bs2-visually-hidden">, saved as ' . bs2_e(principal_mark_label($mark)) . ($waiting !== null ? ', correction waiting' : '') . '</span>' : '' ?></strong>
<?php if (isset($lesson['no_sms'][$sid])): ?>
          <span class="ui-nosms"><?= bs2_icon_svg('message-off', null, 14) ?>No SMS</span>
<?php endif; ?>
        </div>
<?php if ($showMarks): ?>
        <fieldset class="ui-markset<?= $off ? ' ui-markset--locked' : '' ?>"<?= $final ? ' aria-hidden="true"' : ' aria-labelledby="student-' . $sid . '"' . ($off ? ' aria-describedby="source-' . $sid . '"' : '') ?><?= $editable ? '' : ' disabled' ?>>
<?php if ($auto): ?>
          <input type="hidden" name="mark[<?= $sid ?>]" value="absent">
<?php endif; ?>
<?php foreach (['present' => ['Present', 'check'], 'late' => ['Late', 'clock'], 'absent' => ['Absent', 'close'], '' => ['Unmarked', 'minus']] as $value => [$label, $icon]): ?>
          <label class="ui-markset__option ui-markset__option--<?= $value === '' ? 'unmarked' : $value ?>"><input type="radio" name="<?= $auto ? 'locked' : 'mark' ?>[<?= $sid ?>]" value="<?= $value ?>"<?= ($mark ?? '') === $value ? ' checked' : '' ?><?= $off ? ' disabled' : '' ?>><span><?= bs2_icon_svg($icon, null, 15) . $label ?></span></label>
<?php endforeach; ?>
        </fieldset>
<?php if ($final): ?>
        <span class="ui-roster__source" aria-hidden="true"><?= $waiting !== null ? 'Waiting' : 'Saved' ?></span>
<?php else: ?>
        <span class="ui-roster__source" id="source-<?= $sid ?>"<?= $auto ? '' : ' data-source' ?>><?= $auto ? 'Auto-marked<span class="bs2-visually-hidden">: read only until changing it works</span>' : ($changed ? 'Unsaved change' : ($mark === null ? 'Not marked yet' : 'Manual')) ?></span>
<?php endif; ?>
<?php endif; ?>
      </div>
<?php endforeach; ?>
      <p class="ui-roster__empty" data-no-results hidden>No students match your search.</p>
    </div>
<?php
}
ui_card_end();
?>
<?php if ($editable && $lesson['roster'] !== []): ?>
  <div class="ui-feedback" data-feedback></div>
  <template data-alert-icons><span data-kind="error"><?= bs2_icon_svg('alert-triangle') ?></span><span data-kind="warning"><?= bs2_icon_svg('alert-triangle') ?></span><span data-kind="info"><?= bs2_icon_svg('info') ?></span></template>
  <div class="ui-savebar ui-savebar--sticky" data-savebar>
    <p id="attendance-status" data-status><strong data-dirty-count><?= $dirty === 0 ? 'No unsaved changes' : $dirty . ($dirty === 1 ? ' unsaved change' : ' unsaved changes') ?></strong><small data-unmarked-count><?= $counts['unmarked'] === 0 ? 'Every student has a mark' : $counts['unmarked'] . ($counts['unmarked'] === 1 ? ' student without a mark' : ' students without a mark') ?></small></p>
    <div class="ui-savebar__actions">
<?php if ($finalizable): ?>
      <a class="ui-btn ui-btn--secondary" href="<?= bs2_e(teacher_url('attendance', ['session' => $sessionId, 'final' => 1])) ?>#final-dialog" data-final-link<?= $dirty > 0 ? ' hidden' : '' ?>>Make attendance final</a>
<?php endif; ?>
      <button class="ui-btn ui-btn--primary" type="submit" data-save><span class="ui-btn__spinner" aria-hidden="true" hidden></span><span class="ui-btn__label">Save attendance</span></button>
    </div>
  </div>
<?php elseif (!$final && !$editable): ?>
  <div class="ui-savebar">
    <p><strong>Nothing to save</strong><small><?= bs2_e($context_line) ?></small></p>
    <button class="ui-btn ui-btn--primary" type="button" disabled><span class="ui-btn__label">Save attendance</span></button>
  </div>
<?php endif; ?>
</form>
<?php
// Take-back forms sit outside the attendance form; each row's button names its form.
foreach ($lesson['waiting'] as $w) {
    if ((int) $w['requested_by'] !== (int) $context['viewer']['userID']) {
        continue;
    }
    echo '<form id="withdraw-' . (int) $w['correction_id'] . '" method="post" action="' . bs2_e($here) . '" hidden>';
    ui_csrf_input('csrf', teacher_csrf_token('withdraw-correction'));
    echo '<input type="hidden" name="action" value="withdraw-correction"><input type="hidden" name="session" value="' . (int) $sessionId . '">'
        . '<input type="hidden" name="request" value="' . (int) $w['correction_id'] . '"></form>';
}

// Tell families (V2-15): a final lesson of today with Absent students. Only what the teacher chooses is queued.
$absentees = $final && $lesson['today'] ? comm_absence_candidates($db, $context, (int) $sessionId) : [];
if ($absentees !== []) {
    $open = array_filter($absentees, static fn(array $a): bool => $a['notice'] === null && $a['families'] > 0);
    ui_card_start(['title' => 'Tell families', 'id' => 'tell', 'class' => 'ui-tell-card', 'sub' => 'Absent students of this lesson. Nothing is sent unless you choose']);
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
    ui_csrf_input('csrf', teacher_csrf_token('tell-families'));
    echo '<input type="hidden" name="action" value="tell-families"><input type="hidden" name="session" value="' . (int) $sessionId . '">';
    echo '<ul class="ui-list ui-tell">';
    foreach ($absentees as $student => $a) {
        echo '<li class="ui-list__row"><div class="ui-list__link">';
        $reach = $a['families'] === 0 ? 'No family account. Call the school office if needed.'
            : ($a['texts'] === 0 ? 'No family chose texts with a phone number: shown in the portal only.'
                : $a['texts'] . ($a['texts'] === 1 ? ' family gets' : ' families get') . ' a text message.');
        if ($a['notice'] !== null) {
            echo '<span class="ui-list__text"><strong>' . bs2_e($a['name']) . '</strong><small>Told at ' . bs2_e(teacher_clock($a['notice']['confirmed_at'], $context['timezone'])) . '</small></span>';
            ui_status(comm_counts_status($a['results']));
        } else {
            ui_checkbox(['id' => 'tell-' . $student, 'name' => 'students[]', 'value' => (string) $student, 'label' => $a['name'], 'description' => $reach,
                'checked' => $a['families'] > 0, 'disabled' => $a['families'] === 0]);
        }
        echo '</div></li>';
    }
    echo '</ul>';
    if ($open !== []) {
        echo '<p class="ui-text-muted">A text goes 30 minutes after the last save of this lesson, and only if the mark is still Absent then.</p>';
        if (notify_is_simulated()) {
            ui_alert(['kind' => 'info', 'title' => 'Test environment', 'text' => 'Messages are simulated. No SMS or email is sent.']);
        }
        echo '<div>';
        ui_button(['label' => 'Tell families', 'variant' => 'primary']);
        echo '</div>';
    }
    echo '</form>';
    ui_card_end();
}

if ($final || $lesson['corrections'] !== []) {
    ui_card_start(['title' => 'Correction requests', 'id' => 'requests', 'sub' => 'The principal decides. The old mark is always kept']);
    if ($lesson['corrections'] === []) {
        echo '<p class="ui-text-muted">You have not asked for a correction in this lesson.</p>';
    } else {
        echo '<ul class="ui-list">';
        foreach ($lesson['corrections'] as $c) {
            $status = match ($c['status']) {
                'waiting' => ['kind' => 'warning', 'label' => 'Waiting'],
                'applied' => ['kind' => 'success', 'label' => 'Corrected'],
                'declined' => ['kind' => 'neutral', 'label' => 'Not changed'],
                default => ['kind' => 'neutral', 'label' => 'Taken back'],
            };
            $who = principal_person_name($c['student_first'], $c['student_last']);
            $mine = $c['status'] === 'waiting' && (int) ($c['requested_by'] ?? 0) === (int) $context['viewer']['userID'];
            echo '<li class="ui-list__row"><div class="ui-list__link"><span class="ui-list__text"><strong>'
                . bs2_e($who . ': ' . principal_mark_label($c['previous_mark']) . ' to ' . principal_mark_label($c['requested_mark'])) . '</strong><small>'
                . bs2_e($c['reason'] . ($c['decision_note'] !== null && $c['decision_note'] !== '' ? ' · Principal: ' . $c['decision_note'] : '')) . '</small></span>';
            ui_status($status);
            if ($mine) {
                echo '<button class="ui-btn ui-btn--quiet" type="submit" form="withdraw-' . (int) $c['correction_id'] . '"><span class="ui-btn__label">Take back</span>'
                    . '<span class="bs2-visually-hidden"> the request for ' . bs2_e($who) . '</span></button>';
            }
            echo '</div></li>';
        }
        echo '</ul>';
    }
    ui_card_end();
}

// Ask for a correction (IB-36; T-02 saved lesson dialog): one student for each request, the saved mark said in words.
$askParam = $form['ask'] ?? $_GET['ask'] ?? null;
if ($final && $askParam !== null && $askable !== []) {
    $pick = auth_positive_id($askParam);
    $pick = $pick !== null && isset($askable[$pick]) ? $pick : null;
    ui_dialog_start(['id' => 'ask-dialog', 'title' => 'Ask for a correction', 'return' => $here,
        'text' => $context_line . ', ' . principal_day_label($lesson['school_day'], 'long')]);
    echo '<form method="post" action="' . bs2_e($here) . '" class="t02-ask" novalidate data-bs2-guard>';
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => $errors['form']]);
    }
    ui_csrf_input('csrf', teacher_csrf_token('ask-correction'));
    echo '<input type="hidden" name="action" value="ask-correction"><input type="hidden" name="session" value="' . (int) $sessionId . '">';
    ui_select(['id' => 'ask-student', 'name' => 'student', 'label' => 'Student', 'options' => $askable, 'selected' => $pick, 'required' => true]
        + ($pick === null ? ['placeholder' => 'Choose a student'] : []));
    $chosen = is_string($form['mark'] ?? null) ? $form['mark'] : null;
    // Right mark: a radio group with a label (Radio 157:7277), in the frame's order; nothing chosen in advance.
    echo '<fieldset class="ui-check-group t02-marks' . (isset($errors['mark']) ? ' ui-check--error" aria-describedby="mark-error' : '') . '"><legend class="ui-field__label">Right mark</legend><div class="ui-stack">';
    foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late'] as $value => $label) {
        echo '<div class="ui-check"><label class="ui-check__label" for="ask-mark-' . $value . '"><span class="ui-check__box"><input class="ui-check__input" type="radio" id="ask-mark-'
            . $value . '" name="mark" value="' . $value . '" required' . ($chosen === $value ? ' checked' : '') . (isset($errors['mark']) ? ' aria-invalid="true"' : '')
            . '></span><span class="ui-check__text">' . $label . '</span></label></div>';
    }
    echo '</div>' . (isset($errors['mark']) ? '<p class="ui-field__error" id="mark-error">' . bs2_icon_svg('alert-triangle', null, 16) . '<span>' . bs2_e($errors['mark']) . '</span></p>' : '') . '</fieldset>';
    ui_textarea(['id' => 'reason', 'name' => 'reason', 'label' => 'Reason', 'placeholder' => 'What happened?', 'hint' => 'Your principal reads this. Do not write health details.',
        'maxlength' => ATTENDANCE_REASON_MAX, 'required' => true, 'value' => is_string($form['reason'] ?? null) ? $form['reason'] : '', 'error' => $errors['reason'] ?? '']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here, 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Send request']);
    echo '</div></form>';
    ui_dialog_end();
}

// "Make attendance final?": the explicit confirmation (owner policy, 2026-12-17). Counts are the saved marks.
if ($askFinal) {
    $saved = array_count_values(array_map('strval', array_column($lesson['roster'], 'mark')));
    ui_dialog_start(['id' => 'final-dialog', 'title' => 'Make attendance final?', 'return' => $here,
        'text' => $context_line . ': ' . ($saved['present'] ?? 0) . ' Present, ' . ($saved['late'] ?? 0) . ' Late, ' . ($saved['absent'] ?? 0)
            . ' Absent. After this you cannot change a mark; the principal corrects mistakes.']);
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => $errors['form']]);
    }
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
    ui_csrf_input('csrf', teacher_csrf_token('finalize-attendance'));
    echo '<input type="hidden" name="action" value="finalize-attendance"><input type="hidden" name="session" value="' . (int) $sessionId . '">'
        . '<input type="hidden" name="revision" value="' . (int) $lesson['revision'] . '">';
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here, 'label' => 'Keep as draft', 'variant' => 'secondary']);
    ui_button(['label' => 'Make attendance final']);
    echo '</div></form>';
    ui_dialog_end();
}

if ($editable) {
?>
<dialog class="ui-dialog" id="reset-dialog" aria-labelledby="reset-dialog-title">
  <div class="ui-dialog__head"><h2 class="ui-dialog__title" id="reset-dialog-title">Reset the marks?</h2></div>
  <p class="ui-dialog__text" data-reset-text>Unsaved marks go back to the last saved ones.</p>
  <div class="ui-dialog__actions"><button class="ui-btn ui-btn--secondary" type="button" data-close>Keep marks</button><button class="ui-btn ui-btn--primary" type="button" data-confirm-reset>Reset marks</button></div>
</dialog>
<dialog class="ui-dialog" id="leave-dialog" aria-labelledby="leave-dialog-title">
  <div class="ui-dialog__head"><h2 class="ui-dialog__title" id="leave-dialog-title">Leave without saving?</h2></div>
  <p class="ui-dialog__text" data-leave-text>Your marks are not saved and will be lost.</p>
  <div class="ui-dialog__actions"><button class="ui-btn ui-btn--secondary" type="button" data-close>Keep marking</button><button class="ui-btn ui-btn--primary" type="button" data-confirm-leave>Leave</button></div>
</dialog>
<?php
}
teacher_page_end($lesson['roster'] !== [] ? ['bs2-attendance.js'] : []);
