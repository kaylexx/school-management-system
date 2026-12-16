<?php
declare(strict_types=1);
// @public
require_once __DIR__ . '/lib/account_email_challenge.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/notify.php';

account_challenge_json('resend-email', static function (mixed $proof): array {
    $result = is_string($proof) ? account_email_challenge_change(db(), $proof, null) : null;
    if ($result !== null) {
        notify_mail($result['email'], 'Your verification code',
            '<p>Your code is <strong>' . $result['code'] . '</strong>. It expires in 15 minutes.</p>',
            ['template' => 'otp_resend', 'user_id' => $result['user_id']]);
    }
    return ['status' => 'success', 'message' => 'If a new code can be sent, it will arrive shortly.'];
});
