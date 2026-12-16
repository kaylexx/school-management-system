<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/account_views.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && account_view_available()) {
    account_v2_page('recover');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['account_flow'] ?? null) === 'v2') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!account_csrf_valid('recover-staff', $_POST['csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['message' => 'Refresh the form and try again.']);
        exit;
    }
    if (($_POST['action'] ?? null) !== 'request'
        && (!account_new_password_valid($_POST['password'] ?? null) || $_POST['password'] !== ($_POST['confirm_password'] ?? null))) {
        http_response_code(400);
        echo json_encode(['message' => 'Enter matching passwords with at least 8 characters and no more than 72 bytes.']);
        exit;
    }
}
// @public
require_once __DIR__.'/lib/staff_recovery.php';
require_once __DIR__.'/lib/db.php';
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Account recovery</title><main>
<h1>Account recovery</h1>
<form method="post"><input type="hidden" name="action" value="request">
<label>Email address <input type="email" name="email" autocomplete="email" required></label>
<button>Request a code</button></form>
<form method="post"><input type="hidden" name="action" value="redeem">
<label>Recovery code <input name="code" autocomplete="one-time-code" required maxlength="64"></label>
<label>New password <input type="password" name="password" autocomplete="new-password" required minlength="8" maxlength="72"></label>
<button>Set password</button></form>
<p id="recovery-status" role="status"></p><a href="index.php">Back to sign in</a>
</main>
<script>
for (const form of document.forms) form.addEventListener('submit', async event => {
    event.preventDefault();
    const status = document.getElementById('recovery-status');
    const button = form.querySelector('button');
    button.disabled = true;
    try {
        const response = await fetch(form.action, {method: 'POST', body: new FormData(form)});
        status.textContent = (await response.json()).message;
        if (response.ok) form.reset();
    } catch {
        status.textContent = 'Account recovery is temporarily unavailable.';
    } finally { button.disabled = false; }
});
</script></html>
    <?php
    exit;
}
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    echo '{"message":"Method unavailable."}';
    exit;
}
$isRequest = ($_POST['action'] ?? null) === 'request';
try {
    $db = db();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($isRequest) {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        if (recovery_budget($db,'request-ip:'.$ip,10) && strlen($email)<=254 && filter_var($email,FILTER_VALIDATE_EMAIL)
            && recovery_budget($db,'request-email:'.$email,3)) {
            request_staff_recovery($db,$email);
        }
        echo '{"message":"If the account is eligible, a recovery code will be sent. Otherwise contact your school."}';
        exit;
    }
    $code = $_POST['code'] ?? null;
    $password = $_POST['password'] ?? null;
    if (!recovery_budget($db,'redeem-ip:'.$ip,10) || !is_string($code) || !preg_match('/\A[a-f0-9]{64}\z/',$code)
        || !staff_password_valid($password)) {
        throw new SchoolScopeDenied();
    }
    require_once __DIR__.'/lib/staff_credential_authority.php';
    if (!staff_redeem_authorized_code($db,$code,$password,'assisted_recovery')) {
        redeem_staff_recovery($db,$code,$password);
    }
    echo '{"message":"Password updated. Return to sign in."}';
} catch (SchoolScopeDenied) {
    http_response_code(400);
    echo '{"message":"Recovery could not be completed. Check your code or contact your school."}';
} catch (Throwable) {
    error_log('[staff recovery] Request could not be completed.');
    if ($isRequest) {
        echo '{"message":"If the account is eligible, a recovery code will be sent. Otherwise contact your school."}';
    } else {
        http_response_code(503);
        echo '{"message":"Account recovery is temporarily unavailable."}';
    }
}
