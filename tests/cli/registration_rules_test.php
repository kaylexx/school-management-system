<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';

require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/notify.php';

function registration_request(CurlHandle $client, string $route, ?array $fields = null): array
{
    curl_setopt_array($client, [
        CURLOPT_URL => 'http://localhost/pgcps/portal/' . $route,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROXY => '',
        CURLOPT_TIMEOUT => 15,
    ]);
    if ($fields === null) {
        curl_setopt($client, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($client, CURLOPT_POST, true);
        curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    $body = curl_exec($client);
    if (!is_string($body)) {
        throw new RuntimeException('Local HTTP request did not complete.');
    }
    return [curl_getinfo($client, CURLINFO_RESPONSE_CODE), json_decode($body, true), $body];
}

function fixture_account(PDO $pdo, string $email): ?array
{
    $statement = $pdo->prepare('SELECT userID, categoryID, email, password, email_verified, verification_token, verification_expiry
        FROM usertable WHERE email = ?');
    $statement->execute([$email]);
    return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
}

function fixture_value(PDO $pdo, string $sql, array $params): mixed
{
    $query = $pdo->prepare($sql);
    $query->execute($params);
    return $query->fetchColumn();
}

$passed = $failed = $blocked = 0;
function registration_check(bool $ok, string $label): void
{
    global $passed, $failed;
    $passed += (int) $ok;
    $failed += (int) !$ok;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

$prefix = 'b111-' . bin2hex(random_bytes(8));
$address = static fn (string $part): string => "$prefix-$part@example.test";
$password = bin2hex(random_bytes(18));
$client = curl_init();
curl_setopt($client, CURLOPT_COOKIEFILE, '');
$anonymous = curl_init();
try {
    if (!app_config_present() || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
        || !in_array(config('db.host'), ['localhost', '127.0.0.1'], true)
        || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false || !notify_is_simulated()) {
        throw new RuntimeException('Local synthetic testing environment required.');
    }

    $pdo = db();
    $logPath = notify_log_path();
    $logOffset = is_file($logPath) ? filesize($logPath) : 0;
    $student = [
        'role' => 'student', 'email' => $address('student'), 'firstName' => 'Fictional', 'surName' => 'Student',
        'phone' => '410-555-0100', 'gender' => '1', 'title' => 'Mr', 'address' => '1 Fictional Ave',
        'dateOfBirth' => (new DateTimeImmutable('-12 years'))->format('Y-m-d'), 'password' => $password, 'agreeTerms' => '1',
    ];
    $create = $pdo->prepare("INSERT INTO usertable
        (email, password, categoryID, firstName, surName, phone, gender, title)
        VALUES (?, ?, ?, 'Fixture', 'Existing', '', '1', 'Mr')");
    $create->execute([$address('incomplete'), password_hash($password, PASSWORD_DEFAULT), 5]);
    $existing = fixture_account($pdo, $address('incomplete'));
    $create->execute([$address('provisioned'), password_hash($password, PASSWORD_DEFAULT), 4]);
    $create->execute([$address('teacher'), password_hash($password, PASSWORD_DEFAULT), 3]);
    $teacher = fixture_account($pdo, $address('teacher'));

    [$status] = registration_request($anonymous, 'register_handler.php');
    registration_check($status === 405, 'GET cannot create an account');
    foreach (['admin', 'principal', 'teacher', ['parent']] as $i => $role) {
        $email = $address("role-$i");
        [, $json] = registration_request($anonymous, 'register_handler.php', array_replace($student, ['role' => $role, 'email' => $email]));
        registration_check(($json['status'] ?? null) === 'error' && fixture_account($pdo, $email) === null, 'privileged or malformed role rejected #' . ($i + 1));
    }

    foreach ([
        'malformed email' => ['email' => $address('invalid') . '@invalid'],
        'bad calendar date' => ['dateOfBirth' => '2014-02-30'],
        'missing terms acceptance' => ['agreeTerms' => ''],
        'array-valued scalar' => ['firstName' => ['invalid']],
        'oversize password' => ['password' => str_repeat('x', 73)],
        'incomplete guardian fields' => ['parentName' => 'Fictional Guardian'],
        'invalid phone' => ['phone' => '+1'],
    ] as $i => $change) {
        $payload = array_replace($student, ['email' => $address('invalid')], $change);
        [, $json] = registration_request($anonymous, 'register_handler.php', $payload);
        $checkEmail = $payload['email'];
        registration_check(($json['status'] ?? null) === 'error' && fixture_account($pdo, $checkEmail) === null, $i . ' rejected without account');
    }

    [$status, $json] = registration_request($anonymous, 'register_handler.php', array_replace($student, ['email' => ' ' . strtoupper($student['email']) . ' ']));
    $created = fixture_account($pdo, $student['email']);
    $id = (int) ($created['userID'] ?? 0);
    registration_check($status === 200 && ($json['status'] ?? null) === 'success' && ($json['delivery'] ?? null) === 'simulated'
        && ($json['studentID'] ?? null) === $id && ($json['isReusedID'] ?? null) === false
        && $created['email'] === $student['email'], 'Student creation normalizes email and returns a fresh ID');
    registration_check($id > 0 && $id !== (int) $existing['userID'] && $existing === fixture_account($pdo, $address('incomplete'))
        && (int) fixture_value($pdo, 'SELECT COUNT(*) FROM student WHERE studentID = ? AND classID = 0 AND gradeID = 0', [$id]) === 1,
        'Student profile inserted and existing incomplete record preserved');
    registration_check($id > 0 && (int) $created['email_verified'] === 0 && password_verify($password, $created['password'])
        && !hash_equals(md5($password), $created['password']), 'Student modern hash and pending verification');
    [$duplicateStatus, $duplicate] = registration_request($anonymous, 'register_handler.php', array_replace($student, ['firstName' => 'Changed']));
    registration_check($duplicateStatus === 200 && ($duplicate['status'] ?? null) === 'error'
        && $created === fixture_account($pdo, $student['email']), 'duplicate attempt handled without replacing existing account');

    $parent = array_replace($student, [
        'role' => 'parent', 'email' => $address('parent'), 'studentIDs' => [$id, $id, 2147483647, $teacher['userID']],
    ]);
    [, $accepted] = registration_request($anonymous, 'register_handler.php', $parent);
    $parentID = (int) ($accepted['userID'] ?? 0);
    [, $unmatched] = registration_request($anonymous, 'register_handler.php', array_replace($parent, [
        'email' => $address('unmatched'), 'studentIDs' => [2147483647],
    ]));
    registration_check($parentID > 0 && ($accepted['delivery'] ?? '') === 'simulated' && ($unmatched['status'] ?? '') === 'success'
        && $accepted['message'] === $unmatched['message'] && array_keys($accepted) === array_keys($unmatched),
        'Parent public response does not disclose claim match status');
    registration_check($parentID > 0
        && (int) fixture_value($pdo, "SELECT COUNT(*) FROM parent_link_requests WHERE parentID = ? AND studentID = ? AND status = 'pending'", [$parentID, $id]) === 1
        && (int) fixture_value($pdo, 'SELECT COUNT(*) FROM parent_link_requests WHERE parentID = ?', [$parentID]) === 1
        && (int) fixture_value($pdo, 'SELECT COUNT(*) FROM studentparenttable WHERE parentid = ?', [$parentID]) === 0
        && $created === fixture_account($pdo, $student['email']), 'only deduplicated Student claim pending; no approved links or Student changes');

    $pendingParent = fixture_account($pdo, $parent['email']);
    [, $parentVerified] = registration_request($anonymous, 'verify_otp_handler.php', [
        'email' => $parent['email'], 'role' => 'parent', 'otp' => $pendingParent['verification_token'] ?? '',
    ]);
    registration_check(($parentVerified['status'] ?? null) === 'success'
        && (int) fixture_value($pdo, 'SELECT COUNT(*) FROM studentparenttable WHERE parentid = ?', [$parentID]) === 0,
        'Parent email verification does not approve a Student link');

    [, $denied] = registration_request($client, 'login.php', ['username' => $student['email'], 'password' => $password]);
    registration_check(!isset($denied['action']), 'new Student cannot sign in before verification');
    [, $staff] = registration_request($anonymous, 'resend_otp.php', ['email' => $address('teacher'), 'role' => 'teacher']);
    [, $provision] = registration_request($anonymous, 'resend_otp.php', ['email' => $address('provisioned'), 'role' => 'parent']);
    registration_check(($staff['status'] ?? null) === 'error' && ($provision['status'] ?? null) === 'error'
        && fixture_account($pdo, $address('teacher'))['verification_token'] === null
        && fixture_account($pdo, $address('provisioned'))['verification_token'] === null, 'resend cannot initiate staff or provisioned account activation');

    if ($created !== null && is_string($created['verification_token'])) {
        $invalidOtp = $created['verification_token'] === '000000' ? '999999' : '000000';
        [, $wrong] = registration_request($anonymous, 'verify_otp_handler.php', ['email' => $student['email'], 'role' => 'student', 'otp' => $invalidOtp]);
        registration_check(($wrong['status'] ?? null) === 'error' && (int) fixture_account($pdo, $student['email'])['email_verified'] === 0, 'incorrect OTP does not verify account');

        $pdo->prepare('UPDATE usertable SET verification_expiry = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE userID = ?')->execute([$id]);
        [, $expired] = registration_request($anonymous, 'verify_otp_handler.php', [
            'email' => $student['email'], 'role' => 'student', 'otp' => $created['verification_token'],
        ]);
        registration_check(($expired['status'] ?? null) === 'error'
            && (int) fixture_account($pdo, $student['email'])['email_verified'] === 0, 'expired correct OTP does not verify account');

        [, $resend] = registration_request($anonymous, 'resend_otp.php', ['email' => $student['email'], 'role' => 'student']);
        $pending = fixture_account($pdo, $student['email']);
        registration_check(($resend['status'] ?? null) === 'success' && ($resend['delivery'] ?? null) === 'simulated'
            && !isset($resend['otp']) && $pending['verification_token'] !== $created['verification_token']
            && (int) $pending['email_verified'] === 0, 'public pending resend rotates the OTP without verifying');
        $verification = ['email' => $student['email'], 'role' => 'student', 'otp' => $pending['verification_token']];
        [, $verified] = registration_request($anonymous, 'verify_otp_handler.php', $verification);
        [, $replay] = registration_request($anonymous, 'verify_otp_handler.php', $verification);
        $now = fixture_account($pdo, $student['email']);
        registration_check(($verified['status'] ?? null) === 'success' && ($replay['status'] ?? null) === 'error'
            && (int) $now['email_verified'] === 1 && $now['verification_token'] === null, 'email verification succeeds once and consumes OTP');
        [$status, $login] = registration_request($client, 'login.php', ['username' => $student['email'], 'password' => $password]);
        registration_check($status === 200 && ($login['action'] ?? null) === 'student/index.php', 'verified Student signs in without opening portal');
        [$wrongRole] = registration_request($client, 'admin/userdata.php', ['action' => 'insert', 'email' => $address('staff-attempt')]);
        registration_check($wrongRole === 403 && fixture_account($pdo, $address('staff-attempt')) === null, 'Student cannot access Administrator provisioning');
    } else {
        $blocked += 6;
        echo "BLOCKED OTP and post-verification checks require a successful Student registration.\n";
    }
    [$adminAnon] = registration_request($anonymous, 'admin/userdata.php', ['action' => 'insert', 'email' => $address('anonymous')]);
    registration_check($adminAnon === 401 && fixture_account($pdo, $address('anonymous')) === null, 'anonymous Administrator provisioning denied');
    foreach (['teachers', 'parents', 'students'] as $route) {
        [$principalAnon] = registration_request($anonymous, "principal/$route.php", ['ajax' => '1', 'action' => 'add', 'email' => $address("anonymous-$route")]);
        $expectedDenial = $route === 'parents' ? 403 : 302;
        registration_check($principalAnon === $expectedDenial && fixture_account($pdo, $address("anonymous-$route")) === null, "anonymous Principal $route provisioning route denied");
    }

    $notifications = [];
    $tail = is_file($logPath) ? file_get_contents($logPath, false, null, $logOffset) : '';
    foreach (preg_split('/\r?\n/', $tail ?: '') as $line) {
        $entry = json_decode($line, true);
        if ((int) ($entry['context']['user_id'] ?? 0) === $id) {
            $notifications[$entry['context']['template']] = ($notifications[$entry['context']['template']] ?? 0) + 1;
        }
    }
    registration_check($id > 0 && ($notifications['otp_registration'] ?? 0) === 1 && ($notifications['otp_resend'] ?? 0) === 1,
        'only successful registration and resend add the expected simulated notification');
} catch (Throwable $error) {
    ++$blocked;
    echo 'BLOCKED Fixture execution stopped (' . get_class($error) . ').' . PHP_EOL;
} finally {
    try {
        if (isset($pdo)) {
            $pdo->prepare('DELETE FROM usertable WHERE email LIKE ?')->execute([$prefix . '-%@example.test']);
        }
    } catch (Throwable $error) {
        ++$blocked;
        echo 'BLOCKED Fixture cleanup requires review.' . PHP_EOL;
    }
}
echo "$passed passed, $failed failed, $blocked blocked." . PHP_EOL;
exit($passed > 0 && $failed === 0 && $blocked === 0 ? 0 : 1);
