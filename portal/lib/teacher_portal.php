<?php
declare(strict_types=1);

/*
 * V2-04 Teacher portal: who the teacher is, which school and lessons they may see, the form tokens
 * and the page frame. Every page starts with
 *   teacher_precheck();
 *   $context = teacher_context(require_role(ROLE_TEACHER));
 *
 * There is no verified teacher-to-school assignment yet (V2-08 adds assigned timetables). The only
 * verified link between a teacher and a school is a reviewed lesson (verified_class_session), so the
 * teacher's school is the school of their reviewed lessons, as verified_timetable.php already decides.
 * A teacher with lessons at more than one school sees the school of the lesson nearest to now.
 * Without any reviewed lesson the portal answers 403 before any record is read.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/attendance_session.php';
require_once __DIR__ . '/account_flow.php';
require_once __DIR__ . '/class_labels.php';
require_once __DIR__ . '/principal_portal.php';

const TEACHER_CSRF_ACTIONS = ['save-attendance', 'finalize-attendance', 'ask-correction', 'withdraw-correction', 'profile', 'password', 'work', 'save-grades', 'submit-grades', 'document', 'document-step', 'report', 'message', 'reply', 'auto-absence', 'tell-families'];
const TEACHER_PAGES = [
    'overview' => 'portal/v2/teacher/index.php',
    'attendance' => 'portal/v2/teacher/attendance.php',
    'students' => 'portal/v2/teacher/students.php',
    'student' => 'portal/v2/teacher/student.php',
    'schedule' => 'portal/v2/teacher/schedule.php',
    'grades' => 'portal/v2/teacher/grades.php',
    'assignments' => 'portal/v2/teacher/assignments.php',
    'documents' => 'portal/v2/teacher/documents.php',
    'document' => 'portal/v2/teacher/document.php',
    'reports' => 'portal/v2/teacher/reports.php',
    'report' => 'portal/v2/teacher/report.php',
    'account' => 'portal/v2/teacher/account.php',
    'messages' => 'portal/v2/teacher/messages.php',
    'auto-absence' => 'portal/v2/teacher/auto-absence.php',
];
const TEACHER_DEFAULT_TIMEZONE = 'America/New_York';

function teacher_csrf_token(string $action): string
{
    if (!in_array($action, TEACHER_CSRF_ACTIONS, true)) {
        throw new InvalidArgumentException('Unknown teacher form action.');
    }
    session_bootstrap();
    $_SESSION['teacher_csrf'][$action] ??= bin2hex(random_bytes(32));
    return $_SESSION['teacher_csrf'][$action];
}

function teacher_csrf_valid(string $action, mixed $token): bool
{
    if (!in_array($action, TEACHER_CSRF_ACTIONS, true) || !is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        return false;
    }
    session_bootstrap();
    $expected = $_SESSION['teacher_csrf'][$action] ?? null;
    return is_string($expected) && hash_equals($expected, $token);
}

function teacher_url(string $page, array $query = []): string
{
    $path = TEACHER_PAGES[$page] ?? throw new InvalidArgumentException("Unknown teacher page: $page");
    $query = array_filter($query, static fn($v): bool => $v !== null && $v !== '');
    return bs2_url($path) . ($query !== [] ? '?' . http_build_query($query) : '');
}

/** "Back" on a Teacher record page: the Teacher screen the person came from (D-049), else $fallback. */
function teacher_back_href(string $page, string $fallback, string $recordKey = ''): string
{
    return bs2_back_href(TEACHER_PAGES, 'teacher_back', $page, $fallback, $recordKey);
}

/** Signed out: to the sign-in page (absolute address). Another role: 403 with the shell's denied state. */
function teacher_precheck(): void
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: same-origin');
    principal_load_templates();
    $identity = auth_session_identity();
    if ($identity['user'] === null) {
        header('Location: ' . bs2_url('portal/index.php'), true, 303);
        exit;
    }
    if ((int) $identity['user']['categoryID'] !== ROLE_TEACHER) {
        http_response_code(403);
        shell_start(['title' => 'Not available', 'portal' => 'teacher', 'home' => null, 'nav' => []]);
        shell_state(['kind' => 'denied', 'title' => 'This page is for teachers', 'text' => 'Your account opens another portal.']);
        shell_end();
        exit;
    }
}

/**
 * SQL: the reviewed, current lessons v of teacher ? (bound first) at school ? (bound second).
 * A lesson generated from the V2-08 timetable counts only while its teacher assignment is in force:
 * access ends after the assignment's last day (P-08 update), and the records stay.
 */
