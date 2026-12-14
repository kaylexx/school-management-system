<?php
declare(strict_types=1);
require_once __DIR__.'/lib/record_authority.php';
require_once __DIR__.'/lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$viewer = require_role_json(ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','json');
}
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}
$school = auth_positive_id($_GET['school']??null);
$day = is_string($_GET['day']??null) ? $_GET['day'] : '';
try {
    if ($school===null || !preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/',$day,$parts)
        || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1])) {
        throw new InvalidArgumentException();
    }
    $db = db();
    $id = $viewer['userID'];
    $role = $viewer['categoryID'];
    $result = school_transaction($db,[$id],static function () use ($db,$id,$role,$school,$day): array {
        $reviewed = 'FROM verified_class_session v JOIN organization_school_scope s
            ON s.scope_id=v.scope_id AND s.current_school_id=s.school_id AND s.confirmed_at<=v.reviewed_at
            WHERE s.school_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)';
        $args = [$school];
        if ($role===ROLE_TEACHER) {
            $reviewed .= ' AND v.teacher_id=? AND EXISTS(SELECT 1 FROM usertable u WHERE u.userID=v.teacher_id
                AND u.categoryID=3 AND u.email_verified=1)';
            $args[] = $id;
            if (!school_query($db,'SELECT 1 '.$reviewed.' LIMIT 1',$args)->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
        } else {
            verified_record_scope($db,$id,$role,$school);
        }
        $lessons = school_query($db,'SELECT v.session_id,v.lesson_label,v.period_label,v.school_day,v.timezone,
            v.starts_at AS starts_at_utc,v.ends_at AS ends_at_utc '.$reviewed.' AND v.school_day=?
            ORDER BY v.starts_at,v.session_id',[...$args,$day])->fetchAll(PDO::FETCH_ASSOC);
        return ['day'=>$day,'lessons'=>$lessons];
    });
    echo json_encode($result,JSON_INVALID_UTF8_SUBSTITUTE);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (InvalidArgumentException) {
    http_response_code(400);
    echo '{"error":"invalid_request"}';
} catch (Throwable) {
    error_log('[timetable] Verified schedule unavailable.');
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
