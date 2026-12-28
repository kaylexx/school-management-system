<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/academic_subjects.php';

$viewer = require_role(ROLE_ADMIN);
$db = db();
$actor = $viewer['userID'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
require_once __DIR__.'/../../lib/principal_timetable.php';
$schools = [];
$listFailed = false;
try {
    foreach (academic_subject_schools($db, $actor) as $item) {
        $schools[(int)$item['schoolID']] = $item['schoolName'];
    }
} catch (PDOException $issue) {
    $listFailed = true;
    http_response_code(503);
    error_log('[academic subjects] School list unavailable.');
}
$submitted = $method === 'POST' ? ($_POST['school'] ?? null) : ($_GET['school'] ?? null);
$school = $submitted === null && $method !== 'POST' ? array_key_first($schools) : auth_positive_id($submitted);
$allowed = $school !== null && isset($schools[$school]);
$error = null;
if (!$listFailed && $method === 'POST') {
    if (!$allowed || !account_csrf_valid('academic-subject', $_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'This change is unavailable. Open an authorized school and try again.';
    } else {
        try {
            $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
            $id = $action === 'create' ? null : auth_positive_id($_POST['subject'] ?? null);
            academic_subject_change($db, $actor, $school, $action, $id, $_POST);
            $_SESSION['academic_subject_notice'] = match ($action) {
                'create' => trim($_POST['name']).' was added', 'update' => 'Subject saved.', 'archive' => 'Subject archived.',
            };
            header('Location: subjects.php?school=' . $school, true, 303);
            exit;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'This change is unavailable.';
        } catch (InvalidArgumentException | SchoolStateConflict $issue) {
            http_response_code(422);
            $error = $issue->getMessage();
        } catch (Throwable $issue) {
            error_log('[academic subjects] Subject change failed (' . get_class($issue) . ').');
            http_response_code(503);
            $error = 'The subject could not be saved. Try again later.';
        }
    }
}
if (!$listFailed && !$allowed && $submitted !== null) {
    http_response_code(403);
}

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3).'/templates/ui/portal.php';
$actionUrl = bs2_url('portal/v2/admin/subjects.php');
$notice = $_SESSION['academic_subject_notice'] ?? null;
unset($_SESSION['academic_subject_notice']);
$yearName = null;
$subjects = $grades = $assigned = [];
try {
    if ($allowed) {
        $yearName = school_query($db, "SELECT y.year_name FROM academic_year y
            JOIN active_verified_school_grant g ON g.organization_id=y.organization_id
            WHERE g.administrator_id=? AND g.school_id=? AND y.status='current' LIMIT 1", [$actor,$school])->fetchColumn();
        $subjects = academic_subjects($db, $actor, $school);
        $grades = school_query($db, 'SELECT grade.grade_id,grade.grade_name FROM academic_grade grade
            WHERE grade.organization_id IN (SELECT organization_id FROM active_verified_school_grant
                WHERE administrator_id=? AND school_id=?) ORDER BY grade.display_order', [$actor,$school])->fetchAll(PDO::FETCH_KEY_PAIR);
        $today = timetable_today();
        $staff = school_query($db, 'SELECT DISTINCT a.subject_id, a.teacher_id, u.firstName, u.surName
            FROM teacher_assignment a
            JOIN usertable u ON u.userID=a.teacher_id
            JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id AND s.school_id=a.school_id
            JOIN academic_class c ON c.class_id=a.class_id AND c.school_id=a.school_id
            JOIN academic_year y ON y.year_id=c.year_id
            JOIN active_verified_school_grant g ON g.school_id=a.school_id AND g.organization_id=y.organization_id
            WHERE g.administrator_id=? AND a.school_id=? AND a.first_day<=? AND (a.last_day IS NULL OR a.last_day>=?)
            AND c.archived_at IS NULL AND y.status=\'current\' AND s.archived_at IS NULL AND '.timetable_teacher_sql().'
            ORDER BY u.surName,u.firstName,a.teacher_id',
            [$actor,$school,$today,$today,...timetable_teacher_params($school,$today)])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($staff as $person) {
            $assigned[(int)$person['subject_id']][] = trim($person['firstName'].' '.$person['surName']) ?: 'Teacher';
        }
    }
} catch (PDOException $issue) {
    http_response_code(503);
    $listFailed = true;
    error_log('[academic subjects] List unavailable.');
}
$alerts = $error !== null ? [['kind' => 'error', 'title' => 'Subject not saved', 'text' => $error]]
    : (is_string($notice) ? [['kind' => 'success', 'title' => $notice, 'text' => str_ends_with($notice,' was added') ? 'The principal can now assign a teacher.' : '']] : []);
require_once __DIR__.'/../../lib/admin_navigation.php';
shell_start([
    'title' => 'Subjects',
    'portal' => 'admin',
    'css'=>['css/bs2-portal.css','css/bs2-admin-subjects.css'],
    'person' => ['name' => trim($viewer['firstName'] . ' ' . $viewer['surName']) ?: 'Account',
        'role_label' => 'Administrator', 'school_label'=>null,'account_href'=>bs2_url('portal/v2/admin/change-password.php')],
    'account_links'=>admin_account_links($allowed ? (int)$school : null),
    'nav'=>admin_portal_navigation('subjects',$allowed ? (int)$school : null),
    'sign_out' => ['action' => bs2_url('portal/v2/sign-out.php'), 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
    'header' => [
        'description' => $allowed ? $schools[$school] . ' · ' . ($yearName ?: 'School year not configured') : null,
        'actions' => $allowed && !$listFailed ? [['label'=>'Add subject','href'=>$actionUrl.'?school='.$school.'&add=1','variant'=>'primary']] : [],
    ],
    'alerts' => $alerts,
]);
if ($listFailed) {
    shell_state(['kind'=>'unavailable','title'=>'Subject list not available','text'=>'Nothing was changed. Try again in a few minutes.',
        'action'=>['label'=>'Try again','href'=>$actionUrl]]);
    shell_end();
    exit;
}
if (!$allowed) {
    shell_state(['kind' => $submitted === null ? 'unavailable' : 'denied', 'title' => 'You cannot open this page',
        'text' => 'A verified school administration grant is required to manage subjects.']);
    shell_end();
    exit;
}
$editId = auth_positive_id($_GET['subject'] ?? $_POST['subject'] ?? null);
$editing = null;
foreach ($subjects as $subject) {
    if ((int)$subject['subject_id'] === $editId && $subject['archived_at'] === null) {
        $editing = $subject;
        break;
    }
}
$query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
$gradeFilter = auth_positive_id($_GET['grade'] ?? null);
if (!isset($grades[$gradeFilter])) {
    $gradeFilter = null;
}
$filtered = array_values(array_filter($subjects, static fn(array $s): bool =>
    ($gradeFilter === null || (int)$s['catalogue_grade_id'] === $gradeFilter)
    && ($query === '' || mb_stripos($s['subject_name'],$query) !== false || mb_stripos($s['subject_code'],$query) !== false)));
$base = $actionUrl.'?school='.$school;
$filters = http_build_query(['q'=>$query,'grade'=>$gradeFilter]);
$return = $base.($filters ? '&'.$filters : '');
$archive = $editing && (isset($_GET['archive']) || ($_POST['action'] ?? '')==='archive');
$panel = $editing || ($editId===null && (isset($_GET['add']) || ($error && ($_POST['action'] ?? '')==='create')));
if ($error && http_response_code()!==422) {
    $panel = false;
    $editId = null;
}
require dirname(__DIR__,3).'/templates/ui/admin_subjects.php';
shell_end();
