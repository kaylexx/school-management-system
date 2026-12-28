<?php
declare(strict_types=1);

/*
 * P-10 Administration (frames 119:15878 at 1440, 119:16758 at 390): what a principal may set for one school.
 * - Rooms: places and shared-use eligibility, through Codex's principal_update_school_room(), with the
 *   confirmation reference that service requires. "Room saved: Lab 2 now has 30 places."
 * - Staff accounts: the school's verified staff (Codex's principal_verified_staff()); each row opens the teacher
 *   record, whose Account card turns the account off or on through principal_change_school_teacher_status().
 *   Invite staff opens the P-08 invitation panel (teachers are the only role a principal may ask for).
 * - Grading scale, School and "What you can do here": read only, and say who can change them.
 * - Bell periods (authorized design extension, owner decision 2026-12-18; V2-07 P-10 handoff §Bell periods):
 *   the schedule in force (district default or the school's own), planned changes, and "Plan school bell
 *   periods" (?bell=edit), which saves through bell_save_school_schedule() with the district authorization.
 * Deviations, recorded in the V2-07 P-10 handoff: Manage account and Turn off account live on the teacher
 * record (one place for the reason dialog); the room dialog has a Confirmation reference field, which
 * the service requires; Backup, security and system health are left out, as the frame says.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_administration.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_account.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$selfUrl = principal_url('administration');

try {
    $rooms = principal_rooms($db, $context);
} catch (Throwable $error) {
    error_log('[principal] Rooms unavailable (' . get_class($error) . ').');
    $rooms = null;
}
$roomId = filter_var($_POST['room'] ?? $_GET['room'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$room = null;
foreach ($rooms ?? [] as $r) {
    if ((int) $r['room_id'] === $roomId) {
        $room = $r;
    }
}
$roomForm = $room !== null ? ['places' => (string) $room['places'], 'shared' => (int) $room['shared_use_allowed'] === 1, 'approval' => ''] : null;
$roomError = null;
$roomFieldErrors = [];
$bellEdit = ($_GET['bell'] ?? null) === 'edit';
$bellForm = null;
$bellErrors = [];
$bellError = null;
/** The posted bell form, as strings only: at most BELL_MAX_PERIODS rows, days as numbers 1-5. */
$bellFromPost = static function (array $post): array {
    $rows = [];
    foreach (array_slice(is_array($post['periods'] ?? null) ? array_values($post['periods']) : [], 0, BELL_MAX_PERIODS) as $r) {
        $r = is_array($r) ? $r : [];
        $rows[] = ['name' => principal_form_text($r['name'] ?? null), 'kind' => ($r['kind'] ?? '') === 'break' ? 'break' : 'lesson',
            'starts' => principal_form_text($r['starts'] ?? null), 'ends' => principal_form_text($r['ends'] ?? null),
            'days' => array_values(array_unique(array_filter(array_map('intval', is_array($r['days'] ?? null) ? $r['days'] : []), static fn(int $d): bool => $d >= 1 && $d <= 5)))];
    }
    $out = ['periods' => $rows];
    foreach (['schedule_name', 'effective_from', 'approval_ref', 'reason'] as $k) {
        $out[$k] = principal_form_text($post[$k] ?? null);
    }
    return $out;
};
$blankRow = ['name' => '', 'kind' => 'lesson', 'starts' => '', 'ends' => '', 'days' => [1, 2, 3, 4, 5]];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $isBell = in_array($action, ['bell-save', 'bell-more', 'bell-cancel'], true);
    if ((!$isBell && $action !== 'room') || !principal_csrf_valid($isBell ? 'bell' : 'room', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        principal_page_start($context, 'Administration', 'administration');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open Administration again and repeat the change.']);
        principal_page_end();
        exit;
    }
    if ($isBell && $action === 'bell-cancel') {
        try {
            bell_cancel_school_schedule($db, $context, (int) ($_POST['schedule'] ?? 0));
            principal_redirect($selfUrl . '#bell-title', 'The planned change of bell periods was cancelled. The current periods continue.');
        } catch (TimetableConflict $error) {
            http_response_code(409);
            $bellError = $error->getMessage();
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $bellError = 'You cannot cancel this change. Only a change of your school\'s own periods can be cancelled here.';
        } catch (Throwable $error) {
            error_log('[principal] Bell change not cancelled (' . get_class($error) . ').');
            http_response_code(503);
            $bellError = 'The change was not cancelled. Try again in a few minutes.';
        }
    } elseif ($isBell) {
        $bellEdit = true;
        $bellForm = $bellFromPost($_POST);
        if ($action === 'bell-more') {
            for ($i = 0; $i < 2 && count($bellForm['periods']) < BELL_MAX_PERIODS; ++$i) {
                $bellForm['periods'][] = $blankRow;
            }
        } else {
            try {
                $saved = bell_save_school_schedule($db, $context, $bellForm);
                principal_redirect($selfUrl . '#bell-title', 'Bell periods planned from ' . principal_day_label($saved['from'], 'full') . '. '
                    . ($saved['moved'] === 0 ? 'No weekly lesson needed to move.' : ($saved['moved'] === 1 ? '1 weekly lesson moves' : $saved['moved'] . ' weekly lessons move') . ' to the new times.'));
            } catch (BellScheduleInvalid $error) {
                http_response_code(422);
                $bellErrors[$error->field] = $error->getMessage();
            } catch (TimetableConflict $error) {
                http_response_code(409);
                $bellError = $error->getMessage();
            } catch (SchoolScopeDenied) {
                http_response_code(403);
                $bellError = 'You cannot set bell periods for this school. Sign in again, or ask the district administration.';
            } catch (Throwable $error) {
                error_log('[principal] Bell periods not saved (' . get_class($error) . ').');
                http_response_code(503);
                $bellError = 'The bell periods were not saved. Try again in a few minutes.';
            }
        }
    } elseif ($room === null) {
        http_response_code(404);
        $roomError = 'This room is not in use at your school any more.';
    } else {
        $roomForm = [
            'places' => principal_form_text($_POST['places'] ?? null),
            'shared' => ($_POST['shared_use_allowed'] ?? null) === '1',
            'approval' => principal_form_text($_POST['approval'] ?? null),
        ];
        $places = filter_var(trim($roomForm['places']), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        if ($places === false) {
            $roomFieldErrors['places'] = 'Enter a number of places from 1 to 10,000.';
        }
        if (preg_match('/\A[A-Za-z0-9._:-]{1,96}\z/', trim($roomForm['approval'])) !== 1) {
            $roomFieldErrors['approval'] = 'Enter the reference using letters, numbers, dots, underscores, colons or hyphens.';
        }
        if ($roomFieldErrors !== []) {
            http_response_code(422);
        } else {
            try {
                principal_update_school_room($db, (int) $context['viewer']['userID'], (int) ($_SESSION['auth_epoch'] ?? -1), (int) $room['room_id'],
                    $places, $roomForm['shared'], trim($roomForm['approval']));
                principal_redirect($selfUrl . '#rooms-title', 'Room saved: ' . $room['room_name'] . ' now has ' . number_format($places) . ' places'
                    . ($roomForm['shared'] ? ' and may be shared.' : '.'));
            } catch (InvalidArgumentException $error) {
                http_response_code(422);
                $roomError = $error->getMessage();
            } catch (SchoolStateConflict $error) {
                http_response_code(409);
                $roomError = $error->getMessage() . ' Lessons in this room are on the Schedule.';
            } catch (SchoolScopeDenied) {
                http_response_code(403);
                $roomError = 'You cannot change this room now. Sign in again, or ask the district administration.';
            } catch (Throwable $error) {
                error_log('[principal] Room not saved (' . get_class($error) . ').');
                http_response_code(503);
                $roomError = 'The room was not saved. Try again in a few minutes.';
            }
        }
    }
}

try {
    $facts = principal_administration_facts($db, $context, (int) ($_SESSION['auth_epoch'] ?? -1));
} catch (Throwable $error) {
    error_log('[principal] School facts unavailable (' . get_class($error) . ').');
    $facts = null;
}
try {
    $bell = principal_bell_view($db, $context);
} catch (Throwable $error) {
    error_log('[principal] Bell periods unavailable (' . get_class($error) . ').');
    $bell = null;
}
$schoolPlanned = $bell === null ? [] : array_values(array_filter($bell['planned'], static fn(array $b): bool => $b['school_id'] !== null));
if ($bellEdit && $bellForm === null) {
    // Start from the periods in force today, so a school changes only what differs.
    $bellForm = ['schedule_name' => '', 'effective_from' => '', 'approval_ref' => '', 'reason' => '', 'periods' => []];
    foreach ($bell['periods'] ?? [] as $p) {
        $bellForm['periods'][] = ['name' => $p['period_label'], 'kind' => $p['period_kind'], 'starts' => substr($p['starts_time'], 0, 5),
            'ends' => substr($p['ends_time'], 0, 5), 'days' => array_values(array_filter([1, 2, 3, 4, 5], static fn(int $d): bool => bell_has_day((int) $p['weekdays'], $d)))];
    }
    while (count($bellForm['periods']) < min(BELL_MAX_PERIODS, max(4, count($bell['periods'] ?? []) + 1))) {
        $bellForm['periods'][] = $blankRow;
    }
}
try {
    $staff = principal_verified_staff($db, (int) $context['viewer']['userID'], (int) ($_SESSION['auth_epoch'] ?? -1), timetable_today());
} catch (Throwable $error) {
    error_log('[principal] Staff accounts unavailable (' . get_class($error) . ').');
    $staff = null;
}

principal_page_start($context, 'Administration', 'administration', [
    'description' => $bellEdit ? 'Plan school bell periods' : 'Settings for ' . $context['school_name'],
    'css' => ['css/bs2-principal-directory.css'],
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
]);
?>
<?php
if ($bellEdit && $bellForm !== null):
    // Plan school bell periods: an authorized design extension of P-10, built from the library's field,
    // select, choice chips and buttons. Rows are numbered; "Add two rows" posts back without saving.
    $us = static fn(string $day): string => (new DateTimeImmutable($day))->format('m/d/Y');
    ui_card_start(['title' => 'Plan school bell periods', 'id' => 'bell-form',
        'sub' => 'Your school\'s own periods need an authorization from the district office. They start on the first day you choose.']);
    if ($bellError !== null || isset($bellErrors['periods'])) {
        ui_alert(['kind' => 'error', 'title' => 'The bell periods were not saved', 'text' => $bellError ?? $bellErrors['periods']]);
    }
    echo '<form method="post" action="' . bs2_e($selfUrl) . '" class="ui-stack" novalidate>';
    ui_csrf_input('csrf', principal_csrf_token('bell'));
    echo '<div class="ui-bell-head">';
    ui_field(['id' => 'schedule_name', 'label' => 'Name', 'required' => true, 'maxlength' => 60, 'value' => $bellForm['schedule_name'],
        'hint' => 'For example: Winter bell periods', 'error' => $bellErrors['schedule_name'] ?? '']);
    ui_field(['id' => 'effective_from', 'label' => 'First day', 'required' => true, 'maxlength' => 10, 'inputmode' => 'numeric', 'placeholder' => 'MM/DD/YYYY',
        'value' => $bellForm['effective_from'], 'hint' => 'Tomorrow or later, in this school year' . ($bell['year'] !== null ? ' (ends ' . $us($bell['year']['ends']) . ')' : ''),
        'error' => $bellErrors['effective_from'] ?? '']);
    if (($bell['mode'] ?? 'registered') !== 'registered') {
        ui_field(['id' => 'approval_ref', 'label' => 'District authorization reference', 'required' => true, 'maxlength' => 96, 'autocomplete' => 'off',
            'value' => $bellForm['approval_ref'], 'error' => $bellErrors['approval_ref'] ?? '', 'hint' => 'The reference of the district office\'s approval.']);
    } else {
        // D-057: the save uses the district exception that covers the first day; nothing is typed.
        $exceptionText = ($bell['authorizations'] ?? []) === []
            ? 'The district office has not given your school an exception. Ask it for one first.'
            : 'The district office lets your school use its own bell periods ' . implode('; ', array_map(static fn(array $a): string =>
                'from ' . $us($a['valid_from']) . ' to ' . $us($a['valid_until']), $bell['authorizations'])) . '. Choose a first day inside it.';
        echo '<div class="ui-field"><p class="ui-field__label">District exception</p><p class="ui-field__hint">' . bs2_e($exceptionText) . '</p>';
        if (isset($bellErrors['approval_ref'])) {
            echo '<p class="ui-field__error">' . bs2_icon_svg('alert-triangle', null, 16) . '<span>' . bs2_e($bellErrors['approval_ref']) . '</span></p>';
        }
        echo '</div>';
    }
    ui_field(['id' => 'reason', 'label' => 'Reason', 'required' => true, 'maxlength' => 240, 'value' => $bellForm['reason'],
        'hint' => 'Your name, the time and the reason are recorded.', 'error' => $bellErrors['reason'] ?? '']);
    echo '</div>';
    foreach ($bellForm['periods'] as $i => $r) {
        $n = $i + 1;
        $err = static fn(string $k): string => $bellErrors["period_{$i}_$k"] ?? '';
        echo '<fieldset class="ui-bell-row"><legend class="ui-bell-row__legend">Period or break ' . $n . '</legend><div class="ui-bell-row__fields">';
        ui_field(['id' => "period_{$i}_name", 'name' => "periods[$i][name]", 'label' => 'Name', 'maxlength' => 32, 'value' => $r['name'], 'error' => $err('name')]);
        ui_select(['id' => "period_{$i}_kind", 'name' => "periods[$i][kind]", 'label' => 'Kind', 'options' => ['lesson' => 'Lesson', 'break' => 'Break'],
            'selected' => $r['kind'], 'error' => $err('kind')]);
        ui_field(['id' => "period_{$i}_starts", 'name' => "periods[$i][starts]", 'label' => 'Starts', 'maxlength' => 5, 'inputmode' => 'numeric', 'placeholder' => 'HH:MM',
            'value' => $r['starts'], 'error' => $err('starts')]);
        ui_field(['id' => "period_{$i}_ends", 'name' => "periods[$i][ends]", 'label' => 'Ends', 'maxlength' => 5, 'inputmode' => 'numeric', 'placeholder' => 'HH:MM',
            'value' => $r['ends'], 'error' => $err('ends')]);
        echo '</div><fieldset class="ui-choice" id="period_' . $i . '_days"' . ($err('days') !== '' ? ' aria-describedby="period_' . $i . '_days-error"' : '')
            . '><legend>Days</legend><div class="ui-choice__options">';
        foreach (BELL_DAY_NAMES as $d => $dayName) {
            echo '<label class="ui-choice__option"><input type="checkbox" name="periods[' . $i . '][days][]" value="' . $d . '"'
                . (in_array($d, $r['days'], true) ? ' checked' : '') . ' aria-label="' . bs2_e($dayName) . '"><span>' . bs2_e(substr($dayName, 0, 3)) . '</span></label>';
        }
        echo '</div>';
        if ($err('days') !== '') {
            echo '<p class="ui-field__error" id="period_' . $i . '_days-error">' . bs2_icon_svg('alert-triangle', null, 16) . '<span>' . bs2_e($err('days')) . '</span></p>';
        }
        echo '</fieldset></fieldset>';
    }
    echo '<p class="ui-text-muted">Times are 24-hour, for example 13:05. Leave a row empty to leave it out. From the first day, weekly lessons move to the period with the same name; if a period that lessons use is missing, nothing is saved and the lessons are named.</p>';
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $selfUrl . '#bell-title', 'label' => 'Cancel', 'variant' => 'secondary']);
    if (count($bellForm['periods']) < BELL_MAX_PERIODS) {
        echo '<button type="submit" name="action" value="bell-more" class="' . bs2_e(bs2_button_class(['variant' => 'secondary'])) . '">' . bs2_button_inner(['label' => 'Add two rows']) . '</button>';
    }
    echo '<button type="submit" name="action" value="bell-save" class="' . bs2_e(bs2_button_class([])) . '">' . bs2_button_inner(['label' => 'Plan bell periods']) . '</button>';
    echo '</div></form>';
    ui_card_end();
    principal_page_end();
    exit;
