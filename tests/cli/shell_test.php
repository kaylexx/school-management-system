<?php

declare(strict_types=1);

// Shell slice (V2_SHARED_SHELL_INTERFACE.md): templates/ui and templates/shell.
// No database, no session. Markup is checked in this process; headers and the mount path through php-cgi.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
$cgi = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
$checks = $failures = 0;

function check(bool $passed, string $label): void
{
    global $checks, $failures;
    $checks++;
    if (!$passed) {
        $failures++;
        echo "FAIL  $label" . PHP_EOL;
    }
}

function render(callable $fn): string
{
    ob_start();
    try {
        $fn();
    } finally {
        $html = ob_get_clean();
    }
    return (string) $html;
}

function throws(callable $fn): bool
{
    ob_start();
    try {
        $fn();
        return false;
    } catch (InvalidArgumentException) {
        return true;
    } finally {
        ob_end_clean();
    }
}

/** Run the fixture through php-cgi as if it were served at $scriptName. */
function fixture(string $view, string $scriptName): array
{
    global $root, $cgi;
    $path = $root . '/tests/cli/fixtures/shell_page.php';
    $env = array_merge(getenv(), [
        'REDIRECT_STATUS' => '200', 'SCRIPT_FILENAME' => $path, 'SCRIPT_NAME' => $scriptName,
        'REQUEST_URI' => $scriptName, 'REQUEST_METHOD' => 'GET', 'QUERY_STRING' => '', 'HTTP_COOKIE' => '',
        'BS2_SHELL_FIXTURE' => '1', 'BS2_SHELL_VIEW' => $view,
    ]);
    $proc = proc_open([$cgi, '-d', 'display_errors=0', '-d', 'log_errors=0'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, dirname($path), $env);
    if (!is_resource($proc)) {
        throw new RuntimeException('php-cgi did not start.');
    }
    fclose($pipes[0]);
    $raw = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    [$headers, $body] = array_pad(preg_split('/\r?\n\r?\n/', (string) $raw, 2), 2, '');
    preg_match('/^Status:\s*(\d+)/mi', $headers, $status);
    return [(int) ($status[1] ?? 200), $headers, $body];
}

// ---------- Templates are never served directly ----------
foreach (['templates/ui/base.php', 'templates/ui/components.php', 'templates/shell/account.php', 'templates/shell/app.php'] as $file) {
    $out = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('require ' . var_export($root . '/' . $file, true) . '; echo "RAN";'));
    check(!str_contains((string) $out, 'RAN'), "$file stops when included without BS2_TEMPLATE");
}

const BS2_TEMPLATE = true;
require $root . '/templates/shell/account.php';
require $root . '/templates/shell/app.php';

// ---------- Icons: one family, 24 px grid, currentColor, every allowlisted name has a file ----------
$files = glob($root . '/public/assets/bs2/icons/ui/*.svg');
check(count($files) === count(BS2_ICONS), 'One icon file per allowlisted name (' . count($files) . ')');
foreach ($files as $file) {
    $svg = (string) file_get_contents($file);
    $ok = in_array(basename($file, '.svg'), BS2_ICONS, true) && str_contains($svg, 'viewBox="0 0 24 24"')
        && str_contains($svg, 'stroke="currentColor"') && str_contains($svg, 'stroke-width="1.65"')
        && !preg_match('/#[0-9a-f]{3,6}|<script|on[a-z]+=|href/i', $svg);
    check($ok, 'Icon ' . basename($file) . ' is a library outline icon in currentColor');
}
$icon = bs2_icon_svg('menu');
check(str_contains($icon, 'aria-hidden="true"') && !str_contains($icon, 'role="img"'), 'Icons are decorative by default');
check(str_contains(bs2_icon_svg('info', 'More information'), 'role="img" aria-label="More information"'), 'An icon with a label is announced');
check(throws(fn () => bs2_icon_svg('../config')), 'An icon outside the allowlist is refused');

