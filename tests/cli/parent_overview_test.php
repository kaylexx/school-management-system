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
$base = rtrim(getenv('BS2_PARENT_BASE') ?: 'http://127.0.0.1:8082/pgcps', '/') . '/portal/';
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

// F-01 with a verified child: the QA parent of the dev dataset (credentials are read, never printed).
$accounts = getenv('BS2_QA_ACCOUNTS') ?: app_root() . '/storage/dev/qa-accounts.json';
$qa = is_file($accounts) ? (json_decode((string) file_get_contents($accounts), true)['parent'] ?? null) : null;
if (!is_array($qa) || !isset($qa['email'], $qa['password'])) {
    echo 'SKIP Linked overview: no QA parent in this environment' . PHP_EOL;
    exit(0);
}
$client = curl_init();
curl_setopt_array($client,[CURLOPT_COOKIEFILE=>'',CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>6,CURLOPT_PROXY=>'']);
[, $html] = overview_request($client,'index.php');
preg_match('/name="csrf"\s+value="([a-f0-9]{64})"/',$html,$token);
overview_request($client,'login.php',['username'=>$qa['email'],'password'=>$qa['password'],'csrf'=>$token[1] ?? '']);
[$status,$html] = overview_request($client,$route);
overview_expect($status===200 && preg_match('#<title>[^<]*’s week#u',$html)===1,'Linked overview puts the child’s name in the page title');
foreach (['Present','Late','Absent','New grades','Today’s lessons','Latest grades','Work due soon'] as $label) {
    overview_expect(str_contains($html,'>'.$label.'<'),'Linked overview shows '.$label);
}
overview_expect(!str_contains($html,'Excused'),'Only Present, Absent and Late are used (D-030)');
overview_expect(str_contains($html,'>School<') && str_contains($html,'schedule.php?child='),'Navigation has the School group for the chosen child');
overview_expect(!str_contains($html,'Choose a child'),'One child is shown without a list');
[$status] = overview_request($client,$route,['action'=>'cancel']);
overview_expect($status===403,'Overview refuses a request change without a valid token');
[$status,$html] = overview_request($client,'v2/parent/index.php?dialog=ask');
overview_expect($status===200 && str_contains($html,'id="ask-child"') && (str_contains($html,'>Send request<') || str_contains($html,'One request at a time')),'Ask for another child opens as a dialog');
if (preg_match('/name="csrf" value="([a-f0-9]{64})"><input type="hidden" name="action" value="ask"/',$html,$ask) === 1) {
    [$status,$html] = overview_request($client,'v2/parent/index.php',['csrf'=>$ask[1],'action'=>'ask','student_reference'=>'not a valid id!','relationship'=>'Parent']);
    overview_expect($status===422 && str_contains($html,'Enter the Student ID as it is printed'),'A malformed Student ID is refused and nothing is stored');
}
curl_setopt($client,CURLOPT_FOLLOWLOCATION,false);
[$status] = overview_request($client,'v2/account-home.php');
$location = (string) curl_getinfo($client,CURLINFO_REDIRECT_URL);
overview_expect($status===303 && str_ends_with($location,'/portal/v2/parent/index.php'),'A signed-in Parent on the account page is sent to the Overview');

// F-02 Attendance for the same verified QA child.
$attendance = 'v2/parent/attendance.php';
[$status,$html] = overview_request($client,$attendance);
overview_expect($status===200 && str_contains($html,'>Late and absent<') && str_contains($html,'>By month<'),'Attendance shows Late and absent and By month');
overview_expect(str_contains($html,'Released attendance by month</caption>'),'The month table has a caption');
overview_expect(!str_contains($html,'Excused'),'Attendance uses only Present, Late and Absent (D-030)');
overview_expect(str_contains($html,'aria-current="page"') && str_contains($html,'name="week"'),'Attendance is current in the menu and offers a week');
[$status,$html] = overview_request($client,$attendance.'?week=1999-01-04');
overview_expect($status===200 && str_contains($html,'Showing the current week'),'An unknown week falls back to the current week with a notice');
[$status,$html] = overview_request($client,$attendance.'?child=1');
overview_expect($status===404 && str_contains($html,'You cannot see this child'),'Attendance refuses a child outside the family');
[$status] = overview_request($client,$attendance,['child'=>'1']);
overview_expect($status===405,'Attendance refuses POST');

