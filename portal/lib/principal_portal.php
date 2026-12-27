<?php
declare(strict_types=1);

/*
 * V2-05 Principal portal: who the principal is, which school they may see, the form tokens and the
 * page frame. Every page calls principal_context() first: it allows only a signed-in principal with a
 * current verified review assignment (school_current_period), and answers every other case before
 * any record is read.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/record_authority.php';
require_once __DIR__ . '/attendance_session.php';
require_once __DIR__ . '/account_flow.php';
require_once __DIR__ . '/class_labels.php';

const PRINCIPAL_CSRF_ACTIONS = ['correct-mark', 'decide-request', 'profile', 'password', 'timetable', 'assignments', 'invite', 'room', 'student-status', 'late', 'bell', 'teacher-status', 'grade-review', 'grade-correct', 'report-publish', 'report-review', 'announce', 'withdraw-announcement', 'review-open', 'message', 'reply', 'parent-review', 'parent-unlink'];
const PRINCIPAL_PAGES = [
    'dashboard' => 'portal/v2/principal/index.php',
    'analytics' => 'portal/v2/principal/analytics.php',
    'attendance' => 'portal/v2/principal/attendance.php',
    'lesson' => 'portal/v2/principal/lesson.php',
    'schedule' => 'portal/v2/principal/schedule.php',
    'students' => 'portal/v2/principal/students.php',
    'student' => 'portal/v2/principal/student.php',
    'teachers' => 'portal/v2/principal/teachers.php',
    'teacher' => 'portal/v2/principal/teacher.php',
    'parents' => 'portal/v2/principal/parents.php',
    'administration' => 'portal/v2/principal/administration.php',
    'grades' => 'portal/v2/principal/grades.php',
    'grade' => 'portal/v2/principal/grade.php',
    'reports' => 'portal/v2/principal/reports.php',
    'academic' => 'portal/v2/principal/academic.php',
    'report' => 'portal/v2/principal/report.php',
    'account' => 'portal/v2/principal/account.php',
    'communications' => 'portal/v2/principal/communications.php',
    'conversation' => 'portal/v2/principal/conversation.php',
];

/** Form token for a Principal form; kept apart from the account tokens of the sign-in service. */
function principal_csrf_token(string $action): string
{
    if (!in_array($action, PRINCIPAL_CSRF_ACTIONS, true)) {
        throw new InvalidArgumentException('Unknown principal form action.');
    }
    session_bootstrap();
    $_SESSION['principal_csrf'][$action] ??= bin2hex(random_bytes(32));
    return $_SESSION['principal_csrf'][$action];
}

function principal_csrf_valid(string $action, mixed $token): bool
{
    if (!in_array($action, PRINCIPAL_CSRF_ACTIONS, true) || !is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        return false;
    }
    session_bootstrap();
    $expected = $_SESSION['principal_csrf'][$action] ?? null;
    return is_string($expected) && hash_equals($expected, $token);
}

/** Site-root address of a Principal page, with an optional query. */
function principal_url(string $page, array $query = []): string
{
    $path = PRINCIPAL_PAGES[$page] ?? throw new InvalidArgumentException("Unknown principal page: $page");
    $query = array_filter($query, static fn($v): bool => $v !== null && $v !== '');
    return bs2_url($path) . ($query !== [] ? '?' . http_build_query($query) : '');
}

/**
 * Where the "Back" link of a record page leads (owner request 2026-12-26: Back returns to the screen the
 * person came from, not to a fixed list). The referring page counts only when it is a Principal page of this
 * site and another page than this one; it is remembered per page in the session, so dialogs, saves and
 * redirects on the record keep the original screen. Without such a referrer the link goes to $fallback.
 * Only a path and query of a Principal page are returned, never another host. $recordKey names the query
 * parameter of a record when the record and its list share one file (parents.php?family=…).
 */
function principal_back_href(string $page, string $fallback, string $recordKey = ''): string
{
    return bs2_back_href(PRINCIPAL_PAGES, 'principal_back', $page, $fallback, $recordKey);
}

/**
 * The same rule for any portal (D-049): $pages is the portal's page map, and the remembered screen is kept
 * in $_SESSION[$sessionKey][$page]. Only a path and query of a page in $pages on this host is returned.
 *
 * @param array<string, string> $pages
 */
