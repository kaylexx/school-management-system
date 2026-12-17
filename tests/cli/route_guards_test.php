<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';

require_once __DIR__ . '/../../portal/lib/db.php';

$pdo = db();
if (app_env() !== 'local' || $pdo->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    throw new RuntimeException('Route fixtures require the local development database.');
}

$root = dirname(__DIR__, 2);
$cgi = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bs2-routes-' . bin2hex(random_bytes(8));
if (!mkdir($dir, 0700)) {
    throw new RuntimeException('Could not create an isolated test session directory.');
}
$adminPages = ['changepassword', 'course', 'courseofstudy', 'dashboard', 'department', 'index', 'level',
    'logout', 'programmetype', 'school', 'session', 'textbook', 'user'];
$adminData = ['coursedata', 'courseofstudydata', 'dashboarddata', 'departmentdata', 'leveldata',
    'programmetypedata', 'schooldata', 'sessiondata', 'userdata'];
$principalPages = ['administration', 'analytics', 'attendance', 'communications', 'reports'];
$principalActions = ['administration', 'communications', 'reports'];
$routes = [];
foreach ([
    ['admin', 1, $adminPages, ''],
    ['admin', 1, $adminData, 'action=guard_check'],
    ['principal', 2, $principalPages, ''],
    ['principal', 2, $principalActions, 'action=guard_check'],
] as [$area, $role, $names, $post]) {
    foreach ($names as $name) {
        $routes[] = ["portal/$area/$name.php", $role, $post];
    }
}

/** Execute an ordinary request using an isolated, server-side synthetic session. */
function request_route(string $relative, ?int $role, string $post, string $kind = 'active'): array
{
    global $root, $dir, $cgi;
    $cookie = '';
    if ($role !== null) {
        $sid = bin2hex(random_bytes(16));
        $cookie = 'PHPSESSID=' . $sid;
        $state = ['userID' => $kind === 'malformed' ? [] : 1, 'categoryID' => $role,
            'login' => 'route-fixture@example.test', 'firstName' => 'Fixture', 'surName' => 'User',
            'schoolID' => 1, 'auth_last_activity' => time() - ($kind === 'expired' ? 1800 : 5)];
        $record = '';
        foreach ($state as $key => $value) {
            $record .= $key . '|' . serialize($value);
        }
        file_put_contents($dir . DIRECTORY_SEPARATOR . 'sess_' . $sid, $record);
    }
    $path = $root . '/' . $relative;
    $env = array_merge(getenv(), [
        'REDIRECT_STATUS' => '200', 'SCRIPT_FILENAME' => $path, 'SCRIPT_NAME' => '/pgcps/' . $relative,
        'REQUEST_METHOD' => $post === '' ? 'GET' : 'POST', 'QUERY_STRING' => '', 'HTTP_COOKIE' => $cookie,
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'CONTENT_LENGTH' => (string) strlen($post),
    ]);
    // Discard PHP diagnostics from response content. CGI status still records fatal errors.
    $proc = proc_open([$cgi, '-d', 'session.save_path=' . $dir, '-d', 'session.serialize_handler=php',
        '-d', 'display_errors=0', '-d', 'log_errors=0'], [
        ['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w'],
    ], $pipes, dirname($path), $env);
    if (!is_resource($proc)) {
        throw new RuntimeException('CGI fixture failed to start.');
    }
    fwrite($pipes[0], $post);
    fclose($pipes[0]);
    $raw = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($proc);
    [$headers, $body] = array_pad(preg_split('/\r?\n\r?\n/', $raw, 2), 2, '');
    preg_match('/^Status:\s*(\d+)/mi', $headers, $status);
    return [(int) ($status[1] ?? 200), $headers, $body, $exit];
}

function assert_route(bool $passed, string $label): void
{
    global $checks, $failures;
    $checks++;
    if (!$passed) {
        $failures++;
        echo "FAIL  $label" . PHP_EOL;
    }
}

$checks = $failures = 0;
try {
    foreach ($routes as [$path, $allowed, $post]) {
        foreach ([null, 1, 2, 3, 4, 5] as $role) {
            if ($role === $allowed) {
                continue;
            }
            [$status, $headers, $body, $exit] = request_route($path, $role, $post);
            $ok = $post === ''
                ? $status === 302 && stripos($headers, 'Location: ../index.php') !== false && $body === ''
                : $status === ($role === null ? 401 : 403) && stripos($headers, 'Content-Type: application/json') !== false
                    && json_decode($body, true) === ['success' => false, 'error' => $role === null ? 'unauthenticated' : 'forbidden'];
            assert_route($exit === 0 && $ok, "$path denied role " . ($role ?? 'anonymous') . " ($status)");
        }
    }
    foreach (['portal/principal/analytics.php' => 2, 'portal/principal/attendance.php' => 2,
        'portal/principal/administration.php' => 2, 'portal/principal/communications.php' => 2,
        'portal/principal/reports.php' => 2] as $path => $role) {
        [$status, , $body, $exit] = request_route($path, $role, '');
        assert_route($exit === 0 && $status === 200 && stripos($body, '<html') !== false, "$path renders for the correct role ($status)");
    }

    foreach ([
        'school'=>'academic-setup.php?view=schools','session'=>'academic-setup.php?view=years',
        'level'=>'academic-setup.php?view=classes','course'=>'subjects.php',
        'index'=>'accounts.php','user'=>'accounts.php?view=users','changepassword'=>'change-password.php',
    ] as $legacy=>$target) {
        $route = 'portal/admin/' . $legacy . '.php';
        [$status,$headers,$body,$exit] = request_route($route,1,'');
        assert_route($exit===0 && $status===302 && stripos($headers,'Location: ../v2/admin/' . $target)!==false
            && $body==='', "$legacy enters the scoped setup UI");
        [$status,,,$exit] = request_route($route,1,'action=save');
        assert_route($exit===0 && $status===405, "$legacy legacy write denied");
    }
    foreach (['academic-setup.php','subjects.php'] as $name) {
        [$status,$headers,,$exit] = request_route('portal/v2/admin/' . $name,null,'');
        assert_route($exit===0 && $status===302 && stripos($headers,'Location: ../../index.php')!==false, "$name requires login");
        [$status,,,$exit] = request_route('portal/v2/admin/' . $name,2,'');
        assert_route($exit===0 && $status===403, "$name rejects a Principal");
    }
    [$status, , $body, $exit] = request_route('portal/admin/dashboarddata.php', 1, 'action=school');
    assert_route($exit === 0 && $status === 200 && ctype_digit(trim($body)), 'Admin school count preserves the existing numeric response');
    foreach (['expired' => 'session_expired', 'malformed' => 'unauthenticated'] as $kind => $error) {
        [$status, , $body, $exit] = request_route('portal/admin/dashboarddata.php', 1, 'action=school', $kind);
        assert_route($exit === 0 && $status === 401 && json_decode($body, true) === ['success' => false, 'error' => $error], "$kind data denial");
        [$status, $headers, $body, $exit] = request_route('portal/principal/attendance.php', 2, '', $kind);
        assert_route($exit === 0 && $status === 302 && stripos($headers, 'Location: ../index.php') !== false && $body === '', "$kind page denial");
    }
} finally {
    foreach (glob($dir . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($dir);
}
printf("%d passed, %d failed\n", $checks - $failures, $failures);
exit($failures === 0 ? 0 : 1);
