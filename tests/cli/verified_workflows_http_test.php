<?php
declare(strict_types=1);

require_once __DIR__.'/fixtures/dev_database_lock.php';
require_once __DIR__.'/../../portal/lib/db.php';
require_once __DIR__.'/../../portal/lib/record_authority.php';
require_once __DIR__.'/../../portal/lib/reviewed_intake.php';

if (app_env()!=='local' || config('db.name')!==DEV_DATABASE_NAME
    || !in_array(config('db.host'),['localhost','127.0.0.1','::1'],true)
    || config('notify.driver')!=='log' || config('notify.live_enabled')!==false) {
    fwrite(STDERR,'Synthetic local environment required.'.PHP_EOL);
    exit(1);
}

function workflow_http(CurlHandle $client, string $path, ?array $data=null, ?string $csrf=null): array
{
    curl_setopt_array($client,[CURLOPT_URL=>'http://localhost/pgcps/portal/'.$path,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_TIMEOUT=>15,CURLOPT_PROXY=>'',CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$csrf===null?[]:
        ['Content-Type: application/json','X-CSRF-Token: '.$csrf]]);
    if ($data===null) {
        curl_setopt($client,CURLOPT_HTTPGET,true);
    } else {
        curl_setopt($client,CURLOPT_POST,true);
        curl_setopt($client,CURLOPT_POSTFIELDS,$csrf===null?http_build_query($data):json_encode($data,JSON_THROW_ON_ERROR));
    }
    $body=curl_exec($client);
    return [curl_getinfo($client,CURLINFO_RESPONSE_CODE),is_string($body)?(json_decode($body,true)??[]):[]];
}

