<?php
declare(strict_types=1);

/*
 * V2-14 preview data for T-09 and P-06, in baltimoreschool_dev only, under the shared lock. Fictional classes,
 * scores, comments and lessons; nothing here is a school record.
 *   C:\xampp\php\php.exe tools\reports_preview_dev.php up     classes, approved work, parts, lessons
 *   C:\xampp\php\php.exe tools\reports_preview_dev.php down   remove everything that "up" added
 *
 * "up" builds the synthetic setting of tests/cli/fixtures/timetable_fixture.php (Class 9A of 7 and 9B of 6
 * synthetic students), assigns qa-teacher@example.test Science and teacher1@example.test Math in both, and
 * writes only through the V2-13 and V2-14 services: approved grade work for the current term, the Science
 * part of 9A in progress (two students not ready), the Math parts and Science of 9B sent. So 9A is missing
 * Science and 9B is ready to publish. Past reviewed lessons of the QA teacher with final marks feed the
 * attendance figures. Sign in as the QA teacher or the QA principal. Ids are kept in
 * storage/dev/reports-preview.json (ignored by Git) so that "down" removes exactly them.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/academic_reports.php';
require_once __DIR__ . '/../portal/lib/attendance_session.php';
require_once __DIR__ . '/../portal/lib/principal_attendance.php';
require_once __DIR__ . '/../tests/cli/fixtures/timetable_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$state = app_root() . '/storage/dev/reports-preview.json';
$command = $argv[1] ?? '';
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

$drop = static function (array $s) use ($db): void {
    foreach ($s['sessions'] ?? [] as $session) {
        school_query($db, 'DELETE FROM attendance_late_permission WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_mark WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_revision WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_roster WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_session WHERE session_id=?', [$session]);
    }
    bs2_fixture_timetable_drop($db, $s['fixture'] ?? null);
};
if ($command === 'down') {
    if (!is_file($state)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    $drop(json_decode((string) file_get_contents($state), true, 8, JSON_THROW_ON_ERROR));
    unlink($state);
    echo "Reports preview removed.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: php tools/reports_preview_dev.php up|down\n");
    exit(1);
}
if (is_file($state)) {
    fwrite(STDERR, "The reports preview is already loaded. Run down first.\n");
    exit(1);
}
foreach (['teacher-preview.json', 'timetable-preview.json', 'grades-preview.json'] as $other) {
    if (is_file(app_root() . '/storage/dev/' . $other)) {
        fwrite(STDERR, "Take the $other preview down first: it uses the same QA teacher.\n");
        exit(1);
    }
}
$principal = $id('qa-principal@example.test');
$teacher = $id('qa-teacher@example.test');
$other = $id('teacher1@example.test');
$school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
if (!$principal || !$teacher || !$other || !$school) {
    fwrite(STDERR, "Provision the persistent QA identities first.\n");
    exit(1);
}
$tag = 'reports-' . bin2hex(random_bytes(3));
$f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['9A' => 7, '9B' => 6], $tag, ['Lab 4' => 30], false);
if ($f === null) {
    fwrite(STDERR, "No current school year covers today, or too few unplaced synthetic students are left.\n");
    exit(1);
}
$record = ['fixture' => $f, 'sessions' => []];
$save = static function () use (&$record, $state): void {
    file_put_contents($state, json_encode($record, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    @chmod($state, 0600);
};
$save();
try {
    $today = grade_today();
    $term = null;
    foreach (report_terms($db, $school) as $t) {
        if ($t['begins'] <= $today && $t['ends'] >= $today) {
            $term = $t;
        }
    }
    if ($term === null) {
        throw new RuntimeException('No term of the current year covers today.');
    }
    $c9a = $f['classes']['9A']['id'];
    $c9b = $f['classes']['9B']['id'];
    $science = $f['subjects']['Science'];
    $math = $f['subjects']['Math'];
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    $tctx = ['viewer' => ['userID' => $teacher], 'school' => $school];
    $octx = ['viewer' => ['userID' => $other], 'school' => $school];
    timetable_assign($db, $pctx, $teacher, $science, [$c9a, $c9b], $today, timetable_version($db, $school));
    timetable_assign($db, $pctx, $other, $math, [$c9a, $c9b], $today, timetable_version($db, $school));
    $us = (new DateTimeImmutable($today))->format('m/d/Y');
    $work = static function (array $ctx, int $class, int $subject, string $title, string $max, ?string $share, array $students, int $salt) use ($db, $pctx, $us): void {
        $w = grade_work_create($db, $ctx, ['title' => $title, 'type' => 'quiz', 'class' => (string) $class, 'subject' => (string) $subject,
            'due' => $us, 'max' => $max, 'share' => $share ?? '', 'instructions' => 'Fictional preview work.']);
        $points = [];
        foreach (array_values($students) as $i => $s) {
            $points[$s] = (string) round((float) $max * (0.55 + (($i * 7 + $salt) % 9) * 0.05), 1);
        }
        grade_save_scores($db, $ctx, $w, 0, $points);
        grade_submit($db, $ctx, $w, 1);
        grade_review($db, $pctx, $w, 'approve', ['revision' => 1]);
    };
    $a = $f['classes']['9A']['students'];
    $b = $f['classes']['9B']['students'];
    $work($tctx, $c9a, $science, 'Cells quiz', '20', '40', $a, 1);
    $work($tctx, $c9a, $science, 'Microscope lab', '50', '60', $a, 4);
    $work($tctx, $c9b, $science, 'Cells quiz', '20', null, $b, 2);
    $work($octx, $c9a, $math, 'Fractions test', '40', null, $a, 3);
    $work($octx, $c9b, $math, 'Fractions test', '40', null, $b, 5);
    $comments = ['Works carefully and explains results clearly.', 'Asks good questions; keep checking units.', 'Steady progress; practise reading graphs.',
        'Strong lab work; write conclusions in full sentences.', 'Good effort in class; revise vocabulary each week.', 'Helpful in group work; show working on paper.',
        'Curious and careful; try the extension tasks.'];
    $comment = static function (array $ctx, int $class, int $subject, array $students, int $skip) use ($db, $term, $comments): void {
        foreach (array_values($students) as $i => $s) {
            if ($i < $skip) {
                continue;
            }
            report_save_comment($db, $ctx, $term, $class, $subject, $s, $comments[$i % count($comments)] . ' (fictional)');
        }
    };
    // 9A Science: in progress, the first two students without a comment.
    $comment($tctx, $c9a, $science, $a, 2);
    // 9B Science, 9A and 9B Math: sent.
    $comment($tctx, $c9b, $science, $b, 0);
    report_send($db, $tctx, $term, $c9b, $science, report_teacher_part($db, $tctx, $term, $c9b, $science)['revision']);
    foreach ([[$c9a, $a], [$c9b, $b]] as [$class, $students]) {
        $comment($octx, $class, $math, $students, 0);
        report_send($db, $octx, $term, $class, $math, report_teacher_part($db, $octx, $term, $class, $math)['revision']);
    }

    // Past lessons of the QA teacher with final marks: the five school days before today, 9A and 9B.
    $zone = timetable_zone();
    $utc = new DateTimeZone('UTC');
    $placements = $f['placements'];
    // The fixture places its synthetic students from an hour ago; past lessons need them placed before (preview rows only).
    $since = (new DateTimeImmutable('now', $utc))->modify('-10 days')->format('Y-m-d H:i:s.u');
    foreach ($placements as $placement) {
        school_query($db, 'UPDATE student_school_placement SET effective_from=?, confirmed_at=? WHERE period_id=? AND evidence_ref=?', [$since, $since, $placement, 'qa-placement:' . $tag]);
    }
    $day = new DateTimeImmutable($today, $zone);
    $days = [];
    while (count($days) < 5) {
        $day = $day->modify('-1 day');
        if ((int) $day->format('N') <= 5 && $day->format('Y-m-d') >= $term['begins']) {
            $days[] = $day;
        }
        if ($day->format('Y-m-d') < $term['begins']) {
            break;
        }
    }
    $mark = static fn(int $i, int $salt): string => ($i * 7 + $salt) % 11 === 0 ? 'absent' : (($i * 5 + $salt) % 13 === 0 ? 'late' : 'present');
    foreach ($days as $n => $d) {
        foreach ([['9A', $c9a, 13], ['9B', $c9b, 14]] as [$name, $class, $hour]) {
            $start = $d->setTime($hour, 5)->setTimezone($utc);
            $students = $f['classes'][$name]['students'];
            try {
                $session = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $teacher, 'class_ref' => 'academic-class:' . $class,
                    'subject_ref' => 'qa-reports-science', 'lesson_label' => 'Science', 'period_label' => 'Period 5', 'timezone' => $zone->getName(),
                    'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+45 minutes')->format('Y-m-d\TH:i:s\Z'),
                    'calendar_ref' => 'qa-reports-calendar', 'timetable_ref' => 'qa-reports-preview', 'assignment_ref' => 'qa-reports-preview',
                    'roster' => array_map(static fn(int $s): array => ['student_id' => $s, 'placement_period_id' => $placements[$s], 'enrollment_ref' => 'qa-reports:' . $class], $students)]);
            } catch (SchoolStateConflict) {
                echo "Skipped a lesson on {$d->format('Y-m-d')}: it overlaps an existing reviewed lesson.\n";
                continue;
            }
            $record['sessions'][] = $session;
            $save();
            if ($n === 2 && $name === '9B') {
                continue;                                                         // one lesson left without marks: "not recorded"
            }
            try {
                // Past days are completed only with an open principal permission (late finalization rule, 042).
                principal_allow_late_finalization($db, $pctx, $session, 'Preview: fictional lessons recorded late.');
                school_transaction($db, [$teacher], static function () use ($db, $teacher, $session, $students, $mark, $n): void {
                    $lesson = verified_attendance_session($db, $session, $teacher, ROLE_TEACHER);
                    $marks = [];
                    foreach (array_values($students) as $i => $s) {
                        $marks[$s] = $mark($i, $n);
                    }
                    write_attendance_revision($db, $lesson, $teacher, ROLE_TEACHER, 'draft', $lesson['revision'], $marks, null);
                    $lesson = verified_attendance_session($db, $session, $teacher, ROLE_TEACHER);
                    write_attendance_revision($db, $lesson, $teacher, ROLE_TEACHER, 'finalized', $lesson['revision'], $marks, null);
                });
            } catch (Throwable $e) {
                echo 'Marks not written for a lesson on ' . $d->format('Y-m-d') . ' (' . get_class($e) . ': ' . $e->getMessage() . ").\n";
            }
        }
    }
    $save();
    echo "Reports preview loaded ($tag): Class 9A and 9B, " . report_title($term) . ', ' . count($record['sessions']) . " past lessons. Sign in as the QA teacher or the QA principal.\n";
} catch (Throwable $e) {
    $drop($record);
    @unlink($state);
    fwrite(STDERR, 'Preview not loaded: ' . get_class($e) . ' ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n");
    exit(1);
}