// F-03 Grades for the same verified QA child.
$grades = 'v2/parent/grades.php';
[$status,$html] = overview_request($client,$grades);
foreach (['Average','Graded','Waiting for a grade','Subjects','Graded work','By subject','How this is counted'] as $label) {
    overview_expect($status===200 && str_contains($html,'>'.$label.'<'),'Grades shows '.$label);
}
overview_expect(str_contains($html,'Graded work, newest first</caption>') && str_contains($html,'Left out, never 0'),'Grades has a table caption and says ungraded work is left out');
[$status,$html] = overview_request($client,$grades.'?subject=999999999');
overview_expect($status===404 && str_contains($html,'Subject not found'),'Grades refuses a subject the child does not have');
[$status,$html] = overview_request($client,$grades.'?child=1');
overview_expect($status===404 && str_contains($html,'You cannot see this child'),'Grades refuses a child outside the family');
[$status] = overview_request($client,$grades,['child'=>'1']);
overview_expect($status===405,'Grades refuses POST');

// F-04 Assignments for the same verified QA child.
$assignments = 'v2/parent/assignments.php';
[$status,$html] = overview_request($client,$assignments);
overview_expect($status===200 && str_contains($html,'Published work, newest due date first</caption>'),'Assignments shows the work table with a caption');
overview_expect(str_contains($html,'name="q"') && str_contains($html,'name="show"') && str_contains($html,'aria-current="page"'),'Assignments offers search and Show and is current in the menu');
[$status,$html] = overview_request($client,$assignments.'?show=graded');
overview_expect($status===200 && !str_contains($html,'>Open<') && !str_contains($html,'>Due today<'),'Show graded leaves out open work');
[$status,$html] = overview_request($client,$assignments.'?work=999999999');
overview_expect($status===404 && str_contains($html,'Work not found'),'Assignments refuses work the child does not have');
[$status,$html] = overview_request($client,$assignments.'?child=1');
overview_expect($status===404 && str_contains($html,'You cannot see this child'),'Assignments refuses a child outside the family');
[$status] = overview_request($client,$assignments,['child'=>'1']);
overview_expect($status===405,'Assignments refuses POST');

// F-05 Schedule for the same verified QA child.
$schedule = 'v2/parent/schedule.php';
[$status,$html] = overview_request($client,$schedule);
overview_expect($status===200 && str_contains($html,'>This week<') && str_contains($html,'’s lessons, '),'Schedule shows the week as a table with a caption');
overview_expect(str_contains($html,'scope="row"') && str_contains($html,'aria-label="Days"') && str_contains($html,'aria-current="page"'),'Schedule has period headers, day tabs and is current in the menu');
[$status,$html] = overview_request($client,$schedule.'?week=not-a-week');
overview_expect($status===200 && str_contains($html,'Showing the current week'),'An unknown week falls back to the current week with a notice');
[$status,$html] = overview_request($client,$schedule.'?child=1');
overview_expect($status===404 && str_contains($html,'You cannot see this child'),'Schedule refuses a child outside the family');
[$status] = overview_request($client,$schedule,['child'=>'1']);
overview_expect($status===405,'Schedule refuses POST');

// F-06 Documents: closed for now, a notice and no sample files.
$documents = 'v2/parent/documents.php';
[$status,$html] = overview_request($client,$documents);
overview_expect($status===200 && str_contains($html,'Documents are not available yet') && str_contains($html,'From the school, about '),'Documents shows the notice for the chosen child');
overview_expect(!str_contains($html,'Download') && !str_contains($html,'.pdf'),'Documents shows no sample files');
[$status,$html] = overview_request($client,$documents.'?child=1');
overview_expect($status===404 && str_contains($html,'You cannot see this child'),'Documents refuses a child outside the family');
[$status] = overview_request($client,$documents,['child'=>'1']);
overview_expect($status===405,'Documents refuses POST');
