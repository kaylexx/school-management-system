<?php

declare(strict_types=1);

const ROLE_ADMIN = 1;
const ROLE_PRINCIPAL = 2;
const ROLE_TEACHER = 3;
const ROLE_PARENT = 4;
const ROLE_STUDENT = 5;
const AUTH_ROLES = [ROLE_ADMIN, ROLE_PRINCIPAL, ROLE_TEACHER, ROLE_PARENT, ROLE_STUDENT];
const AUTH_IDLE_SECONDS = 1800;
const AUTH_OFFLINE_IDENTITY_SQL = "EXISTS(SELECT 1 FROM staff_credential_authority a WHERE a.target_id=usertable.userID
    AND a.staff_role=usertable.categoryID AND BINARY a.email=BINARY usertable.email
    AND a.purpose='assisted_recovery' AND a.consumed_at<=UTC_TIMESTAMP(6) AND a.revoked_at IS NULL)";

/** Start before any route output or legacy session_start(). */
function session_bootstrap(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Trust the web server's HTTPS indicator. A client-supplied forwarded header is insufficient.
    $secure = in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['on', '1'], true);
    if (headers_sent() || !session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'use_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => $secure,
        'cookie_lifetime' => 0,
        'gc_maxlifetime' => AUTH_IDLE_SECONDS,
    ])) {
        throw new RuntimeException('Unable to start the authentication session.');
    }
}

/** Accept the positive integers and decimal strings emitted by legacy PDO sign-in. */
function auth_positive_id(mixed $value): ?int
{
    if (!is_int($value) && !is_string($value)) {
        return null;
    }
    if (is_string($value) && !ctype_digit($value)) {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function auth_clear_session(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => 1,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
    ]);
    session_destroy();
}

/** Evaluate the identity before applying any route-level authorization. */
function auth_session_identity(): array
{
    static $invalidated = null;
    if ($invalidated !== null) {
        return ['user' => null, 'error' => $invalidated];
    }

    session_bootstrap();
    $id = auth_positive_id($_SESSION['userID'] ?? null);
    $role = auth_positive_id($_SESSION['categoryID'] ?? null);
    $login = $_SESSION['login'] ?? null;
    if ($id === null || !in_array($role, AUTH_ROLES, true) || !is_string($login) || trim($login) === '') {
        if (array_key_exists('userID', $_SESSION) || array_key_exists('categoryID', $_SESSION) || array_key_exists('login', $_SESSION)) {
            $invalidated = 'unauthenticated';
            auth_clear_session();
        }
        return ['user' => null, 'error' => 'unauthenticated'];
    }

    $now = time();
    if (array_key_exists('auth_last_activity', $_SESSION)) {
        $last = auth_positive_id($_SESSION['auth_last_activity']);
        if ($last === null || $last > $now || $now - $last >= AUTH_IDLE_SECONDS) {
            $invalidated = 'session_expired';
            auth_clear_session();
            return ['user' => null, 'error' => $invalidated];
        }
    }

    return ['user' => [
        'userID' => $id,
        'categoryID' => $role,
        'schoolID' => auth_positive_id($_SESSION['schoolID'] ?? null),
        'login' => $login,
        'firstName' => is_string($_SESSION['firstName'] ?? null) ? $_SESSION['firstName'] : '',
        'surName' => is_string($_SESSION['surName'] ?? null) ? $_SESSION['surName'] : '',
    ], 'error' => null];
}

/** Return the validated legacy identity, without treating schoolID as permission. */
function current_user(): ?array
{
    return auth_session_identity()['user'];
}

/** Executing script below portal/, resolved from the server's filesystem path. */
function auth_portal_script(): ?string
{
    $portal = realpath(dirname(__DIR__));
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    if ($portal === false || $script === false) {
        return null;
    }
    $prefix = rtrim(str_replace('\\','/',$portal),'/') . '/';
    $path = str_replace('\\','/',$script);
    $matches = PHP_OS_FAMILY === 'Windows' ? stripos($path,$prefix) === 0 : str_starts_with($path,$prefix);
    return $matches ? substr($path,strlen($prefix)) : null;
}

function auth_portal_location(string $target): string
{
    $script = auth_portal_script();
    return ($script === null ? '../' : str_repeat('../',substr_count($script,'/'))) . $target;
}