// ---------- Escaping: plain text in, escaped out ----------
$evil = '<script>alert(1)</script>"\'&';
$html = render(fn () => ui_field(['id' => 'f1', 'label' => $evil, 'value' => $evil, 'hint' => $evil, 'type' => 'text']));
check(!str_contains($html, '<script>') && substr_count($html, '&lt;script&gt;') === 3, 'Field label, value and hint are escaped');
$html = render(fn () => ui_alert(['kind' => 'warning', 'title' => $evil, 'text' => $evil]));
check(!str_contains($html, '<script>'), 'Alert text is escaped');
$html = render(fn () => ui_state(['kind' => 'error', 'title' => $evil, 'text' => $evil, 'reference' => $evil]));
check(!str_contains($html, '<script>'), 'State text and reference are escaped');
$html = render(fn () => ui_status(['kind' => 'success', 'label' => $evil]));
check(!str_contains($html, '<script>'), 'Status label is escaped');
$html = render(fn () => ui_csrf_input('csrf', '"><script>'));
check($html === '<input type="hidden" name="csrf" value="&quot;&gt;&lt;script&gt;">', 'The form token is an escaped hidden input');

// ---------- Links: same-site only ----------
foreach (['javascript:alert(1)', 'JavaScript:alert(1)', 'data:text/html,x', '//evil.example', 'https://evil.example/', "/a\nb", '\\\\evil', ' /x'] as $bad) {
    check(throws(fn () => ui_link_button(['label' => 'x', 'href' => $bad])), 'Link refused: ' . json_encode($bad));
}
foreach (['/pgcps/portal/index.php', 'index.php?view=a', '#main', '?page=2'] as $good) {
    check(!throws(fn () => ui_link_button(['label' => 'x', 'href' => $good])), "Link allowed: $good");
}
check(throws(fn () => bs2_url('../config/app.local.php')) && throws(fn () => bs2_url('/etc')) && throws(fn () => bs2_asset('../x')),
    'Route and asset helpers refuse paths that leave the application');

// ---------- Fields ----------
$html = render(fn () => ui_field(['id' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'username', 'required' => true, 'hint' => 'The one the school has.']));
check(str_contains($html, '<label class="ui-field__label" for="email">Email address</label>'), 'A field has a visible label tied to it');
check(str_contains($html, 'aria-describedby="email-hint"') && str_contains($html, 'id="email-hint"'), 'The hint is linked to the field');
check(str_contains($html, 'autocomplete="username"') && str_contains($html, ' required'), 'Autocomplete and required are passed through');
$html = render(fn () => ui_field(['id' => 'phone', 'label' => 'Phone', 'hint' => 'Hint', 'error' => 'Enter the full number.']));
check(str_contains($html, 'aria-invalid="true"') && str_contains($html, 'aria-describedby="phone-error"') && !str_contains($html, 'phone-hint'),
    'An error replaces the hint and is linked with aria-describedby and aria-invalid');
check(str_contains($html, 'ui-field__error') && str_contains($html, '<svg'), 'An error message starts with an icon, never colour alone');
$html = render(fn () => ui_field(['id' => 'pw', 'label' => 'Password', 'type' => 'password', 'value' => 'secret-value']));
check(!str_contains($html, 'secret-value'), 'A password value is never written back into the page');
check(!preg_match('/onpaste|oncopy|readonly/', $html), 'Paste is not blocked');
$html = render(fn () => ui_code_field(['id' => 'code', 'label' => 'Code', 'maxlength' => 6]));
check(str_contains($html, 'autocomplete="one-time-code"') && str_contains($html, 'inputmode="numeric"') && str_contains($html, 'maxlength="6"'),
    'The code field uses one-time-code autofill and the numeric keypad');
check(throws(fn () => ui_field(['id' => '1bad"', 'label' => 'x'])) && throws(fn () => ui_field(['id' => 'a', 'label' => 'x', 'type' => 'hidden'])),
    'Bad field ids and types are refused');

