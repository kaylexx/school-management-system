<?php

declare(strict_types=1);

// Batch V2-01: public website foundation, W-01 Homepage and W-06 Page not found.
// Uses no database and no session. Pages run through php-cgi; the Apache checks
// run only when http://localhost/pgcps/ answers and are reported as skipped otherwise.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
$cgi = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
$checks = $failures = $skipped = 0;

function check(bool $passed, string $label): void
{
    global $checks, $failures;
    $checks++;
    if (!$passed) {
        $failures++;
        echo "FAIL  $label" . PHP_EOL;
    }
}

/** Run one public page through php-cgi, without a cookie or a session directory. */
function cgi(string $relative, string $method = 'GET', string $uri = ''): array
{
    global $root, $cgi;
    $path = $root . '/' . $relative;
    $env = array_merge(getenv(), [
        'REDIRECT_STATUS' => '200', 'SCRIPT_FILENAME' => $path, 'SCRIPT_NAME' => '/pgcps/' . $relative,
        'REQUEST_URI' => $uri !== '' ? $uri : '/pgcps/' . $relative, 'REQUEST_METHOD' => $method,
        'QUERY_STRING' => '', 'HTTP_COOKIE' => '', 'CONTENT_LENGTH' => '0',
    ]);
    $proc = proc_open([$cgi, '-d', 'display_errors=0', '-d', 'log_errors=0'], [
        ['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w'],
    ], $pipes, dirname($path), $env);
    if (!is_resource($proc)) {
        throw new RuntimeException('php-cgi did not start.');
    }
    fclose($pipes[0]);
    $raw = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($proc);
    [$headers, $body] = array_pad(preg_split('/\r?\n\r?\n/', $raw, 2), 2, '');
    preg_match('/^Status:\s*(\d+)/mi', $headers, $status);
    return [(int) ($status[1] ?? 200), $headers, $body, $exit];
}

/** Every href and src in a page. */
function references(string $html): array
{
    preg_match_all('/\b(?:href|src)="([^"]*)"/i', $html, $m);
    return array_map(static fn (string $v): string => html_entity_decode($v, ENT_QUOTES), $m[1]);
}

// ---------- W-01 Homepage ----------
[$status, $headers, $home, $exit] = cgi('index.php', 'GET', '/pgcps/');
check($exit === 0 && $status === 200, "W-01 answers 200 ($status)");
check(stripos($headers, 'Set-Cookie') === false, 'W-01 starts no session and sets no cookie');
check(preg_match('/^Content-Security-Policy:.*default-src \'none\'/mi', $headers) === 1, 'W-01 sends the public CSP');
check(stripos($headers, 'X-Content-Type-Options: nosniff') !== false, 'W-01 sends nosniff');
check(stripos($headers, 'X-Frame-Options: DENY') !== false, 'W-01 refuses framing');
check(substr_count($home, '<h1') === 1 && str_contains($home, 'One clear place'), 'W-01 has one h1 with the approved title');
check(substr_count($home, '<main') === 1 && str_contains($home, 'id="main"'), 'W-01 has one main landmark, the skip link target');
check(strpos($home, 'Skip to main content') < strpos($home, '<header'), 'The skip link comes before the header');
check(str_contains($home, '<html lang="en"'), 'W-01 declares its language');
check(str_contains($home, '555-0100 (example)') && str_contains($home, 'office@example.test (example)'), 'Contact details are the approved example values');

// Gated destinations (PR-03, PR-04): no link, no button, no section.
$refs = references($home);
foreach (['parent_register.php', 'student_enroll.php', 'staff_activate.php', 'staff_recover.php', 'help.php',
    'privacy', 'terms', 'accessibility'] as $gated) {
    $found = array_filter($refs, static fn (string $r): bool => stripos($r, $gated) !== false);
    check($found === [], "W-01 does not link to the gated destination $gated");
}
check(stripos($home, 'Get an account') === false, 'W-01 shows no "Get an account" while registration is gated');
check(!str_contains($home, 'id="accounts"'), 'W-01 leaves out the Accounts section while registration is gated');
check(!str_contains($home, 'Open Help'), 'W-01 leaves out Open Help while Help is gated');
check(in_array('/pgcps/portal/index.php', $refs, true), 'W-01 links Sign in to the existing login entry');
foreach (['Who can see my child', 'I forgot my password', 'Does it work on a phone', 'The code did not arrive'] as $q) {
    check(!str_contains($home, $q), "W-01 leaves out the question without an approved answer: $q");
}

