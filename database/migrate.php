<?php
/**
 * Baltimore Schools 2.0: development database migration runner (B1-07). CLI only.
 *
 * Works ONLY on the development database `baltimoreschool_dev`. The connection comes from
 * config/app.local.php through portal/lib/db.php, and this runner checks the connected
 * database name again before every command.
 *
 * Usage (always the XAMPP PHP binary):
 *   C:\xampp\php\php.exe database\migrate.php status         list migrations and whether they are applied
 *   C:\xampp\php\php.exe database\migrate.php up             apply all pending migrations in order
 *   C:\xampp\php\php.exe database\migrate.php down [N]       roll back the last N applied migrations (default 1)
 *   C:\xampp\php\php.exe database\migrate.php seed           load the synthetic dataset (database/seeds/seed_dev.php)
 *   C:\xampp\php\php.exe database\migrate.php fresh --yes    drop every table in baltimoreschool_dev, then up + seed
 *
 * Migration files: database/migrations/NNN_name.sql, with two sections:
 *   -- migrate:up
 *   ...statements...
 *   -- migrate:down
 *   ...statements that exactly reverse "up"...
 *
 * MariaDB commits DDL implicitly, so a migration cannot be rolled back automatically if it fails
 * half-way. The runner stops at the first failing statement and names it; recover with `fresh --yes`
 * (see database/README.md).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/portal/lib/db.php';

const MIGRATIONS_DIR = __DIR__ . '/migrations';
const SEED_FILE = __DIR__ . '/seeds/seed_dev.php';

function out(string $line): void
{
    fwrite(STDOUT, $line . PHP_EOL);
}

function fail(string $line): never
{
    fwrite(STDERR, 'ERROR: ' . $line . PHP_EOL);
    exit(1);
}

/** Connect and verify that the target is the development database (in every environment). */
function migration_db(): PDO
{
    if (app_env() !== 'local') {
        fail('migrations and seeds run only with app.env = local.');
    }
    $pdo = db();
    $name = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($name !== DEV_DATABASE_NAME) {
        fail('refusing to run: connected database is not ' . DEV_DATABASE_NAME . '.');
    }
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `schema_migrations` (
            `id` varchar(100) NOT NULL,
            `checksum` char(64) NOT NULL,
            `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
    );
    return $pdo;
}

/** @return array<string, array{file:string, up:string[], down:string[], checksum:string}> */
function migration_files(): array
{
    $files = glob(MIGRATIONS_DIR . '/[0-9][0-9][0-9]_*.sql') ?: [];
    sort($files, SORT_STRING);
    $list = [];
    foreach ($files as $file) {
        $raw = (string) file_get_contents($file);
        $sql = str_replace("\r\n", "\n", $raw);
        $upPos = strpos($sql, '-- migrate:up');
        $downPos = strpos($sql, '-- migrate:down');
        if ($upPos === false || $downPos === false || $downPos < $upPos) {
            fail(basename($file) . ': needs "-- migrate:up" followed by "-- migrate:down".');
        }
        $id = basename($file, '.sql');
        $list[$id] = [
            'file' => $file,
            'up' => split_sql(substr($sql, $upPos + 13, $downPos - $upPos - 13)),
            'down' => split_sql(substr($sql, $downPos + 15)),
            'checksum' => hash('sha256', $sql),
        ];
    }
    return $list;
}

/**
 * Split SQL text into statements on ";" outside quotes and comments.
 * @return string[]
 */
function split_sql(string $sql): array
{
    $statements = [];
    $buf = '';
    $len = strlen($sql);
    $quote = null;
    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';
        if ($quote !== null) {
            $buf .= $c;
            if ($c === '\\' && $quote !== '`') {
                $buf .= $next;
                $i++;
            } elseif ($c === $quote) {
                $quote = null;
            }
            continue;
        }
        if ($c === '-' && $next === '-') {              // line comment
            $end = strpos($sql, "\n", $i);
            $i = $end === false ? $len : $end;
            $buf .= "\n";
            continue;
        }
        if ($c === '/' && $next === '*') {              // block comment
            $end = strpos($sql, '*/', $i + 2);
            $i = $end === false ? $len : $end + 1;
            continue;
        }
        if ($c === "'" || $c === '"' || $c === '`') {
            $quote = $c;
        }
        if ($c === ';') {
            if (trim($buf) !== '') {
                $statements[] = trim($buf);
            }
            $buf = '';
            continue;
        }
        $buf .= $c;
    }
    if (trim($buf) !== '') {
        $statements[] = trim($buf);
    }
    return $statements;
}

