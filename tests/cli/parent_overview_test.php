<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/school_authority.php';

$db = db();
if (app_env() !== 'local' || $db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    throw new RuntimeException('Local synthetic database required.');
}
$base = 'http://127.0.0.1:8082/pgcps/portal/';
function overview_request(CurlHandle $client, string $path, ?array $data = null): array
{
    global $base;
    curl_setopt($client,CURLOPT_URL,$base.$path);
    if ($data === null) {
        curl_setopt($client,CURLOPT_HTTPGET,true);
    } else {
        curl_setopt_array($client,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);
    }
    $response = curl_exec($client);
    return [curl_getinfo($client,CURLINFO_RESPONSE_CODE),is_string($response) ? $response : ''];
}
function overview_expect(bool $result, string $label): void
{
    if (!$result) {
        throw new RuntimeException($label);
    }
    echo 'PASS ' . $label . PHP_EOL;
}

$client = curl_init();
curl_setopt_array($client,[CURLOPT_COOKIEFILE=>'',CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>6,CURLOPT_PROXY=>'']);
$route = 'v2/parent/index.php';
[$status] = overview_request($client,$route);
overview_expect($status===302,'Anonymous overview redirects to sign-in');

$email = 'qa-overview-' . bin2hex(random_bytes(8)) . '@example.test';
$password = bin2hex(random_bytes(18));
school_query($db,"INSERT INTO usertable
    (email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
    VALUES (?,?,1,4,'Fixture','Parent','','','','',(SELECT MIN(schoolID) FROM schooltable))",[$email,hash_password($password)]);
$parent = (int)$db->lastInsertId();
try {
    [$status,$html] = overview_request($client,'index.php');
    overview_expect($status===200 && preg_match('/name="csrf"\s+value="([a-f0-9]{64})"/',$html,$token)===1,'Sign-in form has a session token');
    [$status] = overview_request($client,'login.php',['username'=>$email,'password'=>$password,'csrf'=>$token[1]]);
    overview_expect($status===200,'Fictional Parent can sign in');
    [$status,$html] = overview_request($client,$route);
    overview_expect($status===200 && str_contains($html,'No child linked yet') && !str_contains($html,'Choose a child'),'Unlinked Parent sees no child selection');
    school_query($db,"INSERT INTO pending_student_references(parent_id,student_reference,relationship) VALUES (?,'QA-00042','Parent')",[$parent]);
    [$status,$html] = overview_request($client,$route);
    overview_expect($status===200 && str_contains($html,'QA-00042') && str_contains($html,'Waiting for approval')
        && !str_contains($html,'Choose a child'),'Pending reference is shown without child records');
    $other = (int)school_query($db,'SELECT userID FROM usertable WHERE email=?',['qa-student@example.test'])->fetchColumn();
    overview_expect($other>0,'Unrelated Student fixture exists');
    [$status,$html] = overview_request($client,$route.'?child='.$other);
    overview_expect($status===404 && str_contains($html,'Child overview unavailable') && !str_contains($html,'QA-00042'),
        'A child in another family is refused without displaying request data');
} finally {
    school_query($db,'DELETE FROM pending_student_references WHERE parent_id=?',[$parent]);
    school_query($db,'DELETE FROM usertable WHERE userID=?',[$parent]);
}