function teacher_lesson_sql(): string
{
    return "FROM verified_class_session v
        JOIN organization_school_scope sc ON sc.scope_id=v.scope_id AND sc.current_school_id=sc.school_id AND sc.confirmed_at<=v.reviewed_at
        JOIN usertable tu ON tu.userID=v.teacher_id AND tu.categoryID=3 AND tu.email_verified=1
        WHERE v.teacher_id=? AND sc.school_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)" . teacher_assignment_sql();
}

/** SQL condition on lesson v and scope sc: a timetable lesson needs its teacher assignment in force. */
function teacher_assignment_sql(): string
{
    return " AND (v.assignment_ref NOT LIKE 'teacher-assignment:%' OR EXISTS(SELECT 1 FROM teacher_assignment ta
            WHERE v.assignment_ref=CONCAT('teacher-assignment:',ta.assignment_id) AND ta.teacher_id=v.teacher_id
              AND ta.school_id=sc.school_id AND (ta.last_day IS NULL OR ta.last_day>=CURDATE())))";
}

/** The T-10 assignment check: the teacher still has a reviewed lesson at $school (the only verified link). */
function teacher_assigned_to(int $school): callable
{
    return static fn(PDO $db, int $id): bool => (bool) school_query($db, 'SELECT 1 ' . teacher_lesson_sql() . ' LIMIT 1', [$id, $school])->fetchColumn();
}

/**
 * The signed-in teacher, their school and its day. Keys: viewer, db, school, school_name, timezone,
 * today (Y-m-d in the school's time zone), now (UTC). 403 without a reviewed lesson, 503 on error.
 */
function teacher_context(array $viewer): array
{
    if ((int) ($viewer['categoryID'] ?? 0) !== ROLE_TEACHER || !isset($_SESSION['auth_epoch'])) {
        auth_deny('session_expired', 'html');
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        exit;
    }
    principal_load_templates();
    $db = db();
    $teacher = (int) $viewer['userID'];
    try {
        $school = school_query($db, "SELECT sc.school_id, v.timezone
            FROM verified_class_session v
            JOIN organization_school_scope sc ON sc.scope_id=v.scope_id AND sc.current_school_id=sc.school_id AND sc.confirmed_at<=v.reviewed_at
            JOIN usertable tu ON tu.userID=v.teacher_id AND tu.categoryID=3 AND tu.email_verified=1
            WHERE v.teacher_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)
            ORDER BY ABS(TIMESTAMPDIFF(SECOND, v.starts_at, UTC_TIMESTAMP(6))), v.session_id LIMIT 1", [$teacher])->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        error_log('[teacher] Lessons unavailable (' . get_class($error) . ').');
        $school = false;
        http_response_code(503);
    }
    $context = ['viewer' => $viewer, 'db' => $db, 'school' => null, 'school_name' => null];
    if (!$school) {
        if (http_response_code() !== 503) {
            http_response_code(403);
        }
        teacher_page_start($context, 'Your portal is unavailable', 'overview');
        shell_state(http_response_code() === 503
            ? ['kind' => 'error', 'title' => 'Your portal is temporarily unavailable', 'text' => 'Try again later. If it keeps happening, contact the school office.']
            : ['kind' => 'denied', 'title' => 'No lessons are assigned to you yet', 'text' => 'The school confirms your classes and timetable. Until then, class records stay closed.']);
        teacher_page_end();
        exit;
    }
    $zone = in_array($school['timezone'], DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true) ? $school['timezone'] : TEACHER_DEFAULT_TIMEZONE;
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $name = school_query($db, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [(int) $school['school_id']])->fetchColumn();
    return array_merge($context, [
        'school' => (int) $school['school_id'],
        'school_name' => is_string($name) && trim($name) !== '' ? trim($name) : 'Your school',
        'timezone' => $zone,
        'today' => $now->setTimezone(new DateTimeZone($zone))->format('Y-m-d'),
        'now' => $now,
    ]);
}