endif;
?>
<div class="ui-grid ui-grid--main-aside-wide ui-p10">
  <div class="ui-stack">
<?php
// Staff accounts (frame 119:15878): a table of four, name with email, role, account chip and Manage.
$shown = $staff === null ? [] : array_slice($staff, 0, 4);
ui_card_start(['title' => 'Staff accounts', 'id' => 'staff',
    'sub' => $staff === null ? '' : 'Showing ' . count($shown) . ' of ' . count($staff) . ' ' . (count($staff) === 1 ? 'account' : 'accounts')]);
if ($staff === null) {
    ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Staff accounts not available',
        'text' => 'We could not load the accounts. The other settings still work.', 'action' => ['href' => $selfUrl, 'label' => 'Try again']]);
} elseif ($staff === []) {
    ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No teachers yet', 'text' => 'Teachers appear here when the district office confirms that they work at your school.']);
} else {
    try {
        $emails = principal_staff_emails($db, array_column($shown, 'userID'));
    } catch (Throwable $error) {
        error_log('[principal] Staff emails unavailable (' . get_class($error) . ').');
        $emails = [];
    }
    echo '<div class="ui-worktable ui-dirtable ui-dirtable--staff" role="table" aria-label="Staff accounts">'
        . '<div role="rowgroup"><div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Name</span><span role="columnheader">Role</span>'
        . '<span role="columnheader">Account</span><span role="columnheader" class="ui-end">Actions</span></div></div><div role="rowgroup">';
    foreach ($shown as $t) {
        $name = principal_person_name($t['firstName'], $t['surName']);
        $href = principal_url('teacher', ['id' => $t['userID']]);
        $email = $emails[(int) $t['userID']] ?? '';
        echo '<div class="ui-worktable__row" role="row"><span role="rowheader" class="ui-dirtable__person"><span class="bs2-avatar" aria-hidden="true">'
            . bs2_e(bs2_initials_text($name)) . '</span><span class="ui-worktable__name"><strong>' . bs2_e($name) . '</strong>'
            . ($email !== '' ? '<small>' . bs2_e($email) . '</small>' : '') . '</span></span><span role="cell">Teacher</span><span role="cell">';
        ui_status((int) $t['account_disabled'] === 1 ? ['kind' => 'neutral', 'label' => 'Turned off', 'icon' => 'info'] : ['kind' => 'success', 'label' => 'Active']);
        echo '</span><span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="' . bs2_e($href) . '">Manage<span class="bs2-visually-hidden"> '
            . bs2_e($name) . '</span></a></span></div>';
    }
    echo '</div></div>';
    // Phones (frame 119:16758): the same four accounts as a list with name, role, chip and arrow.
    echo '<ul class="ui-list ui-dirlist">';
    foreach ($shown as $t) {
        ui_list_row(['title' => principal_person_name($t['firstName'], $t['surName']), 'detail' => 'Teacher', 'href' => principal_url('teacher', ['id' => $t['userID']]),
            'status' => (int) $t['account_disabled'] === 1 ? ['kind' => 'neutral', 'label' => 'Turned off', 'icon' => 'info'] : ['kind' => 'success', 'label' => 'Active']]);
    }
    echo '</ul>';
}
echo '<div class="ui-card__foot">';
ui_link_button(['href' => principal_url('teachers', ['invite' => 1]) . '#invite-dialog', 'label' => 'Invite staff', 'variant' => 'secondary']);
echo '</div>';
ui_card_end();

