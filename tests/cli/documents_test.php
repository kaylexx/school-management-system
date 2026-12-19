<?php
declare(strict_types=1);

/*
 * V2-12 documents (046): the one document service, on the synthetic V2-08 timetable fixture in
 * baltimoreschool_dev only (shared lock). Fictional families, files and titles; everything is removed at the end.
 * Covers the roadmap table: every role against every audience and visibility; other child, class, grade and
 * school; ended link; student moved; not released, withdrawn, old version; guessed ID; file of another
 * document; wrong type with a right ending; too large; decided twice; teacher without the class.
 */

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/documents.php';
require_once __DIR__ . '/fixtures/timetable_fixture.php';
require_once __DIR__ . '/fixtures/documents_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
    || !in_array(config('db.host'), ['localhost', '127.0.0.1', '::1'], true)
    || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
    fwrite(STDERR, 'Synthetic local environment required.' . PHP_EOL);
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
foreach (['timetable-preview.json', 'grades-preview.json', 'documents-preview.json'] as $state) {
    if (is_file(app_root() . '/storage/dev/' . $state)) {
        fwrite(STDERR, "Preview data is loaded ($state): take that preview down first." . PHP_EOL);
        exit(1);
    }
}
$passed = 0;
$check = static function (bool $ok, string $label) use (&$passed): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) {
        throw new RuntimeException('Test assertion failed.');
    }
    ++$passed;
};
/** 'field:<a,b>' for form errors, the conflict message, 'denied' for a scope refusal, the class otherwise, or 'none'. */
$raises = static function (callable $fn): string {
    try {
        $fn();
    } catch (DocumentInputInvalid $e) {
        return 'field:' . implode(',', array_keys($e->errors));
    } catch (SchoolStateConflict $e) {
        return $e->getMessage();
    } catch (SchoolScopeDenied) {
        return 'denied';
    } catch (Throwable $e) {
        return get_class($e) . ': ' . $e->getMessage();
    }
    return 'none';
};
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();
$scratch = sys_get_temp_dir() . '/bs2-doc-test-' . bin2hex(random_bytes(4));
mkdir($scratch, 0700);
$pdf = static function (string $name, string $body = 'Fictional worksheet') use ($scratch): array {
    $path = $scratch . '/' . bin2hex(random_bytes(6));
    file_put_contents($path, "%PDF-1.4\n1 0 obj<<>>endobj\n% " . $body . "\ntrailer<<>>\n%%EOF\n");
    return ['tmp' => $path, 'name' => $name, 'size' => filesize($path)];
};

