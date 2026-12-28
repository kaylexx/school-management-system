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
$failed = false;
$resultTitle = 'Password not changed';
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
        if (isset($errors['confirm_password'])) {
            $resultTitle = 'The two new passwords are different';
            $error = 'Type the new password again.';
        }
        if ($errors !== []) {
            http_response_code(422);
            $error ??= 'Check the highlighted fields.';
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
                $resultTitle = 'Current password is not correct';
                $error = 'Your password was not changed. Try again.';
                $errors['current_password'] = 'Enter your current password again.';
                $error ??= 'Check the highlighted fields.';
            } catch (SchoolStateConflict) {
                http_response_code(409);
                $error = 'Your credentials changed. Sign in and try again.';
            } catch (Throwable) {
                error_log('[account] Administrator password update failed.');
                http_response_code(503);
                $failed = true;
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
require_once __DIR__.'/../../lib/admin_navigation.php';
$name = trim($viewer['firstName'].' '.$viewer['surName']) ?: 'Account';
$signOut = ['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')];
shell_start([
    'title'=>'Change password','portal'=>'admin',
    'header'=>['description'=>$name.' · Administrator'],
    'person'=>['name'=>$name,'role_label'=>'Administrator','school_label'=>null,'account_href'=>$url],
    'account_links'=>admin_account_links(null),
    'nav'=>admin_portal_navigation('password',null),
    'sign_out'=>$signOut,
    'css'=>['css/bs2-admin-password.css'],
]);
require dirname(__DIR__,3).'/templates/ui/admin_password.php';
shell_end();