// Only local references.
foreach ($refs as $ref) {
    if (preg_match('#^(https?:)?//#i', $ref)) {
        check(false, "W-01 has no outside reference ($ref)");
    }
}
foreach (array_filter($refs, static fn (string $r): bool => str_starts_with($r, '/pgcps/public/')) as $asset) {
    check(is_file($root . substr($asset, strlen('/pgcps'))), "Asset exists: $asset");
}
foreach (array_filter($refs, static fn (string $r): bool => str_starts_with($r, '#')) as $anchor) {
    $id = substr($anchor, 1);
    check(str_contains($home, 'id="' . $id . '"'), "In-page link has a target: $anchor");
}

[$status, , $body] = cgi('index.php', 'HEAD', '/pgcps/');
check($status === 200, "W-01 answers HEAD with 200 ($status)");
[$status, $headers] = cgi('index.php', 'POST', '/pgcps/');
check($status === 405 && stripos($headers, 'Allow: GET, HEAD') !== false, "W-01 refuses POST with 405 ($status)");

// ---------- W-06 Page not found ----------
[$status, $headers, $nf, $exit] = cgi('not-found.php', 'GET', '/pgcps/no-such-page');
check($exit === 0 && $status === 404, "W-06 answers 404 ($status)");
check(stripos($headers, 'Cache-Control: no-store') !== false, 'W-06 is not cached');
check(stripos($headers, 'Set-Cookie') === false, 'W-06 starts no session');
check(preg_match('/<title>[^<]*not found[^<]*<\/title>/i', $nf) === 1, 'W-06 title says the page was not found');
check(str_contains($nf, '<h1') && str_contains($nf, 'We cannot find this page'), 'W-06 h1 says the page was not found');
check(in_array('/pgcps/', references($nf), true), 'W-06 links to the homepage');
check(!str_contains($nf, 'Open Help'), 'W-06 leaves out Open Help while Help is gated');
check(!str_contains($nf, 'no-such-page'), 'W-06 does not echo the requested address');
foreach (references($nf) as $ref) {
    check(!preg_match('#^(https?:)?//#i', $ref), "W-06 reference is local ($ref)");
}

// ---------- Partials, tokens and static files ----------
[$status, , $body] = cgi('templates/public/site.php');
check($status === 404 && trim($body) === '', "The template refuses a direct request ($status)");
foreach (['bs2-tokens.css', 'bs2-public-tokens.css'] as $file) {
    check(hash_file('sha256', "$root/public/assets/bs2/css/$file") === hash_file('sha256', "$root/docs/design-system/tokens/$file"),
        "$file is an unchanged copy of the approved tokens");
}
foreach (['index.php', 'not-found.php', 'templates/public/site.php', 'public/assets/bs2/css/public-site.css',
    'public/assets/bs2/js/public-site.js'] as $file) {
    $text = (string) file_get_contents("$root/$file");
    check(preg_match('#https?://(?!www\.w3\.org/2000/svg)#i', $text) !== 1, "$file contains no outside URL");
    check(!preg_match('/\b(mysqli?|PDO|db\(\)|session_start|\$_SESSION|\$_POST)\b/', $text), "$file uses no database, session or form input");
}
foreach (glob("$root/public/assets/bs2/icons/*.svg") as $svg) {
    $text = (string) file_get_contents($svg);
    check(stripos($text, '<script') === false && !preg_match('/\son\w+=/i', $text), 'Icon has no script: ' . basename($svg));
}

