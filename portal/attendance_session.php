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
if (!in_array($method,['GET','POST'],true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}
$sessionId = auth_positive_id($_GET['id']??null);
$input = null;
try {
    if ($sessionId === null) {
        throw new SchoolScopeDenied();
    }
    if ($method === 'POST') {
        $csrf = $_SERVER['HTTP_X_CSRF_TOKEN']??'';
        if (!isset($_SESSION['attendance_session_csrf']) || !hash_equals($_SESSION['attendance_session_csrf'],$csrf)) {
            throw new SchoolScopeDenied();
        }
        $input = json_decode(file_get_contents('php://input',false,null,0,65536),true,32,JSON_THROW_ON_ERROR);
        if (!is_array($input) || !is_int($input['revision']??null) || !is_string($input['kind']??null)
            || !is_array($input['marks']??null) || (isset($input['reason']) && !is_string($input['reason']))) {
            throw new InvalidArgumentException('Invalid attendance payload.');
        }
        if ($input['kind'] === 'correction') {
            throw new SchoolScopeDenied();
        }
    }
    $db = db();
    $actor = $viewer['userID'];
    $role = $viewer['categoryID'];
    $result = school_transaction($db,[$actor],static function () use ($db,$sessionId,$actor,$role,$method,$input): array {
        $session = verified_attendance_session($db,$sessionId,$actor,$role);
        if ($method === 'POST') {
            write_attendance_revision($db,$session,$actor,$role,$input['kind'],$input['revision'],$input['marks'],$input['reason']??null);
            $session = verified_attendance_session($db,$sessionId,$actor,$role);
        }
        return $session;
    });
    $_SESSION['attendance_session_csrf'] ??= bin2hex(random_bytes(32));
    echo json_encode($result+['csrf'=>$_SESSION['attendance_session_csrf']],JSON_INVALID_UTF8_SUBSTITUTE);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (SchoolStateConflict) {
    http_response_code(409);
    echo '{"error":"attendance_state_unavailable"}';
} catch (InvalidArgumentException | JsonException) {
    http_response_code(400);
    echo '{"error":"invalid_request"}';
} catch (Throwable) {
    error_log('[attendance] Scoped session unavailable.');
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
