<?php
/**
 * Database connection (Batch 01A, B1-02).
 *
 * - Credentials come only from config/app.local.php.
 * - In 'local' mode the database MUST be baltimoreschool_dev (synthetic data, D-008).
 * - Failures give the client a generic message; details go to the server log
 *   without credentials or usernames.
 */

require_once __DIR__ . '/config.php';

if (!defined('DEV_DATABASE_NAME')) {
    define('DEV_DATABASE_NAME', 'baltimoreschool_dev');
}

if (!function_exists('db')) {

    /** Shared PDO connection (one per request). */
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }

        if (!app_config_present()) {
            db_unavailable('config/app.local.php is missing; see config/app.example.php');
        }

        db_guard_target();
        $name = (string) config('db.name', '');

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            (string) config('db.host', 'localhost'),
            (int) config('db.port', 3306),
            $name
        );

        try {
            $pdo = new PDO($dsn, (string) config('db.user', ''), (string) config('db.pass', ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_BOTH, // legacy pages rely on PDO's default
            ]);
        } catch (PDOException $e) {
            // Log only the SQLSTATE / driver code: the message would include the username.
            $info = $e->errorInfo ?? [];
            db_unavailable(sprintf('connection failed (SQLSTATE %s, driver code %s)', $info[0] ?? $e->getCode(), $info[1] ?? 'n/a'));
        }

        // Keep SQL dates (CURDATE(), NOW()) on the same clock as PHP's date(): the school's timezone
        // (app.timezone, D-019) rather than the server's. Offsets avoid needing MariaDB tz tables.
        $pdo->exec("SET time_zone = '" . (new DateTimeImmutable('now'))->format('P') . "'");

        return $pdo;
    }

    /**
     * Safety guard (D-008): in local mode only the synthetic development database may be
     * used. Runs BEFORE any connection attempt; stops the request otherwise.
     */
    function db_guard_target(): void
    {
        $name = (string) config('db.name', '');
        if (app_env() === 'local' && $name !== DEV_DATABASE_NAME) {
            db_unavailable('refusing to connect: in local mode the database must be ' . DEV_DATABASE_NAME);
        }
    }

    /** True if the current request most likely expects JSON. */
    function db_request_wants_json(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return stripos($accept, 'application/json') !== false
            || strcasecmp($xhr, 'XMLHttpRequest') === 0
            || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Log the reason server-side, send a generic 503 to the client and stop. */
    function db_unavailable(string $logReason): never
    {
        error_log('[db] ' . $logReason);

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Database unavailable: {$logReason}\n");
            exit(1);
        }

        $message = 'The service is temporarily unavailable. Please try again later.';
        if (!headers_sent()) {
            http_response_code(503);
        }
        if (db_request_wants_json()) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            // 'response' / 'message' / 'status' match the keys used by existing endpoints.
            echo json_encode(['status' => 'error', 'success' => false, 'response' => $message, 'message' => $message]);
        } else {
            echo $message;
        }
        exit;
    }
}
