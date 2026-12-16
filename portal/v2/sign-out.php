<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/account_flow.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
require_role(...AUTH_ROLES);
if (!account_csrf_valid('sign-out', $_POST['csrf'] ?? null)) {
    http_response_code(403);
    echo 'Refresh the page and try again.';
    exit;
}
auth_clear_session();
header('Location: ../index.php', true, 303);