function bs2_back_href(array $pages, string $sessionKey, string $page, string $fallback, string $recordKey = ''): string
{
    $self = bs2_url($pages[$page] ?? throw new InvalidArgumentException("Unknown page: $page"));
    $ref = is_string($_SERVER['HTTP_REFERER'] ?? null) ? parse_url($_SERVER['HTTP_REFERER']) : false;
    if (!is_array($ref) || !isset($ref['path'])) {
        return $fallback;
    }
    $host = strtolower((string) ($ref['host'] ?? '')) . (isset($ref['port']) ? ':' . $ref['port'] : '');
    if ($host !== strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''))) {
        return $fallback;
    }
    $path = (string) $ref['path'];
    $known = array_map(static fn(string $p): string => bs2_url($p), $pages);
    if (!in_array($path, $known, true)) {
        return $fallback;
    }
    parse_str((string) ($ref['query'] ?? ''), $refQuery);
    if ($path === $self && ($recordKey === '' || isset($refQuery[$recordKey]))) {
        $kept = $_SESSION[$sessionKey][$page] ?? null;
        return is_string($kept) ? $kept : $fallback;
    }
    $href = $path . (isset($ref['query']) && $ref['query'] !== '' ? '?' . $ref['query'] : '');
    $_SESSION[$sessionKey][$page] = $href;
    return $href;
}

/**
 * Every Principal page starts with:
 *   principal_precheck();
 *   $context = principal_context(require_role(ROLE_PRINCIPAL));
 * principal_precheck() answers a signed-out visitor or another role with an absolute address before the
 * shared guard runs: auth_deny() redirects to the relative ../index.php, which is right only one level
 * under portal/ (reported to Codex). require_role() then checks the session epoch as everywhere else.
 */
function principal_precheck(): void
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: same-origin');
    principal_load_templates();
    $identity = auth_session_identity();
    if ($identity['user'] !== null && (int) $identity['user']['categoryID'] === ROLE_PRINCIPAL) {
        return;
    }

    $signIn = bs2_url(auth_portal_script() === 'v2/principal/analytics.php'
        ? 'portal/index.php?return_to=principal-analytics'
        : 'portal/index.php');
    if ($identity['user'] === null) {
        header('Location: ' . $signIn, true, 303);
        exit;
    }

    http_response_code(403);
    shell_start(['title' => 'Switch accounts', 'portal' => 'principal', 'home' => null, 'nav' => []]);
    shell_state([
        'kind' => 'denied',
        'title' => 'Sign in with a Principal account',
        'text' => 'This browser is signed in to a different portal. Sign in with your Principal account to continue.',
        'action' => ['href' => $signIn, 'label' => 'Sign in as Principal'],
    ]);
    shell_end();
    exit;
}

/**
 * The signed-in principal and the one school they may see now. Answers 403 with the shell's denied
 * state when there is no current verified assignment, so no page reads a record without it.
 */
function principal_context(array $viewer): array
{
    if ((int) ($viewer['categoryID'] ?? 0) !== ROLE_PRINCIPAL || !isset($_SESSION['auth_epoch'])) {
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
    try {
        $assignment = school_current_period($db, 'principal', (int) $viewer['userID']);
    } catch (Throwable $error) {
        error_log('[principal] School assignment unavailable (' . get_class($error) . ').');
        $assignment = false;
        http_response_code(503);
    }
    $context = ['viewer' => $viewer, 'db' => $db, 'school' => null, 'school_name' => null, 'scope' => null];
    if (!$assignment) {
        if (http_response_code() !== 503) {
            http_response_code(403);
        }
        principal_page_start($context, 'Your portal is unavailable', 'dashboard');
        shell_state(http_response_code() === 503
            ? ['kind' => 'error', 'title' => 'Your portal is temporarily unavailable', 'text' => 'Try again later. If it keeps happening, contact the district office.']
            : ['kind' => 'denied', 'title' => 'No school is assigned to you', 'text' => 'The district office confirms which school you lead. Until then, school records stay closed.']);
        principal_page_end();
        exit;
    }
    $school = (int) $assignment['school_id'];
    $name = school_query($db, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$school])->fetchColumn();
    $context['school'] = $school;
    $context['school_name'] = is_string($name) && trim($name) !== '' ? trim($name) : 'Your school';
    $context['scope'] = 'principal-period:' . (int) $assignment['period_id'];
    return $context;
}

function principal_load_templates(): void
{
    defined('BS2_TEMPLATE') || define('BS2_TEMPLATE', true);
    require_once dirname(__DIR__, 2) . '/templates/shell/app.php';
    require_once dirname(__DIR__, 2) . '/templates/ui/portal.php';
}

