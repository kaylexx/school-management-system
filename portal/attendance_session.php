<?php
declare(strict_types=1);
require_once __DIR__.'/lib/attendance_session.php';
require_once __DIR__.'/lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$viewer = require_role_json(ROLE_TEACHER,ROLE_PRINCIPAL,ROLE_ADMIN);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','json');
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method,['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}
$sessionId = auth_positive_id($_GET['id']??null);
try {
    if ($sessionId === null) {
        throw new SchoolScopeDenied();
    }
    $db = db();
    $actor = $viewer['userID'];
    $role = $viewer['categoryID'];
    $result = school_transaction($db,[$actor],static fn(): array =>
        verified_attendance_session($db,$sessionId,$actor,$role));
    echo json_encode($result,JSON_INVALID_UTF8_SUBSTITUTE);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (SchoolStateConflict) {
    http_response_code(409);
    echo '{"error":"attendance_state_unavailable"}';
} catch (InvalidArgumentException) {
    http_response_code(400);
    echo '{"error":"invalid_request"}';
} catch (Throwable) {
    error_log('[attendance] Scoped session unavailable.');
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
