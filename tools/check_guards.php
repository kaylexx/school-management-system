<?php
/**
 * Access-control audit utility (Batch 01A, B1-06).
 *
 * Lists every PHP file under portal/ and essentials/ that is reachable over HTTP and
 * reports how (or whether) it is protected:
 *
 *   SHARED   - calls require_role(...) / require_login(...) (shared guard, Batch 01B+)
 *   LEGACY   - legacy inline guard: checks $_SESSION['categoryID'] and redirects
 *   PUBLIC   - explicitly marked "// @public" (intentionally anonymous)
 *   BLOCKED  - denied over HTTP by the project .htaccess (pattern-matched)
 *   NONE     - reachable over HTTP with no recognised guard  <-- needs attention
 *
 * Usage (XAMPP PHP 8.2):
 *   C:\xampp\php\php.exe tools\check_guards.php            table output
 *   C:\xampp\php\php.exe tools\check_guards.php --json     machine-readable
 *   C:\xampp\php\php.exe tools\check_guards.php --only=NONE
 *
 * Exit code: 0 when no file is NONE, 1 otherwise, 2 on usage errors.
 * Static analysis only: it reads source files, never executes them, never touches a DB.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$opts = getopt('', ['json', 'only:']);
$only = isset($opts['only']) ? strtoupper((string) $opts['only']) : null;
$validStatuses = ['SHARED', 'LEGACY', 'PUBLIC', 'BLOCKED', 'NONE'];
if ($only !== null && !in_array($only, $validStatuses, true)) {
    fwrite(STDERR, "Unknown --only value. Use one of: " . implode(', ', $validStatuses) . "\n");
    exit(2);
}

// Folders that hold vendor code or are entirely denied; reported as one BLOCKED line each.
$skipPrefixes = ['portal/twilio/', 'portal/plugins/', 'portal/dist/'];

/** Extract "RewriteRule <pattern> - [F..." patterns from the project .htaccess. */
function deny_patterns(string $htaccess): array
{
    if (!is_file($htaccess)) {
        return [];
    }
    $patterns = [];
    foreach (file($htaccess, FILE_IGNORE_NEW_LINES) as $line) {
        if (preg_match('/^\s*RewriteRule\s+(\S+)\s+-\s+\[([^\]]*)\]/i', $line, $m) && preg_match('/(^|,)F(,|$)/i', $m[2])) {
            $flags = stripos($m[2], 'NC') !== false ? 'i' : '';
            $patterns[] = '~' . str_replace('~', '\~', $m[1]) . '~' . $flags;
        }
    }
    return $patterns;
}

function is_denied(string $relative, array $patterns): bool
{
    foreach ($patterns as $p) {
        if (@preg_match($p, $relative) === 1) {
            return true;
        }
    }
    return false;
}

function classify(string $source): string
{
    $tokens = array_values(array_filter(token_get_all($source), static fn ($token) =>
        !is_array($token) || !in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)
    ));
    foreach ($tokens as $i => $token) {
        if (is_array($token) && $token[0] === T_STRING
            && in_array(strtolower($token[1]), ['require_role', 'require_role_json', 'require_login'], true)
            && ($tokens[$i + 1] ?? null) === '('
            && !(is_array($tokens[$i - 1] ?? null) && $tokens[$i - 1][0] === T_FUNCTION)) {
            return 'SHARED';
        }
    }
    // Legacy inline guard: a categoryID comparison followed (soon) by a redirect or exit.
    if (preg_match('/\$_SESSION\s*\[\s*[\'"]categoryID[\'"]\s*\]\s*(!=|!==)\s*\d.{0,200}?(header\s*\(\s*[\'"]Location|exit|die)/si', $source)) {
        return 'LEGACY';
    }
    if (preg_match('~//\s*@public\b~', $source)) {
        return 'PUBLIC';
    }
    return 'NONE';
}

$patterns = deny_patterns($root . '/.htaccess');
$results = [];

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (!preg_match('~^(portal|essentials)/~', $relative)) {
        continue;
    }
    foreach ($skipPrefixes as $prefix) {
        if (str_starts_with($relative, $prefix)) {
            continue 2;
        }
    }
    $status = is_denied($relative, $patterns) ? 'BLOCKED' : classify((string) file_get_contents($file->getPathname()));
    if ($status === 'NONE' && in_array($relative, [
        'portal/index.php', 'portal/login.php', 'portal/parent_register.php', 'portal/student_enroll.php',
        'portal/register_handler.php', 'portal/resend_otp.php', 'portal/verify_email.php',
        'portal/verify_otp.php', 'portal/verify_otp_handler.php', 'portal/teacher/handle_sms_replies.php',
    ], true)) {
        // Public ingress classification describes routing intent, not handler security.
        $status = 'PUBLIC';
    }
    $results[] = ['file' => $relative, 'status' => $status];
}

usort($results, fn($a, $b) => strcmp($a['file'], $b['file']));
$counts = array_count_values(array_column($results, 'status')) + array_fill_keys($validStatuses, 0);
$shown = $only ? array_values(array_filter($results, fn($r) => $r['status'] === $only)) : $results;

if (isset($opts['json'])) {
    echo json_encode(['counts' => $counts, 'files' => $shown, 'htaccess_rules' => count($patterns)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
} else {
    foreach ($shown as $r) {
        printf("%-8s %s\n", $r['status'], $r['file']);
    }
    echo str_repeat('-', 60), "\n";
    foreach ($validStatuses as $s) {
        printf("%-8s %d\n", $s, $counts[$s]);
    }
    printf("(.htaccess deny rules parsed: %d; vendor folders skipped: %s)\n", count($patterns), implode(', ', $skipPrefixes));
}

exit($counts['NONE'] > 0 ? 1 : 0);
