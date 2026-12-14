<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';

require_once __DIR__ . '/../../portal/lib/auth.php';
require_once __DIR__ . '/../../portal/lib/db.php';

/** Inject a separately committed password change immediately after the initial read. */
final class LoginRaceStatement extends PDOStatement
{
    protected function __construct(private Closure $afterRead)
    {
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        $row = parent::fetch($mode, $cursorOrientation, $cursorOffset);
        if (str_contains($this->queryString, 'WHERE email = ?')) {
            ($this->afterRead)();
        }
        return $row;
    }
}

$passed = 0;
$total = 0;
function checkLogin(bool $expected, string $label): void
{
    global $passed, $total;
    ++$total;
    $passed += (int) $expected;
    echo ($expected ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

function loginFixture(PDO $pdo, string $email, string $hash, int $verified): int
{
    $stmt = $pdo->prepare("INSERT INTO usertable
        (email, password, email_verified, categoryID, firstName, surName, middleName, phone, gender, title, schoolID)
        VALUES (?, ?, ?, 4, 'Fixture', 'Login', '', '', '', '', (SELECT MIN(schoolID) FROM schooltable))");
    $stmt->execute([$email, $hash, $verified]);
    return (int) $pdo->lastInsertId();
}

function storedLoginHash(PDO $pdo, int $id): string
{
    $stmt = $pdo->prepare('SELECT password FROM usertable WHERE userID = ?');
    $stmt->execute([$id]);
    return (string) $stmt->fetchColumn();
}

$error = false;
$ids = [];
ob_start();
try {
    if (!app_config_present() || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
        || !in_array(config('db.host'), ['localhost', '127.0.0.1'], true)
        || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
        throw new RuntimeException('Local fixture environment required.');
    }

    $pdo = db();
    $sessionDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'b110_' . bin2hex(random_bytes(8));
    if (!mkdir($sessionDir, 0700)) {
        throw new RuntimeException('Unable to create an isolated session directory.');
    }
    session_save_path($sessionDir);
    session_bootstrap();
    $email = 'b110-' . bin2hex(random_bytes(8));
    $password = bin2hex(random_bytes(18));
    $legacy = md5($password);
    $modern = hash_password($password);
    $ids[] = $verifiedId = loginFixture($pdo, "$email-verified@example.test", $legacy, 1);
    $ids[] = $modernPendingId = loginFixture($pdo, "$email-modern-pending@example.test", $modern, 0);
    $ids[] = $legacyPendingId = loginFixture($pdo, "$email-legacy-pending@example.test", strtoupper($legacy), 0);

    checkLogin(auth_sign_in($pdo, "$email-unknown@example.test", $password) === null && $_SESSION === [], 'unknown account has no identity');
    checkLogin(auth_sign_in($pdo, "$email-verified@example.test", $password . 'x') === null
        && $_SESSION === [] && storedLoginHash($pdo, $verifiedId) === $legacy, 'incorrect password leaves hash and identity unchanged');
    checkLogin(auth_sign_in($pdo, "$email-modern-pending@example.test", $password) === null
        && $_SESSION === [] && storedLoginHash($pdo, $modernPendingId) === $modern, 'unverified modern account denied without mutation');

    $previous = session_id();
    checkLogin(auth_sign_in($pdo, "$email-verified@example.test", $password) !== null, 'eligible legacy login');
    $upgraded = storedLoginHash($pdo, $verifiedId);
    checkLogin(password_verify($password, $upgraded) && !auth_is_legacy_hash($upgraded), 'legacy hash upgraded');
    checkLogin(session_id() !== $previous && !is_file($sessionDir . DIRECTORY_SEPARATOR . 'sess_' . $previous)
        && current_user()['userID'] === $verifiedId && is_int($_SESSION['auth_last_activity']), 'old session removed and identity initialized');
    checkLogin(!hash_equals($upgraded, md5($password)), 'pre-upgrade login cannot read the upgraded hash');
    checkLogin(auth_sign_in($pdo, "$email-verified@example.test", $password) !== null
        && storedLoginHash($pdo, $verifiedId) === $upgraded, 'subsequent modern login does not rewrite the current hash');
    checkLogin(auth_sign_in($pdo, "$email-legacy-pending@example.test", $password) !== null
        && storedLoginHash($pdo, $legacyPendingId) === strtoupper($legacy), 'legacy unverified access and uppercase hash preserved');

    if (PASSWORD_DEFAULT === PASSWORD_BCRYPT) {
        $longPassword = str_repeat($password, 3);
        $longHash = md5($longPassword);
        $ids[] = $longId = loginFixture($pdo, "$email-long@example.test", $longHash, 1);
        checkLogin(auth_sign_in($pdo, "$email-long@example.test", $longPassword) !== null
            && storedLoginHash($pdo, $longId) === $longHash, 'long legacy password is never migrated to a truncated bcrypt password');
    }

    $writer = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', config('db.host'), config('db.port'), DEV_DATABASE_NAME),
        config('db.user'),
        config('db.pass'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    foreach (['legacy' => $legacy, 'modern' => $modern] as $kind => $startingHash) {
        $_SESSION = [];
        $ids[] = $raceId = loginFixture($pdo, "$email-race-$kind@example.test", $startingHash, 1);
        $newHash = hash_password(bin2hex(random_bytes(18)));
        $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [LoginRaceStatement::class, [
            static function () use ($writer, $raceId, $newHash): void {
                $writer->prepare('UPDATE usertable SET password = ? WHERE userID = ?')->execute([$newHash, $raceId]);
            }
        ]]);
        $rotated = session_id();
        $result = auth_sign_in($pdo, "$email-race-$kind@example.test", $password);
        $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [PDOStatement::class]);
        checkLogin($result === null && $_SESSION === [] && session_id() === $rotated
            && storedLoginHash($pdo, $raceId) === $newHash, "concurrent $kind password change preserved and stale sign-in refused");
    }
} catch (Throwable $failure) {
    $error = true;
    echo 'ERROR Login fixture stopped (' . get_class($failure) . ').' . PHP_EOL;
    if ($failure instanceof PDOException) {
        echo 'Database error codes: ' . ($failure->errorInfo[0] ?? 'unknown') . '/' . ($failure->errorInfo[1] ?? 'unknown') . PHP_EOL;
    }
} finally {
    try {
        if (isset($pdo) && $ids !== []) {
            $params = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("DELETE FROM usertable WHERE userID IN ($params)")->execute($ids);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        if (isset($sessionDir) && is_dir($sessionDir)) {
            rmdir($sessionDir);
        }
    } catch (Throwable $failure) {
        $error = true;
        echo 'ERROR Login fixture cleanup requires review.' . PHP_EOL;
    }
}

echo "$passed/$total login fixture checks passed." . PHP_EOL;
ob_end_flush();
exit(!$error && $passed === $total && $total > 0 ? 0 : 1);