// Rooms.
ui_card_start(['title' => 'Rooms', 'id' => 'rooms', 'sub' => 'Shared use needs scheduling permission and a clash check']);
if ($rooms === null) {
    ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Rooms not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => $selfUrl, 'label' => 'Try again']]);
} elseif ($rooms === []) {
    ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No rooms yet', 'text' => 'The district office adds the rooms of your school.']);
} else {
    echo '<ul class="ui-list">';
    foreach ($rooms as $r) {
        ui_list_row(['title' => $r['room_name'], 'detail' => number_format((int) $r['places']) . ' places',
            'href' => principal_url('administration', ['room' => $r['room_id']]) . '#room-dialog',
            'status' => (int) $r['shared_use_allowed'] === 1 ? ['kind' => 'success', 'label' => 'Shared use allowed'] : null]);
    }
    echo '</ul>';
}
ui_card_end();

// Bell periods (authorized design extension, owner decision 2026-12-18).
$cur = $bell['current'] ?? null;
ui_card_start(['title' => 'Bell periods', 'id' => 'bell',
    'sub' => $cur === null ? 'Lessons are planned in these periods' : ($cur['source'] === 'school' ? $cur['schedule_name'] . ', your school\'s own periods' : $cur['schedule_name'] . ', the district default'),
    'aside' => $cur !== null ? static fn() => ui_status($cur['source'] === 'school' ? ['kind' => 'info', 'label' => 'School periods'] : ['kind' => 'neutral', 'label' => 'District default']) : null]);