/** Navigation: only the pages of V2-05 that exist; the others arrive with their batches. */
function principal_nav(string $current, ?int $unread = null): array
{
    $item = static fn(string $key, string $label, string $icon, ?int $count = null): array => [
        'key' => $key, 'label' => $label, 'href' => isset(PRINCIPAL_PAGES[$key]) ? principal_url($key) : null,
        'icon' => $icon, 'count' => $count, 'disabled' => !isset(PRINCIPAL_PAGES[$key]),
        'current' => $current === $key || ($key === 'attendance' && $current === 'lesson')
            || ($key === 'students' && $current === 'student') || ($key === 'teachers' && $current === 'teacher')
            || ($key === 'communications' && $current === 'conversation')
            || ($key === 'reports' && in_array($current, ['academic', 'report', 'grades', 'grade'], true)),
    ];
    return [
        ['label' => 'Overview', 'items' => [$item('dashboard', 'Dashboard', 'home'), $item('analytics', 'Analytics', 'chart')]],
        ['label' => 'School operations', 'items' => [
            $item('attendance', 'Attendance', 'calendar-check'), $item('schedule', 'Schedule', 'calendar'),
            $item('communications', 'Communications', 'message', $unread !== null && $unread > 0 ? $unread : null), $item('reports', 'Reports', 'file-text'),
            // P-12 Documents removed at the owner's request (2026-12-24): no Documents page in the Principal portal.
        ]],
        ['label' => 'Management', 'items' => [
            $item('students', 'Students', 'graduation-cap'), $item('teachers', 'Teachers', 'user'),
            $item('parents', 'Parents', 'people'), $item('administration', 'Administration', 'settings'),
        ]],
    ];
}

/**
 * Conversations with unread items for the menu count (V2-15). Loads the communication service only here;
 * without it (or before migration 048) the menu shows no count rather than failing the page.
 */
function portal_unread_messages(array $context): ?int
{
    try {
        require_once __DIR__ . '/communications.php';
        return comm_unread_count($context['db'], (int) $context['viewer']['userID']);
    } catch (Throwable $e) {
        error_log('[portal] Unread count unavailable (' . get_class($e) . ').');
        return null;
    }
}

/** The shell for a Principal page. $o: description, actions, tools, breadcrumbs, hidden, alerts. */
function principal_page_start(array $context, string $title, string $current, array $o = []): void
{
    principal_load_templates();
    $viewer = $context['viewer'];
    shell_start([
        'title' => $title,
        'portal' => 'principal',
        'home' => principal_url('dashboard'),
        'person' => [
            'name' => trim(($viewer['firstName'] ?? '') . ' ' . ($viewer['surName'] ?? '')) ?: 'Principal',
            'role_label' => 'Principal',
            'school_label' => $context['school_name'],
            'account_href' => $context['school'] !== null ? principal_url('account') : null,
        ],
        'nav' => $context['school'] !== null ? principal_nav($current, portal_unread_messages($context)) : [],
        'sign_out' => ['action' => bs2_url('portal/v2/sign-out.php'), 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
        'header' => [
            'description' => $o['description'] ?? '',
            'actions' => $o['actions'] ?? [],
            'tools' => $o['tools'] ?? null,
            'breadcrumbs' => $o['breadcrumbs'] ?? null,
            'hidden' => $o['hidden'] ?? false,
        ],
        'alerts' => $o['alerts'] ?? [],
        'css' => array_merge(['css/bs2-portal.css'], $o['css'] ?? []),
    ]);
}

/** $scripts: extra files under public/assets/bs2/js, loaded after the shared portal behaviours. */
function principal_page_end(array $scripts = []): void
{
    echo '<script src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '" defer></script>';
    foreach ($scripts as $script) {
        echo '<script src="' . bs2_e(bs2_asset('js/' . $script)) . '" defer></script>';
    }
    shell_end();
}

/** One-time notice after a redirect (Post/Redirect/Get). */
function principal_flash(?string $set = null): ?string
{
    session_bootstrap();
    if ($set !== null) {
        $_SESSION['principal_notice'] = $set;
        return null;
    }
    $notice = $_SESSION['principal_notice'] ?? null;
    unset($_SESSION['principal_notice']);
    return is_string($notice) ? $notice : null;
}

function principal_redirect(string $url, string $notice): never
{
    principal_flash($notice);
    header('Location: ' . $url, true, 303);
    exit;
}

/** A display name from first and last name, never empty. */
function principal_person_name(?string $first, ?string $last): string
{
    $name = trim(trim((string) $first) . ' ' . trim((string) $last));
    return $name !== '' ? $name : 'Name not recorded';
}

/** "7–11 December 2026" or "30 November – 4 December 2026". */
function principal_range_label(string $start, string $end): string
{
    $a = new DateTimeImmutable($start);
    $b = new DateTimeImmutable($end);
    if ($start === $end) {
        return $a->format('j F Y');
    }
    if ($a->format('Y-m') === $b->format('Y-m')) {
        return $a->format('j') . '–' . $b->format('j F Y');
    }
    if ($a->format('Y') === $b->format('Y')) {
        return $a->format('j F') . ' – ' . $b->format('j F Y');
    }
    return $a->format('j F Y') . ' – ' . $b->format('j F Y');
}

/** "five" for small counts as the frames write them; digits from ten on. */
function principal_number_words(int $n): string
{
    $words = ['no', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
    return $n >= 0 && $n < 10 ? $words[$n] : number_format($n);
}
