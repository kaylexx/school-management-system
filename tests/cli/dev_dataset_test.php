<?php
/**
 * Development database checks (B1-07). CLI only; reads baltimoreschool_dev only.
 *
 * Usage: C:\xampp\php\php.exe tests\cli\dev_dataset_test.php
 * Run after `php database/migrate.php fresh --yes`. Exit 0 when every check passes.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';

require_once dirname(__DIR__, 2) . '/portal/lib/db.php';

$pdo = db();
$passed = 0;
$failed = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    printf("%s  %s%s\n", $ok ? 'PASS' : 'FAIL', $label, $detail !== '' ? "  ($detail)" : '');
}

function one(string $sql, array $params = [])
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

// --- Target and schema -------------------------------------------------------------------------
check('connected to the development database', one('SELECT DATABASE()') === DEV_DATABASE_NAME);
$expectedMigrations = array_map(static fn(string $path): string => basename($path, '.sql'), glob(__DIR__ . '/../../database/migrations/*.sql'));
$appliedMigrations = $pdo->query('SELECT id FROM schema_migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$sharedPrincipal = in_array('--with-principal-040', $argv, true);
if ($sharedPrincipal && !in_array('040_attendance_corrections', $expectedMigrations, true)) {
    $expectedMigrations[] = '040_attendance_corrections';
}
if (in_array('--with-peer-timetable-041',$argv,true) && !in_array('041_school_timetable',$expectedMigrations,true)) {
    $expectedMigrations[] = '041_school_timetable';
}
sort($expectedMigrations);
check('migration ledger matches this checkout', $appliedMigrations === $expectedMigrations);
$tables = (int) one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE='BASE TABLE'");
$expectedTables = 75 + (int)in_array('040_attendance_corrections',$expectedMigrations,true)
    + (int)in_array('033_teacher_invitation_requests',$expectedMigrations,true)
    + (int)in_array('034_verified_class_enrollment',$expectedMigrations,true)
    + (int)in_array('035_school_rooms',$expectedMigrations,true)
    + (int)in_array('037_verified_staff_school',$expectedMigrations,true)
    + 5 * (int)in_array('041_school_timetable',$expectedMigrations,true);
check("$expectedTables expected base tables including account lifecycle", $tables === $expectedTables
    && (int) one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_email_challenges'") === 1, "found $tables");
$fks = (int) one("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()");
check('foreign keys in place', $fks >= 25, "$fks constraints");

// --- Synthetic-only rules ----------------------------------------------------------------------
check('every email uses example.test', (int) one("SELECT COUNT(*) FROM usertable WHERE email NOT LIKE '%@example.test'") === 0);
check('every student email uses example.test', (int) one("SELECT COUNT(*) FROM student WHERE email IS NOT NULL AND email NOT LIKE '%@example.test'") === 0);
$badPhones = (int) one("SELECT COUNT(*) FROM usertable WHERE phone <> '' AND phone NOT REGEXP '^(410|443|667)-555-01[0-9]{2}$'");
check('every phone is in the fictional 555-01xx range (or empty)', $badPhones === 0, "$badPhones outside");
check('SMS reply phones are fictional', (int) one("SELECT COUNT(*) FROM sms_replies WHERE phone_number NOT REGEXP '^(410|443|667)-555-01[0-9]{2}$'") === 0);
check('no password stored in plain text', (int) one("SELECT COUNT(*) FROM usertable WHERE password NOT REGEXP '^([0-9a-f]{32}|\\\\$2y\\\\$.{56})$'") === 0);
check('emails are unique', (int) one('SELECT COUNT(*) - COUNT(DISTINCT email) FROM usertable') === 0);

// --- Five roles and edge cases -----------------------------------------------------------------
foreach ([1 => 'administrator', 2 => 'principal', 3 => 'teacher', 4 => 'parent', 5 => 'student'] as $cat => $role) {
    $n = (int) one('SELECT COUNT(*) FROM usertable WHERE categoryID = ?', [$cat]);
    check("role present: $role", $n > 0, "$n accounts");
}
check('two seed schools', (int) one("SELECT COUNT(*) FROM schooltable WHERE website <> 'https://qa-campus.example.test' OR website IS NULL") === 2);
check('enough students for pagination (> 50)', (int) one('SELECT COUNT(*) FROM usertable WHERE categoryID = 5') > 50);
check('unverified accounts exist', (int) one('SELECT COUNT(*) FROM usertable WHERE email_verified = 0') === 2);
check('students without an approved parent exist', (int) one(
    'SELECT COUNT(*) FROM student s WHERE NOT EXISTS (SELECT 1 FROM studentparenttable sp WHERE sp.studentID = s.studentID)'
) >= 5);
check('parents with several children exist', (int) one(
    'SELECT COUNT(*) FROM (SELECT parentid FROM studentparenttable GROUP BY parentid HAVING COUNT(*) > 1) x'
) >= 4);
check('students with two guardians exist', (int) one(
    'SELECT COUNT(*) FROM (SELECT studentID FROM studentparenttable GROUP BY studentID HAVING COUNT(*) > 1) x'
) >= 8);
check('pending link requests exist', (int) one("SELECT COUNT(*) FROM parent_link_requests WHERE status = 'pending'") >= 3);
check('a rejected link request exists', (int) one("SELECT COUNT(*) FROM parent_link_requests WHERE status = 'rejected'") >= 1);
check('every approved link has an approved request (D-013)', (int) one(
    "SELECT COUNT(*) FROM studentparenttable sp WHERE NOT EXISTS (SELECT 1 FROM parent_link_requests r
       WHERE r.parentID = sp.parentid AND r.studentID = sp.studentID AND r.status = 'approved')"
) === 0);
check('no pending request is also an approved link', (int) one(
    "SELECT COUNT(*) FROM parent_link_requests r JOIN studentparenttable sp ON sp.parentid = r.parentID AND sp.studentID = r.studentID
     WHERE r.status <> 'approved'"
) === 0);
$t1 = (int) one("SELECT userID FROM usertable WHERE email = 'teacher1@example.test'");
$t5 = (int) one("SELECT userID FROM usertable WHERE email = 'teacher5@example.test'");
$t7 = (int) one("SELECT userID FROM usertable WHERE email = 'teacher7@example.test'");
check('teacher1 and teacher5 have disjoint rosters', (int) one(
    'SELECT COUNT(*) FROM teacherstudenttable a JOIN teacherstudenttable b ON a.studentID = b.studentID WHERE a.teacherID = ? AND b.teacherID = ?',
    [$t1, $t5]
) === 0 && (int) one('SELECT COUNT(*) FROM teacherstudenttable WHERE teacherID = ?', [$t1]) > 0);
check('teacher7 has no roster and no schedule (empty states)', (int) one(
    'SELECT (SELECT COUNT(*) FROM teacherstudenttable WHERE teacherID = ?) + (SELECT COUNT(*) FROM teacherschedule WHERE teacherID = ?)',
    [$t7, $t7]
) === 0);
check('sms_notifications is empty (no writer exists; empty state)', (int) one('SELECT COUNT(*) FROM sms_notifications') === 0);

// --- Timetable and attendance ------------------------------------------------------------------
check('no teacher is double-booked', (int) one(
    'SELECT COUNT(*) FROM (SELECT teacherID, dayOfWeek, period FROM teacherschedule GROUP BY teacherID, dayOfWeek, period HAVING COUNT(*) > 1) x'
) === 0);
check('periods use the labels the attendance form sends', (int) one(
    "SELECT COUNT(*) FROM teacherschedule WHERE period NOT IN ('1st','2nd','3rd','4th','5th')"
) === 0);
check('no duplicate attendance (student, date, period)', (int) one(
    'SELECT COUNT(*) FROM (SELECT studentID, date, period FROM attendance GROUP BY studentID, date, period HAVING COUNT(*) > 1) x'
) === 0);
check('no attendance on weekends', (int) one('SELECT COUNT(*) FROM attendance WHERE DAYOFWEEK(date) IN (1, 7)') === 0);
// Read the seed run's recorded business date. The shared QA dataset can outlive its seed run.
$seedManifest = dirname($devFixtureLockPath) . '/seed_accounts.md';
$manifest = is_file($seedManifest) ? file($seedManifest, FILE_IGNORE_NEW_LINES) : false;
if (!is_array($manifest) || !preg_match('/^# Synthetic seed accounts \(generated (\d{4}-\d{2}-\d{2}) /', $manifest[0] ?? '', $match)) {
    throw new RuntimeException('The synthetic seed manifest is missing its generation date.');
}
$anchor = DateTimeImmutable::createFromFormat('!Y-m-d', $match[1]);
if (!$anchor || $anchor->format('Y-m-d') !== $match[1]) {
    throw new RuntimeException('Invalid synthetic seed date.');
}
$seedDay = $anchor->format('Y-m-d');
$pastMonth = $anchor->modify('-30 days')->format('Y-m-d');
$pastWeek = $anchor->modify('-7 days')->format('Y-m-d');
check('no attendance after the seed business date', (int) one('SELECT COUNT(*) FROM attendance WHERE date > ?', [$seedDay]) === 0);
check('attendance covers the 30 days before the seed date', (int) one(
    'SELECT COUNT(DISTINCT date) FROM attendance WHERE date BETWEEN ? AND ?', [$pastMonth,$seedDay]
) >= 20);
if ((int)$anchor->format('N') <= 5) {
    check("seed-day attendance is partial (periods 1st-2nd only)", (int) one(
        "SELECT COUNT(*) FROM attendance WHERE date = ? AND period NOT IN ('1st','2nd')", [$seedDay]
    ) === 0 && (int) one('SELECT COUNT(*) FROM attendance WHERE date = ?', [$seedDay]) > 0);
    check('teacher1 has not marked on the seed day', (int) one(
        'SELECT COUNT(*) FROM attendance WHERE date = ? AND teacherID = ?', [$seedDay,$t1]
    ) === 0);
}
$statuses = $pdo->query('SELECT status, COUNT(*) FROM attendance GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
check('all three attendance statuses occur', count($statuses) === 3, json_encode($statuses));

// --- Principal dashboard metrics (same SQL as principal/index.php) ------------------------------
$chronic = (int) one("SELECT COUNT(DISTINCT studentID) FROM (
    SELECT studentID, (COUNT(CASE WHEN status = 'absent' THEN 1 END) / COUNT(*)) * 100 AS absentRate
    FROM attendance WHERE date BETWEEN ? AND ? GROUP BY studentID HAVING absentRate > 20) c", [$pastMonth,$seedDay]);
check('dashboard: chronic-absence alert has data', $chronic > 0, "$chronic students");
$failing = (int) one('SELECT COUNT(*) FROM (SELECT studentID, AVG(percentage) a FROM student_grades GROUP BY studentID HAVING a < 70) x');
check('dashboard: at-risk (average < 70%) has data', $failing > 0, "$failing students");
$recent = (int) one('SELECT COUNT(*) FROM student_grades WHERE gradedDate BETWEEN ? AND ?', [$pastWeek,$seedDay]);
check('dashboard: recent grade activity in the last 7 days', $recent > 0, "$recent grades");
$upcoming = (int) one('SELECT COUNT(*) FROM assignments a WHERE a.dueDate > ? AND NOT EXISTS (SELECT 1 FROM student_grades g WHERE g.assignmentID=a.assignmentID)', [$seedDay]);
check('upcoming (ungraded) assignments exist', $upcoming > 0, "$upcoming");

// --- Seed credentials stay out of version control ----------------------------------------------
$root = dirname(__DIR__, 2);
$list = $root . '/storage/dev/seed_accounts.md';
check('account list written to shared development storage', is_file($list) || is_file(dirname($devFixtureLockPath) . '/seed_accounts.md'));
$tracked = trim((string) shell_exec('git -C ' . escapeshellarg($root) . ' check-ignore storage/dev/seed_accounts.md config/app.local.php'));
check('account list and local config are git-ignored', substr_count($tracked, "\n") === 1);

printf("\n%d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