function auth_deny(string $error, string $mode): never
{
    header('Cache-Control: no-store');
    if ($mode === 'json') {
        http_response_code($error === 'forbidden' ? 403 : 401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }

    if ($error === 'forbidden' && preg_match('#^v2/(admin|principal|teacher|parent|student)/#i', auth_portal_script() ?? '', $area)) {
        http_response_code(403);
        if (!defined('BS2_TEMPLATE')) {
            define('BS2_TEMPLATE', true);
        }
        require_once __DIR__ . '/../../templates/shell/app.php';
        shell_start(['title'=>'Access unavailable','portal'=>strtolower($area[1]),'nav'=>[]]);
        shell_state(['kind'=>'denied','title'=>'You cannot open this page',
            'text'=>'Sign in with an account authorized for this portal.',
            'action'=>['href'=>bs2_url('portal/index.php'),'label'=>'Sign in']]);
        shell_end();
        exit;
    }
    if ($error !== 'forbidden' && auth_portal_script() === 'v2/student/index.php') {
        http_response_code(401);
        if (!defined('BS2_TEMPLATE')) {
            define('BS2_TEMPLATE', true);
        }
        require_once __DIR__ . '/../../templates/shell/app.php';
        shell_start(['title'=>'Student Overview', 'portal'=>'student', 'nav'=>[]]);
        echo '<div class="bs2-page-state">';
        ui_state(['kind'=>'signed_out', 'title'=>'You are signed out', 'text'=>'Sign in again to continue.',
            'action'=>['href'=>bs2_url('portal/index.php'), 'label'=>'Sign in']]);
        echo '</div>';
        shell_end();
        exit;
    }
    header('Location: ' . auth_portal_location('index.php'), true, 302);
    exit;
}

function auth_require(string $mode, array $roles): array
{
    if (!in_array($mode, ['html', 'json'], true)) {
        throw new InvalidArgumentException('Expected html or json authentication response mode.');
    }
    foreach ($roles as $role) {
        if (!in_array($role, AUTH_ROLES, true)) {
            throw new InvalidArgumentException('Unknown application role.');
        }
    }
    $identity = auth_session_identity();
    $user = $identity['user'];
    if ($user === null) {
        auth_deny($identity['error'], $mode);
    }
    if ($roles !== [] && !in_array($user['categoryID'], $roles, true)) {
        auth_deny('forbidden', $mode);
    }
    if (array_key_exists('auth_epoch', $_SESSION)) {
        require_once __DIR__ . '/db.php';
        $offline = !empty($_SESSION['offline_identity_only']);
        $proof = $offline ? ' AND '.AUTH_OFFLINE_IDENTITY_SQL : '';
        $identity = db()->prepare('SELECT auth_epoch, categoryID FROM usertable WHERE userID=? AND account_disabled=0'.$proof);
        $identity->execute([$user['userID']]);
        $live = $identity->fetch(PDO::FETCH_ASSOC);
        if (!$live || (int)$live['auth_epoch'] !== $_SESSION['auth_epoch']
            || (int)$live['categoryID'] !== $user['categoryID']) {
            auth_clear_session();
            auth_deny('session_expired', $mode);
        }
    }
    // A timestamp-free legacy session cannot establish its validity after an account closure.
    if (!array_key_exists('auth_epoch', $_SESSION) && in_array($user['categoryID'],[ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER,ROLE_PARENT,ROLE_STUDENT],true)) {
        require_once __DIR__ . '/db.php';
        $closure = db()->prepare("SELECT 1 FROM account_security_event
            WHERE account_id=? AND event_kind='disabled' LIMIT 1");
        $closure->execute([$user['userID']]);
        if ($closure->fetchColumn()) {
            auth_clear_session();
            auth_deny('session_expired',$mode);
        }
    }
    $script = auth_portal_script() ?? '';
    $area = strtolower(explode('/',$script,2)[0]);
    if (!empty($_SESSION['scoped_staff_only']) && in_array($area,['admin','principal','teacher'],true)
        && basename($script) !== 'logout.php') {
        if ($mode === 'json') {
            auth_deny('forbidden',$mode);
        }
        header('Location: ' . auth_portal_location('staff_account.php'),true,302);
        exit;
    }

    // Only an authorized request refreshes activity. Legacy sessions adopt the clock here.
    $_SESSION['auth_last_activity'] = time();
    return $user;
}

function require_login(string $mode = 'html'): array
{
    return auth_require($mode, []);
}

function require_role(int ...$roles): array
{
    if ($roles === []) {
        throw new InvalidArgumentException('A role guard requires at least one role.');
    }
    return auth_require('html', $roles);
}

function require_role_json(int ...$roles): array
{
    if ($roles === []) {
        throw new InvalidArgumentException('A role guard requires at least one role.');
    }
    return auth_require('json', $roles);
}

function hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

function auth_is_legacy_hash(string $hash): bool
{
    return preg_match('/\A[0-9a-f]{32}\z/i', $hash) === 1;
}

/**
 * Verify a supplied credential and prepare a replacement when required.
 * The B1-10 caller owns persistence and must update only the hash it verified.
 *
 * @return array{verified: bool, replacement: ?string}
 */
function verify_password_and_upgrade(array $user, string $plain): array
{
    $stored = $user['password'] ?? null;
    if (!is_string($stored) || $stored === '' || $plain === '') {
        return ['verified' => false, 'replacement' => null];
    }

    $legacy = auth_is_legacy_hash($stored);
    $verified = $legacy ? hash_equals(strtolower($stored), md5($plain)) : password_verify($plain, $stored);
    $upgrade = $verified && ($legacy || password_needs_rehash($stored, PASSWORD_DEFAULT));
    if ($upgrade && PASSWORD_DEFAULT === PASSWORD_BCRYPT && (strlen($plain) > 72 || str_contains($plain, "\0"))) {
        // Preserve the exact legacy credential until it can be reset without bcrypt truncation.
        $upgrade = false;
    }
    return ['verified' => $verified, 'replacement' => $upgrade ? hash_password($plain) : null];
}

/** The verification rollout must preserve accounts that could already sign in using MD5. */
function auth_login_eligible(array $account): bool
{
    return empty($account['account_disabled']) && ((string) $account['email_verified'] === '1'
        || !empty($account['offline_identity_verified']) || auth_is_legacy_hash($account['password']));
}

/**
 * Recheck the verified credential and eligibility under a row lock before establishing
 * the session. Password verification runs outside the transaction.
 */
function auth_sign_in(PDO $pdo, string $email, string $password): ?array
{
    $fields = 'userID, email, password, categoryID, firstName, surName, schoolID, email_verified, auth_epoch, account_disabled, '
        .AUTH_OFFLINE_IDENTITY_SQL.' AS offline_identity_verified';
    $lookup = $pdo->prepare("SELECT $fields FROM usertable WHERE email = ?");
    $lookup->execute([$email]);
    $candidate = $lookup->fetch(PDO::FETCH_ASSOC);
    if (!$candidate || !auth_login_eligible($candidate)) {
        return null;
    }

    $verification = verify_password_and_upgrade($candidate, $password);
    if (!$verification['verified']) {
        return null;
    }

    $pdo->beginTransaction();
    try {
        $lookup = $pdo->prepare("SELECT $fields FROM usertable WHERE userID = ? FOR UPDATE");
        $lookup->execute([$candidate['userID']]);
        $account = $lookup->fetch(PDO::FETCH_ASSOC);
        $role = auth_positive_id($account['categoryID'] ?? null);
        $id = auth_positive_id($account['userID'] ?? null);
        if (!$account || $id === null || !in_array($role, AUTH_ROLES, true)
            || $account['email'] !== $candidate['email']
            || !hash_equals($candidate['password'], $account['password'])
            || !auth_login_eligible($account)) {
            $pdo->rollBack();
            return null;
        }

        // An unverified MD5 account retains legacy access and its hash until activation is resolved.
        if ((string) $account['email_verified'] === '1' && $verification['replacement'] !== null) {
            $update = $pdo->prepare('UPDATE usertable SET password = ? WHERE userID = ? AND BINARY password = ?');
            $update->execute([$verification['replacement'], $id, $account['password']]);
            if ($update->rowCount() !== 1) {
                $pdo->rollBack();
                return null;
            }
        }

        $scoped = $pdo->prepare("SELECT 1 FROM staff_credential_authority WHERE target_id=? AND staff_role=?
            AND purpose='activate' AND consumed_at IS NOT NULL LIMIT 1");
        $scoped->execute([$id,$role]);
        $offlineOnly = (string)$account['email_verified'] !== '1' && !empty($account['offline_identity_verified']);
        $scopedOnly = (bool)$scoped->fetchColumn() || $offlineOnly;
        if (!@session_regenerate_id(true)) {
            throw new RuntimeException('Unable to rotate the authentication session.');
        }
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    $_SESSION = [
        'login' => $account['email'],
        'userID' => $id,
        'categoryID' => $role,
        'firstName' => $account['firstName'],
        'surName' => $account['surName'],
        'schoolID' => $account['schoolID'],
        'auth_epoch' => (int)$account['auth_epoch'],
        'scoped_staff_only' => $scopedOnly,
        'offline_identity_only' => $offlineOnly,
        'auth_last_activity' => time(),
    ];
    return ['userID' => $id, 'categoryID' => $role, 'scoped_staff_only' => $scopedOnly];
}
