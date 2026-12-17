<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/admin_accounts.php';

$viewer = require_role(ROLE_ADMIN);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET','HEAD','POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
$error = null;
$errors = [];
if ($method === 'POST') {
    if (!account_csrf_valid('admin-own-password', $_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Refresh the form and try again.';
    } else {
        $errors = account_password_errors();
        $current = $_POST['current_password'] ?? null;
        if (!is_string($current) || $current === '') {
            $errors['current_password'] = 'Enter your current password.';
        }
        if ($errors !== []) {
            http_response_code(422);
            $error = 'Check the highlighted fields.';
        } else {
            try {
                $epoch = admin_own_password_change(db(), $viewer['userID'], $current, $_POST['password']);
                $_SESSION['auth_epoch'] = $epoch;
                unset($_SESSION['account_csrf']);
                if (!session_regenerate_id(true)) {
                    auth_clear_session();
                    header('Location: ../../index.php',true,303);
                    exit;
                }
                $_SESSION['admin_password_saved'] = true;
                header('Location: change-password.php',true,303);
                exit;
            } catch (SchoolScopeDenied) {
                http_response_code(422);
                $errors['current_password'] = 'The current password is incorrect.';
                $error = 'Check the highlighted fields.';
            } catch (SchoolStateConflict) {
                http_response_code(409);
                $error = 'Your credentials changed. Sign in and try again.';
            } catch (Throwable) {
                error_log('[account] Administrator password update failed.');
                http_response_code(503);
                $error = 'The password could not be changed. Try again later.';
            }
        }
    }
}
$success = !empty($_SESSION['admin_password_saved']);
unset($_SESSION['admin_password_saved']);
define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3) . '/templates/shell/app.php';
$url = bs2_url('portal/v2/admin/change-password.php');
$alerts = $error !== null ? [['kind'=>'error','title'=>'Password change','text'=>$error]]
    : ($success ? [['kind'=>'success','title'=>'Password changed','text'=>'All other sessions were signed out.']] : []);
shell_start([
    'title'=>'Change password','portal'=>'admin',
    'person'=>['name'=>trim($viewer['firstName'] . ' ' . $viewer['surName']) ?: 'Account','role_label'=>'Administrator','school_label'=>null],
    'nav'=>[['label'=>'Account','items'=>[['label'=>'Change password','href'=>$url,'icon'=>'lock','current'=>true]]]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'alerts'=>$alerts,
]);
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<section class="academic-panel academic-editor">
  <h2>Your password</h2>
  <p>Changing your password signs you out on other devices.</p>
  <form method="post" action="<?= bs2_e($url) ?>">
    <?php ui_csrf_input('csrf', account_csrf_token('admin-own-password')); ?>
    <?php foreach (['current_password'=>'Current password','password'=>'New password','confirm_password'=>'New password again'] as $field=>$label) {
        ui_field(['id'=>$field,'label'=>$label,'type'=>'password','autocomplete'=>$field==='current_password'?'current-password':'new-password',
            'required'=>true,'error'=>$errors[$field] ?? null,'hint'=>$field==='password'?'8 to 72 characters':null]);
    } ?>
    <?php ui_button(['label'=>'Change password','type'=>'submit']); ?>
  </form>
</section>
<?php shell_end(); ?>