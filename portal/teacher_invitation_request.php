<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/account_flow.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/staff_recovery.php';
require_once __DIR__ . '/lib/teacher_invitation_request.php';

$actor = require_role_json(ROLE_PRINCIPAL);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','json');
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method,['GET','POST'],true)) {
    header('Allow: GET, POST');
    account_response(['error'=>'method_not_allowed'],405);
}
try {
    $db = db();
    if (!notify_is_simulated() || !school_current_period($db,'principal',$actor['userID'])) {
        throw new SchoolScopeDenied();
    }
    if ($method === 'GET') {
        account_response(['csrf'=>account_csrf_token('teacher-invitation-request')]);
    }
    if (!account_csrf_valid('teacher-invitation-request',$_POST['csrf'] ?? null)) {
        throw new SchoolScopeDenied();
    }
    if (!recovery_budget($db,'teacher-invitation-request:' . $actor['userID'],20)) {
        account_response(['error'=>'try_again_later'],429);
    }
    $input = [];
    foreach (['first_name','last_name','email'] as $field) {
        if (!is_string($_POST[$field] ?? null)) {
            throw new InvalidArgumentException('Enter a name and email address.');
        }
        $input[] = $_POST[$field];
    }
    $subject = $_POST['subject'] ?? '';
    $employee = $_POST['employee_reference'] ?? '';
    $subjectId = $subject === '' ? null : auth_positive_id($subject);
    if (($subject !== '' && $subjectId === null) || !is_string($employee)) {
        throw new InvalidArgumentException('Check the optional metadata.');
    }
    $request = teacher_invitation_request($db,$actor['userID'],$input[0],$input[1],$input[2],
        (int)$_SESSION['auth_epoch'],$subjectId,trim($employee) === '' ? null : $employee);
    account_response(['state'=>'pending','request_id'=>$request],201);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (InvalidArgumentException) {
    account_response(['error'=>'invalid_request'],422);
} catch (SchoolStateConflict) {
    account_response(['error'=>'request_exists'],409);
} catch (Throwable) {
    error_log('[teacher invitation] Request unavailable.');
    account_response(['error'=>'unavailable'],503);
}
