<?php

declare(strict_types=1);

/*
 * F-06 Download: the released file of one document, for a parent who may open it now (a verified child it concerns).
 * document_family_open() checks access again and logs it; anything else gets the same 404, so a missing document
 * and one the parent may not see look the same.
 */

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/documents.php';

$parent = require_role(ROLE_PARENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');
$id = auth_positive_id($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(404);
    exit;
}
try {
    $version = document_family_open(db(),(int)$parent['userID'],ROLE_PARENT,$id,'file');
} catch (SchoolScopeDenied) {
    http_response_code(404);
    exit;
} catch (Throwable) {
    error_log('[parent document] A document could not be opened.');
    http_response_code(503);
    exit;
}
document_send_file($version);
