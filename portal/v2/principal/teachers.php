<?php
declare(strict_types=1);

/*
 * P-08 Teachers (frames 119:11628 at 1440, 119:12484 at 390): the teachers of reviewed lessons at the
 * principal's school.
 * Invite teacher (?invite=1) asks for an invitation through Codex's teacher_invitation_request(): the
 * request waits for the district office, which issues or declines it in the Administrator portal.
 * The frame's optional Subject and Employee ID are request metadata (Codex migration 038): they grant no
 * teaching or employment authority; subjects are still assigned on the teacher record (V2-08 panel).
 * Email is simulated and fictional only.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/teacher_invitation_request.php';
require_once dirname(__DIR__, 3) . '/portal/lib/staff_recovery.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$search = principal_search_term($_GET['q'] ?? null);
$subject = is_string($_GET['subject'] ?? null) && $_GET['subject'] !== '' ? mb_substr($_GET['subject'], 0, 96, 'UTF-8') : null;
$account = in_array($_GET['account'] ?? null, ['confirmed', 'unconfirmed'], true) ? $_GET['account'] : null;
$invite = isset($_GET['invite']);
$inviteForm = ['first' => '', 'last' => '', 'email' => '', 'subject' => '', 'employee' => ''];
$inviteError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? null) !== 'invite' || !principal_csrf_valid('invite', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        principal_page_start($context, 'Teachers', 'teachers');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open Teachers again and repeat the invitation.']);
        principal_page_end();
        exit;
    }
    $invite = true;
    foreach ($inviteForm as $key => $_) {
        $inviteForm[$key] = is_string($_POST[$key] ?? null) ? mb_substr($_POST[$key], 0, 254, 'UTF-8') : '';
    }
    try {
        if (!recovery_budget($context['db'],'teacher-invitation-request:' . (int)$context['viewer']['userID'],20)) {
            http_response_code(429);
            $inviteError = 'Too many requests. Try again later.';
        } else {
            $subjectId = $inviteForm['subject'] === '' ? null : auth_positive_id($inviteForm['subject']);
            if ($inviteForm['subject'] !== '' && $subjectId === null) {
                throw new InvalidArgumentException('Choose a subject from the list.');
            }
            teacher_invitation_request($context['db'], (int) $context['viewer']['userID'], $inviteForm['first'], $inviteForm['last'], $inviteForm['email'],
                (int) ($_SESSION['auth_epoch'] ?? -1), $subjectId, trim($inviteForm['employee']) === '' ? null : $inviteForm['employee']);
            principal_redirect(principal_url('teachers') . '#invitations-title', 'Invitation requested for ' . trim($inviteForm['first']) . ' ' . trim($inviteForm['last'])
                . '. The district office checks it and sends it; its state is shown below.');
        }
    } catch (InvalidArgumentException $error) {
        http_response_code(422);
        $inviteError = $error->getMessage();
    } catch (SchoolStateConflict $error) {
        http_response_code(409);
        $inviteError = $error->getMessage();
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $inviteError = 'Invitations are not available to you now. Sign in again, or contact the district office.';
    } catch (Throwable $error) {
        error_log('[principal] Invitation request failed (' . get_class($error) . ').');
        http_response_code(503);
        $inviteError = 'Nothing was sent. Try again in a few minutes.';
    }
}

try {
    $list = principal_teachers($context['db'], $context, $search, $subject);
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Teachers', 'teachers');
    shell_state(['kind' => 'denied', 'title' => 'School records are closed', 'text' => 'Your school assignment changed. Sign in again or contact the district office.']);
    principal_page_end();
    exit;
} catch (Throwable $error) {
    error_log('[principal] Teachers unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Teachers', 'teachers');
    shell_state(['kind' => 'error', 'title' => 'The teacher list is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}
$rows = array_values(array_filter($list['rows'], static fn(array $t): bool =>
    $account === null || ((int) $t['email_verified'] === 1) === ($account === 'confirmed')));

try {
    $requests = principal_invitation_requests($context['db'], $context);
} catch (Throwable $error) {
    error_log('[principal] Invitation requests unavailable (' . get_class($error) . ').');
    $requests = null;
}
principal_page_start($context, 'Teachers', 'teachers', ['description' => 'Teaching staff at ' . $context['school_name'],
    'actions' => [['label' => 'Invite teacher', 'href' => principal_url('teachers', ['invite' => 1]) . '#invite-dialog', 'variant' => 'primary']],
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null]))]);
?>
<form class="ui-filters" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('teachers')) ?>" role="search">
<?php
echo '<div class="ui-filters__search">';
ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search teachers', 'placeholder' => 'Name', 'value' => $search, 'maxlength' => 80]);
echo '</div>';
if ($list['subjects'] !== []) {
    echo '<div class="ui-filters__select">';
    ui_select(['id' => 'subject', 'name' => 'subject', 'label' => 'Subject', 'placeholder' => 'All subjects',
        'options' => array_combine($list['subjects'], array_map('bs2_subject_label', $list['subjects'])), 'selected' => in_array($subject, $list['subjects'], true) ? $subject : null]);
    echo '</div>';
}
echo '<div class="ui-filters__select">';
ui_select(['id' => 'account', 'name' => 'account', 'label' => 'Account', 'placeholder' => 'All accounts',
    'options' => ['confirmed' => 'Email confirmed', 'unconfirmed' => 'Not confirmed'], 'selected' => $account]);
echo '</div>';
?>
<?php ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']); ?>
</form>
<p class="ui-filters__count" role="status"><?= $rows === [] ? 'No teachers found' : bs2_e('Showing ' . count($rows) . ' ' . (count($rows) === 1 ? 'teacher' : 'teachers')) ?></p>
<?php if ($rows === []): ?>
<?php ui_state($search !== '' || $subject !== null || $account !== null
    ? ['kind' => 'no_results', 'heading_level' => 2, 'title' => 'No teacher matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => principal_url('teachers'), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'heading_level' => 2, 'title' => 'No teacher has a reviewed lesson yet', 'text' => 'Teachers appear here after the district office reviews their timetable for your school.',
        'action' => ['href' => principal_url('teachers', ['invite' => 1]) . '#invite-dialog', 'label' => 'Invite the first teacher']]); ?>
<?php else: ?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Teachers of <?= bs2_e($context['school_name']) ?></caption>
    <thead><tr><th scope="col">Teacher</th><th scope="col">Subject</th><th scope="col">Classes</th><th scope="col" class="ui-num">Students</th><th scope="col">Account</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($rows as $t): $name = principal_person_name($t['first_name'], $t['last_name']); ?>
      <tr>
        <th scope="row"><?php ui_identity(['name' => $name]); ?></th>
        <td data-label="Subject"><?= bs2_e(implode(', ', array_map('bs2_subject_label', $t['subjects']))) ?></td>
        <td data-label="Classes"><?= bs2_e(implode(', ', array_map('bs2_class_name', $t['classes']))) ?></td>
        <td class="ui-num" data-label="Students"><?= bs2_e(number_format($t['students'])) ?></td>
        <td data-label="Account"><?php ui_status((int) ($t['account_disabled'] ?? 0) === 1 ? ['kind' => 'neutral', 'label' => 'Turned off'] : ((int) $t['email_verified'] === 1 ? ['kind' => 'success', 'label' => 'Active'] : ['kind' => 'warning', 'label' => 'Not confirmed'])); ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('teacher', ['id' => $t['teacher_id']])) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($name) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php
if ($requests === null || $requests !== []) {
    ui_card_start(['title' => 'Invitations you asked for', 'id' => 'invitations', 'sub' => 'The district office checks each request and sends the invitation']);
    if ($requests === null) {
        ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Invitations not available', 'text' => 'Try again in a few minutes.']);
    } else {
        echo '<ul class="ui-list">';
        foreach ($requests as $q) {
            ui_list_row(['title' => principal_person_name($q['first_name'], $q['last_name']),
                'detail' => $q['email'] . ($q['subject_name'] !== null ? ' · ' . $q['subject_name'] : '') . ($q['employee_reference'] !== null ? ' · Employee ID ' . $q['employee_reference'] : '') . ' · asked on ' . (new DateTimeImmutable($q['requested_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('j F Y'),
                'status' => match ($q['state']) {
                    'issued' => ['kind' => 'success', 'label' => 'Sent'],
                    'declined' => ['kind' => 'error', 'label' => 'Declined'],
                    default => ['kind' => 'warning', 'label' => 'Waiting'],
                }]);
        }
        echo '</ul>';
    }
    ui_card_end();
}
if ($invite) {
    try {
        $inviteSubjects = principal_invite_subjects($context['db'], $context);
    } catch (Throwable $error) {
        error_log('[principal] Invite subjects unavailable (' . get_class($error) . ').');
        $inviteSubjects = [];
    }
    ui_dialog_start(['id' => 'invite-dialog', 'title' => 'Invite teacher', 'return' => principal_url('teachers')]);
    if ($inviteError !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Invitation not requested', 'text' => $inviteError]);
    }
    echo '<form method="post" action="' . bs2_e(principal_url('teachers')) . '" class="ui-stack">';
    ui_csrf_input('csrf', principal_csrf_token('invite'));
    echo '<input type="hidden" name="action" value="invite"><div class="ui-form-pair">';
    ui_field(['id' => 'first', 'label' => 'First name', 'required' => true, 'maxlength' => 50, 'value' => $inviteForm['first'], 'autocomplete' => 'off']);
    ui_field(['id' => 'last', 'label' => 'Last name', 'required' => true, 'maxlength' => 50, 'value' => $inviteForm['last'], 'autocomplete' => 'off']);
    echo '</div>';
    ui_field(['id' => 'email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'maxlength' => 254, 'value' => $inviteForm['email'],
        'hint' => 'The invitation goes to this address after the district office checks the request.']);
    echo '<div class="ui-form-pair">';
    if ($inviteSubjects !== []) {
        ui_select(['id' => 'invite_subject', 'name' => 'subject', 'label' => 'Subject (optional)', 'placeholder' => 'Not chosen',
            'options' => array_map('strval', $inviteSubjects), 'selected' => $inviteForm['subject'] !== '' ? (int) $inviteForm['subject'] : null]);
    } else {
        ui_select(['id' => 'invite_subject', 'name' => 'subject', 'label' => 'Subject (optional)', 'options' => ['' => 'No subjects yet'], 'disabled' => true]);
    }
    ui_field(['id' => 'employee', 'name' => 'employee', 'label' => 'Employee ID (optional)', 'maxlength' => 40, 'autocomplete' => 'off', 'value' => $inviteForm['employee'],
        'hint' => 'As on the district record. It does not confirm employment.']);
    echo '</div>';
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => principal_url('teachers'), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Send invitation']);
    echo '</div></form>';
    ui_dialog_end();
}
principal_page_end();
