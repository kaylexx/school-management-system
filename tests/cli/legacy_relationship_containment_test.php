<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/auth.php';

function containment_request(CurlHandle $client, string $route, ?array $fields = null): array
{
    $port = getenv('BS2_REGRESSION_PORT') ?: '80';
    if (!in_array($port,['80','8081','8082'],true)) {
        throw new InvalidArgumentException('Expected a configured loopback preview port.');
    }
    curl_setopt_array($client, [
        CURLOPT_URL => 'http://127.0.0.1:' . $port . '/pgcps/portal/' . $route,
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
    return [curl_getinfo($client, CURLINFO_RESPONSE_CODE), $body];
}

function containment_login(CurlHandle $client, string $email, string $password): array
{
    [$status,$body] = containment_request($client,'index.php');
    if ($status !== 200 || !preg_match('/name="csrf"\s+value="([a-f0-9]{64})"/',$body,$matches)) {
        throw new RuntimeException('Local sign-in form did not provide a CSRF token.');
    }
    return containment_request($client,'login.php',['username'=>$email,'password'=>$password,'csrf'=>$matches[1]]);
}

function containment_client(): CurlHandle
{
    $client = curl_init();
    curl_setopt($client, CURLOPT_COOKIEFILE, '');
    return $client;
}

$passed = $failed = $blocked = 0;
function containment_check(bool $ok, string $label): void
{
    global $passed, $failed;
    $passed += (int) $ok;
    $failed += (int) !$ok;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

$prefix = 'b112-' . bin2hex(random_bytes(8));
$address = static fn (string $type): string => "$prefix-$type@example.test";

try {
    if (!app_config_present() || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
        || !in_array(config('db.host'), ['localhost', '127.0.0.1'], true)
        || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
        throw new RuntimeException('Local synthetic environment required.');
    }
    $pdo = db();
    $schools = $pdo->query('SELECT schoolID FROM schooltable ORDER BY schoolID LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    if (count($schools) !== 2) {
        throw new RuntimeException('Two synthetic schools required.');
    }
    $password = bin2hex(random_bytes(18));
    $hash = hash_password($password);
    $insert = $pdo->prepare("INSERT INTO usertable
        (email,password,categoryID,firstName,surName,phone,gender,title,email_verified,schoolID)
        VALUES (?, ?, ?, 'Fictional', ?, '', '1', 'Mr', 1, ?)");
    $ids = [];
    foreach ([
        'parent' => [ROLE_PARENT, $schools[0]],
        'principal' => [ROLE_PRINCIPAL, $schools[0]],
        'student' => [ROLE_STUDENT, $schools[0]],
        'other-student' => [ROLE_STUDENT, $schools[1]],
    ] as $type => [$role, $school]) {
        $insert->execute([$address($type), $hash, $role, $type, $school]);
        $ids[$type] = (int) $pdo->lastInsertId();
    }

    $anonymous = containment_client();
    $parent = containment_client();
    $principal = containment_client();
    [$anonymousProfile] = containment_request($anonymous, 'parent/profile.php');
    containment_check($anonymousProfile === 302, 'anonymous Parent profile denied');
    [$anonymousList] = containment_request($anonymous, 'principal/parents.php');
    containment_check($anonymousList === 403, 'legacy Principal management GET denied before login');

    [$parentLogin] = containment_login($parent,$address('parent'),$password);
    [$principalLogin] = containment_login($principal,$address('principal'),$password);
    containment_check($parentLogin === 200 && $principalLogin === 200, 'synthetic Parent and Principal authenticated');
    [$wrongRole] = containment_request($principal, 'parent/profile.php');
    containment_check($wrongRole === 302, 'wrong role denied from Parent profile');

    $parentID = $ids['parent'];
    $studentID = $ids['student'];
    $otherStudentID = $ids['other-student'];
    $request = $pdo->prepare('INSERT INTO parent_link_requests (parentID,studentID,status,decided_by,decided_at)
        VALUES (?, ?, ?, ?, CASE WHEN ? IS NULL THEN NULL ELSE NOW() END)');
    $pair = $pdo->prepare('INSERT INTO studentparenttable (parentid,studentID) VALUES (?, ?)');
    $count = $pdo->prepare('SELECT COUNT(*) FROM studentparenttable WHERE parentid=?');
    foreach (['none', 'pending', 'rejected', 'existing active'] as $state) {
        match ($state) {
            'pending' => $request->execute([$parentID, $studentID, 'pending', null, null]),
            'rejected' => $pdo->prepare("UPDATE parent_link_requests SET status='rejected',decided_by=?,decided_at=NOW()
                WHERE parentID=? AND studentID=?")->execute([$ids['principal'], $parentID, $studentID]),
            'existing active' => $pair->execute([$parentID, $otherStudentID]),
            default => null,
        };
        [$status, $body] = containment_request($parent, 'parent/profile.php?studentID=' . $otherStudentID);
        containment_check($status === 200 && str_contains($body, $address('parent'))
            && !str_contains($body, '<strong>Student:</strong>')
            && !str_contains($body, 'Relationship to Student')
            && !str_contains($body, $address('other-student')), "Parent sees own profile without child fields with $state relationship");
    }

    [$principalList] = containment_request($principal, 'principal/parents.php');
    containment_check($principalList === 403, 'authenticated Principal management GET is contained');
    [$pathInfo] = containment_request($principal, 'principal/parents.php/legacy');
    containment_check($pathInfo === 403, 'management route stays contained with PATH_INFO');
    foreach ([
        ['assign_student', $studentID, $principal],
        ['assign_student', $otherStudentID, $principal],
        ['remove_student_assignment', $otherStudentID, $principal],
        ['delete_parent', $studentID, $principal],
        ['assign_student', $studentID, $parent],
    ] as $index => [$action, $target, $caller]) {
        [$status] = containment_request($caller, 'principal/parents.php', [
            'ajax' => '1', 'action' => $action, 'parent_id' => $parentID, 'student_id' => $target,
        ]);
        $count->execute([$parentID]);
        $unchanged = $count->fetchColumn() === 1;
        $existing = $pdo->prepare('SELECT COUNT(*) FROM studentparenttable WHERE parentid=? AND studentID=?');
        $existing->execute([$parentID, $otherStudentID]);
        containment_check($status === 403 && $unchanged && $existing->fetchColumn() === 1,
            "contained mutation denial preserves existing pair #" . ($index + 1));
    }
    [$deleteStatus] = containment_request($principal, 'principal/students.php', [
        'ajax' => '1', 'action' => 'delete_student', 'student_id' => $otherStudentID, 'force_delete' => '1',
    ]);
    $count->execute([$parentID]);
    containment_check($deleteStatus === 403 && (int) $count->fetchColumn() === 1,
        'legacy Student deletion cannot cascade into relationship records');
    foreach (['students', 'teachers'] as $directory) {
        [$directoryStatus] = containment_request($principal, 'principal/' . $directory . '.php');
        containment_check($directoryStatus === 403, 'unscoped Principal directory is contained: ' . $directory);
    }
} catch (Throwable $error) {
    ++$blocked;
    echo 'BLOCKED Containment fixture stopped (' . get_class($error) . ').' . PHP_EOL;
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
