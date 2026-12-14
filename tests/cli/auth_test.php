<?php

declare(strict_types=1);

require_once __DIR__ . '/../../portal/lib/auth.php';

// The CGI child serves only this synthetic fixture. No application route or database is loaded.
if (PHP_SAPI === 'cgi-fcgi' && getenv('BS2_AUTH_CASE') !== false) {
    $case = getenv('BS2_AUTH_CASE');
    session_bootstrap();
    if (!in_array($case, ['anonymous', 'anonymous_html', 'strict_id', 'cookie_settings'], true)) {
        $_SESSION = ['userID' => '42', 'categoryID' => '3', 'login' => 'fixture@example.test', 'schoolID' => '2'];
    }
    switch ($case) {
        case 'expired':
            $_SESSION['auth_last_activity'] = time() - AUTH_IDLE_SECONDS;
            break;
        case 'active':
            $_SESSION['auth_last_activity'] = time() - AUTH_IDLE_SECONDS + 60;
            break;
        case 'malformed':
            $_SESSION['userID'] = ['42'];
            break;
        case 'missing_role':
            unset($_SESSION['categoryID']);
            break;
        case 'invalid_role':
            $_SESSION['categoryID'] = '23';
            break;
        case 'future_clock':
            $_SESSION['auth_last_activity'] = time() + 60;
            break;
        case 'anonymous_html':
        case 'wrong_html':
            require_role(ROLE_ADMIN);
            break;
        case 'cookie_settings':
            echo json_encode([
                'strict' => ini_get('session.use_strict_mode'),
                'cookieOnly' => ini_get('session.use_only_cookies'),
                'secure' => session_get_cookie_params()['secure'],
            ]);
            exit;
        case 'strict_id':
            echo session_id() === 'uninitializedfixtureid' ? 'accepted' : 'rejected';
            exit;
    }
    $user = require_role_json($case === 'wrong_role' ? ROLE_ADMIN : ROLE_TEACHER);
    echo json_encode(['protected' => true, 'user' => $user, 'lastActivity' => $_SESSION['auth_last_activity']]);
    exit;
}

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$passed = 0;
$failed = 0;
function check_auth(bool $condition, string $description): void
{
    global $passed, $failed;
    $condition ? $passed++ : $failed++;
    echo ($condition ? 'PASS' : 'FAIL') . '  ' . $description . PHP_EOL;
}

function run_auth_case(string $case, string $dir, array $server = []): array
{
    $cgi = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
    $env = array_merge(getenv(), [
        'BS2_AUTH_CASE' => $case,
        'REDIRECT_STATUS' => '200',
        'REQUEST_METHOD' => 'GET',
        'SCRIPT_FILENAME' => __FILE__,
        'HTTPS' => 'off',
        'HTTP_COOKIE' => '',
        'HTTP_X_FORWARDED_PROTO' => '',
    ], $server);
    $proc = proc_open([$cgi, '-d', 'session.save_path=' . $dir, '-d', 'session.auto_start=0'], [
        ['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w'],
    ], $pipes, null, $env);
    if (!is_resource($proc)) {
        throw new RuntimeException('Could not launch the CGI fixture.');
    }
    fclose($pipes[0]);
    $response = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($proc) !== 0 || $errors !== '') {
        throw new RuntimeException('CGI fixture failed: ' . $case . ' ' . $errors);
    }
    return preg_split('/\r?\n\r?\n/', $response, 2);
}

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bs2-auth-' . bin2hex(random_bytes(8));
if (!mkdir($dir, 0700)) {
    throw new RuntimeException('Could not create an isolated test session directory.');
}
try {
    foreach ([
        'anonymous' => [401, 'unauthenticated'],
        'expired' => [401, 'session_expired'],
        'future_clock' => [401, 'session_expired'],
        'malformed' => [401, 'unauthenticated'],
        'missing_role' => [401, 'unauthenticated'],
        'invalid_role' => [401, 'unauthenticated'],
        'wrong_role' => [403, 'forbidden'],
    ] as $case => [$status, $error]) {
        [$headers, $body] = run_auth_case($case, $dir);
        check_auth(str_contains($headers, "Status: $status") &&
            str_contains($headers, 'Content-Type: application/json') &&
            json_decode($body, true) === ['success' => false, 'error' => $error], "$case denies and exits before protected output");
        if ($case === 'expired') {
            check_auth(str_contains($headers, 'Max-Age=0'), 'Expired session clears its session cookie');
        }
    }
    foreach (['anonymous_html', 'wrong_html'] as $case) {
        [$headers, $body] = run_auth_case($case, $dir);
        check_auth(str_contains($headers, 'Status: 302') &&
            str_contains($headers, 'Location: ../index.php') && $body === '', "$case redirects and exits");
    }
    foreach (['authenticated', 'active'] as $case) {
        [$headers, $body] = run_auth_case($case, $dir);
        $result = json_decode($body, true);
        check_auth(($result['protected'] ?? false) && ($result['user']['userID'] ?? null) === 42 &&
            $result['user']['categoryID'] === ROLE_TEACHER && $result['user']['schoolID'] === 2 &&
            abs(time() - $result['lastActivity']) < 5, "$case permits the correct role and refreshes activity");
    }
    [$headers, $body] = run_auth_case('cookie_settings', $dir, ['HTTP_X_FORWARDED_PROTO' => 'https']);
    check_auth(str_contains($headers, 'HttpOnly') && str_contains($headers, 'SameSite=Lax') &&
        !str_contains($headers, '; secure') &&
        json_decode($body, true) === ['strict' => '1', 'cookieOnly' => '1', 'secure' => false],
        'HTTP cookie is HttpOnly and SameSite=Lax, and forwarded protocol cannot enable Secure');
    [$headers, $body] = run_auth_case('cookie_settings', $dir, ['HTTPS' => 'on']);
    check_auth(str_contains(strtolower($headers), '; secure') && json_decode($body, true)['secure'],
        'Web-server HTTPS indicator enables Secure');
    [, $body] = run_auth_case('strict_id', $dir, ['HTTP_COOKIE' => 'PHPSESSID=uninitializedfixtureid']);
    check_auth($body === 'rejected', 'Strict mode rejects an uninitialized client session ID');
} finally {
    foreach (glob($dir . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($dir);
}

$plain = 'synthetic-auth-fixture-only';
$modern = hash_password($plain);
check_auth(password_verify($plain, $modern), 'Hash helper creates a verifiable modern hash');
check_auth(verify_password_and_upgrade(['password' => $modern], $plain) === ['verified' => true, 'replacement' => null],
    'Current modern hash needs no replacement');
foreach ([md5($plain), password_hash($plain, PASSWORD_BCRYPT, ['cost' => 4])] as $old) {
    $result = verify_password_and_upgrade(['password' => $old], $plain);
    check_auth($result['verified'] && is_string($result['replacement']) && password_verify($plain, $result['replacement']),
        'Valid older hash returns a replacement without persisting it');
}
foreach ([[], ['password' => 'malformed'], ['password' => $modern], ['password' => md5($plain)]] as $user) {
    check_auth(verify_password_and_upgrade($user, 'incorrect') === ['verified' => false, 'replacement' => null],
        'Invalid credential fails without a replacement');
}
printf("\n%d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
