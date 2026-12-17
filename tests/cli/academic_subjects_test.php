<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/fixtures/dev_database_lock.php';
require __DIR__ . '/../../portal/lib/db.php';
require __DIR__ . '/../../portal/lib/academic_subjects.php';

function expect_subject(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

$db = db();
$grant = $db->query('SELECT administrator_id, school_id, organization_id FROM active_verified_school_grant ORDER BY grant_id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if (!$grant) {
    throw new RuntimeException('Verified synthetic school grant and grade fixtures are required.');
}
$actor = (int)$grant['administrator_id'];
$school = (int)$grant['school_id'];
$code = 'QA-' . strtoupper(bin2hex(random_bytes(3)));
$id = null;
$grade = null;
try {
    $org = (int)$grant['organization_id'];
    school_query($db, 'INSERT INTO academic_grade (organization_id,grade_name,display_order)
        SELECT ?,?,COALESCE(MAX(display_order),0)+1 FROM academic_grade WHERE organization_id=?', [$org,$code,$org]);
    $grade = (int)$db->lastInsertId();
    $data = ['name'=>'Fictional subject fixture','code'=>$code,'grade'=>(string)$grade,'credits'=>'2.50'];
    expect_subject(in_array($school, array_map('intval', array_column(academic_subject_schools($db, $actor), 'schoolID')), true), 'verified school listed');
    academic_subject_change($db, $actor, $school, 'create', null, $data);
    $id = (int)school_query($db, 'SELECT subject_id FROM academic_subject_catalogue WHERE school_id=? AND subject_code=?', [$school, $code])->fetchColumn();
    expect_subject($id > 0, 'create subject under verified grant');
    try {
        academic_subject_change($db, $actor, $school, 'create', null, $data);
        throw new LogicException('Duplicate accepted.');
    } catch (SchoolStateConflict) {
        expect_subject(true, 'duplicate school code denied');
    }
    try {
        academic_subject_change($db, $actor, $school, 'update', $id, array_replace($data, ['credits' => '10.01']));
        throw new LogicException('Invalid credits accepted.');
    } catch (InvalidArgumentException) {
        expect_subject(true, 'out-of-range credits denied');
    }
    $other = (int)school_query($db, 'SELECT s.schoolID FROM schooltable s WHERE NOT EXISTS
        (SELECT 1 FROM active_verified_school_grant g WHERE g.administrator_id=? AND g.school_id=s.schoolID)
        ORDER BY s.schoolID LIMIT 1', [$actor])->fetchColumn();
    if (!$other) {
        throw new RuntimeException('A school outside the synthetic grant is required.');
    }
    expect_subject(academic_subjects($db, $actor, $other) === [], 'outside-school reads denied');
    try {
        academic_subject_change($db, $actor, $other, 'update', $id, $data);
        throw new LogicException('Cross-scope edit accepted.');
    } catch (SchoolScopeDenied) {
        expect_subject(true, 'outside-school writes denied');
    }
    academic_subject_change($db, $actor, $school, 'update', $id, array_replace($data, ['name' => 'Updated fictional subject']));
    academic_subject_change($db, $actor, $school, 'archive', $id, []);
    $audit = school_query($db, 'SELECT action,school_id,actor_id FROM academic_subject_audit WHERE subject_id=? ORDER BY audit_id', [$id])->fetchAll(PDO::FETCH_ASSOC);
    expect_subject(array_column($audit, 'action') === ['create', 'update', 'archive'], 'only successful actions audited in order');
    expect_subject(count(array_filter($audit, static fn(array $a): bool => (int)$a['school_id'] === $school && (int)$a['actor_id'] === $actor)) === 3, 'audit records verified actor and school');
    expect_subject((int)school_query($db, 'SELECT COUNT(*) FROM academic_subject_catalogue WHERE subject_id=? AND archived_at IS NOT NULL', [$id])->fetchColumn() === 1,
        'archive retains catalogue history');
} finally {
    if ($id !== null) {
        school_query($db, 'DELETE FROM academic_subject_audit WHERE subject_id=?', [$id]);
        school_query($db, 'DELETE FROM academic_subject_catalogue WHERE subject_id=?', [$id]);
    }
    if ($grade !== null) {
        school_query($db, 'DELETE FROM academic_grade WHERE grade_id=?', [$grade]);
    }
}