if ($bellError !== null) {
    ui_alert(['kind' => 'error', 'title' => 'The change was not saved', 'text' => $bellError]);
}
if ($bell === null) {
    ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Bell periods not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => $selfUrl, 'label' => 'Try again']]);
} elseif ($cur === null) {
    ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No bell periods yet',
        'text' => 'The district office sets the default bell periods. With its authorization you can plan your school\'s own periods.']);
} else {
    $timeOf = static fn(array $p): string => bell_time_label($p['starts_time']) . '–' . bell_time_label($p['ends_time']);
    echo '<div class="ui-stack"><div class="ui-table-wrap"><table class="ui-table ui-table--stack"><caption class="bs2-visually-hidden">Bell periods in force today</caption>'
        . '<thead><tr><th scope="col">Period</th><th scope="col">Time</th><th scope="col">Days</th></tr></thead><tbody>';
    foreach ($bell['periods'] as $p) {
        echo '<tr><th scope="row">' . bs2_e($p['period_label']);
        if ($p['period_kind'] === 'break') {
            echo ' ';
            ui_status(['kind' => 'neutral', 'label' => 'Break']);
        }
        echo '</th><td data-label="Time">' . bs2_e($timeOf($p)) . '</td><td data-label="Days">' . bs2_e(bell_days_label((int) $p['weekdays'])) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    ui_facts(array_filter(['In force since' => principal_day_label($cur['effective_from'], 'full'),
        // Generated exception references (D-057) mean nothing to read; name the exception instead.
        'Authorization' => $cur['source'] === 'school' && $cur['approval_ref'] !== 'pre-043'
            ? (str_starts_with((string) $cur['approval_ref'], 'exception-') ? 'District exception' : $cur['approval_ref']) : null]));
}
if ($bell !== null && $bell['planned'] !== []) {
    echo $cur === null ? '<div class="ui-stack">' : '';
    echo '<ul class="ui-list">';
    foreach ($bell['planned'] as $b) {
        ui_list_row(['title' => 'From ' . principal_day_label($b['effective_from'], 'full') . ': ' . $b['schedule_name'],
            'detail' => ($b['school_id'] !== null ? 'Your school\'s own periods' : 'District default') . ' · ' . count(array_filter($b['periods'], static fn(array $p): bool => $p['period_kind'] === 'lesson')) . ' lesson periods',
            'status' => ['kind' => 'info', 'label' => 'Planned']]);
    }
    echo '</ul>';
}
if ($bell !== null && ($cur !== null || $bell['planned'] !== [])) {
    echo '</div>';
}
if ($bell !== null && $bell['year'] !== null) {
    echo '<div class="ui-card__foot ui-bell-foot">';
    if ($schoolPlanned !== []) {
        echo '<form method="post" action="' . bs2_e($selfUrl) . '">';
        ui_csrf_input('csrf', principal_csrf_token('bell'));
        echo '<input type="hidden" name="action" value="bell-cancel"><input type="hidden" name="schedule" value="' . (int) $schoolPlanned[0]['schedule_id'] . '">';
        ui_button(['label' => 'Cancel the planned change', 'variant' => 'secondary']);
        echo '</form>';
    } else {
        ui_link_button(['href' => principal_url('administration', ['bell' => 'edit']) . '#bell-form-title', 'label' => 'Plan school bell periods', 'variant' => 'secondary']);
    }
    echo '</div>';
}
ui_card_end();
?>
  </div>
  <div class="ui-stack">
<?php
// Grading scale, read only.
ui_card_start(['title' => 'Grading scale', 'id' => 'scale']);
ui_status(['kind' => 'neutral', 'label' => 'Read only', 'icon' => 'info']);
if ($facts === null) {
    ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Not available', 'text' => 'Try again in a few minutes.']);
} else {
    ui_facts(['In use' => $facts['scale'] !== null ? principal_scale_text($facts['scale']['bands']) : 'Percentages only',
        'Set by' => $facts['scale']['set_by'] ?? 'District administration']);
    echo '<p class="ui-card__foot">' . bs2_e($facts['scale'] !== null
        ? 'You can read the scale here, but not change it.'
        : 'No approved scale is in force yet, so grades show as percentages only. You can read the scale here, but not change it.') . '</p>';
}
ui_card_end();

// School, read only.
ui_card_start(['title' => 'School', 'id' => 'school']);
if ($facts === null) {
    ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Not available', 'text' => 'Try again in a few minutes.']);
} else {
    ui_facts(['Name' => $facts['school_name'] ?? $context['school_name'], 'School year' => $facts['year'], 'Phone' => $facts['phone']]);
    echo '<p class="ui-card__foot">Ask the district office to change these facts.</p>';
}
ui_card_end();

// What you can do here.
ui_card_start(['title' => 'What you can do here', 'id' => 'rights', 'sub' => 'For this school only']);
ui_facts(['Staff accounts' => 'Yes', 'Rooms' => 'Yes', 'Bell periods' => 'With a district authorization', 'Grading scale' => 'Read only']);
ui_card_end();
?>
  </div>
</div>
<?php
if ($room !== null && $roomForm !== null) {
    ui_dialog_start(['id' => 'room-dialog', 'title' => 'Change ' . $room['room_name'], 'return' => $selfUrl]);
    if ($roomError !== null) {
        ui_alert(['kind' => 'error', 'title' => 'The room was not saved', 'text' => $roomError]);
    }
    echo '<form method="post" action="' . bs2_e($selfUrl) . '" class="ui-stack">';
    ui_csrf_input('csrf', principal_csrf_token('room'));
    echo '<input type="hidden" name="action" value="room"><input type="hidden" name="room" value="' . (int) $room['room_id'] . '">';
    ui_field(['id' => 'places', 'label' => 'Places', 'inputmode' => 'numeric', 'maxlength' => 5, 'required' => true, 'value' => $roomForm['places'],
        'hint' => 'Seats for students', 'error' => $roomFieldErrors['places'] ?? '']);
    ui_checkbox(['id' => 'shared_use_allowed', 'label' => 'Shared use allowed', 'checked' => $roomForm['shared'],
        'description' => 'Two classes may then use the room together, each time with a dated approval on the Schedule.']);
    ui_field(['id' => 'approval', 'label' => 'Confirmation reference', 'required' => true, 'maxlength' => 96, 'value' => $roomForm['approval'], 'autocomplete' => 'off',
        'hint' => 'The reference of the checked room record, for example a facilities form number.', 'error' => $roomFieldErrors['approval'] ?? '']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $selfUrl, 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Save room']);
    echo '</div></form>';
    ui_dialog_end();
} elseif ($roomId !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    ui_alert(['kind' => 'warning', 'title' => 'This room is not in use at your school any more.']);
} elseif ($roomError !== null) {
    ui_alert(['kind' => 'error', 'title' => 'The room was not saved', 'text' => $roomError]);
}
principal_page_end();
