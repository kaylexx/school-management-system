<?php
declare(strict_types=1);

/*
 * Baltimore Schools 2.0: helpers shared by every template (shell slice, V2_SHARED_SHELL_INTERFACE.md §1–§2).
 * Escaping, the mount path, asset and route addresses, and the response headers.
 *
 * Templates are never served directly: .htaccess denies templates/, and each template stops with 404
 * unless an entry point has defined BS2_TEMPLATE before including it.
 * Nothing here reads $_SESSION, $_GET, $_POST, cookies or the database.
 */

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

/** Folder of the application on disk (the one that holds templates/). */
const BS2_APP_ROOT = __DIR__ . '/../..';

function bs2_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Mount path of the application as the browser sees it, without a trailing slash ("/pgcps", or "" at the root).
 *
 * Trusted: it is worked out from SCRIPT_FILENAME and SCRIPT_NAME, which the web server sets, never from
 * REQUEST_URI, PATH_INFO or a header. The part of the script path below the application folder is removed
 * from SCRIPT_NAME, so it gives the same answer from index.php, portal/index.php or portal/v2/teacher/x.php.
 * A deployment may define BS2_MOUNT instead. Anything unexpected falls back to "" (the site root).
 */
function bs2_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (defined('BS2_MOUNT')) {
        $candidate = (string) constant('BS2_MOUNT');
    } else {
        $candidate = '';
        $root = realpath(BS2_APP_ROOT);
        $file = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($root !== false && $file !== false) {
            $root = rtrim(str_replace('\\', '/', $root), '/');
            $file = str_replace('\\', '/', $file);
            $fold = PHP_OS_FAMILY === 'Windows';
            $prefix = $root . '/';
            if (($fold ? stripos($file, $prefix) : strpos($file, $prefix)) === 0) {
                $relative = '/' . substr($file, strlen($prefix));
                $tail = substr($name, -strlen($relative));
                if ($tail !== '' && ($fold ? strcasecmp($tail, $relative) === 0 : $tail === $relative)) {
                    $candidate = substr($name, 0, strlen($name) - strlen($relative));
                }
            }
        }
    }
    $candidate = rtrim($candidate, '/');
    if ($candidate !== '' && preg_match('#^(/[A-Za-z0-9._~-]+)+$#', $candidate) !== 1) {
        $candidate = '';
    }
    if (str_contains($candidate, '/..') || str_contains($candidate, '/./')) {
        $candidate = '';
    }
    return $base = $candidate;
}

/** Address of a page of this application, from a fixed relative path such as "portal/index.php". */
function bs2_url(string $path = ''): string
{
    if (preg_match('#^[A-Za-z0-9._~/-]*(\?[A-Za-z0-9._~=&%-]*)?(\#[A-Za-z0-9._-]*)?$#', $path) !== 1
        || str_contains($path, '..') || str_starts_with($path, '/')) {
        throw new InvalidArgumentException('bs2_url() takes a relative application path.');
    }
    return bs2_base() . '/' . $path;
}

/** Address of a file in public/assets/bs2/, for example "css/bs2-shell.css". */
function bs2_asset(string $path): string
{
    if (preg_match('#^[A-Za-z0-9][A-Za-z0-9._/-]*$#', $path) !== 1 || str_contains($path, '..')) {
        throw new InvalidArgumentException('bs2_asset() takes a path inside public/assets/bs2/.');
    }
    return bs2_base() . '/public/assets/bs2/' . $path;
}

/**
 * A link address given by a caller. It must be built from an allowlisted route, so here it is only checked
 * for shape: same-site paths, in-page fragments and queries. No scheme, no "//host", no backslash, no controls.
 */
function bs2_href(string $href): string
{
    if ($href === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $href) === 1 || str_starts_with($href, '//')
        || preg_match('#^[A-Za-z][A-Za-z0-9+.-]*:#', $href) === 1) {
        throw new InvalidArgumentException('Links must be same-site paths.');
    }
    return $href;
}

/**
 * Response headers for a page built from these templates. Call before any output.
 * $forms: the page holds a form, so the policy allows a same-origin submission, by the browser
 *         (form-action) or by the page's own script with fetch() (connect-src). Only 'self': no
 *         other host can be reached either way. Public pages pass false and keep both at 'none'.
 * $private: the page holds a form token or someone's information, so no cache keeps it.
 */
function bs2_headers(bool $forms = false, bool $private = false): void
{
    if (headers_sent()) {
        return;
    }
    $formAction = $forms ? "'self'" : "'none'";
    $connect = $forms ? " connect-src 'self';" : '';
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; font-src 'self'; style-src 'self'; script-src 'self';$connect base-uri 'none'; form-action $formAction; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    if ($private) {
        header('Cache-Control: no-store');
    }
}

