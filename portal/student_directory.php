<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/record_authority.php';
require_once __DIR__ . '/lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$viewer = require_role_json(ROLE_ADMIN,ROLE_PRINCIPAL);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','json');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}

$school = auth_positive_id($_GET['school'] ?? null);
$after = auth_positive_id($_GET['after'] ?? null) ?? 0;
try {
    if (!$school) {
        throw new SchoolScopeDenied();
    }
    $db = db();
    $id = $viewer['userID'];
    $result = school_transaction($db, [$id], static function () use ($db,$viewer,$id,$school,$after): array {
        $scope = verified_record_scope($db,$id,$viewer['categoryID'],$school);
        $rows = school_query($db, "SELECT s.userID AS student_id,s.firstName AS first_name,s.surName AS last_name
            FROM student_school_placement p JOIN usertable s ON s.userID=p.current_subject_id AND s.categoryID=5
            WHERE p.school_id=? AND s.userID>? AND p.effective_from<=UTC_TIMESTAMP(6)
            AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
            AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation c
              WHERE c.open_subject_id=s.userID AND c.authority_kind='student_placement')
            ORDER BY s.userID LIMIT 101", [$school,$after])->fetchAll(PDO::FETCH_ASSOC);
        $next = count($rows)>100;
        if ($next) {
            array_pop($rows);
        }
        school_query($db, 'INSERT INTO student_directory_access(viewer_id,school_id,scope_ref,accessed_at)
            VALUES (?,?,?,UTC_TIMESTAMP(6))', [$id,$school,$scope]);
        return ['students'=>$rows,'next'=>$next ? (int)$rows[99]['student_id'] : null];
    });
    echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (Throwable) {
    error_log('[directory] Verified school directory unavailable.');
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
