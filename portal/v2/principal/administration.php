<?php
declare(strict_types=1);

/*
 * P-10 Administration (frames 119:15878 at 1440, 119:16758 at 390): what a principal may set for one school.
 * - Rooms: places and shared-use eligibility, through Codex's principal_update_school_room(), with the
 *   confirmation reference that service requires. "Room saved: Lab 2 now has 30 places."
 * - Staff accounts: the school's verified staff (Codex's principal_verified_staff(), read only) and Invite staff, which opens the P-08 invitation
 *   panel (teachers are the only role a principal may ask for).
 * - Grading scale, School and "What you can do here": read only, and say who can change them.
 * Deviations, recorded in the V2-07 P-10 handoff: Manage account and Turn off account for staff are left
 * out (no principal-scoped staff service); the room dialog has a Confirmation reference field, which
 * the service requires; Backup, security and system health are left out, as the frame says.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_administration.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_account.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? null) !== 'room' || !principal_csrf_valid('room', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        principal_page_start($context, 'Administration', 'administration');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open Administration again and repeat the change.']);
        principal_page_end();
        exit;
    }
    if ($room === null) {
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
    $staff = principal_verified_staff($db, (int) $context['viewer']['userID'], (int) ($_SESSION['auth_epoch'] ?? -1), timetable_today());
} catch (Throwable $error) {
    error_log('[principal] Staff accounts unavailable (' . get_class($error) . ').');
    $staff = null;
}

principal_page_start($context, 'Administration', 'administration', [
    'description' => 'Settings for ' . $context['school_name'],
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
]);
?>
<div class="ui-grid ui-grid--main-aside-wide">
  <div class="ui-stack">
<?php
// Staff accounts.
$shown = $staff === null ? [] : array_slice($staff, 0, 8);
ui_card_start(['title' => 'Staff accounts', 'id' => 'staff',
    'sub' => $staff === null ? '' : 'Showing ' . count($shown) . ' of ' . count($staff) . ' ' . (count($staff) === 1 ? 'account' : 'accounts'),
    'aside' => $staff !== null && count($staff) > count($shown)
        ? static fn() => ui_link_button(['href' => principal_url('teachers'), 'label' => 'See all teachers', 'variant' => 'quiet']) : null]);
if ($staff === null) {
    ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Staff accounts not available',
        'text' => 'We could not load the accounts. The other settings still work.', 'action' => ['href' => $selfUrl, 'label' => 'Try again']]);
} elseif ($staff === []) {
    ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No teachers yet', 'text' => 'Teachers appear here when the district office confirms that they work at your school.']);
} else {
    echo '<ul class="ui-list">';
    foreach ($shown as $t) {
        ui_list_row(['title' => principal_person_name($t['firstName'], $t['surName']), 'detail' => 'Teacher', 'href' => principal_url('teacher', ['id' => $t['userID']]),
            'status' => (int) $t['account_disabled'] === 1 ? ['kind' => 'neutral', 'label' => 'Turned off'] : ['kind' => 'success', 'label' => 'Active']]);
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
?>
  </div>
  <div class="ui-stack">
<?php
// Grading scale, read only.
ui_card_start(['title' => 'Grading scale', 'id' => 'scale', 'aside' => static fn() => ui_status(['kind' => 'info', 'label' => 'Read only'])]);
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
ui_facts(['Staff accounts' => 'Invite teachers', 'Rooms' => 'Yes', 'Grading scale' => 'Read only']);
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
