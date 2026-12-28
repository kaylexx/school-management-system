<?php
declare(strict_types=1);

// S-07 Your account: Figma Notes 122:31515, desktop 122:30588, mobile 122:31137.
require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/family_overview.php';
require_once __DIR__.'/../../lib/principal_account.php';

$viewer = require_role(ROLE_STUDENT);
$epoch = $_SESSION['auth_epoch'] ?? null;
if (!is_int($epoch)) {
    auth_deny('session_expired', 'html');
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','HEAD','POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');

$student = (int)$viewer['userID'];
$action = $method === 'POST' ? ($_POST['action'] ?? null) : null;
if ($method === 'POST' && (!in_array($action, ['profile','password'], true)
    || !account_csrf_valid('family-account', $_POST['csrf'] ?? null))) {
    auth_deny('forbidden', 'html');
}

$notice = $_SESSION['student_details_saved'] ?? false;
unset($_SESSION['student_details_saved']);
$account = $schoolName = $year = null;
$classes = $family = $errors = [];
try {
    $database = db();
    $account = school_transaction($database, [$student],
        static function () use ($database, $student, $epoch, $action, &$errors): array {
            $fields = 'firstName,surName,phone,email'.($action === 'password' ? ',password' : '');
            $row = school_query($database, 'SELECT '.$fields.' FROM usertable
                WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1 AND auth_epoch=? FOR UPDATE',
                [$student, ROLE_STUDENT, $epoch])->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new SchoolScopeDenied();
            }
            if ($action === 'profile') {
                $phone = $_POST['phone'] ?? null;
                $errors = array_intersect_key(principal_profile_errors($row['firstName'], $row['surName'], $phone), ['phone'=>true]);
                if (!is_string($phone) || strlen(trim($phone)) > 30) {
                    $errors['phone'] ??= 'Enter a phone number between 10 and 15 digits or leave the field empty.';
                }
                if ($errors === [] && trim($phone) !== (string)$row['phone']) {
                    school_query($database, 'UPDATE usertable SET phone=? WHERE userID=? AND categoryID=? AND auth_epoch=?',
                        [trim($phone), $student, ROLE_STUDENT, $epoch]);
                    school_query($database, "INSERT INTO account_security_event(actor_id,account_id,event_kind,reason_code,occurred_at)
                        VALUES (?,?,'profile_changed','student_phone',UTC_TIMESTAMP(6))", [$student,$student]);
                }
            } elseif ($action === 'password') {
                $current = $_POST['current'] ?? null;
                $replacement = $_POST['replacement'] ?? null;
                if (!account_new_password_valid($replacement)) {
                    $errors['replacement'] = 'Use at least 8 characters and at most 72 bytes.';
                } elseif ($replacement !== ($_POST['confirmation'] ?? null)) {
                    $errors['confirmation'] = 'Enter the same new password again.';
                } elseif (!is_string($current) || !verify_password_and_upgrade($row, $current)['verified']) {
                    $errors['current'] = 'Current password is not correct.';
                } else {
                    school_query($database, 'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1
                        WHERE userID=? AND categoryID=? AND auth_epoch=?',
                        [hash_password($replacement), $student, ROLE_STUDENT, $epoch]);
                    school_query($database, "INSERT INTO account_security_event(actor_id,account_id,event_kind,occurred_at)
                        VALUES (?,?,'password_changed',UTC_TIMESTAMP(6))", [$student,$student]);
                }
            }
            unset($row['password']);
            return $row;
        }
    );
    if ($method === 'POST' && $errors === []) {
        if ($action === 'password') {
            auth_clear_session();
            header('Location: '.auth_portal_location('index.php'), true, 303);
        } else {
            $_SESSION['student_details_saved'] = true;
            header('Location: profile.php', true, 303);
        }
        exit;
    }
    if ($errors !== []) {
        http_response_code(422);
    }
    [$schoolName, $classes, $year, $family] = school_transaction($database, [$student],
        static function () use ($database, $student, $epoch): array {
            if (!school_query($database, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID=?
                AND account_disabled=0 AND email_verified=1 AND auth_epoch=?', [$student, ROLE_STUDENT, $epoch])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            $placement = school_current_period($database, 'student', $student);
            if ($placement === null) {
                return [null, [], null, []];
            }
            $school = (int)$placement['school_id'];
            $name = school_query($database, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$school])->fetchColumn();
            $today = grade_today();
            $candidates = school_query($database, "SELECT u.userID,u.firstName,u.surName,r.relationship,v.decided_at
                FROM parent_link_requests r
                JOIN parent_relationship_verification v ON v.request_id=r.requestID AND v.decision='approved'
                    AND v.revoked_at IS NULL AND v.decided_at<=UTC_TIMESTAMP(6)
                JOIN usertable u ON u.userID=r.parentID AND u.categoryID=? AND u.account_disabled=0 AND u.email_verified=1
                WHERE r.studentID=? AND r.status='approved' ORDER BY u.surName,u.firstName", [ROLE_PARENT, $student])->fetchAll(PDO::FETCH_ASSOC);
            $verified = [];
            foreach ($candidates as $parent) {
                if (school_parent_children($database, (int)$parent['userID'], $student, $school) !== []) {
                    $verified[(int)$parent['userID']] = $parent;
                }
            }
            return [$name ?: null, family_class_names($database, $student, $today), timetable_year($database, $school, $today), $verified];
        }
    );
} catch (SchoolScopeDenied) {
    auth_deny('forbidden', 'html');
} catch (Throwable) {
    http_response_code(503);
    error_log('[student account] Account operation unavailable.');
    $account = null;
}

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/student/');
$address = $base.'profile.php';
$signOut = bs2_url('portal/v2/sign-out.php');
$accountToken = account_csrf_token('family-account');
$signOutToken = account_csrf_token('sign-out');
$name = trim($viewer['firstName'].' '.$viewer['surName']);
$alerts = [];
if (isset($errors['current'])) {
    $alerts[] = ['kind'=>'error','title'=>'Current password is not correct','text'=>'Your password was not changed. Try again.'];
} elseif ($notice) {
    $alerts[] = ['kind'=>'success','title'=>'Details saved','text'=>'Your changes are in use now.'];
}
shell_start([
    'title'=>'Your account','portal'=>'student','home'=>$base.'index.php',
    'css'=>['css/bs2-portal.css','css/bs2-student-profile.css'],
    'header'=>['description'=>$account === null ? '' : $name.' · Student'.($schoolName === null ? '' : ' at '.$schoolName)],
    'person'=>['name'=>$name,'role_label'=>'Student','school_label'=>$schoolName,'account_href'=>$address],
    'nav'=>family_portal_nav('student', $student, 'profile'),
    'alerts'=>$alerts,
    'sign_out'=>['action'=>$signOut,'csrf_field'=>'csrf','csrf_token'=>$signOutToken],
]);

// Read-only fields say who can change them (S-07 accessibility). The frame shows the words under Last name only;
// First name and Email carry the same words for screen readers.
$readonly = static function (string $id, string $label, string $value, bool $visibleHint = false): void {
    ?>
    <div class="ui-field">
        <label class="ui-field__label" for="<?= bs2_e($id) ?>"><?= bs2_e($label) ?></label>
        <input class="ui-field__control" id="<?= bs2_e($id) ?>" readonly value="<?= bs2_e($value) ?>" aria-describedby="<?= bs2_e($id.'-hint') ?>">
        <p class="ui-field__hint<?= $visibleHint ? '' : ' bs2-visually-hidden' ?>" id="<?= bs2_e($id.'-hint') ?>">Ask the school office to change it</p>
    </div>
    <?php
};
$schoolYear = null;
if ($year !== null) {
    $start = substr($year['begins'], 0, 4);
    $end = substr($year['ends'], 0, 4);
    $schoolYear = $start.($start !== $end ? '–'.substr($end, -2) : '');
}
?>
<div data-student-profile>
    <template data-profile-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading your account','text'=>'Fetching your details.']); ?>
        <div class="student-profile__skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <div data-profile-pending hidden></div>
    <div data-profile-content>
    <?php if ($account === null): ?>
        <div data-profile-retry>
            <?php shell_state(['kind'=>'unavailable','title'=>'Your account is not available','text'=>'We could not load your details. Nothing was changed.',
                'action'=>['href'=>$address,'label'=>'Try again']]); ?>
        </div>
    <?php else: ?>
        <div class="ui-grid ui-grid--main-aside student-profile__layout">
            <div class="ui-stack">
                <?php ui_card_start(['title'=>'Personal details','id'=>'student-personal']); ?>
                <form id="student-profile-details" class="student-profile__fields" method="post" action="<?= bs2_e($address) ?>">
                    <?php ui_csrf_input('csrf',$accountToken); ?>
                    <input type="hidden" name="action" value="profile">
                    <div class="student-profile__pair">
                        <?php $readonly('student-first','First name',$account['firstName']); ?>
                        <?php $readonly('student-last','Last name',$account['surName'],true); ?>
                    </div>
                    <div class="student-profile__pair">
                        <?php
                        $phone = isset($errors['phone']) && is_string($_POST['phone'] ?? null)
                            ? mb_substr($_POST['phone'], 0, 30) : (string)$account['phone'];
                        ui_field(['id'=>'student-phone','name'=>'phone','label'=>'Phone number','type'=>'tel','autocomplete'=>'tel',
                            'maxlength'=>30,'value'=>$phone,'error'=>$errors['phone'] ?? '']);
                        $readonly('student-email','Email address',$account['email']);
                        ?>
                    </div>
                </form>
                <?php ui_card_end(); ?>

                <?php ui_card_start(['title'=>'Change password','id'=>'student-password']); ?>
                <form class="student-profile__fields" method="post" action="<?= bs2_e($address) ?>">
                    <?php ui_csrf_input('csrf',$accountToken); ?>
                    <input type="hidden" name="action" value="password">
                    <?php ui_field(['id'=>'student-current','name'=>'current','type'=>'password','label'=>'Current password','required'=>true,
                            'placeholder'=>'Enter your current password','autocomplete'=>'current-password','error'=>$errors['current'] ?? '']); ?>
                    <div class="student-profile__pair">
                    <?php
                    ui_field(['id'=>'student-replacement','name'=>'replacement','type'=>'password','label'=>'New password','required'=>true,
                        'placeholder'=>'Enter a new password','autocomplete'=>'new-password','hint'=>'8 to 72 characters',
                        'error'=>$errors['replacement'] ?? '']);
                    ui_field(['id'=>'student-confirmation','name'=>'confirmation','type'=>'password','label'=>'New password again','required'=>true,
                        'placeholder'=>'Enter it once more','autocomplete'=>'new-password','error'=>$errors['confirmation'] ?? '']);
                    ?>
                    </div>
                    <div><?php ui_button(['label'=>'Change password','type'=>'submit','variant'=>'secondary']); ?></div>
                </form>
                <?php ui_card_end(); ?>
            </div>

            <div class="ui-stack">
                <?php ui_card_start(['title'=>'School information','id'=>'student-school','sub'=>'Kept by the school office']); ?>
                <?php ui_facts(['Student ID'=>'Not recorded','Class'=>$classes === [] ? 'Not recorded' : implode(', ',preg_replace('/^Class /i', '', $classes)),
                    'School year'=>$schoolYear ?? 'Not recorded'], 'student-profile__facts'); ?>
                <?php ui_card_end(); ?>

                <?php ui_card_start(['title'=>'Family','id'=>'student-family',
                    'sub'=>$family === [] ? null : (count($family) === 1 ? 'This person can see your school information' : 'These people can see your school information')]); ?>
                <?php if ($family === []): ?>
                    <p>No verified family accounts have access.</p>
                <?php else: ?>
                    <ul class="student-profile__family">
                        <?php foreach ($family as $member): ?>
                            <li>
                                <?php ui_identity(['name'=>trim($member['firstName'].' '.$member['surName']), 'sub'=>$member['relationship'] ?: 'Family member']); ?>
                                <?php $approved = (new DateTimeImmutable($member['decided_at'],new DateTimeZone('UTC')))->setTimezone(timetable_zone()); ?>
                                <p>Approved <?= bs2_e($approved->format('j F Y')) ?></p>
                                <?php ui_status(['kind'=>'success','label'=>'Approved']); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php ui_card_end(); ?>

                <?php ui_card_start(['title'=>'Sign out','id'=>'student-sign-out']); ?>
                <p>Sign out when you use a shared computer.</p>
                <form class="student-profile__signout" method="post" action="<?= bs2_e($signOut) ?>">
                    <?php ui_csrf_input('csrf',$signOutToken); ?>
                    <?php ui_button(['label'=>'Sign out','type'=>'submit','variant'=>'secondary']); ?>
                </form>
                <?php ui_card_end(); ?>
            </div>
        </div>

        <div class="ui-savebar student-profile__savebar">
            <p aria-live="polite" data-profile-change><strong><?= isset($errors['phone']) ? '1 unsaved change' : 'No unsaved changes' ?></strong>
                <small<?= isset($errors['phone']) ? '' : ' hidden' ?>>Phone number</small></p>
            <button form="student-profile-details" type="submit" class="ui-btn ui-btn--primary" data-profile-save>Save details</button>
        </div>

        <dialog class="ui-dialog ui-dialog--leave" id="student-profile-leave" role="alertdialog" aria-labelledby="student-profile-leave-title" aria-describedby="student-profile-leave-text" data-bs2-modal-ready>
            <h2 class="ui-dialog__title" id="student-profile-leave-title">Leave without saving?</h2>
            <p class="ui-dialog__text" id="student-profile-leave-text">1 change will be lost.</p>
            <div class="ui-dialog__actions">
                <form method="dialog"><?php ui_button(['type'=>'submit','value'=>'keep','label'=>'Keep editing','variant'=>'secondary']); ?></form>
                <form method="dialog"><?php ui_button(['type'=>'submit','value'=>'leave','label'=>'Leave']); ?></form>
            </div>
        </dialog>
        <span data-profile-original hidden><?= bs2_e((string)$account['phone']) ?></span>
    <?php endif; ?>
    </div>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-profile.js')) ?>" defer></script>
<?php shell_end(); ?>