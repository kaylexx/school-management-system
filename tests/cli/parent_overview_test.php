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

// F-06 Documents: the released documents about the chosen child, with a checked download. The test releases its
// own small file to the QA child (student target, parents only) and removes it, file included, afterwards.
require_once __DIR__ . '/../../portal/lib/documents.php';
$documents = 'v2/parent/documents.php';
$qaParent = (int) school_query($db,'SELECT userID FROM usertable WHERE email=?',[$qa['email']])->fetchColumn();
$qaChild = (int) (school_parent_children($db,$qaParent,null)[0]['studentID'] ?? 0);
$facts = $qaChild ? document_student_facts($db,$qaChild) : null;
$fixtureDoc = null;
$fixtureKey = null;
try {
    if ($facts !== null) {
        $fixtureKey = bin2hex(random_bytes(32));
        $body = "%PDF-1.4\n% Fictional test document.\n%%EOF\n";
        file_put_contents(document_storage_path($fixtureKey),$body);
        school_query($db,"INSERT INTO document(organization_id,school_id,prepared_by,prepared_role,state,created_at,changed_at) VALUES (?,?,?,2,'draft',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",
            [$facts['org'],$facts['school'],$qaParent]);
        $fixtureDoc = (int) $db->lastInsertId();
        school_query($db,"INSERT INTO document_version(document_id,version_no,title,doc_type,audience,visibility,file_name,file_mime,file_bytes,file_sha256,storage_key,created_by,created_at,sealed_at)
            VALUES (?,1,'Fixture letter to families','Letter','families','parents','fixture-letter.pdf','application/pdf',?,?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",
            [$fixtureDoc,strlen($body),hash('sha256',$body),$fixtureKey,$qaParent]);
        $version = (int) $db->lastInsertId();
        school_query($db,"INSERT INTO document_target(version_id,kind,target_id) VALUES (?,'student',?)",[$version,$qaChild]);
        school_query($db,"UPDATE document SET state='released',current_version_id=?,released_version_id=?,released_by=?,released_at=UTC_TIMESTAMP(6) WHERE document_id=?",
            [$version,$version,$qaParent,$fixtureDoc]);
    }
    [$status,$html] = overview_request($client,$documents);
    overview_expect($status===200 && str_contains($html,'From the school, about ')
        && (str_contains($html,'Documents from the school, newest first</caption>') || str_contains($html,'No documents yet')),'Documents shows the table with a caption, or No documents yet');
    overview_expect(!str_contains($html,'Documents are not available yet') && !str_contains($html,'Proposed page'),'Documents shows the filled page without the design banner');
    if ($fixtureDoc !== null) {
        $pattern = '#href="([^"]*/parent/document\.php\?id=' . $fixtureDoc . ')" download>Download<span class="bs2-visually-hidden"> ([^<]+)</span>#';
        overview_expect(preg_match($pattern,$html,$link)===1 && html_entity_decode($link[2])==='Fixture letter to families, PDF, 1 KB','A download link names the document, its type and its size');
        curl_setopt($client,CURLOPT_URL,preg_replace('#/portal/$#','',$base) . html_entity_decode($link[1]));
        curl_setopt($client,CURLOPT_HTTPGET,true);
        curl_setopt($client,CURLOPT_HEADER,true);
        $raw = (string) curl_exec($client);
        curl_setopt($client,CURLOPT_HEADER,false);
        overview_expect(curl_getinfo($client,CURLINFO_RESPONSE_CODE)===200 && stripos($raw,'Content-Disposition: attachment; filename="fixture-letter.pdf"')!==false
            && stripos($raw,'X-Content-Type-Options: nosniff')!==false && str_ends_with($raw,$body),'Download sends the file as an attachment after the access check');
        overview_expect((int) school_query($db,"SELECT COUNT(*) FROM document_access WHERE document_id=? AND user_id=? AND action='file'",[$fixtureDoc,$qaParent])->fetchColumn()===1,'The download is logged');
    }
} finally {
    if ($fixtureDoc !== null) {
        foreach (['DELETE FROM document_access WHERE document_id=?','DELETE t FROM document_target t JOIN document_version v ON v.version_id=t.version_id WHERE v.document_id=?',
            "UPDATE document SET current_version_id=NULL,released_version_id=NULL,state='draft' WHERE document_id=?",'DELETE FROM document_version WHERE document_id=?',
            'DELETE FROM document WHERE document_id=?'] as $sql) {
            school_query($db,$sql,[$fixtureDoc]);
        }
    }
    if ($fixtureKey !== null && is_file(document_storage_path($fixtureKey))) {
        unlink(document_storage_path($fixtureKey));
    }
}
[$status] = overview_request($client,'v2/parent/document.php?id=999999999');
overview_expect($status===404,'Download refuses a document the parent may not open');
[$status] = overview_request($client,'v2/parent/document.php?id=abc');
overview_expect($status===404,'Download refuses a malformed id');
[$status,$html] = overview_request($client,$documents.'?child=1');
overview_expect($status===404 && str_contains($html,'You cannot see this child'),'Documents refuses a child outside the family');
[$status] = overview_request($client,$documents,['child'=>'1']);
overview_expect($status===405,'Documents refuses POST');

// F-07 Messages: written to staff who work with the child; nothing is stored when the form is refused.
$messages = 'v2/parent/messages.php';
[$status,$html] = overview_request($client,$messages);
overview_expect($status===200 && str_contains($html,'With the school, about ') && str_contains($html,'>Write to the school<')
    && str_contains($html,'>Earlier messages<') && str_contains($html,'>Urgent or worried?<'),'Messages shows the form, earlier messages and the urgent card');
overview_expect(str_contains($html,'aria-describedby="body-hint"') && str_contains($html,'Authorized school staff can read this message.'),'Who can read the message is linked to the field');
overview_expect(str_contains($html,'messages.php') && str_contains($html,'aria-current="page"') && !str_contains($html,'reports.php'),'Messages is current in the menu and the Parent menu has no Reports');
[$status] = overview_request($client,$messages,['action'=>'send','body'=>'Hello']);
overview_expect($status===403,'Messages refuses a send without a valid token');
if (preg_match('/name="csrf" value="([a-f0-9]{64})"><input type="hidden" name="action" value="send"/',$html,$send) === 1) {
    $before = (int) school_query($db,'SELECT COUNT(*) FROM message_item',[])->fetchColumn();
    [$status,$html] = overview_request($client,$messages,['csrf'=>$send[1],'action'=>'send','to'=>'999999999','topic'=>'question','body'=>'Kept text 42']);
    overview_expect($status===422 && str_contains($html,'Choose who to write to.') && str_contains($html,'Kept text 42'),'Someone who does not work with the child cannot be chosen and the text is kept');
    [$status,$html] = overview_request($client,$messages,['csrf'=>$send[1],'action'=>'send','to'=>'999999999','topic'=>'question','body'=>'  ']);
    overview_expect($status===422 && str_contains($html,'Write a message.'),'An empty message is refused');
    overview_expect((int) school_query($db,'SELECT COUNT(*) FROM message_item',[])->fetchColumn()===$before,'Nothing is stored when a message is refused');
}
[$status,$html] = overview_request($client,$messages.'?child=1');
overview_expect($status===404 && str_contains($html,'You cannot see this child'),'Messages refuses a child outside the family');

// F-08 Your account: one save for the cards, the password apart; refused changes store nothing.
$profile = 'v2/parent/profile.php';
[$status,$html] = overview_request($client,$profile);
foreach (['Personal details','Address','Emergency contact','Change password','Your children','Text messages from the school','Sign out'] as $label) {
    overview_expect($status===200 && str_contains($html,'>'.$label.'<'),'Your account shows '.$label);
}
overview_expect(substr_count($html,'form="account-details"')>=4 && str_contains($html,'id="account-status"') && str_contains($html,'id="leave-dialog"'),'The cards share one Save details with a save bar and the leave dialog');
overview_expect(str_contains($html,'autocomplete="given-name"') && str_contains($html,'autocomplete="street-address"') && str_contains($html,'autocomplete="current-password"'),'Fields carry their autocomplete values');
[$status] = overview_request($client,$profile,['action'=>'details']);
overview_expect($status===403,'Your account refuses a save without a valid token');
if (preg_match('/name="csrf" value="([a-f0-9]{64})"><input type="hidden" name="action" value="details"/',$html,$save) === 1) {
    $stamp = school_query($db,'SELECT changed_at FROM parent_account_contact WHERE parent_id=(SELECT userID FROM usertable WHERE email=?)',[$qa['email']])->fetchColumn();
    [$status,$html] = overview_request($client,$profile,['csrf'=>$save[1],'action'=>'details','first'=>'Kept','last'=>'Name','other_phone'=>'12']);
    overview_expect($status===422 && str_contains($html,'Enter a phone number with 10 to 15 digits') && str_contains($html,'value="Kept"'),'A bad phone number is refused and the typed values stay');
    overview_expect(school_query($db,'SELECT changed_at FROM parent_account_contact WHERE parent_id=(SELECT userID FROM usertable WHERE email=?)',[$qa['email']])->fetchColumn()===$stamp
        && school_query($db,'SELECT firstName FROM usertable WHERE email=?',[$qa['email']])->fetchColumn()!=='Kept','Nothing is saved when a field is refused');
    [$status,$html] = overview_request($client,$profile,['csrf'=>$save[1],'action'=>'password','current'=>'not-the-password-'.bin2hex(random_bytes(4)),'replacement'=>'abcdefgh12','confirmation'=>'abcdefgh12']);
    overview_expect($status===422 && str_contains($html,'Current password is not correct') && str_contains($html,'Your password was not changed. Try again.'),'A wrong current password changes nothing');
}
[$status,$html] = overview_request($client,$profile.'?dialog=ask');
overview_expect($status===200 && str_contains($html,'id="ask-child"'),'Ask for another child opens the same dialog as on Overview');
