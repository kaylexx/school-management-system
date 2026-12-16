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
 * $forms: the page holds a form, so the policy allows a same-origin submission.
 * $private: the page holds a form token or someone's information, so no cache keeps it.
 */
function bs2_headers(bool $forms = false, bool $private = false): void
{
    if (headers_sent()) {
        return;
    }
    $formAction = $forms ? "'self'" : "'none'";
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; font-src 'self'; style-src 'self'; script-src 'self'; base-uri 'none'; form-action $formAction; frame-ancestors 'none'");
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