// ---------- Apache (optional) ----------
$ctx = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5]]);
$probe = @file_get_contents('http://localhost/pgcps/', false, $ctx);
if ($probe === false) {
    $skipped++;
    echo 'SKIP  Apache checks: http://localhost/pgcps/ did not answer' . PHP_EOL;
} else {
    foreach ([
        '/pgcps/' => 200, '/pgcps/index.php' => 200, '/pgcps/index.html' => 301, '/pgcps/no-such-page' => 404,
        '/pgcps/a/index.html' => 404, '/pgcps/public/index.html' => 404, '/pgcps/portal/index.html' => 404,
        '/pgcps/a/b/c.php' => 404, '/pgcps/not-found.php' => 404, '/pgcps/templates/public/site.php' => 403,
        '/pgcps/templates/' => 403, '/pgcps/docs/x' => 403, '/pgcps/config/' => 403, '/pgcps/portal/lib/config.php' => 403,
        '/pgcps/portal/index.php' => 200, '/pgcps/public/assets/bs2/css/public-site.css' => 200,
        '/pgcps/public/assets/bs2/img/hero.jpg' => 200, '/pgcps/public/assets/bs2/fonts/Inter-4.1.woff2' => 200,
    ] as $url => $expected) {
        $body = @file_get_contents('http://localhost' . $url, false, $ctx);
        $line = $http_response_header[0] ?? '';
        preg_match('/\s(\d{3})\s/', $line . ' ', $m);
        $got = (int) ($m[1] ?? 0);
        check($got === $expected, "Apache $url answers $expected ($got)");
        if ($expected === 404 && !str_starts_with($url, '/pgcps/portal/')) {
            check(is_string($body) && str_contains($body, 'We cannot find this page'), "Apache $url shows W-06");
        }
    }

    // The former home page file (V2-01 review finding 1).
    $head = static function (string $url, string $method = 'GET') use (&$http_response_header): array {
        $c = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5]]);
        @file_get_contents('http://localhost' . $url, false, $c);
        $lines = $http_response_header ?? [];
        preg_match('/\s(\d{3})\s/', ($lines[0] ?? '') . ' ', $m);
        $location = '';
        foreach ($lines as $l) {
            if (stripos($l, 'Location:') === 0) {
                $location = trim(substr($l, 9));
            }
        }
        return [(int) ($m[1] ?? 0), $location];
    };
    foreach (['GET', 'HEAD'] as $method) {
        [$code, $location] = $head('/pgcps/index.html', $method);
        check($code === 301 && $location === 'http://localhost/pgcps/', "$method /pgcps/index.html moves permanently to the homepage ($code $location)");
    }
    [$code, $location] = $head('/pgcps/index.html', 'POST');
    check($code === 404 && $location === '', "POST /pgcps/index.html is not redirected ($code)");
    [$code, $location] = $head('/pgcps/index.html?from=old');
    check($code === 301 && $location === 'http://localhost/pgcps/?from=old', "The redirect keeps the query ($location)");

    // The return-home link of the existing enrollment page reaches W-01.
    $enroll = @file_get_contents('http://localhost/pgcps/portal/student_enroll.php', false, $ctx);
    preg_match('/<div class="enrollment-logo">\s*<a href="([^"]+)"/', (string) $enroll, $m);
    $link = $m[1] ?? '';
    check($link === '../index.html', "The enrollment page still links home with ../index.html ($link)");
    $target = '/pgcps/portal/' . $link;
    while (str_contains($target, '/../')) {
        $target = preg_replace('#/[^/]+/\.\./#', '/', $target, 1);
    }
    [$code, $location] = $head($target);
    $final = @file_get_contents($location !== '' ? $location : 'http://localhost/', false, $ctx);
    check($code === 301 && is_string($final) && str_contains($final, 'One clear place'), "The enrollment home link ($target) ends on W-01");
    $body = @file_get_contents('http://localhost/pgcps/portal/no-such.php', false, $ctx);
    check(is_string($body) && !str_contains($body, 'We cannot find this page'), 'portal/ keeps its own not-found behaviour');
}

echo "public_site_test: $checks checks, " . ($checks - $failures) . " passed, $failures failed, $skipped skipped" . PHP_EOL;
exit($failures === 0 ? 0 : 1);
