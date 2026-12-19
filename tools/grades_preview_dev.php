<?php
declare(strict_types=1);

/*
 * V2-13 preview data for T-04 Enter grades, T-05 Assignments and the Principal grade review, in
 * baltimoreschool_dev only, under the shared lock. It needs the synthetic students that the teacher
 * preview also uses, so it runs on its own (run tools/teacher_preview_dev.php down first). Like that
 * preview it creates the sign-in teacher qa-preview-teacher@example.test ("Alex Rivera") with a random
 * password kept only in the state file and never printed; "down" removes the account.
 *   C:\xampp\php\php.exe tools\grades_preview_dev.php up     classes, assignment and graded work
 *   C:\xampp\php\php.exe tools\grades_preview_dev.php down   remove everything that "up" added
 *
 * "up" builds the synthetic setting of tests/cli/fixtures/timetable_fixture.php (Class 7A of 26 and 7B of
 * 24 synthetic students, a verified staff membership), backdates only those synthetic placements by seven
 * days so work due this week has a class list, assigns Science in both classes through timetable_assign(),
 * and creates seven pieces of work in every state through the V2-13 services only (grade_work.php):
 * open, partly graded, returned, in review, approved and published (with one correction).
 * When the fixture made its own school year, it adds a district grading scale marked SYNTHETIC-DEV-ONLY
 * (A 90, B 80, C 70, D 60, F 0). It is not an institutional policy and never leaves the dev database.
 * Ids are kept in storage/dev/grades-preview.json (ignored by Git) so that "down" removes exactly them.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/grade_work.php';
require_once __DIR__ . '/../portal/lib/documents.php';
require_once __DIR__ . '/../portal/lib/academic_reports.php';
require_once __DIR__ . '/../portal/lib/family_lesson_release.php';
require_once __DIR__ . '/../portal/lib/principal_attendance.php';
require_once __DIR__ . '/../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/../tests/cli/fixtures/documents_fixture.php';
require_once __DIR__ . '/../tests/cli/fixtures/timetable_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$state = app_root() . '/storage/dev/grades-preview.json';
$command = $argv[1] ?? '';
$unified = ($argv[2] ?? '') === '--unified';
$preserved = null;
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

if (in_array($command,['down','refresh'],true)) {
    if (!is_file($state)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    $s = json_decode((string) file_get_contents($state), true, 8, JSON_THROW_ON_ERROR);
    if (isset($s['demo_document'])) {
        $doc = (int)$s['demo_document'];
        $keys = school_transaction($db,[(int)$s['principal']],static function () use ($db,$doc,$s): array {
            $owned = school_query($db,"SELECT 1 FROM document d JOIN document_version v ON v.version_id=d.current_version_id
                WHERE d.document_id=? AND d.school_id=? AND v.title='Fictional science worksheet' FOR UPDATE",[$doc,$s['fixture']['school']])->fetchColumn();
            if (!$owned && !school_query($db,'SELECT 1 FROM document WHERE document_id=?',[$doc])->fetchColumn()) {
                return [];
            }
            if (!$owned) {
                throw new RuntimeException('Demo document identity does not match.');
            }
            $keys = school_query($db,'SELECT storage_key FROM document_version WHERE document_id=?',[$doc])->fetchAll(PDO::FETCH_COLUMN);
            school_query($db,'DELETE FROM document_access WHERE document_id=?',[$doc]);
            school_query($db,'DELETE FROM document_event WHERE document_id=?',[$doc]);
            school_query($db,'DELETE t FROM document_target t JOIN document_version v ON v.version_id=t.version_id WHERE v.document_id=?',[$doc]);
            school_query($db,"UPDATE document SET current_version_id=NULL,released_version_id=NULL,state='draft' WHERE document_id=?",[$doc]);
            school_query($db,'DELETE FROM document_version WHERE document_id=?',[$doc]);
            school_query($db,'DELETE FROM document WHERE document_id=?',[$doc]);
            return $keys;
        });
        foreach ($keys as $key) {
            if (!document_key_used($db,$key)) {
                unlink(document_storage_path($key));
            }
        }
    }
    $classes = array_values(array_map(static fn(array $c): int => $c['id'], $s['fixture']['classes'] ?? []));
    if ($classes !== []) {
        $in = implode(',', array_map('intval', $classes));
        $db->exec("UPDATE grade_work SET scale_id=NULL, scale_bands=NULL WHERE class_id IN ($in)");
    }
    if (!empty($s['scale'])) {
        school_query($db, 'UPDATE grade_work SET scale_id=NULL, scale_bands=NULL WHERE scale_id=?', [(int) $s['scale']]);
        school_query($db, "DELETE FROM academic_grading_scale WHERE scale_id=? AND approval_ref='SYNTHETIC-DEV-ONLY'", [(int) $s['scale']]);
    }
    $fixture = $s['fixture'];
    if ($fixture['year']['created']) {
        $yearId = (int)$fixture['year']['year_id'];
        $foreignClasses = school_query($db,'SELECT class_id FROM academic_class WHERE year_id=?',[$yearId])->fetchAll(PDO::FETCH_COLUMN);
        if (array_diff(array_map('intval',$foreignClasses),$classes)) {
            $fixture['year']['created'] = false;
        }
    }
    bs2_fixture_timetable_drop($db, $fixture);
    if ($command === 'refresh') {
        $preserved = $s;
    } elseif (!empty($s['preview_teacher'])) {
        school_query($db, 'DELETE FROM student_directory_access WHERE access_id>? AND viewer_id IN (?,?)', [(int) $s['access_floor'], (int) $s['preview_teacher'], (int) $s['principal']]);
        school_query($db, "DELETE FROM usertable WHERE userID=? AND email='qa-preview-teacher@example.test'", [(int) $s['preview_teacher']]);
    }
    if ($preserved === null) {
        unlink($state);
        echo "Grades preview removed.\n";
        exit(0);
    }
    $command = 'up';
    $unified = true;
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: grades_preview_dev.php up [--unified] | down\n");
    exit(1);
}
if (is_file($state) && $preserved === null) {
    fwrite(STDERR, "Preview data exists already; run down first.\n");
    exit(1);
}
if (is_file(app_root() . '/storage/dev/teacher-preview.json') || ($preserved === null && $id('qa-preview-teacher@example.test'))) {
    fwrite(STDERR, "The teacher preview is loaded; run tools/teacher_preview_dev.php down first. Nothing was added.\n");
    exit(1);
}
$principal = $id('qa-principal@example.test');
$other = $id('teacher1@example.test');
$school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
if (!$principal || !$other || !$school) {
    fwrite(STDERR, "Provision the persistent QA identities first.\n");
    exit(1);
}
if (school_query($db, "SELECT 1 FROM academic_class WHERE school_id=? AND class_name IN ('7A','7B')", [$school])->fetchColumn()) {
    fwrite(STDERR, "Classes 7A or 7B exist at the QA school (the timetable preview?); run its down first. Nothing was added.\n");
    exit(1);
}
if ($preserved === null) {
    $password = bin2hex(random_bytes(12));
    school_query($db,"INSERT INTO usertable(email,password,categoryID,firstName,surName,phone,gender,title,email_verified,schoolID)
        VALUES ('qa-preview-teacher@example.test',?,3,'Alex','Rivera','555-0134','0','',1,?)",[hash_password($password),$school]);
    $teacher = (int)$db->lastInsertId();
} else {
    $teacher = $id('qa-preview-teacher@example.test');
    if (!$teacher || $teacher !== (int)$preserved['preview_teacher']) {
        throw new RuntimeException('The demo Teacher identity does not match.');
    }
    $password = $preserved['password'];
}
$floor = (int) $db->query('SELECT COALESCE(MAX(access_id),0) FROM student_directory_access')->fetchColumn();
$f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['7A' => 26, '7B' => 24], 'grades-' . bin2hex(random_bytes(3)), ['Lab 2' => 30, 'Room 114' => 32], false);
if ($f === null) {
    if ($preserved === null) {
        school_query($db, 'DELETE FROM usertable WHERE userID=?', [$teacher]);
    }
    fwrite(STDERR, "A current year that does not cover today exists, or too few synthetic students; nothing was added.\n");
    exit(1);
}
$s = ['fixture' => $f, 'scale' => null, 'preview_teacher' => $teacher, 'teacher' => $teacher, 'email' => 'qa-preview-teacher@example.test', 'password' => $password,
    'principal' => $principal, 'access_floor' => $floor];
file_put_contents($state, json_encode($s, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
@chmod($state, 0600);
try {
    $today = timetable_today();
    $day = static fn(int $offset): string => (new DateTimeImmutable($today))->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('m/d/Y');
    // Only the fixture's own synthetic placements start a week earlier, inside their enrollment.
    $week = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-7 days')->format('Y-m-d H:i:s.u');
    foreach ($f['placements'] as $placement) {
        school_query($db, 'UPDATE student_school_placement SET effective_from=?, confirmed_at=? WHERE period_id=? AND evidence_ref=?', [$week, $week, $placement, 'qa-placement:' . $f['tag']]);
    }
    $yearName = (string)school_query($db,'SELECT year_name FROM academic_year WHERE year_id=?',[$f['year']['year_id']])->fetchColumn();
    if ($f['year']['created'] || ($unified && str_starts_with($yearName,'QA grades-')
        && !school_query($db,'SELECT 1 FROM academic_grading_scale WHERE year_id=?',[$f['year']['year_id']])->fetchColumn())) {
        school_query($db, "INSERT INTO academic_grading_scale(year_id,school_id,bands,approval_ref,effective_on,approved_at) VALUES (?,NULL,?,'SYNTHETIC-DEV-ONLY',?,UTC_TIMESTAMP(6))",
            [$f['year']['year_id'], json_encode(['A' => 90, 'B' => 80, 'C' => 70, 'D' => 60, 'F' => 0]), (new DateTimeImmutable($today))->modify('-30 days')->format('Y-m-d')]);
        $s['scale'] = (int) $db->lastInsertId();
        file_put_contents($state, json_encode($s, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    $tctx = ['viewer' => ['userID' => $teacher], 'school' => $school];
    $c = array_map(static fn(array $x): int => $x['id'], $f['classes']);
    $science = $f['subjects']['Science'];
    timetable_assign($db, $pctx, $teacher, $science, [$c['7A'], $c['7B']], $today, timetable_version($db, $school));

    $create = static fn(string $class, string $title, string $type, int $due, string $max) => grade_work_create($db, $tctx,
        ['title' => $title, 'type' => $type, 'class' => (string) $c[$class], 'subject' => (string) $science, 'due' => $day($due), 'max' => $max, 'share' => '', 'instructions' => '']);
    // Deterministic fictional scores between 60 % and 100 %; $skip students stay without a score.
    $score = static function (int $work, int $skip = 0) use ($db, $tctx): void {
        $d = grade_teacher_work($db, $tctx, $work);
        $max = (float) $d['work']['max_points'];
        $points = [];
        foreach ($d['rows'] as $i => $r) {
            $points[(int) $r['student_id']] = $i >= 2 && $i < 2 + $skip ? '' : (string) round($max * (0.6 + 0.4 * (((int) $r['student_id'] * 37) % 100) / 100));
        }
        grade_save_scores($db, $tctx, $work, $d['revision'], $points);
    };
    $rev = static fn(int $work): int => grade_teacher_work($db, $tctx, $work)['revision'];

    $create('7A', 'Forces poster', 'project', 6, '100');
    $create('7B', 'Science project', 'project', 3, '100');
    $hw2 = $create('7B', 'Homework 2', 'homework', -3, '50');
    $score($hw2, 2);
    $quiz3 = $create('7B', 'Quiz 3', 'quiz', -1, '20');
    $score($quiz3);
    grade_submit($db, $tctx, $quiz3, $rev($quiz3));
    $hw1 = $create('7A', 'Homework 1', 'homework', -5, '50');
    $score($hw1);
    grade_submit($db, $tctx, $hw1, $rev($hw1));
    grade_review($db, $pctx, $hw1, 'return', ['reason' => 'Two scores look higher than the maximum on the answer sheet. Please check them (fictional).']);
    $quiz2 = $create('7A', 'Quiz 2', 'quiz', -4, '20');
    $score($quiz2);
    grade_submit($db, $tctx, $quiz2, $rev($quiz2));
    grade_review($db, $pctx, $quiz2, 'approve', ['revision' => $rev($quiz2)]);
    $lab = $create('7A', 'Lab report 1', 'project', -6, '100');
    $score($lab);
    grade_submit($db, $tctx, $lab, $rev($lab));
    grade_review($db, $pctx, $lab, 'approve', ['revision' => $rev($lab)]);
    grade_review($db, $pctx, $lab, 'publish');
    $first = grade_principal_work($db, $pctx, $lab)['rows'][0];
    grade_correct($db, $pctx, $lab, (int) $first['student_id'], (string) max(0, (int) $first['points'] - 4), 'A page of the report was marked twice (fictional).', $rev($lab));
    if ($unified) {
        $student = $id('qa-student@example.test');
        $parent = $id('qa-parent@example.test');
        $placement = $student ? school_current_period($db,'student',$student) : null;
        if (!$placement || (int)$placement['school_id'] !== $school || !$parent
            || !school_parent_children($db,$parent,$student,$school)) {
            throw new RuntimeException('The existing QA student and parent relationship must be verified at the QA school.');
        }
        school_query($db,'INSERT INTO verified_class_enrollment
            (class_id,placement_period_id,begins_on,reviewed_by,reviewed_at,evidence_ref)
            VALUES (?,?,?,?,UTC_TIMESTAMP(6),?)',
            [$c['7A'],$placement['period_id'],$today,$principal,'qa-unified:'.$f['tag']]);
        $walkthrough = $create('7A','Fictional science walkthrough','quiz',0,'20');
        $score($walkthrough);
        grade_submit($db,$tctx,$walkthrough,$rev($walkthrough));
        grade_review($db,$pctx,$walkthrough,'approve',['revision'=>$rev($walkthrough)]);
        grade_review($db,$pctx,$walkthrough,'publish');
        $read = grade_published_for_student($db,$student,null,$school);
        if (!in_array($walkthrough,array_map('intval',array_column($read,'work_id')),true)) {
            throw new RuntimeException('The QA student has no released walkthrough result.');
        }
        timetable_save_lesson($db,$pctx,null,[
            'subject'=>(string)$science,'teacher'=>(string)$teacher,'class'=>(string)$c['7A'],
            'day'=>'1','period'=>(string)$f['periods']['Period 3'],'room'=>(string)$f['rooms']['Lab 2'],
        ],timetable_version($db,$school));
        $lesson = (int)school_query($db,'SELECT v.session_id FROM verified_class_session v
            JOIN verified_class_roster r ON r.session_id=v.session_id AND r.placement_period_id=?
            WHERE v.teacher_id=? AND v.revoked_at IS NULL AND v.school_day>=? ORDER BY v.starts_at LIMIT 1',
            [$placement['period_id'],$teacher,$today])->fetchColumn();
        if ($lesson) {
            $epoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn();
            family_lesson_publication($db,$principal,$epoch,$lesson,'timetable');
        }
        $zone = timetable_zone();
        $day = new DateTimeImmutable($today,$zone);
        for ($daysBack = 1; $daysBack <= 14; ++$daysBack) {
            $past = $day->modify('-'.$daysBack.' days')->setTime(10,15);
            if (academic_day_status($db,$school,$past->format('Y-m-d')) !== 'open'
                || !school_query($db,'SELECT 1 FROM student_school_placement WHERE period_id=? AND effective_from<=?',
                    [$placement['period_id'],$past->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')])->fetchColumn()) {
                continue;
            }
            $reference = 'qa-unified:'.$f['tag'];
            $utc = new DateTimeZone('UTC');
            $prior = intake_verified_session($db,$principal,[
                'school_id'=>$school,'teacher_id'=>$teacher,'class_ref'=>'academic-class:'.$c['7A'],
                'subject_ref'=>'academic-subject:'.$science,'lesson_label'=>'Fictional science walkthrough',
                'period_label'=>'Science demonstration','timezone'=>$zone->getName(),
                'starts_at'=>$past->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),
                'ends_at'=>$past->modify('+30 minutes')->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),
                'calendar_ref'=>$reference,'timetable_ref'=>$reference,'assignment_ref'=>$reference,
                'roster'=>[['student_id'=>$student,'placement_period_id'=>(int)$placement['period_id'],'enrollment_ref'=>$reference]],
            ]);
            $s['fixture']['intake'][] = $prior;
            file_put_contents($state,json_encode($s,JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            principal_allow_late_finalization($db,$pctx,$prior,'Fictional attendance walkthrough.');
            school_transaction($db,[$teacher],static function () use ($db,$teacher,$prior,$student): void {
                write_attendance_revision($db,['session_id'=>$prior],$teacher,ROLE_TEACHER,'draft',0,[$student=>'present'],null);
                write_attendance_revision($db,['session_id'=>$prior],$teacher,ROLE_TEACHER,'finalized',1,[$student=>'present'],null);
            });
            $principalEpoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn();
            family_lesson_publication($db,$principal,$principalEpoch,$prior,'attendance');
            break;
        }
        $term = timetable_year($db,$school,$today)['term'] ?? null;
        if ($term === null) {
            throw new RuntimeException('A verified current term is required for the demo report.');
        }
        $term = report_term_row($db,$school,(int)$term['term_id']);
        $part = report_teacher_part($db,$tctx,$term,$c['7A'],$science);
        report_send($db,$tctx,$term,$c['7A'],$science,(int)$part['revision']);
        report_publish($db,$pctx,$term,[$c['7A']],1,true,[$student]);

        $scratch = sys_get_temp_dir().'/bs2-demo-document-'.bin2hex(random_bytes(8));
        mkdir($scratch,0700);
        $file = bs2_fixture_pdf($scratch,'fictional-science.pdf','Fictional science worksheet');
        try {
            $author = document_actor($db,$tctx,ROLE_TEACHER);
            $reviewer = document_actor($db,$pctx,ROLE_PRINCIPAL);
            $doc = document_create($db,$author,['title'=>'Fictional science worksheet','type'=>'learning',
                'class'=>(string)$c['7A'],'audience'=>'classes','visibility'=>'both'],$file,'send');
            $s['demo_document'] = $doc;
            file_put_contents($state,json_encode($s,JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $revision = (int)school_query($db,'SELECT revision FROM document WHERE document_id=?',[$doc])->fetchColumn();
            document_release($db,$reviewer,$doc,$revision);
        } finally {
            if (is_file($file['tmp'])) {
                unlink($file['tmp']);
            }
            rmdir($scratch);
        }
        if (!report_list_for_parent($db,$parent,$student) || !report_list_for_student($db,$student)
            || !document_list_for_parent($db,$parent,$student) || !document_list_for_student($db,$student)) {
            throw new RuntimeException('The demo releases did not reach both verified roles.');
        }
        echo "Unified QA grade and timetable slot created. Teacher credentials are in the ignored grades preview state.\n";
    }
    echo 'Grades preview added: ' . ($unified ? '8' : '7') . ' assignments in Classes 7A and 7B (' . ($s['scale'] !== null ? 'synthetic dev scale' : 'no scale: an existing year is not changed') . ").\n"
        . "Teacher: sign in as the preview teacher, open Grades or Assignments. Principal: sign in as the QA principal, open Grades.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Preview stopped (' . get_class($error) . ': ' . $error->getMessage() . '). Run down to remove it.' . PHP_EOL);
    exit(1);
}