/** Navigation: only the pages of V2-04 that exist; the others arrive with their batches. */
function teacher_nav(string $current, ?int $unread = null): array
{
    $item = static fn(string $key, string $label, string $icon, ?int $count = null): array => [
        'key' => $key, 'label' => $label, 'href' => teacher_url($key), 'icon' => $icon, 'count' => $count,
        'current' => $current === $key || ($key === 'students' && $current === 'student') || ($key === 'documents' && $current === 'document') || ($key === 'reports' && $current === 'report'),
    ];
    return [
        // T-01 frames: Overview stands alone at the top, without a group label.
        ['label' => '', 'items' => [$item('overview', 'Overview', 'home')]],
        ['label' => 'Attendance', 'items' => [$item('attendance', 'Take attendance', 'calendar-check'), $item('auto-absence', 'Auto-absence', 'clock')]],
        // Teacher Sidebar preset of the frames (D-033), no count on Messages; icons as drawn. Documents (T-11) joins My classes
        // as the approved T-09 update says (D-043, DR-25: "Entry Documents in My classes").
        ['label' => 'My classes', 'items' => [$item('grades', 'Grades', 'chart'), $item('assignments', 'Assignments', 'note'), $item('students', 'Roster', 'school'), $item('schedule', 'Schedule', 'calendar'), $item('documents', 'Documents', 'book')]],
        ['label' => 'Follow-up', 'items' => [$item('messages', 'Messages', 'message'), $item('reports', 'Reports', 'file-text')]],
    ];
}

/** The shell for a Teacher page. $o: description, actions, tools, breadcrumbs, hidden, alerts, scripts. */
function teacher_page_start(array $context, string $title, string $current, array $o = []): void
{
    principal_load_templates();
    $viewer = $context['viewer'];
    shell_start([
        'title' => $title,
        'portal' => 'teacher',
        'home' => teacher_url('overview'),
        'person' => [
            'name' => trim(($viewer['firstName'] ?? '') . ' ' . ($viewer['surName'] ?? '')) ?: 'Teacher',
            'role_label' => 'Teacher',
            'school_label' => $context['school_name'],
            'account_href' => $context['school'] !== null ? teacher_url('account') : null,
        ],
        'nav' => $context['school'] !== null ? teacher_nav($current, portal_unread_messages($context)) : [],
        'sign_out' => ['action' => bs2_url('portal/v2/sign-out.php'), 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
        'header' => [
            'description' => $o['description'] ?? '',
            'actions' => $o['actions'] ?? [],
            'tools' => $o['tools'] ?? null,
            'breadcrumbs' => $o['breadcrumbs'] ?? null,
            'hidden' => $o['hidden'] ?? false,
        ],
        'alerts' => $o['alerts'] ?? [],
        'css' => array_merge(['css/bs2-portal.css'], array_map('strval', (array) ($o['css'] ?? []))),
    ]);
}

/** $scripts: extra files under public/assets/bs2/js, loaded after the shared portal behaviours. */
function teacher_page_end(array $scripts = []): void
{
    echo '<script src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '" defer></script>';
    foreach ($scripts as $script) {
        echo '<script src="' . bs2_e(bs2_asset('js/' . $script)) . '" defer></script>';
    }
    shell_end();
}

/** One-time success notice after a redirect: set with a title (and detail), read as an alert or null. */
function teacher_flash(?string $title = null, string $text = ''): ?array
{
    session_bootstrap();
    if ($title !== null) {
        $_SESSION['teacher_notice'] = ['title' => $title, 'text' => $text];
        return null;
    }
    $notice = $_SESSION['teacher_notice'] ?? null;
    unset($_SESSION['teacher_notice']);
    return is_array($notice) && is_string($notice['title'] ?? null)
        ? ['kind' => 'success', 'title' => $notice['title'], 'text' => (string) ($notice['text'] ?? '')] : null;
}

function teacher_redirect(string $url, string $title, string $text = ''): never
{
    teacher_flash($title, $text);
    header('Location: ' . $url, true, 303);
    exit;
}

/** "9:15–10:15" in the lesson's time zone, as the Teacher frames write times (12-hour, no AM/PM). */
function teacher_lesson_time(array $lesson): string
{
    if (empty($lesson['starts_at']) || empty($lesson['ends_at']) || empty($lesson['timezone'])) {
        return '';
    }
    $zone = new DateTimeZone($lesson['timezone']);
    $utc = new DateTimeZone('UTC');
    return (new DateTimeImmutable($lesson['starts_at'], $utc))->setTimezone($zone)->format('g:i') . '–'
        . (new DateTimeImmutable($lesson['ends_at'], $utc))->setTimezone($zone)->format('g:i');
}

/** A UTC time as "9:15" in the given zone, as the Teacher frames write times of lessons (12-hour, no AM/PM). */
function teacher_time(string $utc, string $zone): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone))->format('g:i');
}

/** A UTC time as "9:52 AM" in the given zone. */
function teacher_clock(string $utc, string $zone): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone))->format('g:i A');
}