// Select and checkbox (V2-03 addition, for U-02 and U-03).
$html = render(fn () => ui_select(['id' => 'relationship', 'label' => 'You are the child’s', 'placeholder' => 'Choose', 'required' => true,
    'options' => ['mother' => 'Mother', 'guardian' => 'Guardian <b>'], 'selected' => 'guardian', 'hint' => 'One choice']));
check(str_contains($html, '<label class="ui-field__label" for="relationship">You are the child’s</label>') && str_contains($html, '<select class="ui-field__control" id="relationship" name="relationship" required'),
    'A select has a visible label tied to a native select');
check(str_contains($html, '<option value="">Choose</option>') && str_contains($html, '<option value="guardian" selected>Guardian &lt;b&gt;</option>'),
    'The select has an empty first choice, keeps the selected value and escapes option labels');
check(str_contains($html, 'aria-describedby="relationship-hint"') && substr_count($html, '<svg') === 1, 'The select hint is linked; the chevron is the only icon');
$html = render(fn () => ui_select(['id' => 'rel', 'label' => 'Relationship', 'options' => ['a' => 'A'], 'error' => 'Choose one.']));
check(str_contains($html, 'aria-invalid="true"') && str_contains($html, 'aria-describedby="rel-error"') && str_contains($html, 'ui-field--error'), 'A select error is linked');
check(throws(fn () => ui_select(['id' => 'x', 'label' => 'x'])) && throws(fn () => ui_select(['id' => 'x"', 'label' => 'x', 'options' => ['a' => 'A']])),
    'A select without options or with a bad id is refused');
$html = render(fn () => ui_checkbox(['id' => 'agree', 'name' => 'agreeTerms', 'label' => 'I agree to the terms of use', 'required' => true]));
check(str_contains($html, '<label class="ui-check__label" for="agree">') && str_contains($html, 'type="checkbox" id="agree" name="agreeTerms" value="1" required'),
    'A checkbox is a native input inside its label, value 1 by default');
check(!str_contains($html, ' checked') && !str_contains($html, 'aria-describedby'), 'A checkbox starts unchecked and without description');
$html = render(fn () => ui_checkbox(['id' => 'agree', 'label' => 'I agree', 'checked' => true, 'description' => 'More', 'error' => 'Agree first.']));
check(str_contains($html, ' checked') && str_contains($html, 'aria-describedby="agree-description agree-error"') && str_contains($html, 'aria-invalid="true"'),
    'A checked checkbox links its description and error');
check(throws(fn () => ui_checkbox(['id' => '', 'label' => 'x'])), 'A checkbox without an id is refused');

check(str_contains(render(function () { account_start(['title' => 'Create a parent account', 'wide' => true]); account_end(); }), 'class="bs2-account__card bs2-account__card--wide"'),
    'The account wrapper offers the 640 px card for registration');

$contact = bs2_contact();
check($contact['example'] === true && $contact['phone'] === '555-0100' && $contact['email'] === 'office@example.test',
    'Account pages read the same example contact details as the public site (DR-14)');

// Navigation groups get ids from their position, never from a caller's array key (SHELL-02).
require_once $root . '/templates/shell/app.php';
$html = render(fn () => bs2_shell_nav(['portal' => 'principal', 'nav' => [
    'x" onmouseover="bad' => ['label' => 'School', 'items' => [['label' => 'Attendance', 'href' => 'a.php']]],
    'second' => ['label' => 'More', 'items' => [['label' => 'Reports', 'href' => 'r.php']]],
]], 'side'));
check(str_contains($html, 'id="side-group-0"') && str_contains($html, 'aria-labelledby="side-group-1"') && !str_contains($html, 'onmouseover'),
    'Keyed navigation groups get safe, positional ids');

check(bs2_route_enabled('sign_in') && !bs2_route_enabled('parent_account') && !bs2_route_enabled('staff_recovery') && !bs2_route_enabled('no-such-page'),
    'One shared setting says which account pages are open; unknown pages are closed');
