<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';

$passed = $failed = $blocked = 0;
function authority_check(bool $ok, string $label): void
{
    global $passed, $failed;
    $passed += (int) $ok;
    $failed += (int) !$ok;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

function authority_sql(PDO $pdo, string $sql, array $values = []): PDOStatement
{
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function expect_integrity_error(callable $write, int $driverCode): bool
{
    try {
        $write();
        return false;
    } catch (PDOException $error) {
        return (int) ($error->errorInfo[1] ?? 0) === $driverCode;
    }
}

function authority_period(PDO $pdo, string $kind, array $values): void
{
    [$table, $subject] = match ($kind) {
        'principal' => ['principal_school_review_assignment', 'principal_id'],
        'student' => ['student_school_placement', 'student_id'],
    };
    authority_sql($pdo, "INSERT INTO $table
        ($subject, school_id, effective_from, confirmed_at, confirmed_by, confirmation_scope_ref,
         evidence_kind, evidence_ref, confirmation_reason, expires_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", $values);
}

try {
    if (!app_config_present() || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
        || !in_array(config('db.host'), ['localhost', '127.0.0.1'], true)
        || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
        throw new RuntimeException('Synthetic local fixture environment required.');
    }
    $pdo = db();
    $tables = ['principal_school_review_assignment', 'student_school_placement', 'school_authority_reconciliation'];
    foreach ($tables as $table) {
        if ((int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== 0) {
            throw new RuntimeException('This fixture requires empty authority tables.');
        }
    }
    $preservation = 'CHECKSUM TABLE attendance, student_grades, assignments, studentparenttable, parent_link_requests EXTENDED';
    $before = $pdo->query($preservation)->fetchAll(PDO::FETCH_KEY_PAIR);
    $school = $pdo->query('SELECT schoolID FROM schooltable ORDER BY schoolID LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    $admin = (int) $pdo->query("SELECT userID FROM usertable WHERE categoryID = 1 AND email LIKE '%@example.test' ORDER BY userID LIMIT 1")->fetchColumn();
    $principal = (int) $pdo->query("SELECT userID FROM usertable WHERE categoryID = 2 AND email LIKE '%@example.test' ORDER BY userID LIMIT 1")->fetchColumn();
    $students = $pdo->query("SELECT s.studentID FROM student s JOIN usertable u ON u.userID=s.studentID
        WHERE u.categoryID=5 AND u.email LIKE '%@example.test' ORDER BY s.studentID LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    if (count($school) !== 2 || count($students) !== 2 || !$admin || !$principal) {
        throw new RuntimeException('Synthetic fixture identities missing.');
    }
    [$s1, $s2] = $school;
    [$student, $other] = $students;
    $missing = (int) $pdo->query('SELECT MAX(schoolID)+1 FROM schooltable')->fetchColumn();
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $start = $now->modify('-1 day')->format('Y-m-d H:i:s.u');
    $transfer = $now->modify('-1 hour')->format('Y-m-d H:i:s.u');
    $expired = $now->modify('-30 minutes')->format('Y-m-d H:i:s.u');
    $scope = 'synthetic-only-grant';
    $principalRow = [$principal, $s2, $start, $start, $admin, $scope, 'organizational_assignment', 'fixture-principal-evidence', 'initial', null];
    $studentRow = [$student, $s2, $start, $start, $principal, $scope, 'enrollment_record', 'fixture-enrollment-evidence', 'initial', null];

    authority_check((int) $pdo->query("SELECT COUNT(*) FROM usertable WHERE categoryID=5 AND schoolID=1")->fetchColumn() > 0
        && (int) $pdo->query('SELECT COUNT(*) FROM student_school_placement')->fetchColumn() === 0,
        'legacy School 1 values yielded no placement backfill');

    $pdo->beginTransaction();
    authority_period($pdo, 'principal', $principalRow);
    authority_check((int) authority_sql($pdo, 'SELECT COUNT(*) FROM principal_school_review_assignment WHERE principal_id=? AND school_id=? AND current_subject_id=?', [$principal, $s2, $principal])->fetchColumn() === 1,
        'explicit synthetic assignment persists independently of legacy school');
    authority_check(expect_integrity_error(fn () => authority_period($pdo, 'principal', array_replace($principalRow, [1 => $s1])), 1062),
        'second open Principal assignment rejected');
    authority_check(expect_integrity_error(fn () => authority_period($pdo, 'principal', array_replace($principalRow, [4 => $principal])), 4025),
        'Principal self-confirmation rejected by constraint');
    authority_check(expect_integrity_error(fn () => authority_period($pdo, 'student', array_replace($studentRow, [1 => $missing])), 1452),
        'placement for nonexistent school rejected');

    authority_period($pdo, 'student', $studentRow);
    authority_check(expect_integrity_error(fn () => authority_period($pdo, 'student', array_replace($studentRow, [1 => $s1])), 1062),
        'overlapping open Student placements rejected');
    authority_sql($pdo, "INSERT INTO school_authority_reconciliation
        (subject_id,authority_kind,issue_kind,opened_at,opened_by,opening_scope_ref,evidence_ref)
        VALUES (?, 'student_placement', 'unconfirmed_legacy', ?, ?, ?, ?)", [$other, $start, $admin, $scope, 'fixture-unconfirmed-evidence']);
    authority_check((int) authority_sql($pdo, 'SELECT COUNT(*) FROM student_school_placement WHERE student_id=?', [$other])->fetchColumn() === 0,
        'unconfirmed case is stored separately and creates no placement');
    authority_sql($pdo, "INSERT INTO school_authority_reconciliation
        (subject_id,authority_kind,issue_kind,opened_at,opened_by,opening_scope_ref,evidence_ref)
        VALUES (?, 'principal_review', 'conflicting', ?, ?, ?, ?)", [$principal, $start, $admin, $scope, 'fixture-conflict']);
    authority_check(expect_integrity_error(fn () => authority_sql($pdo, "INSERT INTO school_authority_reconciliation
        (subject_id,authority_kind,issue_kind,opened_at,opened_by,opening_scope_ref,evidence_ref)
        VALUES (?, 'principal_review', 'conflicting', ?, ?, ?, ?)", [$principal, $start, $admin, $scope, 'duplicate-conflict']), 1062),
        'duplicate open reconciliation case rejected');

    $writer = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', config('db.host'), config('db.port'), DEV_DATABASE_NAME),
        config('db.user'), config('db.pass'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $writer->exec('SET SESSION innodb_lock_wait_timeout = 1');
    authority_check(expect_integrity_error(fn () => authority_period($writer, 'principal', array_replace($principalRow, [1 => $s1])), 1205),
        'concurrent Principal writer cannot create a second open assignment');
    authority_check(expect_integrity_error(fn () => authority_period($writer, 'student', array_replace($studentRow, [1 => $s1])), 1205),
        'concurrent Student writer cannot create a second open placement');
    authority_check(expect_integrity_error(fn () => authority_sql($pdo,
        'DELETE FROM usertable WHERE userID=?', [$principal]), 1451), 'authority history restricts subject deletion');

    $pdo->exec('SAVEPOINT before_transfer');
    authority_sql($pdo, "UPDATE student_school_placement SET effective_to=?,closed_by=?,closure_scope_ref=?,
        closure_ref='fixture-transfer',closure_reason='transferred' WHERE current_subject_id=?", [$transfer, $admin, $scope, $student]);
    authority_check(expect_integrity_error(fn () => authority_period($pdo, 'student', array_replace($studentRow, [
        1 => $missing, 2 => $transfer, 3 => $transfer, 8 => 'transfer',
    ])), 1452), 'invalid replacement placement rejected');
    $pdo->exec('ROLLBACK TO SAVEPOINT before_transfer');
    authority_check((int) authority_sql($pdo, 'SELECT COUNT(*) FROM student_school_placement WHERE school_id=? AND current_subject_id=?',
        [$s2, $student])->fetchColumn() === 1, 'rolling back incomplete transfer restores old placement');

    authority_sql($pdo, "UPDATE student_school_placement SET effective_to=?,closed_by=?,closure_scope_ref=?,
        closure_ref='fixture-transfer',closure_reason='transferred' WHERE current_subject_id=?", [$transfer, $admin, $scope, $student]);
    authority_period($pdo, 'student', array_replace($studentRow, [
        1 => $s1, 2 => $transfer, 3 => $transfer, 7 => 'fixture-transfer', 8 => 'transfer', 9 => $expired,
    ]));
    $history = authority_sql($pdo, 'SELECT school_id,effective_to,current_subject_id FROM student_school_placement
        WHERE student_id=? ORDER BY effective_from', [$student])->fetchAll(PDO::FETCH_NUM);
    authority_check(count($history) === 2 && (int) $history[0][0] === (int) $s2 && $history[0][1] === $transfer
        && $history[0][2] === null && (int) $history[1][0] === (int) $s1, 'transfer preserves previous period and records replacement');
    authority_check((int) authority_sql($pdo, 'SELECT COUNT(*) FROM student_school_placement WHERE current_subject_id=?
        AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP(6))', [$student])->fetchColumn() === 0,
        'expired placement is excluded by the proposed temporal predicate');

    authority_sql($pdo, "UPDATE principal_school_review_assignment SET effective_to=?,closed_by=?,closure_scope_ref=?,
        closure_ref='fixture-revocation',closure_reason='revoked' WHERE current_subject_id=?", [$transfer, $admin, $scope, $principal]);
    authority_check((int) authority_sql($pdo, "SELECT COUNT(*) FROM principal_school_review_assignment WHERE principal_id=?
        AND current_subject_id IS NULL AND closure_reason='revoked'", [$principal])->fetchColumn() === 1,
        'revoked assignment keeps history without an open period');

    $pdo->rollBack();
    authority_check($pdo->query($preservation)->fetchAll(PDO::FETCH_KEY_PAIR) === $before,
        'historical academic records and relationship checksums preserved');
    authority_check(array_sum(array_map(fn ($table) => (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn(), $tables)) === 0,
        'rolled-back fixtures leave all authority tables empty');
} catch (Throwable $error) {
    $blocked++;
    echo 'BLOCKED School authority suite stopped (' . get_class($error) . ').' . PHP_EOL;
    if ($error instanceof PDOException) {
        echo 'Database error codes: ' . ($error->errorInfo[0] ?? 'unknown') . '/' . ($error->errorInfo[1] ?? 'unknown') . PHP_EOL;
    }
} finally {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "$passed passed, $failed failed, $blocked blocked." . PHP_EOL;
exit($passed > 0 && $failed === 0 && $blocked === 0 ? 0 : 1);