$floor = (int) $db->query('SELECT COALESCE(MAX(document_id),0) FROM document')->fetchColumn();
$f = null;
$parents = [];
$links = [];
$exit = 0;
try {
    $principal = $id('qa-principal@example.test');
    $teacher = $id('qa-teacher@example.test');
    $other = $id('teacher1@example.test');
    $school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
    if (!$principal || !$teacher || !$other || !$school) {
        throw new RuntimeException('Provision the persistent QA identities first.');
    }
    $tag = 'v212-' . bin2hex(random_bytes(4));
    $f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['7A' => 3, '7B' => 2], $tag);
    if ($f === null) {
        echo "SKIP a current year without the fixture's day, or too few synthetic students\n";
        exit(0);
    }
    $today = grade_today();
    $c7a = $f['classes']['7A']['id'];
    $c7b = $f['classes']['7B']['id'];
    [$a1, $a2, $a3] = $f['classes']['7A']['students'];
    [$b1, $b2] = $f['classes']['7B']['students'];
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    timetable_assign($db, $pctx, $teacher, $f['subjects']['Science'], [$c7a], $today, timetable_version($db, $school));
    $P = document_actor($db, $pctx, ROLE_PRINCIPAL);
    $T = document_actor($db, ['viewer' => ['userID' => $teacher], 'school' => $school], ROLE_TEACHER);
    $O = document_actor($db, ['viewer' => ['userID' => $other], 'school' => $school], ROLE_TEACHER);
    $org = $P['org'];
    $admin = null;
    foreach (school_query($db, 'SELECT DISTINCT administrator_id FROM active_verified_school_grant ORDER BY administrator_id', [])->fetchAll(PDO::FETCH_COLUMN) as $candidate) {
        try {
            $admin = document_admin_actor($db, (int) $candidate, $org);
            break;
        } catch (SchoolScopeDenied) {
        }
    }
    $check($admin !== null, 'an administrator with grants at every school of the district exists');

    // Fictional parents: one approved link each for a1 and b1; a3 has no link.
    foreach (['a1' => $a1, 'b1' => $b1] as $key => $child) {
        [$parents[$key], $links[$key]] = bs2_fixture_family($db, $principal, $school, $child, 'qa-doc-parent-' . $key . '-' . $tag . '@example.test', 'qa-doc-family:' . $tag);
    }
    $check(count(school_parent_children($db, $parents['a1'], $a1)) === 1, 'fictional parent of a1 has a confirmed link');

    $rules = document_rules($db, $org);
    $check(isset($rules['types']['learning']) && $rules['max_bytes'] === 10485760, 'rules fall back to the example values (PDF, 10 MB)');

    // --- validation and files
    $check($raises(fn() => document_create($db, $T, ['title' => 'ab', 'type' => 'learning', 'class' => (string) $c7a], null)) === 'field:title,file',
        'title of 2 characters and no file: two fields refused');
    $check($raises(fn() => document_create($db, $T, ['title' => 'Trip letter', 'type' => 'school_info', 'class' => (string) $c7a], $pdf('a.pdf'))) === 'field:type',
        'a type teachers may not prepare is refused');
    $check($raises(fn() => document_create($db, $O, ['title' => 'Other class sheet', 'type' => 'learning', 'class' => (string) $c7a], $pdf('a.pdf'))) === 'field:class',
        'teacher without the class cannot prepare for it');
    $check($raises(fn() => document_create($db, $T, ['title' => 'Send it now', 'type' => 'learning', 'class' => (string) $c7a], $pdf('a.pdf'), 'send')) === 'field:visibility',
        'sending without Who can see it is refused');
    $txt = $scratch . '/fake.pdf';
    file_put_contents($txt, "Just text, not a PDF.\n");
    $check($raises(fn() => document_store_file(['tmp' => $txt, 'name' => 'fake.pdf', 'size' => 22], $rules)) === 'field:file',
        'wrong type with a right ending is refused (checked by content)');
    $good = $pdf('real.exe');
    $check($raises(fn() => document_store_file($good, $rules)) === 'field:file', 'a PDF with a wrong ending is refused');
    $check($raises(fn() => document_store_file($pdf('big.pdf'), ['max_bytes' => 20] + $rules)) === 'field:file', 'a file over the size limit is refused');
    $stored = glob(document_storage_dir() . '/*') ?: [];
    $check(is_file(document_storage_dir() . '/.htaccess') && !str_starts_with(realpath(document_storage_dir()) ?: '', realpath(app_root() . '/public') ?: '#'),
        'storage is outside the public folder and has a deny-all rule');

    // --- teacher workflow: draft, send, take back, send, return, change (new version), send, release
    $d1 = document_create($db, $T, ['title' => 'Forces and motion: worksheet', 'type' => 'learning', 'class' => (string) $c7a, 'audience' => 'classes', 'visibility' => 'both'],
        $pdf('forces-worksheet.pdf'));
    $doc = fn(int $d): array => school_query($db, 'SELECT * FROM document WHERE document_id=?', [$d])->fetch(PDO::FETCH_ASSOC);
    $check($doc($d1)['state'] === 'draft' && (int) $doc($d1)['class_id'] === $c7a, 'teacher draft saved for own class');
    $ver = fn(int $d): array => school_query($db, 'SELECT * FROM document_version WHERE version_id=?', [(int) $doc($d)['current_version_id']])->fetch(PDO::FETCH_ASSOC);
    $check(preg_match('/\A[a-f0-9]{64}\z/', $ver($d1)['storage_key']) === 1 && is_file(document_storage_path($ver($d1)['storage_key']))
        && $ver($d1)['file_name'] === 'forces-worksheet.pdf', 'file stored under a random name; the display name is kept');
    $check(document_list_for_student($db, $a1) === [] && document_list_for_parent($db, $parents['a1']) === [], 'a draft is visible to nobody in families');
    $check($raises(fn() => document_staff_open($db, $P, $d1)) === 'denied', 'the principal does not see a teacher draft that was not sent');
    $check($raises(fn() => document_release($db, $T, $d1, (int) $doc($d1)['revision'])) === 'denied', 'a teacher cannot release');
    document_send($db, $T, $d1, (int) $doc($d1)['revision']);
    $check($doc($d1)['state'] === 'review' && $ver($d1)['sealed_at'] !== null, 'sent for review; the version is sealed');
    $check(document_staff_open($db, $T, $d1)['actions'] === ['take_back'], 'teacher can only take it back while it waits');
    $check($raises(fn() => document_update($db, $T, $d1, (int) $doc($d1)['revision'], ['title' => 'Changed'], null)) === 'state', 'teacher cannot change it while it waits');
    document_take_back($db, $T, $d1, (int) $doc($d1)['revision']);
    $check($doc($d1)['state'] === 'draft', 'taken back: a draft again');
    document_send($db, $T, $d1, (int) $doc($d1)['revision']);
    $rev = (int) $doc($d1)['revision'];
    $check(array_column(document_school_list($db, $P, 'review'), 'document_id') === [$d1], 'the principal sees it under To review');
    $check($raises(fn() => document_return($db, $P, $d1, $rev, '  ')) === 'field:reason', 'return needs a reason');
    document_return($db, $P, $d1, $rev, 'Please let parents see it too (fictional).');
    $check($doc($d1)['state'] === 'draft' && $doc($d1)['return_reason'] !== null && document_status($doc($d1))['label'] === 'Returned', 'returned: a draft with the reason');
    $check($raises(fn() => document_release($db, $P, $d1, $rev)) === 'decided', 'decided twice: the second decision gets Already decided');
    document_update($db, $T, $d1, (int) $doc($d1)['revision'], ['title' => 'Forces and motion: worksheet', 'type' => 'learning', 'audience' => 'classes', 'visibility' => 'both'], null);
    $check((int) $ver($d1)['version_no'] === 2, 'a change after sending makes version 2');
    document_send($db, $T, $d1, (int) $doc($d1)['revision']);
    $reach = document_reach($db, document_staff_open($db, $P, $d1)['doc']);
    $check($reach === ['students' => 3, 'parents' => 1, 'without_link' => 2, 'audience_students' => 3], 'reach: 3 students, 1 parent, 2 students without an approved link');
    document_release($db, $P, $d1, (int) $doc($d1)['revision']);
    $check($doc($d1)['state'] === 'released' && (int) $doc($d1)['released_version_id'] === (int) $ver($d1)['version_id'], 'released: version 2 is the visible one');
    $check(document_staff_open($db, $T, $d1)['actions'] === [] && document_staff_open($db, $T, $d1)['readonly'], 'released: read only for the teacher');

    // --- principal documents for each audience and visibility
    $mk = function (array $in) use ($db, $P, $pdf): int {
        $d = document_create($db, $P, $in + ['type' => 'school_info'], $pdf('school.pdf'));
        $rev = (int) school_query($db, 'SELECT revision FROM document WHERE document_id=?', [$d])->fetchColumn();
        document_release($db, $P, $d, $rev);
        return $d;
    };
    $docs = [
        'school_both' => $mk(['title' => 'Student handbook', 'audience' => 'school', 'visibility' => 'both']),
        'school_parents' => $mk(['title' => 'Parking during building work', 'audience' => 'school', 'visibility' => 'parents']),
        'school_students' => $mk(['title' => 'Library hours', 'audience' => 'school', 'visibility' => 'students']),
        'class_7b' => $mk(['title' => 'Trip form, science museum', 'audience' => 'classes', 'classes' => [(string) $c7b], 'visibility' => 'both']),
        'grade' => $mk(['title' => 'Examination schedule', 'audience' => 'grades', 'grades' => [(string) $f['grade']], 'visibility' => 'students']),
        'student_a1' => $mk(['title' => 'Reading support plan', 'audience' => 'students', 'students' => [(string) $a1], 'visibility' => 'both']),
        'family_b1' => $mk(['title' => 'Meeting invitation', 'audience' => 'families', 'students' => [(string) $b1], 'visibility' => 'students']),
    ];
    $docs['teacher_7a'] = $d1;
    $check(school_query($db, 'SELECT v.visibility FROM document d JOIN document_version v ON v.version_id=d.released_version_id WHERE d.document_id=?', [$docs['family_b1']])->fetchColumn() === 'parents',
        'Families of chosen students always means only parents');
    $dd = document_create($db, $admin, ['title' => 'District calendar', 'type' => 'school_info', 'audience' => 'district', 'schools_all' => '1', 'grades_all' => '1', 'visibility' => 'both'],
        $pdf('district.pdf'), 'release');
    $docs['district_all'] = $dd;
    $otherGrade = (int) school_query($db, 'SELECT grade_id FROM academic_grade WHERE organization_id=? AND grade_id<>? ORDER BY grade_id LIMIT 1', [$org, $f['grade']])->fetchColumn();
    if ($otherGrade) {
        $docs['district_other_grade'] = document_create($db, $admin, ['title' => 'Grade 12 graduation', 'type' => 'school_info', 'audience' => 'district', 'schools_all' => '1',
            'grades_all' => '0', 'grades' => [(string) $otherGrade], 'visibility' => 'both'], $pdf('grad.pdf'), 'release');
    }
    $sees = static fn(array $rows): array => array_values(array_unique(array_map('intval', array_column($rows, 'document_id'))));
    $expect = [
        'a1 student' => [$sees(document_list_for_student($db, $a1)), ['school_both', 'school_students', 'grade', 'student_a1', 'teacher_7a', 'district_all']],
        'a3 student' => [$sees(document_list_for_student($db, $a3)), ['school_both', 'school_students', 'grade', 'teacher_7a', 'district_all']],
        'b1 student' => [$sees(document_list_for_student($db, $b1)), ['school_both', 'school_students', 'class_7b', 'grade', 'district_all']],
        'a1 parent' => [$sees(document_list_for_parent($db, $parents['a1'])), ['school_both', 'school_parents', 'student_a1', 'teacher_7a', 'district_all']],
        'b1 parent' => [$sees(document_list_for_parent($db, $parents['b1'])), ['school_both', 'school_parents', 'class_7b', 'family_b1', 'district_all']],
    ];
    foreach ($expect as $who => [$got, $keys]) {
        $want = array_map(static fn(string $k): int => $docs[$k], $keys);
        sort($got);
        sort($want);
        $check($got === $want, "role table: $who sees exactly " . implode(', ', $keys));
    }
    $check(!in_array($docs['family_b1'], $sees(document_list_for_student($db, $b1)), true) && !in_array($docs['school_parents'], $sees(document_list_for_student($db, $a1)), true),
        'a document for parents only is never listed for a student');
    $check($raises(fn() => document_family_open($db, $parents['a1'], ROLE_PARENT, $docs['class_7b'])) === 'denied', 'other child, other class: refused like a missing document');
    $check($raises(fn() => document_family_open($db, $a1, ROLE_STUDENT, 987654321)) === 'denied', 'a guessed ID: the same answer');
    $check($raises(fn() => document_family_open($db, $a1, ROLE_PARENT, $docs['school_both'])) === 'denied', 'a student cannot open as a parent');
    $opened = document_family_open($db, $b1, ROLE_STUDENT, $docs['class_7b'], 'file');
    $check((int) school_query($db, "SELECT COUNT(*) FROM document_access WHERE document_id=? AND user_id=? AND action='file'", [$docs['class_7b'], $b1])->fetchColumn() === 1
        && isset($opened['storage_key']), 'opening a file is logged and returns only the released version');

    // --- staff limits
    $check($raises(fn() => document_staff_open($db, $admin, $docs['school_both'])) === 'denied', 'an administrator cannot open a school document');
    $check($raises(fn() => document_staff_open($db, $O, $d1)) === 'denied', 'another teacher cannot open the document');
    $district = array_column(document_district_for_school($db, $P), 'document_id');
    $check(in_array($dd, array_map('intval', $district), true) && document_staff_open($db, $P, $dd)['readonly'], 'district document: read only for the principal of the school');
    if ($otherGrade) {
        $check(!in_array($docs['district_other_grade'], array_map('intval', $district), true) || in_array($otherGrade, array_keys(document_school_grades($db, $school)), true),
            'a district document for a grade the school has no class in does not concern it');
    }

    // --- new version hides the old one; withdrawal stops access at once
    $oldVersion = (int) $doc($docs['school_both'])['released_version_id'];
    document_replace_file($db, $P, $docs['school_both'], (int) $doc($docs['school_both'])['revision'], $pdf('handbook-v2.pdf'));
    $now = document_family_open($db, $a1, ROLE_STUDENT, $docs['school_both']);
    $check((int) $now['version_id'] !== $oldVersion && $now['file_name'] === 'handbook-v2.pdf', 'a new version hides the old one');
    $check((int) school_query($db, 'SELECT COUNT(*) FROM document_version WHERE document_id=?', [$docs['school_both']])->fetchColumn() === 2, 'the old version is kept for the record');
    $check($raises(fn() => document_withdraw($db, $P, $docs['class_7b'], (int) $doc($docs['class_7b'])['revision'], '')) === 'field:reason', 'withdraw needs a reason');
    document_withdraw($db, $P, $docs['class_7b'], (int) $doc($docs['class_7b'])['revision'], 'Trip cancelled (fictional).');
    $check($raises(fn() => document_family_open($db, $b1, ROLE_STUDENT, $docs['class_7b'])) === 'denied', 'withdrawn: access stops at once');
    document_new_version($db, $P, $docs['class_7b'], (int) $doc($docs['class_7b'])['revision']);
    $check($doc($docs['class_7b'])['state'] === 'draft' && (int) $ver($docs['class_7b'])['version_no'] === 2, 'a withdrawn document comes back only as a new version (a draft)');

    // --- ended link, student moved, teacher leaves the class
    school_review($db, $principal, $links['a1'], 'revoked', 'school_record', 'qa-doc-family-end:' . $tag);
    $check(document_list_for_parent($db, $parents['a1']) === [], 'an ended link: the parent sees nothing');
    school_query($db, 'UPDATE verified_class_enrollment SET revoked_at=UTC_TIMESTAMP(6) WHERE class_id=? AND placement_period_id=?', [$c7a, $f['placements'][$a2]]);
    $check(!in_array($d1, $sees(document_list_for_student($db, $a2)), true) && in_array($docs['school_both'], $sees(document_list_for_student($db, $a2)), true),
        'student moved out of the class: its documents are gone, school documents stay');
    school_query($db, 'UPDATE teacher_assignment SET first_day=DATE_ADD(first_day, INTERVAL 30 DAY) WHERE teacher_id=? AND class_id=?', [$teacher, $c7a]);
    $check($raises(fn() => document_staff_open($db, $T, $d1)) === 'denied' && document_teacher_list($db, $T) === [], 'teacher no longer in the class: cannot open it');
    $check(document_staff_open($db, $P, $d1)['doc']['state'] === 'released', 'the document stays with the school');

    // --- history and rules
    $history = array_column(document_staff_open($db, $P, $d1)['history'], 'action');
    $check($history === ['released', 'sent', 'new_version', 'returned', 'sent', 'taken_back', 'sent', 'created'], 'history keeps every step, newest first');
    document_rules_save($db, $admin['id'], $org, ['types' => ['learning' => ['label' => 'Learning material', 'teacher' => true]], 'file_types' => ['application/pdf' => ['pdf']], 'max_bytes' => 2097152]);
    $check(document_rules($db, $org)['max_bytes'] === 2097152 && !document_rules($db, $org)['example'], 'rules saved by the administrator replace the example values');
    $check((int) school_query($db, 'SELECT COUNT(*) FROM document_rule_change WHERE organization_id=? AND old_value IS NULL', [$org])->fetchColumn() >= 1, 'the rule change is recorded');
    $check($raises(fn() => document_rules_save($db, $principal, $org, ['types' => ['x1' => ['label' => 'X']], 'file_types' => ['application/pdf' => ['pdf']], 'max_bytes' => 2048])) === 'denied',
        'a principal cannot change the rules');
} catch (Throwable $e) {
    echo 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine() . PHP_EOL;
    $exit = 1;
} finally {
    bs2_fixture_documents_drop($db, $floor, $parents, $links, isset($org) ? $org : null);
    bs2_fixture_timetable_drop($db, $f);
    array_map('unlink', glob($scratch . '/*') ?: []);
    @rmdir($scratch);
    $left = (int) school_query($db, 'SELECT COUNT(*) FROM document WHERE document_id>?', [$floor])->fetchColumn();
    echo ($left === 0 ? 'PASS' : 'FAIL') . " document fixtures removed ($left left)" . PHP_EOL;
    $exit = $left === 0 ? $exit : 1;
}
echo $passed . ' checks passed' . PHP_EOL;
exit($exit);

