<?php
declare(strict_types=1);

/*
 * V2-12 preview data for T-11 and P-12, in baltimoreschool_dev only, under the shared lock. Fictional
 * documents, titles, files and families; nothing here is a school record.
 *   C:\xampp\php\php.exe tools\documents_preview_dev.php up     classes and documents in every state
 *   C:\xampp\php\php.exe tools\documents_preview_dev.php down   remove everything that "up" added
 *
 * "up" builds the synthetic setting of tests/cli/fixtures/timetable_fixture.php (Class 8C of 8 and 8D of 6
 * synthetic students), assigns qa-teacher@example.test Science in both classes and teacher1@example.test Math
 * in 8C, adds fictional parents with approved links for four students of 8C, and creates documents through
 * the V2-12 service only (portal/lib/documents.php): waiting for review, returned, draft, released (teacher),
 * released and withdrawn (principal), and one district document released by a granted administrator.
 * Sign in as the QA teacher or the QA principal. Ids are kept in storage/dev/documents-preview.json
 * (ignored by Git) so that "down" removes exactly them; no password is created or stored.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/documents.php';
require_once __DIR__ . '/../tests/cli/fixtures/timetable_fixture.php';
require_once __DIR__ . '/../tests/cli/fixtures/documents_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$state = app_root() . '/storage/dev/documents-preview.json';
$command = $argv[1] ?? '';
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

if ($command === 'down') {
    if (!is_file($state)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    $s = json_decode((string) file_get_contents($state), true, 8, JSON_THROW_ON_ERROR);
    bs2_fixture_documents_drop($db, (int) $s['floor'], $s['parents'], $s['links'], (int) $s['org'], false);
    bs2_fixture_timetable_drop($db, $s['fixture']);
    unlink($state);
    echo "Documents preview removed.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: php tools/documents_preview_dev.php up|down\n");
    exit(1);
}
if (is_file($state)) {
    fwrite(STDERR, "The documents preview is already loaded. Run down first.\n");
    exit(1);
}
foreach (['teacher-preview.json', 'timetable-preview.json'] as $other) {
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
$floor = (int) $db->query('SELECT COALESCE(MAX(document_id),0) FROM document')->fetchColumn();
$tag = 'docs-' . bin2hex(random_bytes(3));
$f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['8C' => 8, '8D' => 6], $tag, ['Lab 3' => 30], false);
if ($f === null) {
    fwrite(STDERR, "No current school year covers today, or too few unplaced synthetic students are left.\n");
    exit(1);
}
$record = ['fixture' => $f, 'floor' => $floor, 'parents' => [], 'links' => [], 'org' => 0, 'documents' => []];
$scratch = sys_get_temp_dir() . '/bs2-doc-preview-' . bin2hex(random_bytes(4));
mkdir($scratch, 0700);
try {
    $today = grade_today();
    $c7a = $f['classes']['8C']['id'];
    $c7b = $f['classes']['8D']['id'];
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    timetable_assign($db, $pctx, $teacher, $f['subjects']['Science'], [$c7a, $c7b], $today, timetable_version($db, $school));
    timetable_assign($db, $pctx, $other, $f['subjects']['Math'], [$c7a], $today, timetable_version($db, $school));
    $P = document_actor($db, $pctx, ROLE_PRINCIPAL);
    $T = document_actor($db, ['viewer' => ['userID' => $teacher], 'school' => $school], ROLE_TEACHER);
    $O = document_actor($db, ['viewer' => ['userID' => $other], 'school' => $school], ROLE_TEACHER);
    $record['org'] = $P['org'];
    foreach (array_slice($f['classes']['8C']['students'], 0, 4) as $i => $student) {
        [$parent, $link] = bs2_fixture_family($db, $principal, $school, $student, 'qa-doc-preview-parent-' . $i . '-' . $tag . '@example.test', 'qa-doc-preview:' . $tag);
        $record['parents'][] = $parent;
        $record['links'][] = $link;
    }
    $rev = static fn(int $d): int => (int) school_query($db, 'SELECT revision FROM document WHERE document_id=?', [$d])->fetchColumn();
    $pdf = static fn(string $name, string $title): array => bs2_fixture_pdf($scratch, $name, $title);

    // Teacher documents (T-11).
    $forces = document_create($db, $T, ['title' => 'Forces and motion: worksheet', 'type' => 'learning', 'class' => (string) $c7b, 'audience' => 'classes', 'visibility' => 'both'],
        $pdf('forces-worksheet.pdf', 'Forces and motion: worksheet'), 'send');
    document_release($db, $P, $forces, $rev($forces));
    document_create($db, $T, ['title' => 'Reading list, spring', 'type' => 'learning', 'class' => (string) $c7a, 'audience' => 'classes'], $pdf('reading-list.pdf', 'Reading list, spring'));
    $project = document_create($db, $T, ['title' => 'Science project: instructions', 'type' => 'learning', 'class' => (string) $c7b, 'audience' => 'classes', 'visibility' => 'students'],
        $pdf('science-project.pdf', 'Science project: instructions'), 'send');
    document_return($db, $P, $project, $rev($project), 'Please let parents see it too. They help with the project at home.');
    $record['documents']['lab'] = document_create($db, $T, ['title' => 'Lab safety rules', 'type' => 'learning', 'class' => (string) $c7a, 'audience' => 'classes', 'visibility' => 'both'],
        $pdf('lab-safety.pdf', 'Lab safety rules'), 'send');
    document_create($db, $O, ['title' => 'Geometry: practice set', 'type' => 'learning', 'class' => (string) $c7a, 'audience' => 'classes', 'visibility' => 'students'],
        $pdf('geometry-practice.pdf', 'Geometry: practice set'), 'send');

    // Principal documents (P-12).
    $release = function (array $in, string $file) use ($db, $P, $pdf, $rev): int {
        $d = document_create($db, $P, $in, $pdf($file, $in['title']));
        document_release($db, $P, $d, $rev($d));
        return $d;
    };
    $release(['title' => 'Student handbook', 'type' => 'school_info', 'audience' => 'school', 'visibility' => 'both'], 'student-handbook.pdf');
    $release(['title' => 'Examination schedule, autumn', 'type' => 'exam_schedule', 'audience' => 'school', 'visibility' => 'both'], 'exam-schedule.pdf');
    $release(['title' => 'Trip form, science museum', 'type' => 'form', 'audience' => 'classes', 'classes' => [(string) $c7b], 'visibility' => 'parents',
        'summary' => 'Print it, sign it and return it to the school office.'], 'trip-form.pdf');
    $release(['title' => 'Reading support plan', 'type' => 'school_info', 'audience' => 'families', 'students' => [(string) $f['classes']['8C']['students'][0]]], 'support-plan.pdf');
    $parking = $release(['title' => 'Parking during building work', 'type' => 'school_info', 'audience' => 'school', 'visibility' => 'parents'], 'parking.pdf');
    document_withdraw($db, $P, $parking, $rev($parking), 'The building work was moved to the summer.');

    // One district document (A-08 is Codex's screen; the service is shared).
    foreach (school_query($db, 'SELECT DISTINCT administrator_id FROM active_verified_school_grant ORDER BY administrator_id', [])->fetchAll(PDO::FETCH_COLUMN) as $candidate) {
        try {
            $A = document_admin_actor($db, (int) $candidate, $P['org']);
            document_create($db, $A, ['title' => 'District calendar 2026-27', 'type' => 'school_info', 'audience' => 'district', 'schools_all' => '1', 'grades_all' => '1',
                'visibility' => 'both'], $pdf('district-calendar.pdf', 'District calendar 2026-27'), 'release');
            break;
        } catch (SchoolScopeDenied) {
        }
    }
    file_put_contents($state, json_encode($record, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo "Documents preview loaded ($tag): Class 8C and 8D, 11 documents. Sign in as the QA teacher or the QA principal.\n";
} catch (Throwable $e) {
    bs2_fixture_documents_drop($db, $floor, $record['parents'], $record['links'], $record['org'] ?: null, false);
    bs2_fixture_timetable_drop($db, $f);
    fwrite(STDERR, 'Preview not loaded: ' . get_class($e) . ' ' . $e->getMessage() . "\n");
    exit(1);
} finally {
    array_map('unlink', glob($scratch . '/*') ?: []);
    @rmdir($scratch);
}
