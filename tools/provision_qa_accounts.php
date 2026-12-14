<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__.'/../portal/lib/db.php';
require_once __DIR__.'/../portal/lib/staff_credential_authority.php';

function qa_post(string $route, array $fields): array
{
    $handle = curl_init('http://localhost/pgcps/portal/'.$route);
    curl_setopt_array($handle, [
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query($fields), CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_PROXY=>'', CURLOPT_TIMEOUT=>15, CURLOPT_FOLLOWLOCATION=>false,
    ]);
    $body = curl_exec($handle);
    return is_string($body) ? (json_decode($body,true) ?? []) : [];
}

try {
    if (!app_config_present() || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
        || !in_array(config('db.host'),['localhost','127.0.0.1','::1'],true)
        || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
        throw new RuntimeException('Synthetic local and simulated environment required.');
    }
    $db = db();
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME
        || (int)$db->query("SELECT COUNT(*) FROM usertable WHERE email NOT LIKE '%@example.test'")->fetchColumn() !== 0) {
        throw new RuntimeException('Database identity or synthetic data check failed.');
    }
    $preview = curl_init('http://localhost/pgcps/portal/development_preview.php?view=principal');
    curl_setopt_array($preview,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_PROXY=>'',CURLOPT_TIMEOUT=>8]);
    $html = curl_exec($preview);
    if (!is_string($html) || curl_getinfo($preview,CURLINFO_RESPONSE_CODE) !== 200 || !str_contains($html,'Fictional data')) {
        throw new RuntimeException('Local Apache development preview must be reachable.');
    }
    $roles = ['administrator'=>ROLE_ADMIN,'principal'=>ROLE_PRINCIPAL,'teacher'=>ROLE_TEACHER,'parent'=>ROLE_PARENT,'student'=>ROLE_STUDENT];
    $path = app_root().'/storage/dev/qa-accounts.json';
    if (!is_file($path) && school_query($db,
        "SELECT 1 FROM usertable WHERE email IN ('qa-administrator@example.test','qa-principal@example.test',
            'qa-teacher@example.test','qa-parent@example.test','qa-student@example.test') LIMIT 1",[])->fetchColumn()) {
        throw new RuntimeException('Existing QA identities require their saved credentials or authorized recovery.');
    }
    $accounts = is_file($path) ? json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR) : [];
    foreach ($roles as $name=>$role) {
        $accounts[$name] ??= ['email'=>"qa-$name@example.test",'password'=>bin2hex(random_bytes(18))];
        if ($accounts[$name]['email'] !== "qa-$name@example.test" || !staff_password_valid($accounts[$name]['password'])) {
            throw new RuntimeException('Unexpected credential file contents.');
        }
    }
    if (!is_file($path) && file_put_contents($path,json_encode($accounts,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL,LOCK_EX) === false) {
        throw new RuntimeException('Unable to save local QA credentials.');
    }
    $one = static fn(string $sql,array $args=[]): mixed => school_query($db,$sql,$args)->fetchColumn();
    $insert = static function (string $sql,array $args) use ($db): int {
        school_query($db,$sql,$args);
        return (int)$db->lastInsertId();
    };
    $website = 'https://qa-campus.example.test';
    $school = (int)$one('SELECT schoolID FROM schooltable WHERE website=?',[$website]);
    $school = $school ?: $insert("INSERT INTO schooltable(schoolName,location,principal,phone,fax,website)
        VALUES ('Fictional QA Campus','Synthetic development',0,5550198,5550199,?)",[$website]);
    $officer = (int)$one("SELECT userID FROM usertable WHERE email='admin1@example.test' AND categoryID=1 AND email_verified=1");
    if (!$officer) {
        throw new RuntimeException('Approved synthetic seed administrator is required.');
    }
    $witness = (int)$one("SELECT userID FROM usertable WHERE email='qa-witness@example.test' AND categoryID=1 AND email_verified=1 AND schoolID=?",[$school]);
    $witness = $witness ?: $insert("INSERT INTO usertable(email,password,categoryID,firstName,surName,phone,gender,title,email_verified,schoolID)
        VALUES ('qa-witness@example.test',?,1,'Fictional','QA Witness','','0','',1,?)",[hash_password(bin2hex(random_bytes(32))),$school]);
    $org = (int)$one("SELECT organization_id FROM authority_organization WHERE label='Fictional QA District'");
    $org = $org ?: $insert("INSERT INTO authority_organization(label) VALUES (?)",['Fictional QA District']);
    $scope = (int)$one('SELECT scope_id FROM organization_school_scope WHERE current_school_id=? AND organization_id=?',[$school,$org]);
    $scope = $scope ?: $insert("INSERT INTO organization_school_scope(organization_id,school_id,evidence_ref,confirmed_at)
        VALUES (?,?,'qa-school-establishment',UTC_TIMESTAMP(6))",[$org,$school]);
    if (!$one('SELECT 1 FROM organization_grant_issuer WHERE organization_id=? AND administrator_id=?
        AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP(6)',[$org,$officer])) {
        $insert("INSERT INTO organization_grant_issuer(organization_id,administrator_id,authority_ref,confirmed_at,expires_at)
            VALUES (?,?,'qa-owner-delegation',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 2 YEAR))",[$org,$officer]);
    }
    $ids = [];
    foreach ($roles as $name=>$role) {
        ['email'=>$email,'password'=>$password] = $accounts[$name];
        $existing = school_query($db,'SELECT userID,categoryID,email_verified,password FROM usertable WHERE email=?',[$email])->fetch(PDO::FETCH_ASSOC);
        if ($existing && ((int)$existing['categoryID'] !== $role
            || ((int)$existing['email_verified'] === 1 && !password_verify($password,$existing['password'])))) {
            throw new RuntimeException('Existing QA account differs from its saved credential.');
        }
        $target = $existing ? (int)$existing['userID'] : null;
        if (!$existing || !(int)$existing['email_verified']) {
            if ($role === ROLE_ADMIN || $role === ROLE_TEACHER) {
                $ticket = $insert("INSERT INTO staff_credential_authority(organization_id,officer_id,witness_id,staff_role,purpose,
                  email,first_name,last_name,target_id,identity_ref,assignment_ref,channel_ref,confirmed_at,expires_at)
                  VALUES (?,?,?,?,'activate',?,'Fictional',?,?,'qa-verified-identity','qa-employment','qa-simulated-channel',
                  UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))",[$org,$officer,$witness,$role,$email,ucfirst($name),$target]);
                staff_issue_authorized_code($db,$officer,$ticket,
                    static fn(string $token) => staff_redeem_authorized_code($db,$token,$password,'activate'));
            } elseif ($role === ROLE_PRINCIPAL) {
                school_manage_grant($db,$officer,$ids['administrator'],$school,'qa-school-certification',false);
                staff_invite_principal($db,$ids['administrator'],$school,$email,'Fictional','Principal',
                    static fn(string $token) => staff_activate($db,$token,$password));
            } else {
                $otp = (string)random_int(100000,999999);
                if (!$target) {
                    $target = $insert("INSERT INTO usertable(email,password,categoryID,firstName,surName,phone,gender,title,email_verified,schoolID)
                        VALUES (?,?,?,'Fictional',?,'','0','',0,?)",[$email,hash_password($password),$role,ucfirst($name),$school]);
                }
                school_query($db,'UPDATE usertable SET verification_token=?,verification_expiry=DATE_ADD(NOW(),INTERVAL 10 MINUTE)
                    WHERE userID=? AND email_verified=0',[$otp,$target]);
                notify_mail($email,'QA verification code','<p>'.$otp.'</p>',['template'=>'qa_verification']);
                if ((qa_post('verify_otp_handler.php',['email'=>$email,'role'=>$name,'otp'=>$otp])['status']??null) !== 'success') {
                    throw new RuntimeException('Synthetic family OTP verification failed.');
                }
            }
        }
        $ids[$name] = (int)$one('SELECT userID FROM usertable WHERE email=? AND categoryID=? AND email_verified=1',[$email,$role]);
        if (!$ids[$name]) {
            throw new RuntimeException('Account activation did not complete.');
        }
        if ($role === ROLE_ADMIN || $role === ROLE_TEACHER) {
            school_query($db,'UPDATE usertable SET schoolID=? WHERE userID=?',[$school,$ids[$name]]);
        }
    }
    $admin=$ids['administrator']; $principal=$ids['principal']; $teacher=$ids['teacher']; $parent=$ids['parent']; $student=$ids['student'];
    if (!school_current_period($db,'principal',$principal)) {
        school_certify($db,'principal',$admin,$principal,$school,'qa-principal-assignment');
    }
    if (!$one('SELECT 1 FROM student WHERE studentID=?',[$student])) {
        school_query($db,"INSERT INTO student(studentID,email,address,classID,gradeID,schoolyear) VALUES (?,?,'Fictional address',0,0,YEAR(CURDATE()))",
            [$student,$accounts['student']['email']]);
    }
    if (!school_current_period($db,'student',$student)) {
        school_certify($db,'student',$principal,$student,$school,'qa-enrollment-record');
    }
    $request = (int)$one('SELECT requestID FROM parent_link_requests WHERE parentID=? AND studentID=?',[$parent,$student]);
    $request = $request ?: $insert('INSERT INTO parent_link_requests(parentID,studentID) VALUES (?,?)',[$parent,$student]);
    if (!$one('SELECT 1 FROM parent_relationship_verification WHERE request_id=?',[$request])) {
        school_review($db,$principal,$request,'approved','guardian_record','qa-family-evidence');
    }
    if (!$one('SELECT 1 FROM administrator_record_read_authority WHERE scope_id=? AND administrator_id=?',[$scope,$admin])) {
        $insert("INSERT INTO administrator_record_read_authority(scope_id,administrator_id,attested_by,evidence_ref,confirmed_at,expires_at)
            VALUES (?,?,?,'qa-reviewed-admin-scope',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 2 YEAR))",[$scope,$admin,$officer]);
    }
    if (!$one('SELECT 1 FROM teacherstudenttable WHERE teacherID=? AND studentID=?',[$teacher,$student])) {
        school_query($db,'INSERT INTO teacherstudenttable(teacherID,studentID) VALUES (?,?)',[$teacher,$student]);
    }
    $record = (int)$one('SELECT attendanceID FROM attendance WHERE teacherID=? AND studentID=?',[$teacher,$student]);
    if (!$record) {
        $record = $insert("INSERT INTO attendance(studentID,classID,teacherID,status,date,period,notes)
            VALUES (?,(SELECT MIN(classID) FROM classtable),?,'present',
            DATE_SUB(CURDATE(),INTERVAL (WEEKDAY(CURDATE())+7) DAY),'1st','')",[$student,$teacher]);
    }
    if (!$one('SELECT 1 FROM attendance_record_provenance WHERE attendance_id=?',[$record])) {
        $insert("INSERT INTO attendance_record_provenance(attendance_id,school_id,student_id,attendance_day,recorded_period,recorded_status,
            verified_by,verified_at,evidence_ref,family_released_at,family_released_by,family_release_ref)
            SELECT attendanceID,?,studentID,date,period,status,?,UTC_TIMESTAMP(6),'qa-attendance-source',
            UTC_TIMESTAMP(6),?,'qa-family-release' FROM attendance WHERE attendanceID=?",[$school,$principal,$principal,$record]);
    }
    if (!$one('SELECT 1 FROM teacher_attendance_read_authority WHERE attendance_id=? AND teacher_id=?',[$record,$teacher])) {
        $insert("INSERT INTO teacher_attendance_read_authority(attendance_id,scope_id,teacher_id,attested_by,assignment_ref,roster_ref,confirmed_at,expires_at)
            VALUES (?,?,?,?,'qa-class-period-assignment','qa-one-student-roster',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 2 YEAR))",
            [$record,$scope,$teacher,$officer]);
    }
    $period = (int)$one("SELECT period_id FROM verified_attendance_period WHERE school_id=?
        AND opportunity_source_ref='qa-one-student-roster'",[$school]);
    if (!$period) {
        $period = school_transaction($db,[$principal,$student],static function () use ($db,$school,$record,$principal,$student): int {
            $day = school_query($db,'SELECT attendance_day FROM attendance_record_provenance WHERE attendance_id=?',[$record])->fetchColumn();
            school_query($db,"INSERT INTO verified_attendance_period
                (school_id,timezone,start_day,end_day,academic_calendar_ref,opportunity_source_ref,reviewed_by)
                VALUES (?,'America/New_York',?,?,'qa-fictional-school-calendar','qa-one-student-roster',?)",
                [$school,$day,$day,$principal]);
            $id = (int)$db->lastInsertId();
            school_query($db,"INSERT INTO verified_attendance_opportunity
                (period_id,opportunity_key,student_id,school_day,elapsed_at,attendance_id)
                VALUES (?,'qa-verified-first-period',?,?,?,?)",[$id,$student,$day,$day.' 18:00:00',$record]);
            school_query($db,'UPDATE verified_attendance_period SET reviewed_at=UTC_TIMESTAMP(6) WHERE period_id=?',[$id]);
            return $id;
        });
    }
    $session = (int)$one("SELECT session_id FROM verified_class_session WHERE scope_id=? AND class_ref='qa-science-7b'",[$scope]);
    if (!$session) {
        $session = school_transaction($db,[$principal,$teacher,$student],static function () use ($db,$scope,$principal,$teacher,$student): int {
            $placement = school_current_period($db,'student',$student);
            if (!$placement) {
                throw new SchoolScopeDenied();
            }
            $utc = new DateTimeZone('UTC');
            $zone = new DateTimeZone('America/New_York');
            $placementStart = school_query($db,'SELECT effective_from FROM student_school_placement WHERE period_id=?',
                [$placement['period_id']])->fetchColumn();
            $start = new DateTimeImmutable($placementStart,$utc);
            $end = $start->modify('+1 minute');
            $day = $start->setTimezone($zone)->format('Y-m-d');
            if ($end->setTimezone($zone)->format('Y-m-d') !== $day) {
                $end = $start->setTimezone($zone)->setTime(23,59,59,999999)->setTimezone($utc);
            }
            school_query($db,"INSERT INTO verified_class_session(scope_id,teacher_id,class_ref,subject_ref,lesson_label,
                period_label,school_day,timezone,starts_at,ends_at,calendar_ref,timetable_ref,assignment_ref,reviewed_by,reviewed_at)
                VALUES (?,?,'qa-science-7b','qa-science','Fictional QA Science','Period 2',?,'America/New_York',?,?,
                'qa-fictional-school-calendar','qa-reviewed-science-slot','qa-synthetic-teaching-assignment',?,UTC_TIMESTAMP(6))",
                [$scope,$teacher,$day,$start->format('Y-m-d H:i:s.u'),$end->format('Y-m-d H:i:s.u'),$principal]);
            $id = (int)$db->lastInsertId();
            school_query($db,'INSERT INTO verified_class_roster(session_id,student_id,placement_period_id,enrollment_ref)
                VALUES (?,?,?,?)',[$id,$student,$placement['period_id'],'qa-independent-science-roster']);
            return $id;
        });
    }
    echo "Five synthetic QA accounts ready. School ID: $school. Attendance record ID: $record. Reporting period ID: $period. Verified session ID: $session.".PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR,'QA provisioning stopped ('.get_class($error).').'.PHP_EOL);
    if ($error instanceof PDOException) {
        fwrite(STDERR,'Database driver code: '.($error->errorInfo[1]??'unknown').PHP_EOL);
    }
    exit(1);
}
