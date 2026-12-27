<?php
declare(strict_types=1);

/*
 * T-10 Your account (frames 120:12074 at 1440, 120:12626 at 390; notes 120:12969).
 * Personal details: first name, last name, phone (principal_profile() with ROLE_TEACHER). Email, role
 * and school are read only. Change password: Codex's staff_change_password() with the Teacher role and the session epoch; it ends
 * every session of the teacher (auth_epoch), so this page clears the session and asks to sign in again.
 * Deviation, recorded in the handoff: Employee ID and Department have no verified source and are left out.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_account.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$id = (int) $context['viewer']['userID'];
$errors = [];
$values = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if (!in_array($action, ['profile', 'password'], true) || !teacher_csrf_valid($action, $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $errors['form'] = 'This form has expired. Repeat the change.';
    } elseif ($action === 'profile') {
        $values = ['firstName' => principal_form_text($_POST['first_name'] ?? null), 'surName' => principal_form_text($_POST['last_name'] ?? null),
            'phone' => principal_form_text($_POST['phone'] ?? null)];
        $errors = principal_profile_errors($_POST['first_name'] ?? null, $_POST['last_name'] ?? null, $_POST['phone'] ?? null);
        if ($errors === []) {
            try {
                $changed = principal_update_profile($db, $id, ROLE_TEACHER, (int) $_SESSION['auth_epoch'], teacher_assigned_to((int) $context['school']),
                    $values['firstName'], $values['surName'], $values['phone']);
                $_SESSION['firstName'] = trim($values['firstName']);
                $_SESSION['surName'] = trim($values['surName']);
                teacher_redirect(teacher_url('account'), $changed ? 'Your details are saved.' : 'Nothing was changed.');
            } catch (SchoolScopeDenied) {
                http_response_code(403);
                $errors['form'] = 'Your details were not saved: your session or lessons changed. Sign in again.';
            } catch (Throwable $error) {
                error_log('[teacher] Profile not saved (' . get_class($error) . ').');
                http_response_code(503);
                $errors['form'] = 'Your details were not saved. Try again later.';
            }
        } else {
            http_response_code(422);
        }
    } else {
        $current = $_POST['current_password'] ?? null;
        $new = $_POST['new_password'] ?? null;
        $again = $_POST['new_password_again'] ?? null;
        if (!is_string($current) || $current === '') {
            $errors['current_password'] = 'Enter your current password.';
        }
        if (!staff_password_valid($new) || !account_new_password_valid($new)) {
            $errors['new_password'] = 'Use 8 to 72 characters.';
        } elseif ($again !== $new) {
            $errors['new_password_again'] = 'The two new passwords are not the same.';
        }
        if ($errors === []) {
            try {
                staff_change_password($db, $id, $current, $new, ROLE_TEACHER, (int) $_SESSION['auth_epoch']);
                auth_clear_session();
                principal_load_templates();
                shell_start(['title' => 'Password changed', 'portal' => 'teacher', 'home' => null, 'nav' => []]);
                ui_state(['kind' => 'signed_out', 'title' => 'Your password is changed',
                    'text' => 'You were signed out everywhere. Sign in again with your new password.',
                    'action' => ['href' => bs2_url('portal/index.php'), 'label' => 'Sign in']]);
                shell_end();
                exit;
            } catch (SchoolScopeDenied) {
                http_response_code(422);
                $errors['current_password'] = 'The current password is not right.';
            } catch (Throwable $error) {
                error_log('[teacher] Password not changed (' . get_class($error) . ').');
                http_response_code(503);
                $errors['form'] = 'Your password was not changed. Try again later.';
            }
        } else {
            http_response_code(422);
        }
    }
}

try {
    $profile = principal_profile($db, $id, ROLE_TEACHER);
} catch (Throwable $error) {
    error_log('[teacher] Account unavailable (' . get_class($error) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Your account', 'account');
    shell_state(['kind' => 'error', 'title' => 'Your account is temporarily unavailable', 'text' => 'Try again later.']);
    teacher_page_end();
    exit;
}
$shown = $values ?? $profile;
$name = principal_person_name($profile['firstName'], $profile['surName']);

teacher_page_start($context, 'Your account', 'account', [
    // T-10 has the layout of P-11 ("same layout as every other portal"), so it uses the P-11 page styles.
    'description' => $name . ' · Teacher at ' . $context['school_name'], 'css' => ['css/bs2-principal-account.css'],
    'alerts' => array_values(array_filter([
        teacher_flash(),
        isset($errors['form']) ? ['kind' => 'error', 'title' => $errors['form']] : null,
    ])),
]);
?>
<div class="ui-grid ui-grid--main-aside p11">
  <div class="ui-stack">
<?php ui_card_start(['title' => 'Personal details', 'id' => 'details']); ?>
    <form id="profile-form" method="post" action="<?= bs2_e(teacher_url('account')) ?>" class="ui-stack" novalidate data-bs2-dirty="bs2-savebar-status" data-bs2-leave="leave-dialog">
<?php
ui_csrf_input('csrf', teacher_csrf_token('profile'));
echo '<input type="hidden" name="action" value="profile"><div class="ui-form-pair">';
ui_field(['id' => 'first_name', 'label' => 'First name', 'value' => $shown['firstName'], 'autocomplete' => 'given-name', 'maxlength' => PRINCIPAL_NAME_MAX, 'required' => true, 'error' => $errors['first'] ?? '']);
ui_field(['id' => 'last_name', 'label' => 'Last name', 'value' => $shown['surName'], 'autocomplete' => 'family-name', 'maxlength' => PRINCIPAL_NAME_MAX, 'required' => true, 'error' => $errors['last'] ?? '']);
ui_field(['id' => 'phone', 'type' => 'tel', 'label' => 'Phone number', 'value' => $shown['phone'], 'autocomplete' => 'tel', 'hint' => 'Used by the school only', 'error' => $errors['phone'] ?? '']);
ui_field(['id' => 'email', 'name' => 'email_display', 'type' => 'email', 'label' => 'Email address', 'value' => $profile['email'], 'disabled' => true, 'hint' => 'Ask the school office to change it']);
echo '</div>';
?>
    </form>
<?php ui_card_end(); ?>
<?php ui_card_start(['title' => 'Change password', 'id' => 'password']); ?>
    <form method="post" action="<?= bs2_e(teacher_url('account')) ?>#password" class="ui-stack" novalidate>
<?php
ui_csrf_input('csrf', teacher_csrf_token('password'));
echo '<input type="hidden" name="action" value="password">';
ui_field(['id' => 'current_password', 'type' => 'password', 'label' => 'Current password', 'placeholder' => 'Enter your current password', 'autocomplete' => 'current-password', 'required' => true, 'error' => $errors['current_password'] ?? '']);
echo '<div class="ui-form-pair">';
ui_field(['id' => 'new_password', 'type' => 'password', 'label' => 'New password', 'placeholder' => 'Enter a new password', 'autocomplete' => 'new-password', 'maxlength' => 72, 'required' => true, 'hint' => '8 to 72 characters', 'error' => $errors['new_password'] ?? '']);
ui_field(['id' => 'new_password_again', 'type' => 'password', 'label' => 'New password again', 'placeholder' => 'Enter it once more', 'autocomplete' => 'new-password', 'maxlength' => 72, 'required' => true, 'error' => $errors['new_password_again'] ?? '']);
echo '</div>';
?>
      <div><?php ui_button(['label' => 'Change password', 'variant' => 'secondary']); ?></div>
    </form>
<?php ui_card_end(); ?>
  </div>
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'School information', 'sub' => 'Kept by the school office', 'id' => 'school']);
ui_facts(['Role' => 'Teacher', 'School' => $context['school_name']], 'p11-kv');
ui_card_end();
ui_card_start(['title' => 'Sign out', 'id' => 'sign-out']);
echo '<div class="p11-signout"><p>Sign out when you use a shared computer.</p>';
echo '<form method="post" action="' . bs2_e(bs2_url('portal/v2/sign-out.php')) . '">';
ui_csrf_input('csrf', account_csrf_token('sign-out'));
ui_button(['label' => 'Sign out', 'variant' => 'secondary']);
echo '</form></div>';
ui_card_end();
?>
  </div>
</div>
<div class="ui-savebar">
  <p id="bs2-savebar-status" role="status"><strong>Personal details</strong><small>Changes are kept when you save them</small></p>
  <button class="ui-btn ui-btn--primary" type="submit" form="profile-form"><span class="ui-btn__label">Save details</span></button>
</div>
<?php // Leave without saving? (T-10 notes; same dialog as P-11, owner-approved design 262:18050). ?>
<dialog class="ui-dialog ui-dialog--leave" id="leave-dialog" role="alertdialog" data-bs2-modal-ready aria-labelledby="leave-dialog-title" aria-describedby="leave-dialog-text">
  <h2 class="ui-dialog__title" id="leave-dialog-title">Leave without saving?</h2>
  <p class="ui-dialog__text" id="leave-dialog-text">Your changes to the personal details will be lost.</p>
  <div class="ui-dialog__actions">
    <button class="ui-btn ui-btn--secondary" type="button" data-bs2-keep autofocus><span class="ui-btn__label">Keep editing</span></button>
    <button class="ui-btn ui-btn--primary" type="button" data-bs2-leave-go><span class="ui-btn__label">Leave</span></button>
  </div>
</dialog>
<?php
teacher_page_end();