/** The opening of a page: doctype, head with the shared styles and script, and the skip link. */
function bs2_document_start(string $title, array $css, string $bodyClass = '', ?string $density = null): void
{
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= bs2_e($title) ?>: Baltimore Schools</title>
<link rel="preload" href="<?= bs2_e(bs2_asset('fonts/Inter-4.1.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= bs2_e(bs2_asset('fonts/Bricolage-5.2.5-full.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php foreach (array_merge(['css/bs2-tokens.css', 'css/bs2-components.css'], $css) as $file): ?>
<link rel="stylesheet" href="<?= bs2_e(bs2_asset($file)) ?>">
<?php endforeach; ?>
<script src="<?= bs2_e(bs2_asset('js/bs2-shell.js')) ?>" defer></script>
</head>
<body<?= $bodyClass !== '' ? ' class="' . bs2_e($bodyClass) . '"' : '' ?><?= $density === 'compact' ? ' data-density="compact"' : '' ?>>
<a class="bs2-skip" href="#main">Skip to main content</a>
<?php
}

function bs2_document_end(): void
{
    echo "</body>\n</html>\n";
}

/** Value of a contact detail that the school has not given yet. */
const BS2_CONTACT_PENDING = 'To be confirmed';

/**
 * Contact details of the school office (DR-14), for the public site and the account pages:
 * config/public_contact.php, or a local copy
 * config/public_contact.local.php that git ignores. An empty value hides its line everywhere.
 * While 'example' is true, every page says that the details are examples.
 * $replace is for tests in the same PHP process only; no request value ever reaches it.
 */
function bs2_contact(?array $replace = null): array
{
    static $contact = null;
    if ($contact !== null && $replace === null) {
        return $contact;
    }
    if ($replace !== null) {
        $raw = $replace;
    } else {
        $dir = BS2_APP_ROOT . '/config/';
        $file = is_file($dir . 'public_contact.local.php') ? $dir . 'public_contact.local.php' : $dir . 'public_contact.php';
        $raw = is_file($file) ? require $file : [];
        $raw = is_array($raw) ? $raw : [];
    }
    $contact = ['example' => ($raw['example'] ?? true) !== false];
    foreach (['phone', 'email', 'address', 'hours'] as $key) {
        $value = is_string($raw[$key] ?? null) ? trim($raw[$key]) : '';
        $value = preg_replace('/[\x00-\x1f\x7f]/u', '', $value) ?? '';
        $contact[$key] = mb_substr($value, 0, 120, 'UTF-8');
    }
    return $contact;
}

/**
 * Pages and whether they are open: one setting for the public site (templates/public/site.php) and the
 * account pages (portal/, Codex), so a page is never linked in one place and closed in another.
 * A destination that is not enabled is left out everywhere,
 * never shown as a disabled link (handoff: "Leave out a page that cannot be opened").
 * Enable a destination only in the batch that accepts it, after its review.
 */
const BS2_ROUTES = [
    // U-01, existing sign-in entry. The only account page linked in V2-01 (V2-01 assignment).
    'sign_in'          => ['path' => 'portal/index.php',          'enabled' => true],
    // U-02, U-03, U-06: registration and activation stay gated until V2-02 (PR-03).
    'parent_account'   => ['path' => 'portal/parent_register.php', 'enabled' => false],
    'student_account'  => ['path' => 'portal/student_enroll.php',  'enabled' => false],
    'staff_activation' => ['path' => 'portal/staff_activate.php',  'enabled' => false],
    // U-07: recovery stays gated until V2-02 and V2-11 (PR-04, PR-07).
    'staff_recovery'   => ['path' => 'portal/staff_recover.php',   'enabled' => false],
    // U-05: "Enter a code from an email" on W-02 leads to the code entry, not to the U-04 result handler
    // (Codex review, V2-03). Enable only when U-05 can resume for an eligible pending person (§8 proposal).
    'email_code'       => ['path' => 'portal/verify_otp.php',      'enabled' => false],
    // W-02 Help (V2-03). Its account links follow the destinations above, so it may be linked now.
    'help'             => ['path' => 'help.php',                   'enabled' => true],
    // W-03 to W-05 are built in V2-03 with draft text. They stay unlinked until the text is approved
    // (DR-13, W-05 test results), and answer only in the local environment (ps_draft_allowed()).
    'privacy'          => ['path' => 'privacy.php',                'enabled' => false],
    'terms'            => ['path' => 'terms.php',                  'enabled' => false],
    'accessibility'    => ['path' => 'accessibility.php',          'enabled' => false],
];

/** True when the page of this key is open. Unknown keys are closed. */
function bs2_route_enabled(string $key): bool
{
    return (BS2_ROUTES[$key]['enabled'] ?? false) === true;
}

/** Site-root address of an open page, or null when it is closed or unknown. */
function bs2_route_url(string $key): ?string
{
    return bs2_route_enabled($key) ? bs2_base() . '/' . BS2_ROUTES[$key]['path'] : null;
}