check(bs2_route_url('parent_account') === null && str_ends_with((string) bs2_route_url('sign_in'), '/portal/index.php'), 'Closed pages have no address');

// ---------- Buttons ----------
foreach (['primary', 'secondary', 'quiet', 'danger'] as $variant) {
    check(str_contains(render(fn () => ui_button(['label' => 'Go', 'variant' => $variant])), "ui-btn--$variant"), "Button variant $variant");
}
check(throws(fn () => ui_button(['label' => 'Go', 'variant' => 'fancy'])), 'An unknown button variant is refused');
$html = render(fn () => ui_button(['label' => 'Saving', 'busy' => true]));
check(str_contains($html, 'aria-busy="true"') && str_contains($html, 'ui-btn__spinner') && str_contains($html, '>Saving<'), 'A busy button keeps its label and sets aria-busy');
check(str_contains(render(fn () => ui_button(['label' => 'No', 'disabled' => true])), ' disabled'), 'A disabled button uses the disabled attribute');
check(str_contains(render(fn () => ui_button(['label' => 'Go'])), 'type="submit"'), 'Buttons submit by default');

// ---------- Alerts, status, states ----------
check(str_contains(render(fn () => ui_alert(['kind' => 'error', 'title' => 'x'])), 'role="alert"'), 'Error alerts use role=alert');
foreach (['info', 'success', 'warning'] as $kind) {
    check(str_contains(render(fn () => ui_alert(['kind' => $kind, 'title' => 'x'])), 'role="status"'), "A $kind alert uses role=status");
}
check(str_contains(render(fn () => ui_status(['kind' => 'warning', 'label' => 'Late'])), '>Late<'), 'A status always carries a word');
$html = render(fn () => ui_state(['kind' => 'denied', 'title' => 'No access', 'action' => ['href' => '/x', 'label' => 'Go to dashboard']]));
check(str_contains($html, '<h2 class="ui-state__title">No access</h2>') && str_contains($html, 'href="/x"'), 'A state panel has a heading and its next step');
check(str_contains(render(fn () => ui_state(['kind' => 'loading', 'title' => 'Loading'])), 'aria-busy="true"'), 'The loading state is busy');
check(throws(fn () => ui_state(['kind' => 'exploded', 'title' => 'x'])) && throws(fn () => shell_state(['kind' => 'loading', 'title' => 'x'])),
    'Unknown state kinds are refused; whole-page states are the five agreed kinds');

// ---------- Through php-cgi: headers, landmarks, mount path (the fixture is three folders deep) ----------
[$status, $headers, $body] = fixture('account', '/pgcps/tests/cli/fixtures/shell_page.php');
check($status === 200, "Account page answers 200 ($status)");
check(preg_match("/^Content-Security-Policy:.*form-action 'self'/mi", $headers) === 1, "An account page with a form allows form-action 'self'");
check(preg_match("/^Content-Security-Policy:.*connect-src 'self';/mi", $headers) === 1 && preg_match('/connect-src[^;]*(https?:|\*)/i', $headers) !== 1,
    "An account page with a form allows same-origin fetch() only (SHELL-01)");
check(preg_match("/^Content-Security-Policy: default-src 'none'.*script-src 'self'.*frame-ancestors 'none'/mi", $headers) === 1, 'Account pages send the public CSP');
check(stripos($headers, 'Cache-Control: no-store') !== false, 'Account pages are never cached (form tokens)');
check(stripos($headers, 'X-Content-Type-Options: nosniff') !== false && stripos($headers, 'X-Frame-Options: DENY') !== false
    && stripos($headers, 'Referrer-Policy: same-origin') !== false, 'Account pages send nosniff, DENY and same-origin referrer');
check(stripos($headers, 'Set-Cookie') === false, 'The templates start no session');
check(str_contains($body, 'href="/pgcps/public/assets/bs2/css/bs2-shell.css"') && str_contains($body, 'action="/pgcps/portal/login.php"'),
    'Assets and routes resolve from the mount path, three folders deep');
