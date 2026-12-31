<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/fixtures/dev_database_lock.php';
require __DIR__ . '/../../portal/lib/db.php';
require __DIR__ . '/../../portal/lib/academic_setup.php';
require_once __DIR__ . '/../../portal/lib/attendance_session.php';
require_once __DIR__ . '/../../portal/lib/academic_enrollment.php';

$db = db();
$pair = $db->query('SELECT g.administrator_id,d.administrator_id AS issuer
    FROM active_verified_school_grant g JOIN school_grant_provenance p ON p.grant_id=g.grant_id
    JOIN organization_grant_issuer d ON d.delegation_id=p.delegation_id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if (!$pair) {
    throw new RuntimeException('Provision the verified synthetic Administrator fixture first.');
}
$actor = (int)$pair['administrator_id'];
$issuer = (int)$pair['issuer'];
$tag = bin2hex(random_bytes(4));
$org = null;
$schools = [];
$scopes = [];
$grants = [];
$delegation = null;
$lesson = null;

function setup_insert(PDO $db, string $sql, array $args): int
{
    school_query($db,$sql,$args);
    return (int)$db->lastInsertId();
}

function setup_expect(bool $pass, string $label): void
{
    if (!$pass) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

function setup_denies(callable $fn, string $class, string $label): void
{
    try {
        $fn();
    } catch (Throwable $error) {
        if (!$error instanceof $class) {
            throw $error;
        }
        setup_expect(true,$label);
        return;
    }
    throw new LogicException('Expected denial: ' . $label);
}

try {
    $org = setup_insert($db,'INSERT INTO authority_organization (label) VALUES (?)',['Fictional setup district '.$tag]);
    $delegation = setup_insert($db,'INSERT INTO organization_grant_issuer
        (organization_id,administrator_id,authority_ref,confirmed_at,expires_at)
        VALUES (?,?,\'fixture-only\',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 DAY)',[$org,$issuer]);
    foreach (['A','B'] as $label) {
        $school = setup_insert($db,"INSERT INTO schooltable (schoolName,location,principal,phone,fax,website)
            VALUES (?,'Synthetic fixture',0,0,0,'')",['Fictional campus '.$label.' '.$tag]);
        $schools[] = $school;
        $scopes[] = setup_insert($db,'INSERT INTO organization_school_scope (organization_id,school_id,evidence_ref,confirmed_at)
            VALUES (?,?,\'fixture-only\',UTC_TIMESTAMP(6))',[$org,$school]);
    }
    $grant = static function (int $index) use ($db,$actor,$schools,$scopes,$delegation,&$grants): void {
        $id = setup_insert($db,'INSERT INTO school_administration_grant (administrator_id,school_id,evidence_ref,granted_at)
            VALUES (?,?,\'fixture-only\',UTC_TIMESTAMP(6))',[$actor,$schools[$index]]);
        $grants[] = $id;
        school_query($db,'INSERT INTO school_grant_provenance (grant_id,scope_id,delegation_id) VALUES (?,?,?)',[$id,$scopes[$index],$delegation]);
    };
    $grant(0);
    [$school,$other] = $schools;
    $change = static fn(string $action,array $data)=>academic_setup_change($db,$actor,$school,$action,$data);
    $yearData = ['name'=>'Fictional first year','begins'=>'2080-08-01','ends'=>'2081-06-30'];
    setup_denies(fn()=>$change('year-add',$yearData),SchoolScopeDenied::class,'partial district grants cannot alter district calendar');
    setup_denies(fn()=>academic_setup_change($db,$actor,$other,'contact-confirm',[]),SchoolScopeDenied::class,'outside-school contact change denied');
    setup_denies(fn()=>$change('school-details-save',['name'=>'Updated fictional school','website'=>'https://example.test']),
        SchoolScopeDenied::class,'a school grant cannot rename the verified school');
    $change('school-details-save',['website'=>'https://example.test']);
    setup_expect(academic_scope($db,$actor,$school)['website']==='https://example.test','scoped website saved');
    $change('contact-confirm',['email'=>'fixture@example.test','phone'=>'410-555-0101','hours'=>'09:00 to 15:00','confirmed_on'=>'2025-12-01']);
    setup_expect((int)school_query($db,'SELECT COUNT(*) FROM academic_school_contact WHERE school_id=? AND confirmed_by=?',[$school,$actor])->fetchColumn()===1,'authorized contact confirmed with actor');
    $grant(1);
    $change('year-add',$yearData);
    $year = (int)school_query($db,'SELECT year_id FROM academic_year WHERE organization_id=?',[$org])->fetchColumn();
    setup_denies(fn()=>$change('year-add',['name'=>'Overlap','begins'=>'2081-06-30','ends'=>'2081-12-01']),SchoolStateConflict::class,'overlapping school years denied');
    $change('term-add',['year'=>$year,'name'=>'First term','begins'=>'2080-08-01','ends'=>'2080-12-15']);
    setup_denies(fn()=>$change('term-add',['year'=>$year,'name'=>'Term overlap','begins'=>'2080-10-01','ends'=>'2081-02-01']),SchoolStateConflict::class,'overlapping terms denied');
    setup_denies(fn()=>$change('term-add',['year'=>$year,'name'=>'Outside','begins'=>'2079-01-01','ends'=>'2079-02-01']),InvalidArgumentException::class,'out-of-year term denied');
    $teacher = (int)$db->query("SELECT userID FROM usertable WHERE categoryID=3 AND email_verified=1 ORDER BY userID LIMIT 1")->fetchColumn();
    $lesson = setup_insert($db, "INSERT INTO verified_class_session
        (scope_id,teacher_id,class_ref,subject_ref,lesson_label,period_label,school_day,timezone,starts_at,ends_at,calendar_ref,timetable_ref,assignment_ref,reviewed_by,reviewed_at)
        VALUES (?,?,'fixture-class','fixture-subject','Fixture lesson','1','2080-12-01','UTC',
        '2080-12-01 09:00:00','2080-12-01 10:00:00','fixture-calendar','fixture-timetable','fixture-assignment',?,UTC_TIMESTAMP(6))",
        [$scopes[0],$teacher,$actor]);
    school_query($db, "INSERT INTO attendance_session_revision (session_id,revision_no,changed_by,change_kind,changed_at)
        VALUES (?,1,?,'draft',UTC_TIMESTAMP(6))",[$lesson,$teacher]);
    setup_denies(fn()=>$change('closed-day-add',['year'=>$year,'name'=>'Unallowed closure','begins'=>'2080-12-01','ends'=>'2080-12-01']),
        SchoolStateConflict::class,'saved attendance blocks a district closure');
    school_query($db,'DELETE FROM attendance_session_revision WHERE session_id=?',[$lesson]);
    $change('closed-day-add',['year'=>$year,'name'=>'Future closure','begins'=>'2080-12-01','ends'=>'2080-12-01']);
    setup_expect((bool)school_query($db,'SELECT revoked_at FROM verified_class_session WHERE session_id=?',[$lesson])->fetchColumn(),
        'an approved closure revokes only the future unrecorded lesson');
    // An independent leftover lesson tests the shared write guard rather than the published calendar reconciliation.
    school_query($db,'UPDATE verified_class_session SET revoked_at=NULL WHERE session_id=?',[$lesson]);
    $change('closed-day-add',['year'=>$year,'name'=>'District closure','begins'=>'2080-11-01','ends'=>'2080-11-02']);
    setup_denies(fn()=>$change('calendar-exception-add',['year'=>$year,'name'=>'School exception','begins'=>'2080-11-01','ends'=>'2080-11-01','kind'=>'open']),InvalidArgumentException::class,'unapproved school exception denied');
    $change('calendar-exception-add',['year'=>$year,'name'=>'School exception','begins'=>'2080-11-01','ends'=>'2080-11-01','kind'=>'open','approval'=>'SYNTHETIC:DAY-1','reason'=>'Approved teaching day']);
    $change('grade-add',['name'=>'Fictional Grade A','order'=>'1']);
    $grade = (int)school_query($db,'SELECT grade_id FROM academic_grade WHERE organization_id=?',[$org])->fetchColumn();
    $change('class-add',['year'=>$year,'grade'=>$grade,'name'=>'Fictional class']);
    $class = (int)school_query($db,'SELECT class_id FROM academic_class WHERE school_id=?',[$school])->fetchColumn();
    $change('class-save',['class'=>$class,'year'=>$year,'grade'=>$grade,'name'=>'Renamed fictional class']);
    $change('class-archive',['class'=>$class,'confirm'=>'1']);
    setup_expect((int)school_query($db,'SELECT COUNT(*) FROM academic_class WHERE class_id=? AND archived_at IS NOT NULL',[$class])->fetchColumn()===1,'class archives and retains history');
    $change('district-scale-save',['year'=>$year,'bands'=>"A: 90\nB: 80\nF: 0"]);
    setup_denies(fn()=>$change('district-scale-approve',['year'=>$year,'approval'=>'unstructured ref','effective_on'=>'2080-08-01']),
        InvalidArgumentException::class,'unstructured approval reference denied');
    $change('district-scale-approve',['year'=>$year,'approval'=>'SYNTHETIC:SCALE-1','effective_on'=>'2080-08-01']);
    setup_denies(fn()=>$change('district-scale-save',['year'=>$year,'bands'=>"A: 80\nF: 0"]),SchoolStateConflict::class,'approved grading bands immutable');
    $change('school-scale-save',['year'=>$year,'bands'=>"A: 92\nF: 0",'reason'=>'Approved local exception']);
    $change('school-scale-approve',['year'=>$year,'approval'=>'SYNTHETIC:SCHOOL-1','effective_on'=>'2080-08-03']);
    setup_expect(json_decode(academic_effective_scale($db,$actor,$school,$year,'2080-08-02')['bands'],true)['A']===90,
        'district approval applies before the school exception takes effect');
    setup_expect(json_decode(academic_effective_scale($db,$actor,$school,$year,'2080-08-03')['bands'],true)['A']===92,
        'effective approved school exception overrides district scale');
    academic_setup_change($db,$actor,$school,'year-current',['year'=>$year,'confirm'=>'1'],new DateTimeImmutable('2080-08-01'));
    setup_expect(academic_day_status($db,$school,'2080-11-01') === 'open'
        && academic_day_status($db,$other,'2080-11-01') === 'closed'
        && academic_day_status($db,$school,'2079-11-01') === 'unknown','school opening overrides the district closure and missing calendar is unknown');
    school_query($db,"UPDATE verified_class_session SET school_day='2080-11-02' WHERE session_id=?",[$lesson]);
    setup_denies(fn()=>school_transaction($db,[$teacher],fn()=>write_attendance_revision($db,['session_id'=>$lesson],$teacher,ROLE_TEACHER,'draft',0,[],null)),
        SchoolStateConflict::class,'closed school day refuses attendance revision before writing');
    attendance_check_day_status('open','finalized');
    attendance_check_day_status('unknown','draft');
    setup_denies(fn()=>attendance_check_day_status('closed','draft'),SchoolStateConflict::class,'closed day refuses draft recording');
    setup_denies(fn()=>attendance_check_day_status('unknown','finalized'),SchoolStateConflict::class,'unknown calendar refuses finalization');
    school_query($db,"UPDATE verified_class_session SET school_day='2079-11-01' WHERE session_id=?",[$lesson]);
    setup_denies(fn()=>school_transaction($db,[$teacher],fn()=>write_attendance_revision($db,['session_id'=>$lesson],$teacher,ROLE_TEACHER,'finalized',0,[],null)),
        SchoolStateConflict::class,'the shared writer refuses to finalize on an unconfirmed day');
    setup_expect((int)school_query($db,'SELECT COUNT(*) FROM attendance_session_revision WHERE session_id=?',[$lesson])->fetchColumn()===0,
        'closed-day denial left no attendance revision');
    setup_expect(academic_class_roster_on($db,$school,$class,'2080-11-01',
        new DateTimeImmutable('2080-11-01 09:00:00 UTC')) === [],'an archived class or missing enrollment cannot generate a roster');
    setup_expect(!academic_timetable_grade_matches($db,$school,$class,0),
        'an archived class or unverified subject mapping cannot qualify for a timetable');
    $change('year-add',['name'=>'Fictional second year','begins'=>'2081-08-01','ends'=>'2082-06-30']);
    $next = (int)school_query($db,"SELECT year_id FROM academic_year WHERE organization_id=? AND status='planned'",[$org])->fetchColumn();
    setup_denies(fn()=>academic_setup_change($db,$actor,$school,'year-current',['year'=>$next,'confirm'=>'1'],
        new DateTimeImmutable('2081-04-01')),SchoolStateConflict::class,'early rollover is refused during the current school year');
    academic_setup_change($db,$actor,$school,'year-current',['year'=>$next,'confirm'=>'1'],new DateTimeImmutable('2081-08-01'));
    setup_expect((int)school_query($db,"SELECT COUNT(*) FROM academic_year WHERE organization_id=? AND status='current'",[$org])->fetchColumn()===1,'exactly one current year after rollover');
    setup_expect(school_query($db,'SELECT status FROM academic_year WHERE year_id=?',[$year])->fetchColumn()==='closed','previous year preserved as closed');
    setup_expect((int)school_query($db,'SELECT COUNT(*) FROM academic_grading_scale WHERE year_id=? AND approved_at IS NOT NULL',[$year])->fetchColumn()===2,'prior grading versions retained');
    setup_denies(fn()=>$change('term-add',['year'=>$year,'name'=>'Closed edit','begins'=>'2081-01-01','ends'=>'2081-02-01']),SchoolStateConflict::class,'closed year is read only');
    $change('room-add',['name'=>'Fixture science room','places'=>'24']);
    $room = academic_rooms($db,$school,$actor,ROLE_ADMIN)[0];
    setup_expect((int)$room['places']===24 && $room['archived_at']===null,'reviewed room capacity saved');
    setup_expect($room['confirmation_ref']===ACADEMIC_ROOM_ADMIN_CONFIRMATION,'room saved without a typed reference records the administrator confirmation (D-057)');
    setup_denies(fn()=>academic_rooms($db,0,$actor,ROLE_ADMIN),SchoolScopeDenied::class,'room listing requires a school grant');
    setup_denies(fn()=>$change('room-save',['room'=>$room['room_id'],'name'=>'Fixture science room','places'=>'0']),
        InvalidArgumentException::class,'zero room capacity denied');
    $change('room-save',['room'=>$room['room_id'],'name'=>'Fixture science room','places'=>'26']);
    $change('room-archive',['room'=>$room['room_id'],'confirm'=>'1']);
    $archived = academic_rooms($db,$school,$actor,ROLE_ADMIN)[0];
    setup_expect((int)$archived['places']===26 && $archived['archived_at']!==null,'room archives without losing capacity history');
    setup_expect((int)school_query($db,'SELECT COUNT(*) FROM academic_setup_audit WHERE organization_id=? AND actor_id=?',[$org,$actor])->fetchColumn()===21,'successful writes audited with actor and district');
} finally {
    if ($lesson !== null) {
        school_query($db,'DELETE FROM attendance_session_revision WHERE session_id=?',[$lesson]);
        school_query($db,'DELETE FROM verified_class_session WHERE session_id=?',[$lesson]);
    }
    if ($org !== null) {
        school_query($db,'DELETE FROM academic_setup_audit WHERE organization_id=?',[$org]);
        foreach (['academic_class','academic_grading_scale','academic_calendar_day','academic_term'] as $table) {
            school_query($db,"DELETE x FROM $table x JOIN academic_year y ON y.year_id=x.year_id WHERE y.organization_id=?",[$org]);
        }
        school_query($db,'DELETE FROM academic_grade WHERE organization_id=?',[$org]);
        school_query($db,'DELETE FROM academic_year WHERE organization_id=?',[$org]);
    }
    foreach ($grants as $id) {
        school_query($db,'DELETE FROM school_grant_provenance WHERE grant_id=?',[$id]);
        school_query($db,'DELETE FROM school_administration_grant WHERE grant_id=?',[$id]);
    }
    foreach ($scopes as $id) {
        school_query($db,'DELETE FROM organization_school_scope WHERE scope_id=?',[$id]);
    }
    foreach ($schools as $id) {
        school_query($db,'DELETE FROM school_room WHERE school_id=?',[$id]);
        school_query($db,'DELETE FROM academic_school_contact WHERE school_id=?',[$id]);
        school_query($db,'DELETE FROM schooltable WHERE schoolID=?',[$id]);
    }
    if ($delegation !== null) {
        school_query($db,'DELETE FROM organization_grant_issuer WHERE delegation_id=?',[$delegation]);
    }
    if ($org !== null) {
        school_query($db,'DELETE FROM authority_organization WHERE organization_id=?',[$org]);
    }
}