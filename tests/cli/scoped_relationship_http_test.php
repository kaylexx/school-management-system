<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/fixtures/dev_database_lock.php';
require __DIR__.'/../../portal/lib/db.php';
require __DIR__.'/../../portal/lib/school_authority.php';
require __DIR__.'/../../portal/lib/staff_activation.php';
require __DIR__.'/../../portal/lib/staff_recovery.php';

function expect_fixture_password_change(PDO $db, CurlHandle $client, int $account, string $password): bool
{
    $fresh = bin2hex(random_bytes(18));
    [$status, , $body] = authority_http($client, 'principal/profile.php');
    if ($status !== 200 || !preg_match('~formData\.append\(\x27csrf\x27, "([0-9a-f]{64})"\)~', $body, $match)) {
        return false;
    }
    $fields = ['action'=>'change_password', 'csrf'=>$match[1], 'new_password'=>$fresh, 'confirm_password'=>$fresh];
    if (authority_http($client, 'principal/profile.php', $fields+['current_password'=>$password.'wrong'])[0] !== 403) {
        return false;
    }
    $original = school_query($db,'SELECT password FROM usertable WHERE userID=?',[$account])->fetchColumn();
    if (!password_verify($password,$original)
        || authority_http($client, 'principal/profile.php', $fields+['current_password'=>$password])[0] !== 200) {
        return false;
    }
    $stored = school_query($db,'SELECT password FROM usertable WHERE userID=?',[$account])->fetchColumn();
    return password_verify($fresh,$stored) && !password_verify($password,$stored);
}

