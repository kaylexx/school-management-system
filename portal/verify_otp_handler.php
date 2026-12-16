<?php
declare(strict_types=1);
// @public
require_once __DIR__ . '/lib/account_email_challenge.php';
require_once __DIR__ . '/lib/db.php';

account_challenge_json('verify-email', static function (mixed $proof): array {
    $code = $_POST['otp'] ?? '';
    $result = is_string($proof) ? account_email_challenge_change(db(), $proof, is_string($code) ? $code : '') : null;
    if ($result === null) {
        $message = 'The code could not be confirmed. Check the code or request a new one.';
        return ['status' => 'error', 'message' => $message, 'errors' => ['otp' => $message]];
    }
    unset($_SESSION['account_email_proof'], $_SESSION['account_email_pending']);
    $_SESSION['account_confirmation'] = $_SESSION['account_email_label'] ?? '';
    unset($_SESSION['account_email_label']);
    return ['status' => 'success', 'message' => 'Email confirmed.', 'redirectUrl' => 'verify_email.php'];
});
