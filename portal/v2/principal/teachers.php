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
$account = in_array($_GET['account'] ?? null, ['active', 'invited', 'off'], true) ? $_GET['account'] : null;
// Account chip of P-08: a turned-off account, an account whose invitation is not accepted yet, or an active one.
$accountKey = static fn(array $t): string => (int) ($t['account_disabled'] ?? 0) === 1 ? 'off' : ((int) $t['email_verified'] === 1 ? 'active' : 'invited');
$accountState = static fn(array $t): array => match ($accountKey($t)) {
    'off' => ['kind' => 'neutral', 'label' => 'Turned off', 'icon' => 'info'],
    'invited' => ['kind' => 'warning', 'label' => 'Invited'],
    default => ['kind' => 'success', 'label' => 'Active'],
};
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
$rows = array_values(array_filter($list['rows'], static fn(array $t): bool => $account === null || $accountKey($t) === $account));

try {
    $requests = principal_invitation_requests($context['db'], $context);
} catch (Throwable $error) {
    error_log('[principal] Invitation requests unavailable (' . get_class($error) . ').');
    $requests = null;
}
principal_page_start($context, 'Teachers', 'teachers', ['description' => 'Teaching staff at ' . $context['school_name'], 'css' => ['css/bs2-principal-directory.css'],
    'actions' => [['label' => 'Invite teacher', 'href' => principal_url('teachers', ['invite' => 1]) . '#invite-dialog', 'variant' => 'primary']],
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null]))]);
?>
<form class="ui-worktools" id="work-tools" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('teachers')) ?>" role="search">
  <div class="ui-field ui-worktools__search">
    <label class="ui-field__label" for="q">Search teachers</label>
    <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="q" name="q" type="search" placeholder="Name" maxlength="80" autocomplete="off" value="<?= bs2_e($search) ?>"></div>
  </div>
  <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" data-work-filters-open data-bs2-js hidden aria-haspopup="dialog" aria-controls="work-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($subject !== null || $account !== null): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
  <dialog class="ui-worktools__filters" id="work-filters" aria-labelledby="work-filters-title">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-work-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
    <div class="ui-worktools__fields">
<?php
if ($list['subjects'] !== []) {
    echo '<div class="ui-worktools__select">';
    ui_select(['id' => 'subject', 'name' => 'subject', 'label' => 'Subject', 'placeholder' => 'All subjects',
        'options' => array_combine($list['subjects'], array_map('bs2_subject_label', $list['subjects'])), 'selected' => in_array($subject, $list['subjects'], true) ? $subject : null]);
    echo '</div>';
}
echo '<div class="ui-worktools__select">';
ui_select(['id' => 'account', 'name' => 'account', 'label' => 'Account', 'placeholder' => 'All',
    'options' => ['active' => 'Active', 'invited' => 'Invited', 'off' => 'Turned off'], 'selected' => $account]);
echo '</div>';
?>
    </div>
    <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="<?= bs2_e(principal_url('teachers', ['q' => $search])) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show teachers</button></div>
  </dialog>
  <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit"><?= bs2_icon_svg('search', null, 18) ?>Search</button>
  <p class="ui-worktools__count" role="status" data-work-count data-total="<?= count($rows) ?>"><?= $rows === [] ? 'No teachers found' : bs2_e(count($rows) . ' ' . (count($rows) === 1 ? 'teacher' : 'teachers')) ?></p>
</form>
<div class="ui-worklist__loading" data-work-loading hidden>
<?php ui_state(['kind' => 'loading', 'title' => 'Loading teachers', 'text' => 'Fetching staff for your school.']); ?>
</div>
<div class="ui-worklist">
<?php if ($rows === []): ?>
<?php ui_state($search !== '' || $subject !== null || $account !== null
    ? ['kind' => 'no_results', 'title' => 'No teacher matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => principal_url('teachers'), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'title' => 'No teachers yet', 'text' => 'Invite the first teacher.',
        'action' => ['href' => principal_url('teachers', ['invite' => 1]) . '#invite-dialog', 'label' => 'Invite teacher']]); ?>
<?php else:
    $people = array_map(static fn(array $t): array => $t + [
        'name' => principal_person_name($t['first_name'], $t['last_name']),
        'href' => principal_url('teacher', ['id' => $t['teacher_id']]),
        'subject_label' => implode(', ', array_map('bs2_subject_label', $t['subjects'])),
        'status' => $accountState($t),
    ], $rows);
?>
  <div class="ui-worktable ui-dirtable ui-dirtable--teachers" role="table" aria-label="Teachers of <?= bs2_e($context['school_name']) ?>">
    <div role="rowgroup">
      <div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Teacher</span><span role="columnheader">Subject</span><span role="columnheader" class="ui-num">Classes</span><span role="columnheader" class="ui-num">Students</span><span role="columnheader" class="ui-worktable__status">Account</span><span role="columnheader" class="ui-end">Actions</span></div>
    </div>
    <div role="rowgroup">
<?php foreach ($people as $t): ?>
      <div class="ui-worktable__row" role="row">
        <span role="rowheader" class="ui-dirtable__person"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($t['name'])) ?></span><span class="ui-worktable__name"><a href="<?= bs2_e($t['href']) ?>"><?= bs2_e($t['name']) ?></a></span></span>
        <span role="cell"><?= $t['subject_label'] !== '' ? bs2_e($t['subject_label']) : '<span class="ui-text-muted">Not set yet</span>' ?></span>
        <span role="cell" class="ui-num"><?= count($t['classes']) ?></span>
        <span role="cell" class="ui-num"><?= bs2_e(number_format($t['students'])) ?></span>
        <span role="cell" class="ui-worktable__status"><?php ui_status($t['status']); ?></span>
        <span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="<?= bs2_e($t['href']) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($t['name']) ?></span></a></span>
      </div>
<?php endforeach; ?>
    </div>
  </div>
  <ul class="ui-workcards" aria-label="Teachers of <?= bs2_e($context['school_name']) ?>">
<?php foreach ($people as $t): ?>
    <li><a class="ui-workcards__link" href="<?= bs2_e($t['href']) ?>">
      <span class="ui-workcards__text"><strong><?= bs2_e($t['name']) ?></strong><span><?= bs2_e(($t['subject_label'] !== '' ? $t['subject_label'] : 'No subject yet') . ' · ' . count($t['classes']) . (count($t['classes']) === 1 ? ' class' : ' classes')) ?></span></span>
      <?php ui_status($t['status']); ?>
      <?= bs2_icon_svg('chevron-right', null, 18) ?>
    </a></li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
</div>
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
principal_page_end(['bs2-assignments.js']);
