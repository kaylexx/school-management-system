<?php
/**
 * Schema drift check (B1-07). CLI only, web-denied.
 *
 * Extracts the SQL statements written as string literals in first-party PHP, and asks the
 * development database to PREPARE each one (server-side). Preparing parses the statement and
 * resolves every table and column, but executes nothing and reads no rows.
 *
 * Usage: C:\xampp\php\php.exe tools\sql_schema_check.php [--all] [--legacy] [--json]
 *   default   print the statements that fail to prepare, grouped by error
 *   --all     also list the statements that prepare cleanly
 *   --legacy  include portal/admin (legacy system, D-005)
 * Exit 0 when every extracted statement prepares; 1 otherwise.
 *
 * Interpolated PHP variables are replaced with the literal 0, so dynamic identifiers or clauses
 * built at runtime can give false positives; those are reported as "unparseable".
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/portal/lib/db.php';

$root = dirname(__DIR__);
$opts = array_slice($argv, 1);
$showAll = in_array('--all', $opts, true);
$withLegacy = in_array('--legacy', $opts, true);
$asJson = in_array('--json', $opts, true);

$pdo = db();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    fwrite(STDERR, "Refusing: not connected to " . DEV_DATABASE_NAME . "\n");
    exit(1);
}
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

/** Collect PHP files. */
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/portal', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $path = str_replace('\\', '/', $f->getPathname());
    if (!str_ends_with($path, '.php')) continue;
    if (preg_match('#/portal/(twilio|plugins|dist|lib)/#', $path)) continue;
    if (!$withLegacy && str_contains($path, '/portal/admin/')) continue;
    $files[] = $path;
}
sort($files);

/**
 * Return [line, sql] pairs: string pieces joined by "." are merged; variables become 0.
 * @return array<int, array{0:int,1:string}>
 */
function extract_sql(string $code): array
{
    $tokens = token_get_all($code);
    $found = [];
    $current = null;     // ['line'=>int, 'sql'=>string]
    $inDq = false;
    $lastWasJoin = false;
    $flush = function () use (&$current, &$found) {
        if ($current !== null) {
            $sql = trim(preg_replace('/\s+/', ' ', $current['sql']));
            if (preg_match('/^(SELECT|INSERT|UPDATE|DELETE|REPLACE)\b/i', $sql)
                && preg_match('/\b(FROM|INTO|SET)\b/i', $sql)) {
                $found[] = [$current['line'], $sql];
            }
        }
        $current = null;
    };
    $append = function (string $text, int $line) use (&$current, &$lastWasJoin, $flush) {
        if ($current === null || !$lastWasJoin) {
            $flush();
            $current = ['line' => $line, 'sql' => ''];
        }
        $current['sql'] .= $text;
        $lastWasJoin = true; // pieces of the same double-quoted string are joined implicitly
    };
    $line = 1;
    foreach ($tokens as $t) {
        if (is_array($t)) {
            [$id, $text, $line] = $t;
            if ($inDq) {
                if ($id === T_ENCAPSED_AND_WHITESPACE) {
                    $append(stripcslashes($text), $line);
                } elseif (in_array($id, [T_VARIABLE, T_STRING, T_OBJECT_OPERATOR, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_NUM_STRING, T_STRING_VARNAME], true)) {
                    if ($id === T_VARIABLE || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
                        $append('0', $line);
                    }
                }
                continue;
            }
            if ($id === T_CONSTANT_ENCAPSED_STRING) {
                $q = $text[0];
                $inner = substr($text, 1, -1);
                $inner = $q === '"' ? stripcslashes($inner) : str_replace(["\\'", '\\\\'], ["'", '\\'], $inner);
                $append($inner, $line);
                $lastWasJoin = false;
                continue;
            }
            if (in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            if ($id === T_VARIABLE && $current !== null && $lastWasJoin) {
                $current['sql'] .= '0';   // "... = " . $var . " ..."
                $lastWasJoin = false;
                continue;
            }
            $flush();
            $lastWasJoin = false;
            continue;
        }
        // single-character tokens
        if ($t === '"') {
            if (!$inDq) {
                $inDq = true;
                if ($current === null || !$lastWasJoin) {
                    $flush();
                    $current = ['line' => $line, 'sql' => ''];
                }
            } else {
                $inDq = false;
                $lastWasJoin = false;
            }
            continue;
        }
        if ($inDq) {
            if ($t === '}' || $t === '[' || $t === ']') continue;
            continue;
        }
        if ($t === '.') {
            $lastWasJoin = true;
            continue;
        }
        if ($t === '[' || $t === ']') {     // $row['x'] inside a concatenation
            continue;
        }
        $flush();
        $lastWasJoin = false;
    }
    $flush();
    return $found;
}

$results = ['ok' => [], 'missing_table' => [], 'missing_column' => [], 'unparseable' => [], 'other' => []];
$total = 0;
foreach ($files as $file) {
    $rel = substr($file, strlen(str_replace('\\', '/', $root)) + 1);
    foreach (extract_sql((string) file_get_contents($file)) as [$line, $sql]) {
        $total++;
        $where = "$rel:$line";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->closeCursor();
            $results['ok'][] = [$where, $sql, ''];
        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            $msg = preg_replace('/^SQLSTATE\[\w+\]: [^:]+: \d+ /', '', $e->getMessage());
            $bucket = match ($code) {
                1146 => 'missing_table',
                1054 => 'missing_column',
                1064 => 'unparseable',
                default => 'other',
            };
            $results[$bucket][] = [$where, $sql, $msg];
        }
    }
}

if ($asJson) {
    echo json_encode(['files' => count($files), 'statements' => $total, 'results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
} else {
    printf("Scanned %d files, %d SQL statements\n", count($files), $total);
    foreach ($results as $bucket => $rows) {
        printf("%-15s %d\n", $bucket, count($rows));
    }
    foreach (['missing_table', 'missing_column', 'other', 'unparseable'] as $bucket) {
        if (!$results[$bucket]) continue;
        echo "\n== $bucket ==\n";
        foreach ($results[$bucket] as [$where, $sql, $msg]) {
            printf("%s\n    %s\n    %s\n", $where, $msg, mb_strimwidth($sql, 0, 160, '…'));
        }
    }
    if ($showAll) {
        echo "\n== ok ==\n";
        foreach ($results['ok'] as [$where]) echo "$where\n";
    }
}
$failures = count($results['missing_table']) + count($results['missing_column']) + count($results['other']) + count($results['unparseable']);
exit($failures === 0 ? 0 : 1);