/** @return array<string, string> applied id => checksum */
function applied(PDO $pdo): array
{
    $rows = $pdo->query('SELECT `id`, `checksum` FROM `schema_migrations` ORDER BY `id`')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $rows ?: [];
}

function run_statements(PDO $pdo, string $id, array $statements, string $direction): void
{
    foreach ($statements as $n => $statement) {
        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            $first = strtok($statement, "\n");
            fail(sprintf(
                '%s (%s) failed at statement %d: %s%s  -> %s%sThe database may be partly migrated; see database/README.md "Recovery".',
                $id, $direction, $n + 1, $first, PHP_EOL, $e->getMessage(), PHP_EOL
            ));
        }
    }
}

function cmd_status(PDO $pdo): void
{
    $files = migration_files();
    $done = applied($pdo);
    foreach ($files as $id => $m) {
        $state = !isset($done[$id]) ? 'pending' : ($done[$id] === $m['checksum'] ? 'applied' : 'applied (FILE CHANGED SINCE)');
        out(sprintf('  %-45s %s', $id, $state));
    }
    foreach (array_diff_key($done, $files) as $id => $_) {
        out(sprintf('  %-45s applied, but the file is missing', $id));
    }
}

function cmd_up(PDO $pdo): void
{
    $done = applied($pdo);
    $count = 0;
    foreach (migration_files() as $id => $m) {
        if (isset($done[$id])) {
            if ($done[$id] !== $m['checksum']) {
                fail("$id was changed after it was applied. Add a new migration instead, or rebuild with `fresh --yes`.");
            }
            continue;
        }
        run_statements($pdo, $id, $m['up'], 'up');
        $pdo->prepare('INSERT INTO `schema_migrations` (`id`, `checksum`) VALUES (?, ?)')->execute([$id, $m['checksum']]);
        out("  applied  $id");
        $count++;
    }
    out($count === 0 ? 'Nothing to apply.' : "Applied $count migration(s).");
}

