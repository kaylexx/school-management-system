<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/school_authority.php';
require_once __DIR__ . '/../lib/attendance_session.php';
require_once __DIR__ . '/../lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$viewer = require_role_json(ROLE_PRINCIPAL);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired', 'json');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}

$school = auth_positive_id($_GET['school'] ?? null);
$period = auth_positive_id($_GET['period'] ?? null);
try {
    $db = db();
    $result = school_transaction($db, [$viewer['userID']], static function () use ($db, $viewer, $school, $period): array {
        $assignment = school_current_period($db, 'principal', $viewer['userID']);
        if (!$assignment || $school !== (int)$assignment['school_id']) {
            throw new SchoolScopeDenied();
        }
        return reviewed_session_period_report($db,$school,$period,$viewer['userID']);
    });
    http_response_code($result['state'] === 'unavailable' ? 503 : 200);
    echo json_encode($result);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden', 'json');
} catch (Throwable) {
    error_log('[reporting] Attendance reporting unavailable.');
    http_response_code(503);
    echo '{"state":"unavailable"}';
}