$db=db();
if ($db->query('SELECT DATABASE()')->fetchColumn()!==DEV_DATABASE_NAME) {
    exit(1);
}
$insert=static function(string $sql,array $args) use ($db): int {
    school_query($db,$sql,$args);
    return (int)$db->lastInsertId();
};
$check=static function(bool $ok,string $label): void {
    echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;
    if (!$ok) throw new RuntimeException('Test assertion failed.');
};
$sessions=[]; $assignment=$grade=$report=$period=$historicalPlacement=null; $exit=0;
try {
    $path=app_root().'/storage/dev/qa-accounts.json';
    if (!is_file($path)) throw new RuntimeException('Provision the persistent QA identities first.');
    $credentials=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
    $actors=$ids=[];
    foreach (['administrator','principal','teacher','parent','student'] as $name) {
        $email="qa-$name@example.test";
        if (($credentials[$name]['email']??null)!==$email) throw new RuntimeException('Unexpected fixture identity.');
        $actors[$name]=curl_init();
        curl_setopt($actors[$name],CURLOPT_COOKIEFILE,'');
        [$status]=workflow_http($actors[$name],'login.php',['username'=>$email,'password'=>$credentials[$name]['password']]);
        $check($status===200,'synthetic sign-in for '.$name);
        $ids[$name]=(int)school_query($db,'SELECT userID FROM usertable WHERE email=?',[$email])->fetchColumn();
    }
    unset($credentials);
    $principal=$ids['principal']; $student=$ids['student']; $teacher=$ids['teacher'];
    $placement=school_current_period($db,'student',$student);
    $school=(int)($placement['school_id']??0);
    $scope=(int)school_query($db,"SELECT s.scope_id FROM organization_school_scope s
        JOIN schooltable c ON c.schoolID=s.current_school_id AND c.website='https://qa-campus.example.test'
        WHERE s.school_id=?",[$school])->fetchColumn();
    if (!$school || !$scope) throw new RuntimeException('QA school and placement required.');
    $prefix='qa-workflow-'.bin2hex(random_bytes(6));
    $currentPlacementStart=school_query($db,'SELECT effective_from FROM student_school_placement WHERE period_id=?',
        [$placement['period_id']])->fetchColumn();
    $start=(new DateTimeImmutable($currentPlacementStart,new DateTimeZone('UTC')))->modify('-3 days')->setTime(16,0);
    $end=$start->modify('+1 hour');
    $day=$start->setTimezone(new DateTimeZone('America/New_York'))->format('Y-m-d');
    $from=$start->modify('-1 hour')->format('Y-m-d H:i:s');
    $historicalPlacement=$insert("INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
        confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason,effective_to,closed_by,closure_scope_ref,closure_ref,closure_reason)
        VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial',?,?,?,?,'superseded')",
        [$student,$school,$from,$from,$principal,$prefix,$prefix,$end->modify('+3 hours')->format('Y-m-d H:i:s'),$principal,$prefix,$prefix]);
    $otherTeacher=(int)school_query($db,"SELECT userID FROM usertable WHERE email='teacher1@example.test'",[])->fetchColumn();
    $manifest=['school_id'=>$school,'teacher_id'=>$teacher,'class_ref'=>$prefix.'-0','subject_ref'=>'qa-science',
        'lesson_label'=>'Fictional science','period_label'=>'Period 2','timezone'=>'America/New_York',
        'starts_at'=>$start->format('Y-m-d\TH:i:s\Z'),'ends_at'=>$end->format('Y-m-d\TH:i:s\Z'),
        'calendar_ref'=>'qa-fake-calendar','timetable_ref'=>'qa-fake-slot','assignment_ref'=>'qa-attested-assignment',
        'roster'=>[['student_id'=>$student,'placement_period_id'=>$historicalPlacement,'enrollment_ref'=>$prefix]]];
    try {
        $sessions[]=intake_verified_session($db,$principal,array_replace($manifest,[
            'roster'=>[['student_id'=>$student,'placement_period_id'=>PHP_INT_MAX,'enrollment_ref'=>$prefix]],
        ]));
        $check(false,'invalid placement cannot be imported');
    } catch (PDOException | SchoolStateConflict) {
        $check((int)school_query($db,'SELECT COUNT(*) FROM verified_class_session WHERE scope_id=? AND class_ref=?',
            [$scope,$manifest['class_ref']])->fetchColumn()===0,'invalid placement rolls back timetable intake');
    }
    $sessions[]=intake_verified_session($db,$principal,$manifest);
    try {
        $sessions[]=intake_verified_session($db,$principal,array_replace($manifest,['class_ref'=>$prefix.'-overlap']));
        $check(false,'overlapping reviewed timetable rejected');
    } catch (SchoolStateConflict) {
        $check(true,'overlapping reviewed timetable rejected');
    }
    $sessions[]=intake_verified_session($db,$principal,array_replace($manifest,
        ['teacher_id'=>$otherTeacher,'class_ref'=>$prefix.'-1',
          'starts_at'=>$start->modify('+2 hours')->format('Y-m-d\TH:i:s\Z'),
          'ends_at'=>$end->modify('+2 hours')->format('Y-m-d\TH:i:s\Z')]));
    $url='attendance_session.php?id='.$sessions[0];
    $timetable='verified_timetable.php?school='.$school.'&day='.$day;
    [$scheduleStatus,$schedule]=workflow_http($actors['teacher'],$timetable);
    $listed = array_map('intval',array_column($schedule['lessons']??[],'session_id'));
    $check($scheduleStatus===200 && in_array($sessions[0],$listed,true) && !in_array($sessions[1],$listed,true),
        'Teacher timetable lists only the assigned reviewed lesson');
    $check(workflow_http($actors['parent'],$timetable)[0]===403
        && workflow_http($actors['teacher'],'verified_timetable.php?school=1&day='.$day)[0]===403
        && workflow_http($actors['teacher'],'teacher/attendance.php',['action'=>'submit_attendance'])[0]===403
        && workflow_http($actors['principal'],'principal/attendance.php')[0]===403
        && workflow_http($actors['principal'],'principal/reports.php')[0]===403,
        'school boundary and unscoped legacy attendance and reporting containment enforced');
    [$status,$roster]=workflow_http($actors['teacher'],$url);
    $check($status===200 && ($roster['roster'][0]['student_id']??null)===$student,'Teacher reads independently verified roster');
    $check(workflow_http($actors['teacher'],'attendance_session.php?id='.$sessions[1])[0]===403
        && workflow_http($actors['parent'],$url)[0]===403,'other teaching assignment and family roster access denied');
    $csrf=$roster['csrf'];
    $draft=['revision'=>0,'kind'=>'draft','marks'=>[$student=>'late']];
    $check(workflow_http($actors['teacher'],$url,$draft)[0]===403,'attendance write requires CSRF token');
    $check(workflow_http($actors['teacher'],$url,array_replace($draft,['marks'=>[$principal=>'late']]),$csrf)[0]===400,'out-of-roster mark rejected');
    [$status,$saved]=workflow_http($actors['teacher'],$url,$draft,$csrf);
    $check($status===200 && ($saved['reporting']['state']??null)==='unavailable','draft excluded from reporting');
    $period=intake_reviewed_period($db,$principal,['school_id'=>$school,'timezone'=>'America/New_York','start_day'=>$day,
        'end_day'=>$day,'calendar_ref'=>'qa-fake-calendar','opportunity_source_ref'=>$prefix,'session_ids'=>[$sessions[0],$sessions[1]]]);
    $periodUrl='principal/attendance_reporting.php?school='.$school.'&period='.$period;
    [$status,$aggregate]=workflow_http($actors['principal'],$periodUrl);
    $check($status===200 && ($aggregate['totals']['expected']??null)===2 && ($aggregate['totals']['recorded']??null)===0,
        'reviewed period includes expected opportunities and excludes draft marks');
    $check(workflow_http($actors['teacher'],$url,$draft,$csrf)[0]===409,'stale draft revision rejected');
    [$status,$final]=workflow_http($actors['teacher'],$url,['revision'=>1,'kind'=>'finalized','marks'=>[$student=>'late']],$csrf);
    $check($status===200 && ($final['reporting']['totals']['attended']??null)===1,'elapsed finalized Late counts as attended');
    [$status,$aggregate]=workflow_http($actors['principal'],$periodUrl);
    $check($status===200 && ($aggregate['totals']['coverage']??null)===0.5 && ($aggregate['totals']['attended']??null)===1
        && workflow_http($actors['teacher'],$periodUrl)[0]===403,'school-wide aggregate uses finalized Late and denies Teacher access');
    $check(workflow_http($actors['teacher'],$url,['revision'=>2,'kind'=>'correction','marks'=>[$student=>null],'reason'=>$prefix],$csrf)[0]===403,
        'Teacher cannot overwrite finalized attendance');
    [, $principalRoster]=workflow_http($actors['principal'],$url);
    [$status,$corrected]=workflow_http($actors['principal'],$url,
        ['revision'=>2,'kind'=>'correction','marks'=>[$student=>null],'reason'=>$prefix],$principalRoster['csrf']);
    $check($status===200 && ($corrected['reporting']['totals']['absent']??null)===0
        && ($corrected['reporting']['totals']['missing']??null)===1
        && (int)school_query($db,'SELECT COUNT(*) FROM attendance_session_revision WHERE session_id=?',[$sessions[0]])->fetchColumn()===3,
        'correction retains all three revisions and Unmarked remains missing');
    [$status,$aggregate]=workflow_http($actors['principal'],$periodUrl);
    $check($status===200 && ($aggregate['totals']['recorded']??null)===0 && ($aggregate['totals']['missing']??null)===2,
        'school-wide aggregate follows the audited correction');
    school_query($db,'UPDATE verified_class_session SET revoked_at=UTC_TIMESTAMP(6) WHERE session_id=?',[$sessions[1]]);
    $check(workflow_http($actors['principal'],$periodUrl)[0]===503,'reviewed period fails closed when a member session is revoked');

    $assignment=$insert('INSERT INTO assignments(assignmentName,subjectID,totalPoints)
        VALUES (?,(SELECT MIN(subjectID) FROM subjects),100)',[$prefix]);
    $grade=$insert("INSERT INTO student_grades(studentID,assignmentID,pointsEarned,percentage,letterGrade,gradedDate,comments)
        VALUES (?,?,92,92,'A',?,'private synthetic evidence')",[$student,$assignment,$day]);
    school_query($db,"INSERT INTO verified_grade_record(grade_id,school_id,student_id,assignment_id,reviewed_label,
        points_earned,percentage,letter_grade,graded_day,verified_by,verified_at,evidence_ref,published_by,published_at,publication_ref)
        VALUES (?,?,?,?,'Fictional assessment',92,92,'A',?,?,UTC_TIMESTAMP(6),?,?,UTC_TIMESTAMP(6),?)",
        [$grade,$school,$student,$assignment,$day,$principal,$prefix,$principal,$prefix]);
    $reportManifest=['school_id'=>$school,'student_id'=>$student,'period_ref'=>$prefix,'version'=>1,
        'title'=>'Fictional progress report','evidence_ref'=>$prefix,'grades'=>[['grade_id'=>$grade,'publication_ref'=>$prefix]]];
    try {
        $report=intake_verified_report($db,$principal,array_replace($reportManifest,
            ['grades'=>[['grade_id'=>$grade,'publication_ref'=>'wrong-version']]]));
        $check(false,'wrong publication version cannot be imported');
    } catch (SchoolStateConflict) {
        $check(true,'wrong publication version rejected at intake');
    }
    $report=intake_verified_report($db,$principal,$reportManifest);
    $url='academic_report.php?id='.$report;
    $check(workflow_http($actors['parent'],$url)[0]===403 && workflow_http($actors['student'],$url)[0]===403,'family cannot read an unpublished report');
    [$status,$draftReport]=workflow_http($actors['principal'],$url);
    $check($status===200 && workflow_http($actors['administrator'],$url,['csrf'=>$draftReport['csrf'],'reference'=>$prefix])[0]===403,
        'read authority cannot publish reports');
    $check(workflow_http($actors['principal'],$url,['csrf'=>$draftReport['csrf'],'reference'=>$prefix])[0]===200,
        'school Principal publishes a verified report version');
    [$status,$family]=workflow_http($actors['parent'],$url);
    $check($status===200 && ($family['grades'][0]['assessment']??null)==='Fictional assessment'
        && !str_contains(json_encode($family),'private synthetic evidence') && workflow_http($actors['student'],$url)[0]===200
        && workflow_http($actors['teacher'],$url)[0]===403,'published report exposes permitted fields to verified family only');
    school_query($db,'UPDATE student_grades SET percentage=65 WHERE gradeID=?',[$grade]);
    $check(workflow_http($actors['parent'],$url)[0]===409,'a changed grade invalidates the published report read');
} catch (Throwable $error) {
    fwrite(STDERR,'Workflow verification stopped ('.get_class($error).').'.PHP_EOL);
    if ($error instanceof PDOException) fwrite(STDERR,'Driver code: '.($error->errorInfo[1]??'unknown').PHP_EOL);
    $exit=1;
} finally {
    if ($period!==null) {
        school_query($db,'DELETE FROM verified_attendance_period_session WHERE period_id=?',[$period]);
        school_query($db,'DELETE FROM verified_attendance_period WHERE period_id=?',[$period]);
    }
    if ($report!==null) {
        school_query($db,'DELETE FROM academic_report_access WHERE report_id=?',[$report]);
        school_query($db,'DELETE FROM verified_academic_report_grade WHERE report_id=?',[$report]);
        school_query($db,'DELETE FROM verified_academic_report WHERE report_id=?',[$report]);
    }
    if ($grade!==null) {
        school_query($db,'DELETE FROM verified_grade_record WHERE grade_id=?',[$grade]);
        school_query($db,'DELETE FROM student_grades WHERE gradeID=?',[$grade]);
    }
    if ($assignment!==null) school_query($db,'DELETE FROM assignments WHERE assignmentID=?',[$assignment]);
    foreach ($sessions as $session) {
        school_query($db,'DELETE FROM attendance_session_mark WHERE session_id=?',[$session]);
        school_query($db,'DELETE FROM attendance_session_revision WHERE session_id=?',[$session]);
        school_query($db,'DELETE FROM verified_class_roster WHERE session_id=?',[$session]);
        school_query($db,'DELETE FROM verified_class_session WHERE session_id=?',[$session]);
    }
    if ($historicalPlacement!==null) school_query($db,'DELETE FROM student_school_placement WHERE period_id=?',[$historicalPlacement]);
}
exit($exit);