function cmd_down(PDO $pdo, int $steps): void
{
    $files = migration_files();
    $done = array_keys(applied($pdo));
    rsort($done, SORT_STRING);
    foreach (array_slice($done, 0, max(1, $steps)) as $id) {
        if (!isset($files[$id])) {
            fail("$id is applied but its file is missing; cannot roll it back.");
        }
        if ($id === '010_school_authority') {
            // Authority periods and reconciliation cases are audit history.
            foreach (['principal_school_review_assignment', 'student_school_placement', 'school_authority_reconciliation'] as $table) {
                if ($pdo->query("SELECT EXISTS(SELECT 1 FROM `$table`)")->fetchColumn()) {
                    fail('Cannot roll back 010_school_authority while authority history exists.');
                }
            }
        }
        if ($id === '011_scoped_school_relationships') {
            foreach (['parent_relationship_verification', 'school_administration_grant'] as $table) {
                if ($pdo->query("SELECT EXISTS(SELECT 1 FROM `$table`)")->fetchColumn()) {
                    fail('Cannot roll back 011_scoped_school_relationships while verification or grant history exists.');
                }
            }
        }
        if ($id === '012_staff_activation'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM staff_activation_invitation)')->fetchColumn()) {
            fail('Cannot roll back 012_staff_activation while invitation history exists.');
        }
        if ($id === '013_scoped_placement_transfer'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM student_placement_transfer)')->fetchColumn()) {
            fail('Cannot roll back 013_scoped_placement_transfer while transfer history exists.');
        }
        if ($id === '014_organizational_authority'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM authority_organization)')->fetchColumn()) {
            fail('Cannot roll back 014_organizational_authority while organizational authority history exists.');
        }
        if ($id === '015_credential_recovery'
            && ($pdo->query('SELECT EXISTS(SELECT 1 FROM credential_recovery)')->fetchColumn()
                || $pdo->query('SELECT EXISTS(SELECT 1 FROM usertable WHERE auth_epoch>0)')->fetchColumn())) {
            fail('Cannot roll back 015_credential_recovery while credential recovery or invalidation history exists.');
        }
        if ($id === '016_attendance_record_provenance'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM attendance_record_provenance)')->fetchColumn()) {
            fail('Cannot roll back 016_attendance_record_provenance while record provenance exists.');
        }
        if ($id === '017_staff_recovery_channels'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM verified_staff_recovery_channel)')->fetchColumn()) {
            fail('Cannot roll back 017_staff_recovery_channels while channel attestations exist.');
        }
        if ($id === '018_staff_credential_authority'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM staff_credential_authority)')->fetchColumn()) {
            fail('Cannot roll back 018_staff_credential_authority while credential authority history exists.');
        }
        if ($id === '019_verified_record_authority' && $pdo->query(
            'SELECT EXISTS(SELECT 1 FROM administrator_record_read_authority)
                OR EXISTS(SELECT 1 FROM teacher_attendance_read_authority)
                OR EXISTS(SELECT 1 FROM student_directory_access)'
        )->fetchColumn()) {
            fail('Cannot roll back 019_verified_record_authority while grants or access history exist.');
        }
        if ($id === '020_verified_attendance_reporting'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM verified_attendance_period)')->fetchColumn()) {
            fail('Cannot roll back 020_verified_attendance_reporting while reviewed reporting inputs exist.');
        }
        if ($id === '021_verified_grade_provenance'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM verified_grade_record)')->fetchColumn()) {
            fail('Cannot roll back 021_verified_grade_provenance while verified grade history exists.');
        }
        if ($id === '022_verified_attendance_sessions'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM verified_class_session)')->fetchColumn()) {
            fail('Cannot roll back 022_verified_attendance_sessions while verified session history exists.');
        }
        if ($id === '023_verified_academic_reports'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM verified_academic_report)')->fetchColumn()) {
            fail('Cannot roll back 023_verified_academic_reports while verified report history exists.');
        }
        if ($id === '024_reviewed_period_sessions'
            && $pdo->query('SELECT EXISTS(SELECT 1 FROM verified_attendance_period_session)')->fetchColumn()) {
            fail('Cannot roll back 024_reviewed_period_sessions while reviewed period membership exists.');
        }
        run_statements($pdo, $id, $files[$id]['down'], 'down');
        $pdo->prepare('DELETE FROM `schema_migrations` WHERE `id` = ?')->execute([$id]);
        out("  rolled back  $id");
    }
}

function cmd_fresh(PDO $pdo): void
{
    $views = $pdo->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'VIEW'"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($views as $view) {
        $pdo->exec('DROP VIEW `' . str_replace('`', '``', (string) $view) . '`');
    }
    $tables = $pdo->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
    )->fetchAll(PDO::FETCH_COLUMN);
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tables as $table) {
        $pdo->exec('DROP TABLE `' . str_replace('`', '``', (string) $table) . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    out('Dropped ' . count($tables) . ' table(s) in ' . DEV_DATABASE_NAME . '.');
}

function cmd_seed(PDO $pdo): void
{
    if (!is_file(SEED_FILE)) {
        fail('database/seeds/seed_dev.php not found.');
    }
    $pending = array_diff_key(migration_files(), applied($pdo));
    if ($pending !== []) {
        fail('run `up` first; pending: ' . implode(', ', array_keys($pending)));
    }
    require SEED_FILE;
    seed_dev($pdo);
}

$command = $argv[1] ?? 'status';
switch ($command) {
    case 'status':
        cmd_status(migration_db());
        break;
    case 'up':
        cmd_up(migration_db());
        break;
    case 'down':
        cmd_down(migration_db(), (int) ($argv[2] ?? 1));
        break;
    case 'seed':
        cmd_seed(migration_db());
        break;
    case 'fresh':
        if (!in_array('--yes', $argv, true)) {
            fail('`fresh` deletes every table in ' . DEV_DATABASE_NAME . '. Re-run with --yes to confirm.');
        }
        $pdo = migration_db();
        cmd_fresh($pdo);
        $pdo = migration_db(); // recreates schema_migrations
        cmd_up($pdo);
        cmd_seed($pdo);
        break;
    default:
        fail("unknown command '$command'. Use status | up | down [N] | seed | fresh --yes");
}
