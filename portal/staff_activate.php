<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/account_views.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && account_view_available()) {
    account_v2_page('activate');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['account_flow'] ?? null) === 'v2') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!account_csrf_valid('activate-staff', $_POST['csrf'] ?? null)) {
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
require_once __DIR__ . '/lib/staff_recovery.php';
require_once __DIR__ . '/lib/db.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Activate staff account</title></head>
<body><main>
    <h1>Activate staff account</h1>
    <form method="post">
        <p><label>Invitation code <input name="code" required minlength="64" maxlength="64" autocomplete="one-time-code"></label></p>
        <p><label>New password <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label></p>
        <button type="submit">Activate account</button>
    </form>
    <p role="status" id="activation-status"></p>
    <a href="index.php">Back to sign in</a>
</main>
<script>
const form = document.querySelector('form');
const status = document.getElementById('activation-status');
const button = form.querySelector('button');
form.addEventListener('submit', async event => {
    event.preventDefault();
    button.disabled = true;
    status.textContent = 'Activating your account.';
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
        if (response.ok) {
            form.reset();
            form.hidden = true;
            status.textContent = 'Your account is ready. Return to sign in.';
        } else {
            status.textContent = 'Activation could not be completed. Check your code or contact your school for a replacement.';
        }
    } catch {
        status.textContent = 'Activation is temporarily unavailable. Please try again.';
    } finally {
        button.disabled = false;
    }
});
</script></body></html>
    <?php
    exit;
}
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}
$token = $_POST['code'] ?? null;
$password = $_POST['password'] ?? null;
try {
    $db = db();
    if (!recovery_budget($db, 'activation-ip:' . ($_SERVER['REMOTE_ADDR'] ?? ''), 20)
        || !is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token) || !staff_password_valid($password)) {
        throw new SchoolScopeDenied();
    }
    require_once __DIR__ . '/lib/staff_credential_authority.php';
    if (!staff_redeem_authorized_code($db,$token,$password,'activate')) {
        staff_activate($db, $token, $password);
    }
    echo '{"success":true}';
} catch (SchoolScopeDenied) {
    http_response_code(400);
    echo '{"error":"activation_unavailable"}';
} catch (Throwable) {
    error_log('[staff activation] Activation unavailable.');
    http_response_code(503);
    echo '{"error":"service_unavailable"}';
}