function authority_http(CurlHandle $client, string $route, ?array $fields = null): array
{
    curl_setopt_array($client, [CURLOPT_URL=>"http://localhost/pgcps/portal/$route", CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROXY=>'', CURLOPT_TIMEOUT=>15]);
    if ($fields === null) {
        curl_setopt($client, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($client, CURLOPT_POST, true);
        curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    $body = curl_exec($client);
    return [curl_getinfo($client, CURLINFO_RESPONSE_CODE), is_string($body) ? json_decode($body, true) : null, is_string($body) ? $body : ''];
}
function client_authority(): CurlHandle
{
    $client = curl_init();
    curl_setopt($client, CURLOPT_COOKIEFILE, '');
    return $client;
}
function verify_authority(bool $ok, string $label): void
{
    global $pass, $fail;
    $pass += (int)$ok;
    $fail += (int)!$ok;
    echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;
}
$pass = $fail = $blocked = 0;
$prefix = 'scoped-'.bin2hex(random_bytes(7));
$users = [];
$organizations = [];
$attendanceId = 0;
try {
    if (!app_config_present() || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
        || !in_array(config('db.host'), ['localhost','127.0.0.1'], true)
        || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
        throw new RuntimeException('Unsafe fixture environment');
    }
    $db = db();
    [$s1,$s2] = $db->query('SELECT schoolID FROM schooltable ORDER BY schoolID LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    $password = bin2hex(random_bytes(18));
    $hash = hash_password($password);
    $actors = [];
    foreach (['issuer'=>1,'admin'=>1,'principal'=>2,'other-principal'=>2,'teacher'=>3,'parent'=>4,'stranger'=>4,'student'=>5,'other-student'=>5] as $name=>$role) {
        $email = "$prefix-$name@example.test";
        school_query($db, "INSERT INTO usertable(email,password,categoryID,firstName,surName,phone,gender,title,email_verified,schoolID)
          VALUES (?,?,?,'Fictional',?,'','1','Mr',1,?)", [$email,$hash,$role,$name,$s1]);
        $users[$name]=(int)$db->lastInsertId();
        $actors[$name]=client_authority();
        if (authority_http($actors[$name], 'login.php', ['username'=>$email,'password'=>$password])[0] !== 200) {
            throw new RuntimeException('Fixture login failed');
        }
        if ($role === 5) {
            school_query($db, "INSERT INTO student(studentID,email,address,classID,gradeID,schoolyear) VALUES (?,?,'Fixture',0,0,2025)", [$users[$name],$email]);
        }
    }
    $route='school_authority.php';
    $csrf=[];
    foreach (['issuer','admin','parent','stranger'] as $name) {
        [, $body]=authority_http($actors[$name],$route);
        $csrf[$name]=$body['csrf']??'';
    }
    $post=static function(string $actor,array $fields) use ($actors,&$csrf,$route): int {
        return authority_http($actors[$actor],$route,$fields+['csrf'=>$csrf[$actor]??'', 'reference'=>'synthetic-record-ref'])[0];
    };
    $principal=['action'=>'certify_principal','school'=>$s2,'subject'=>$users['principal']];
    verify_authority(authority_http(client_authority(),$route)[0]===401,'anonymous denied');
    verify_authority(authority_http($actors['teacher'],$route)[0]===403 && authority_http($actors['student'],$route)[0]===403,'teacher and student denied');
    verify_authority($post('admin',$principal)===403,'administrator role alone grants nothing');
    verify_authority(authority_http($actors['principal'],$route)[0]===403,'legacy default grants no reviewer access');
    school_query($db, "INSERT INTO school_administration_grant(administrator_id,school_id,evidence_ref,granted_at)
        VALUES (?,?,'independently-designated-synthetic-fixture',UTC_TIMESTAMP(6))", [$users['admin'],$s2]);
    verify_authority($post('admin',$principal)===403,'legacy grant without provenance denies');
    foreach ([$s2,$s1] as $school) {
        school_query($db, 'INSERT INTO authority_organization(label) VALUES (?)', [$prefix.'-fixture-organization-'.$school]);
        $organizations[$school]=(int)$db->lastInsertId();
        school_query($db, "INSERT INTO organization_school_scope(organization_id,school_id,evidence_ref,confirmed_at)
            VALUES (?,?,'synthetic-school-boundary',UTC_TIMESTAMP(6))", [$organizations[$school],$school]);
    }
    school_query($db, "INSERT INTO organization_grant_issuer(organization_id,administrator_id,authority_ref,confirmed_at,expires_at)
        VALUES (?,?,'synthetic-owner-delegation',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))",
        [$organizations[$s2],$users['issuer']]);
    $grantAction=['action'=>'issue_school_grant','subject'=>$users['admin'],'school'=>$s2];
    verify_authority($post('issuer',array_replace($grantAction,['subject'=>$users['issuer']]))===403,'issuer cannot grant their own school access');
    verify_authority($post('issuer',array_replace($grantAction,['school'=>$s1]))===403,'issuer denied in another synthetic organization');
    verify_authority($post('issuer',$grantAction)===200,'explicit organizational delegation issues a bounded grant');
    verify_authority($post('admin',array_replace($principal,['school'=>$s1]))===403,'administrator cannot certify outside explicit grant');
    verify_authority($post('admin',$principal+['csrf'=>'wrong'])===403,'wrong CSRF denied');
    verify_authority($post('admin',$principal)===200,'explicit school grant permits Principal certification');
    $report = 'principal/attendance_reporting.php?school=';
    [$reportStatus, $reportBody] = authority_http($actors['principal'], $report.$s2);
    verify_authority($reportStatus===503 && $reportBody===['state'=>'unavailable']
        && authority_http($actors['principal'], $report.$s1)[0]===403
        && authority_http($actors['teacher'], $report.$s2)[0]===403,
        'reporting denies cross-school and wrong-role access and withholds unverified aggregates');
    foreach (['send_bulk_message', 'send_absence_notifications'] as $notificationAction) {
        [$notificationStatus, $notificationBody] = authority_http(
            $actors['principal'], 'principal/communications.php', ['action'=>$notificationAction]
        );
        verify_authority($notificationStatus===503 && ($notificationBody['success']??null)===false
            && ($notificationBody['status']??null)==='unavailable',
            'Principal notification placeholder reports unavailable: '.$notificationAction);
    }
    [, $body]=authority_http($actors['principal'],$route);
    $csrf['principal']=$body['csrf']??'';
    $placement=['action'=>'certify_placement','school'=>$s2,'subject'=>$users['student']];
    verify_authority($post('principal',array_replace($placement,['school'=>$s1]))===403,'Principal cannot certify outside their school');
    verify_authority($post('parent',$placement)===403,'Parent cannot certify Student placement');
    verify_authority($post('principal',$placement)===200,'Principal certifies Student from independent enrollment reference');
    verify_authority($post('principal',$placement)===409,'duplicate placement rejected');
    school_query($db,"INSERT INTO parent_link_requests(parentID,studentID) VALUES (?,?)", [$users['parent'],$users['student']]);
    $request=(int)$db->lastInsertId();
    school_query($db,"INSERT INTO studentparenttable(parentid,studentID) VALUES (?,?)", [$users['stranger'],$users['student']]);
    verify_authority(authority_http($actors['stranger'],$route.'?student='.$users['student'])[0]===403,
        'legacy projection without verification grants no record access');
    verify_authority($post('principal',['action'=>'queue_legacy_pair','parent'=>$users['stranger'],'student'=>$users['student']])===200,
        'authorized reviewer can queue a legacy pair without granting access');
    $reject=(int)school_query($db,'SELECT requestID FROM parent_link_requests WHERE parentID=? AND studentID=?',
        [$users['stranger'],$users['student']])->fetchColumn();
    school_query($db,"INSERT INTO parent_link_requests(parentID,studentID) VALUES (?,?)", [$users['parent'],$users['other-student']]);
    $other=(int)$db->lastInsertId();
    [, $queue]=authority_http($actors['principal'],$route);
    verify_authority(array_column($queue['requests']??[],'requestID')===[$request,$reject],'queue excludes Student lacking certified school');
    $childRoute=$route.'?student='.$users['student'];
    verify_authority(authority_http($actors['parent'],$childRoute)[0]===403,'pending claim grants no record access');
    [$parentPageStatus, , $parentPage]=authority_http($actors['parent'],'parent/verified_children.php');
    verify_authority($parentPageStatus===200 && str_contains($parentPage,'No verified Student relationships')
        && !str_contains($parentPage,'Fictional student'),'Parent HTML view hides a pending Student');
    $decision=['action'=>'approved','request'=>$request,'evidence'=>'guardian_record'];
    verify_authority($post('principal',array_replace($decision,['request'=>$other]))===403,'uncertified placement prevents review');
    school_query($db, "INSERT INTO organization_grant_issuer(organization_id,administrator_id,authority_ref,confirmed_at,expires_at)
        VALUES (?,?,'synthetic-owner-delegation',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))",
        [$organizations[$s1],$users['issuer']]);
    verify_authority($post('issuer',array_replace($grantAction,['school'=>$s1]))===200,'separately delegated school can issue its own grant');
    verify_authority($post('admin',['action'=>'certify_principal','school'=>$s1,'subject'=>$users['other-principal']])===200,
        'separately certified second-school Principal');
    [, $otherQueue]=authority_http($actors['other-principal'],$route);
    $csrf['other-principal']=$otherQueue['csrf']??'';
    verify_authority($post('other-principal',['action'=>'certify_placement','school'=>$s1,'subject'=>$users['other-student']])===200
        && $post('principal',array_replace($decision,['request'=>$other]))===403
        && $post('other-principal',$decision)===403,'cross-school decisions denied in both directions');
    verify_authority($post('principal',$decision)===200,'scoped independent approval succeeds');
    verify_authority($post('principal',$decision)===409,'duplicate decision does not overwrite audit');
    [$ok,$record]=authority_http($actors['parent'],$childRoute);
    verify_authority($ok===200 && (int)($record['children'][0]['studentID']??0)===$users['student'],'verified Parent reads only current Student summary');
    [$verifiedPageStatus, , $verifiedPage]=authority_http($actors['parent'],'parent/verified_children.php');
    verify_authority($verifiedPageStatus===200 && str_contains($verifiedPage,'Fictional student')
        && !str_contains($verifiedPage,'Fictional other-student'),'Parent HTML view shows only the verified child');
    $day = $db->query('SELECT DATE_SUB(UTC_DATE(),INTERVAL 3 DAY)')->fetchColumn();
    school_query($db, "INSERT INTO attendance(studentID,classID,teacherID,status,date,period,notes)
        VALUES (?,(SELECT MIN(classID) FROM classtable),?,'present',?,'1','internal-fixture-note')",
        [$users['student'],$users['teacher'],$day]);
    $attendanceId=(int)$db->lastInsertId();
    $attendanceRoute='attendance_record.php?id='.$attendanceId;
    verify_authority(authority_http($actors['principal'],$attendanceRoute)[0]===403
        && authority_http($actors['parent'],$attendanceRoute)[0]===403,'unattested legacy attendance denies all tested readers');
    school_query($db, "INSERT INTO attendance_record_provenance
        (attendance_id,school_id,student_id,attendance_day,recorded_period,recorded_status,verified_by,verified_at,evidence_ref)
        VALUES (?,?,?,?,'1','present',?,UTC_TIMESTAMP(6),'synthetic-independent-school-record')",
        [$attendanceId,$s2,$users['student'],$day,$users['principal']]);
    verify_authority(authority_http($actors['principal'],$attendanceRoute)[0]===200
        && authority_http($actors['other-principal'],$attendanceRoute)[0]===403
        && authority_http($actors['parent'],$attendanceRoute)[0]===403,'ownership authorizes original school but not another school or unreleased Parent');
    school_query($db, "UPDATE attendance_record_provenance SET family_released_at=UTC_TIMESTAMP(6),
        family_released_by=?,family_release_ref='synthetic-family-release' WHERE attendance_id=?", [$users['principal'],$attendanceId]);
    [$released,$releasedBody,$releasedRaw]=authority_http($actors['parent'],$attendanceRoute);
    verify_authority($released===200 && ($releasedBody['attendance']['status']??null)==='present'
        && !str_contains($releasedRaw,'internal-fixture-note') && authority_http($actors['student'],$attendanceRoute)[0]===200
        && authority_http($actors['stranger'],$attendanceRoute)[0]===403 && authority_http($actors['teacher'],$attendanceRoute)[0]===403
        && authority_http($actors['admin'],$attendanceRoute)[0]===403,'verified family and Student receive released fields only; unrelated roles denied');
    school_query($db,"INSERT INTO assignments(assignmentName,subjectID,totalPoints)
        VALUES ('Fictional reviewed assignment',(SELECT MIN(subjectID) FROM subjects),100)",[]);
    $gradeAssignment=(int)$db->lastInsertId();
    school_query($db,"INSERT INTO student_grades(studentID,assignmentID,pointsEarned,percentage,letterGrade,gradedDate,comments)
        VALUES (?,?,90,90,'A',?,'internal-grade-fixture-note')",[$users['student'],$gradeAssignment,$day]);
    $gradeId=(int)$db->lastInsertId();
    $gradeRoute='grade_record.php?id='.$gradeId;
    verify_authority(authority_http($actors['principal'],$gradeRoute)[0]===403,'grade without verified origin is denied');
    school_query($db,"INSERT INTO verified_grade_record
        (grade_id,school_id,student_id,assignment_id,reviewed_label,points_earned,percentage,letter_grade,graded_day,verified_by,verified_at,evidence_ref)
        VALUES (?,?,?,?,'Fictional reviewed assignment',90,90,'A',?,?,UTC_TIMESTAMP(6),'synthetic-original-grade')",
        [$gradeId,$s2,$users['student'],$gradeAssignment,$day,$users['principal']]);
    verify_authority(authority_http($actors['principal'],$gradeRoute)[0]===200
        && authority_http($actors['student'],$gradeRoute)[0]===403
        && authority_http($actors['parent'],$gradeRoute)[0]===403,'unpublished grade is withheld from Student and Parent');
    school_query($db,"UPDATE verified_grade_record SET published_by=?,published_at=UTC_TIMESTAMP(6),publication_ref='synthetic-publication'
        WHERE grade_id=?",[$users['principal'],$gradeId]);
    [$gradeStatus,$publishedGrade,$publishedRaw]=authority_http($actors['parent'],$gradeRoute);
    verify_authority($gradeStatus===200 && ($publishedGrade['grade']['letter_grade']??null)==='A'
        && !str_contains($publishedRaw,'internal-grade-fixture-note')
        && authority_http($actors['student'],$gradeRoute)[0]===200
        && authority_http($actors['stranger'],$gradeRoute)[0]===403,'grade publication exposes only permitted fields to verified family');
    verify_authority(authority_http($actors['stranger'],$childRoute)[0]===403
        && authority_http($actors['parent'],$route.'?student='.$users['other-student'])[0]===403,'other Parent or other Student record denied');
    verify_authority($post('principal',array_replace($decision,['action'=>'rejected','request'=>$reject]))===200
        && authority_http($actors['stranger'],$childRoute)[0]===403,'rejection grants no record access');
    school_query($db,"INSERT INTO school_authority_reconciliation
      (subject_id,authority_kind,issue_kind,opened_at,opened_by,opening_scope_ref,evidence_ref)
      VALUES (?,'student_placement','conflicting',UTC_TIMESTAMP(6),?,'fixture','fixture-conflict')",[$users['student'],$users['admin']]);
    verify_authority(authority_http($actors['parent'],$childRoute)[0]===403
        && authority_http($actors['parent'],$attendanceRoute)[0]===403,'conflicting placement denies current and historical access for approved pair');
    school_query($db,'DELETE FROM school_authority_reconciliation WHERE subject_id=?',[$users['student']]);
    $transferPayload=['action'=>'start_transfer','student'=>$users['student'],'destination'=>$s1,'reference'=>'sending-school-record','csrf'=>$csrf['principal']];
    [$transferStatus,$transferBody]=authority_http($actors['principal'],$route,$transferPayload);
    $transfer=(int)($transferBody['transferID']??0);
    verify_authority($transferStatus===200 && $transfer>0
        && $post('principal',['action'=>'accept_transfer','transfer'=>$transfer])===403,'sending Principal cannot accept on behalf of receiving school');
    verify_authority($post('other-principal',['action'=>'accept_transfer','transfer'=>$transfer])===200
        && authority_http($actors['parent'],$childRoute)[0]===200,'dual-school transfer preserves the approved Parent relationship');
    verify_authority(authority_http($actors['principal'],$attendanceRoute)[0]===200
        && authority_http($actors['other-principal'],$attendanceRoute)[0]===403
        && authority_http($actors['parent'],$attendanceRoute)[0]===200,'transfer keeps the original school boundary and verified Parent release');
    verify_authority($post('principal',['action'=>'revoked','request'=>$request])===403
        && $post('other-principal',['action'=>'accept_transfer','transfer'=>$transfer])===409,'former school decision and transfer replay denied');
    verify_authority($post('other-principal',['action'=>'revoked','request'=>$request])===200
        && authority_http($actors['parent'],$childRoute)[0]===403,'revocation removes access in existing Parent session');
    verify_authority(authority_http($actors['parent'],$attendanceRoute)[0]===403
        && authority_http($actors['student'],$attendanceRoute)[0]===200,'Parent revocation terminates historical access without removing Student access');
    verify_authority(authority_http($actors['parent'],$gradeRoute)[0]===403
        && authority_http($actors['student'],$gradeRoute)[0]===200
        && authority_http($actors['principal'],$gradeRoute)[0]===200
        && authority_http($actors['other-principal'],$gradeRoute)[0]===403,
        'grade release follows transfer ownership and Parent revocation');
    school_query($db,"UPDATE attendance SET status='late' WHERE attendanceID=?",[$attendanceId]);
    verify_authority(authority_http($actors['student'],$attendanceRoute)[0]===403
        && (int)school_query($db,'SELECT COUNT(*) FROM attendance_record_access WHERE attendance_id=?',[$attendanceId])->fetchColumn()===6,
        'changed source requires re-attestation and successful reads are audited');
    school_query($db,"UPDATE attendance SET status='present' WHERE attendanceID=?",[$attendanceId]);
    $directory = 'student_directory.php?school=';
    [, $beforeGrant] = authority_http($actors['other-principal'],$directory.$s1);
    verify_authority(in_array($users['student'],array_map('intval',array_column($beforeGrant['students']??[],'student_id')),true)
        && authority_http($actors['other-principal'],$directory.$s2)[0]===403
        && authority_http($actors['admin'],$directory.$s2)[0]===403,
        'verified directory follows current placement and denies organizational authority alone');
    $origin = school_query($db,'SELECT scope_id FROM organization_school_scope WHERE current_school_id=?',[$s2])->fetchColumn();
    school_query($db,"INSERT INTO administrator_record_read_authority
       (scope_id,administrator_id,attested_by,evidence_ref,confirmed_at,expires_at)
       VALUES (?,?,?,'synthetic-record-reader',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6), INTERVAL 1 DAY))",
       [$origin,$users['admin'],$users['issuer']]);
    school_query($db,"INSERT INTO teacher_attendance_read_authority
       (attendance_id,scope_id,teacher_id,attested_by,assignment_ref,roster_ref,confirmed_at,expires_at)
       VALUES (?,?,?,?,'synthetic-teaching-assignment','synthetic-roster',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6), INTERVAL 1 DAY))",
       [$attendanceId,$origin,$users['teacher'],$users['issuer']]);
    school_query($db,"INSERT INTO teacher_grade_read_authority
       (grade_id,scope_id,teacher_id,attested_by,assignment_ref,roster_ref,confirmed_at,expires_at)
       VALUES (?,?,?,?,'synthetic-teaching-assignment','synthetic-roster',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6), INTERVAL 1 DAY))",
       [$gradeId,$origin,$users['teacher'],$users['issuer']]);
    verify_authority(authority_http($actors['admin'],$attendanceRoute)[0]===200
        && authority_http($actors['teacher'],$attendanceRoute)[0]===200
        && authority_http($actors['admin'],$directory.$s2)[0]===200
        && authority_http($actors['admin'],$directory.$s1)[0]===403
        && authority_http($actors['teacher'],$directory.$s2)[0]===403,
        'separate Administrator read grant and exact Teacher roster attestation permit only scoped reads');
    verify_authority(authority_http($actors['admin'],$gradeRoute)[0]===200
        && authority_http($actors['teacher'],$gradeRoute)[0]===200,
        'verified Administrator school scope and exact Teacher assignment permit grade read');
    school_query($db,'UPDATE teacher_attendance_read_authority SET revoked_at=UTC_TIMESTAMP(6) WHERE attendance_id=?',[$attendanceId]);
    school_query($db,'UPDATE administrator_record_read_authority SET revoked_at=UTC_TIMESTAMP(6) WHERE administrator_id=?',[$users['admin']]);
    verify_authority(authority_http($actors['teacher'],$attendanceRoute)[0]===403
        && authority_http($actors['admin'],$attendanceRoute)[0]===403
        && authority_http($actors['admin'],$directory.$s2)[0]===403,'record authority revocation applies to existing sessions');
    $insertPeriod = static function (?string $reviewed) use ($db,$s2,$day,$users): int {
        school_query($db,"INSERT INTO verified_attendance_period
          (school_id,timezone,start_day,end_day,academic_calendar_ref,opportunity_source_ref,reviewed_by,reviewed_at)
          VALUES (?,'America/New_York',?,?,'synthetic-calendar','synthetic-opportunities',?,?)",
          [$s2,$day,$day,$users['principal'],$reviewed]);
        return (int)$db->lastInsertId();
    };
    $reviewed = $db->query('SELECT UTC_TIMESTAMP(6)')->fetchColumn();
    $readyPeriod=$insertPeriod(null);
    school_query($db,"INSERT INTO verified_attendance_opportunity
      (period_id,opportunity_key,student_id,school_day,elapsed_at,attendance_id)
      VALUES (?,'slot-a',?,?,?,?),(?,'slot-b',?,?,?,NULL)",
      [$readyPeriod,$users['student'],$day,$day.' 18:00:00',$attendanceId,$readyPeriod,$users['student'],$day,$day.' 19:00:00']);
    $periodRoute=$report.$s2.'&period='.$readyPeriod;
    verify_authority(authority_http($actors['principal'],$periodRoute)[0]===503,'unreviewed attendance period stays unavailable');
    school_query($db,'UPDATE verified_attendance_period SET reviewed_at=? WHERE period_id=?',[$reviewed,$readyPeriod]);
    [$readyStatus,$ready] = authority_http($actors['principal'],$periodRoute);
    verify_authority($readyStatus===200 && ($ready['totals']['rate']??null)==1
        && ($ready['totals']['coverage']??null)===0.5 && ($ready['totals']['missing']??null)===1
        && ($ready['period']['timezone']??null)==='America/New_York'
        && authority_http($actors['other-principal'],$periodRoute)[0]===403,
        'reviewed reporting period separates rate and coverage and denies cross-school access');
    $emptyPeriod=$insertPeriod($reviewed);
    [$emptyStatus,$empty]=authority_http($actors['principal'],$report.$s2.'&period='.$emptyPeriod);
    verify_authority($emptyStatus===200 && ($empty['state']??null)==='empty','reviewed period with no opportunities is empty');
    school_query($db,"UPDATE attendance SET status='late' WHERE attendanceID=?",[$attendanceId]);
    verify_authority(authority_http($actors['principal'],$periodRoute)[0]===503,
        'source changes invalidate reviewed reporting instead of silently omitting marks');
    school_query($db,'UPDATE student_grades SET percentage=80 WHERE gradeID=?',[$gradeId]);
    verify_authority(authority_http($actors['student'],$gradeRoute)[0]===403,'grade source correction requires new evidence and publication');
    verify_authority(authority_http($actors['parent'],'parent/grades.php')[0]===403,'legacy historical data route contained');

    $inviteEmail="$prefix-invited@example.test";
    $invite=['action'=>'invite_principal','email'=>$inviteEmail,'school'=>$s2,
        'first_name'=>'Fictional','last_name'=>'Invite','csrf'=>$csrf['admin']];
    [$inviteStatus,$inviteResponse]=authority_http($actors['admin'],$route,$invite);
    $inviteId=(int)school_query($db,'SELECT userID FROM usertable WHERE email=?',[$inviteEmail])->fetchColumn();
    if ($inviteId) {
        $users['invited']=$inviteId;
    }
    verify_authority($inviteStatus===200 && ($inviteResponse['delivery']??null)==='simulated'
        && !isset($inviteResponse['code']) && $inviteId>0,'scoped Principal invitation is simulated and does not return its secret');
    if (!$inviteId) {
        throw new RuntimeException('Invitation prerequisite failed');
    }
    $token=bin2hex(random_bytes(32));
    // A synthetic replacement digest exercises redemption without reading notification secrets.
    school_query($db,'UPDATE staff_activation_invitation SET token_digest=UNHEX(?)
        WHERE target_id=? AND superseded_at IS NULL', [hash('sha256',$token),$inviteId]);
    verify_authority(authority_http($actors['admin'],$route,$invite)[0]===200
        && authority_http(client_authority(),'staff_activate.php',['code'=>$token,'password'=>$password])[0]===400,
        'reissuing the invitation invalidates the previous code');
    $token=bin2hex(random_bytes(32));
    school_query($db,'UPDATE staff_activation_invitation SET token_digest=UNHEX(?)
        WHERE target_id=? AND superseded_at IS NULL', [hash('sha256',$token),$inviteId]);
    verify_authority(authority_http(client_authority(),'login.php',['username'=>$inviteEmail,'password'=>$password])[0]===401,
        'pending Principal cannot authenticate');
    $activation=['code'=>$token,'password'=>$password];
    verify_authority(authority_http(client_authority(),'staff_activate.php',$activation)[0]===200
        && authority_http(client_authority(),'staff_activate.php',$activation)[0]===400
        && authority_http(client_authority(),'login.php',['username'=>$inviteEmail,'password'=>$password])[0]===200,
        'activation establishes modern sign-in and cannot be replayed');
    verify_authority(expect_fixture_password_change($db,$actors['principal'],$users['principal'],$password),
        'Principal password replacement requires current credential and invalidates it');
    $activeClient=client_authority();
    authority_http($activeClient,'login.php',['username'=>$inviteEmail,'password'=>$password]);
    $recoverClient=client_authority();
    [$recoverStatus,$recoverResponse]=authority_http($recoverClient,'staff_recover.php',['action'=>'request','email'=>$inviteEmail]);
    [$unknownStatus,$unknownResponse]=authority_http($recoverClient,'staff_recover.php',['action'=>'request','email'=>"$prefix-unknown@example.test"]);
    verify_authority($recoverStatus===200 && $unknownStatus===200 && $recoverResponse===$unknownResponse
        && (int)school_query($db,'SELECT COUNT(*) FROM credential_recovery WHERE user_id=?',[$inviteId])->fetchColumn()===1,
        'known and unknown recovery requests return identical feedback');
    $reset=bin2hex(random_bytes(32));
    school_query($db,'UPDATE credential_recovery SET token_digest=UNHEX(?) WHERE user_id=?', [hash('sha256',$reset),$inviteId]);
    $resetFields=['action'=>'redeem','code'=>$reset,'password'=>bin2hex(random_bytes(18))];
    verify_authority(authority_http($recoverClient,'staff_recover.php',$resetFields)[0]===200
        && authority_http($recoverClient,'staff_recover.php',$resetFields)[0]===400
        && authority_http($activeClient,'principal/index.php')[0]===302
        && authority_http($activeClient,$route)[0]===401
        && authority_http(client_authority(),'login.php',['username'=>$inviteEmail,'password'=>$resetFields['password']])[0]===200,
        'one-time recovery changes password and invalidates an existing guarded session');
    verify_authority($post('issuer',array_replace($grantAction,['action'=>'revoke_school_grant']))===200
        && $post('admin',$principal)===403,'audited revocation removes Administrator scope');
    $teacherEmail="$prefix-teacher@example.test";
    school_query($db, "INSERT INTO verified_staff_recovery_channel(user_id,staff_role,verified_email,organization_id,attested_by,
        identity_evidence_ref,channel_evidence_ref,attested_at,expires_at)
        VALUES (?,3,?,?,?,'synthetic-employment-evidence','synthetic-verified-email',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))",
        [$users['teacher'],$teacherEmail,$organizations[$s2],$users['issuer']]);
    $teacherRecovery=['action'=>'request','email'=>$teacherEmail];
    verify_authority(authority_http($recoverClient,'staff_recover.php',$teacherRecovery)[0]===200
        && (int)school_query($db,'SELECT COUNT(*) FROM credential_recovery WHERE user_id=?',[$users['teacher']])->fetchColumn()===1,
        'existing Teacher with attested identity and email is eligible for recovery');
    school_query($db,'UPDATE verified_staff_recovery_channel SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=?',[$users['teacher']]);
    $teacherToken=bin2hex(random_bytes(32));
    school_query($db,'UPDATE credential_recovery SET token_digest=UNHEX(?) WHERE user_id=?',[hash('sha256',$teacherToken),$users['teacher']]);
    verify_authority(authority_http($recoverClient,'staff_recover.php',['action'=>'redeem','code'=>$teacherToken,'password'=>$password])[0]===400,
        'revoked verified channel denies an already-issued recovery code');
    foreach (['new-admin'=>ROLE_ADMIN,'new-teacher'=>ROLE_TEACHER] as $name=>$newRole) {
        $email = "$prefix-$name@example.test";
        school_query($db,"INSERT INTO staff_credential_authority
          (organization_id,officer_id,witness_id,staff_role,purpose,email,first_name,last_name,identity_ref,assignment_ref,channel_ref,confirmed_at,expires_at)
          VALUES (?,?,?,?,'activate',?,'Fictional',?,'synthetic-identity','synthetic-employment','synthetic-channel',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6), INTERVAL 1 DAY))",
          [$organizations[$s2],$users['issuer'],$users['admin'],$newRole,$email,$name]);
        $authority = (int)$db->lastInsertId();
        $issue = ['action'=>'issue_staff_credential','authority'=>$authority];
        verify_authority($post('admin',$issue)===403,'witness cannot issue '.$name.' credentials');
        [$issued,$outcome]=authority_http($actors['issuer'],$route,$issue+['csrf'=>$csrf['issuer']]);
        $users[$name]=(int)school_query($db,'SELECT target_id FROM staff_credential_authority WHERE authority_id=?',[$authority])->fetchColumn();
        $token=bin2hex(random_bytes(32));
        school_query($db,'UPDATE staff_credential_authority SET digest=UNHEX(?) WHERE authority_id=?',[hash('sha256',$token),$authority]);
        $pending=client_authority();
        $fields=['code'=>$token,'password'=>$password];
        verify_authority($issued===200 && $outcome===['state'=>'simulated'] && $post('issuer',$issue)===403
            && authority_http($pending,'login.php',['username'=>$email,'password'=>$password])[0]!==200
            && authority_http($pending,'staff_activate.php',$fields)[0]===200
            && authority_http($pending,'staff_activate.php',$fields)[0]===400,'one-time activation requires attested channel: '.$name);
        [$signedIn,$destination]=authority_http($pending,'login.php',['username'=>$email,'password'=>$password]);
        $legacy = $newRole === ROLE_ADMIN ? 'admin/index.php' : 'teacher/index.php';
        verify_authority($signedIn===200 && ($destination['action']??null)==='staff_account.php'
            && authority_http($pending,'staff_account.php')[0]===200
            && authority_http($pending,$legacy)[0]===302
            && authority_http($pending,$directory.$s2)[0]===403,'activation permits sign-in without legacy or scoped record access: '.$name);
    }
    school_query($db,"INSERT INTO staff_credential_authority
      (organization_id,officer_id,witness_id,staff_role,purpose,email,first_name,last_name,target_id,identity_ref,assignment_ref,channel_ref,confirmed_at,expires_at)
      VALUES (?,?,?,3,'assisted_recovery',?,'Fictional','Teacher',?,'synthetic-in-person-identity','synthetic-employment','synthetic-private-handoff',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6), INTERVAL 1 DAY))",
      [$organizations[$s2],$users['issuer'],$users['admin'],$teacherEmail,$users['teacher']]);
    $assisted = (int)$db->lastInsertId();
    [$issued,$handoff]=authority_http($actors['issuer'],$route,
        ['action'=>'issue_staff_credential','authority'=>$assisted,'csrf'=>$csrf['issuer']]);
    $replacement=bin2hex(random_bytes(18));
    $fields=['action'=>'redeem','code'=>$handoff['code']??'','password'=>$replacement];
    verify_authority($issued===200 && ($handoff['state']??null)==='issued_for_private_handoff'
        && authority_http($recoverClient,'staff_recover.php',$fields)[0]===200
        && authority_http($recoverClient,'staff_recover.php',$fields)[0]===400
        && authority_http($actors['teacher'],'teacher/profile.php')[0]===302
        && authority_http(client_authority(),'login.php',['username'=>$teacherEmail,'password'=>$replacement])[0]===200,
        'assisted recovery is one-time, revokes existing sessions and allows legitimate sign-in');
    $rateKey='fixture-rate:'.$prefix;
    try {
        verify_authority(recovery_budget($db,$rateKey,2) && recovery_budget($db,$rateKey,2)
            && !recovery_budget($db,$rateKey,2),'recovery bucket denies attempts above the configured budget');
    } finally {
        school_query($db,'DELETE FROM recovery_rate_bucket WHERE bucket_key=UNHEX(?)',[hash('sha256',$rateKey)]);
    }
} catch(Throwable $error) {
    ++$blocked;
    echo 'BLOCKED scoped fixture stopped ('.get_class($error).').'.PHP_EOL;
    if($error instanceof PDOException) echo 'Driver code '.($error->errorInfo[1]??'unknown').PHP_EOL;
} finally {
    if(isset($db) && $users) {
        $ids=array_values($users);
        $slots=implode(',',array_fill(0,count($ids),'?'));
        try {
            if (isset($gradeId)) {
                school_query($db,'DELETE FROM grade_record_access WHERE grade_id=?',[$gradeId]);
                school_query($db,'DELETE FROM teacher_grade_read_authority WHERE grade_id=?',[$gradeId]);
                school_query($db,'DELETE FROM verified_grade_record WHERE grade_id=?',[$gradeId]);
                school_query($db,'DELETE FROM student_grades WHERE gradeID=?',[$gradeId]);
            }
            if (isset($gradeAssignment)) {
                school_query($db,'DELETE FROM assignments WHERE assignmentID=?',[$gradeAssignment]);
            }
            school_query($db,"DELETE FROM verified_attendance_opportunity WHERE period_id IN
                (SELECT period_id FROM verified_attendance_period WHERE reviewed_by IN ($slots))",$ids);
            school_query($db,"DELETE FROM verified_attendance_period WHERE reviewed_by IN ($slots)",$ids);
            if ($attendanceId) {
                school_query($db,'DELETE FROM teacher_attendance_read_authority WHERE attendance_id=?',[$attendanceId]);
                school_query($db,'DELETE FROM attendance_record_access WHERE attendance_id=?',[$attendanceId]);
                school_query($db,'DELETE FROM attendance_record_provenance WHERE attendance_id=?',[$attendanceId]);
                school_query($db,'DELETE FROM attendance WHERE attendanceID=?',[$attendanceId]);
            }
            school_query($db,"DELETE FROM parent_relationship_verification WHERE request_id IN
              (SELECT requestID FROM parent_link_requests WHERE parentID IN ($slots))",$ids);
            school_query($db,"DELETE FROM school_authority_reconciliation WHERE subject_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM student_placement_transfer WHERE student_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM student_school_placement WHERE student_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM principal_school_review_assignment WHERE principal_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM staff_activation_invitation WHERE target_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM credential_recovery WHERE user_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM verified_staff_recovery_channel WHERE user_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM staff_credential_authority WHERE officer_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM student_directory_access WHERE viewer_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM administrator_record_read_authority WHERE administrator_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM school_grant_provenance WHERE grant_id IN
                (SELECT grant_id FROM school_administration_grant WHERE administrator_id IN ($slots))",$ids);
            school_query($db,"DELETE FROM school_administration_grant WHERE administrator_id IN ($slots)",$ids);
            school_query($db,"DELETE FROM organization_grant_issuer WHERE administrator_id IN ($slots)",$ids);
            foreach ($organizations as $organization) {
                school_query($db,'DELETE FROM organization_school_scope WHERE organization_id=?',[$organization]);
                school_query($db,'DELETE FROM authority_organization WHERE organization_id=?',[$organization]);
            }
            school_query($db,"DELETE FROM usertable WHERE userID IN ($slots)",$ids);
        } catch(Throwable) {
            ++$blocked;
            echo "BLOCKED scoped fixture cleanup requires review.\n";
        }
    }
}
echo "$pass passed, $fail failed, $blocked blocked.\n";
exit(!$fail&&!$blocked&&$pass?0:1);