check(substr_count($body, '<h1') === 1 && substr_count($body, '<main') === 1 && strpos($body, 'Skip to main content') < strpos($body, '<main'),
    'Account page: skip link first, one main, one h1');
check(str_contains($body, '<title>Sign in: Baltimore Schools</title>') && str_contains($body, '<html lang="en">'), 'Account page title and language');
check(str_contains($body, 'Need help? Call the school office on 555-0100.'), 'The help line is shown when given');
check(!preg_match('#(src|href)="https?://#', $body), 'Nothing loads from another host');

[, $headers, $body] = fixture('account-noform', '/pgcps/tests/cli/fixtures/shell_page.php');
check(preg_match("/form-action 'none'/", $headers) === 1, "An account page without a form keeps form-action 'none'");
check(stripos($headers, 'connect-src') === false, 'An account page without a form allows no fetch() (default-src none)');
check(!str_contains($body, 'bs2-account__help'), 'No help line when none is given');

[$status, $headers, $body] = fixture('app', '/pgcps/tests/cli/fixtures/shell_page.php');
check($status === 403, "The shell keeps the status the caller set ($status)");
check(stripos($headers, 'Cache-Control: no-store') !== false && preg_match("/form-action 'self'/", $headers) === 1,
    'Signed-in pages are not cached and allow the sign-out form');
check(substr_count($body, '<h1') === 1 && str_contains($body, '<h1 class="bs2-page-title">Reports</h1>'), 'Signed-in page has one h1, the page title');
check(substr_count($body, 'aria-label="Teacher portal navigation"') === 2, 'Sidebar and drawer navigation are named for the portal');
check(substr_count($body, 'aria-current="page"') === 2, 'The current item is marked in the sidebar and the drawer');
check(str_contains($body, '<dialog class="bs2-drawer" id="bs2-drawer" aria-label="Navigation">')
    && str_contains($body, 'aria-controls="bs2-drawer" aria-expanded="false"'), 'The Menu button controls the drawer dialog');
check(preg_match('#<form class="bs2-signout" method="post" action="/pgcps/portal/logout.php">\s*<input type="hidden" name="csrf" value="fixture-token">#', $body) === 1,
    'Sign-out is a POST form with the form token');
check(str_contains($body, '<strong>Baltimore Schools</strong><small>Teacher portal</small>'), 'Without a verified school label, the top bar shows the district context (A-07 frame)');
check(str_contains($body, '>JE<'), 'The avatar shows initials from the display name');
check(str_contains($body, 'class="ui-state ui-state--denied"'), 'The whole-page state renders in the content slot');
check(strpos($body, 'Skip to main content') < strpos($body, '<aside') && strpos($body, '<header') < strpos($body, '<main'), 'Skip link, then navigation and header, then main');

[, , $body] = fixture('account', '/other/place.php');
check(str_contains($body, 'href="/public/assets/bs2/css/bs2-shell.css"'), 'A script name that does not match the file falls back to the site root');

// ---------- The browser files exist and stay small ----------
foreach (['css/bs2-components.css', 'css/bs2-shell.css', 'js/bs2-shell.js'] as $asset) {
    $size = filesize($root . '/public/assets/bs2/' . $asset);
    check($size !== false && $size < 20000, "$asset exists and is under 20 KB");
}
$css = file_get_contents($root . '/public/assets/bs2/css/bs2-components.css') . file_get_contents($root . '/public/assets/bs2/css/bs2-shell.css');
check(!preg_match('/var\(--bs2-color-/', $css), 'Component and shell styles never read primitive colour tokens');
check(!preg_match('/https?:\/\//', $css . file_get_contents($root . '/public/assets/bs2/js/bs2-shell.js')), 'No outside address in the CSS or JS');

echo PHP_EOL . ($failures === 0 ? 'PASS' : 'FAIL') . " shell_test: $checks checks, $failures failed" . PHP_EOL;
exit($failures === 0 ? 0 : 1);
