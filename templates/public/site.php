<?php
declare(strict_types=1);

/*
 * Baltimore Schools 2.0: shared parts of the public website (Batch V2-01).
 * Header, mobile menu, footer, page frame, contact details and the list of destinations.
 * Included by index.php (W-01), not-found.php (W-06) and, from V2-03, help.php (W-02), privacy.php (W-03),
 * terms.php (W-04) and accessibility.php (W-05). Never served directly: .htaccess denies templates/,
 * and this file stops when it is not included.
 * Escaping, addresses and headers come from the shared helpers in templates/ui/base.php (V2-03).
 *
 * No session, no database, no outside request. Everything on these pages is static.
 */

if (!defined('BS2_PUBLIC_PAGE')) {
    http_response_code(404);
    exit;
}
if (!defined('BS2_TEMPLATE')) {
    define('BS2_TEMPLATE', true);
}
require_once __DIR__ . '/../ui/base.php';

/**
 * Pages outside the public website. A destination that is not enabled is left out everywhere,
 * never shown as a disabled link (handoff: "Leave out a page that cannot be opened").
 * Enable a destination only in the batch that accepts it, after its review.
 */
const BS2_PUBLIC_DESTINATIONS = [
    // U-01, existing sign-in entry. The only account page linked in V2-01 (V2-01 assignment).
    'sign_in'          => ['path' => 'portal/index.php',          'enabled' => true],
    // U-02, U-03, U-06: registration and activation stay gated until V2-02 (PR-03).
    'parent_account'   => ['path' => 'portal/parent_register.php', 'enabled' => false],
    'student_account'  => ['path' => 'portal/student_enroll.php',  'enabled' => false],
    'staff_activation' => ['path' => 'portal/staff_activate.php',  'enabled' => false],
    // U-07: recovery stays gated until V2-02 and V2-11 (PR-04, PR-07).
    'staff_recovery'   => ['path' => 'portal/staff_recover.php',   'enabled' => false],
    // U-04/U-05: "Enter a code from an email" on W-02. Address agreed in V2_SHARED_SHELL_INTERFACE.md §7;
    // stays gated until Codex's V2-02 verification pages are accepted.
    'email_code'       => ['path' => 'portal/verify_email.php',    'enabled' => false],
    // W-02 Help (V2-03). Its account links follow the destinations above, so it may be linked now.
    'help'             => ['path' => 'help.php',                   'enabled' => true],
    // W-03 to W-05 are built in V2-03 with draft text. They stay unlinked until the text is approved
    // (DR-13, W-05 test results), and answer only in the local environment (ps_draft_page()).
    'privacy'          => ['path' => 'privacy.php',                'enabled' => false],
    'terms'            => ['path' => 'terms.php',                  'enabled' => false],
    'accessibility'    => ['path' => 'accessibility.php',          'enabled' => false],
];

const BS2_PUBLIC_ACCOUNT_ROUTES = ['parent_account', 'student_account', 'staff_activation'];

/** Path of the site root as the browser sees it, without a trailing slash (e.g. "/pgcps"). */
function ps_base(): string
{
    return bs2_base();
}

function ps_e(string $value): string
{
    return bs2_e($value);
}

/** URL of an enabled destination, or null when it is gated. */
function ps_url(string $key): ?string
{
    $d = BS2_PUBLIC_DESTINATIONS[$key] ?? null;
    if ($d === null || $d['enabled'] !== true) {
        return null;
    }
    return ps_base() . '/' . $d['path'];
}

function ps_asset(string $path): string
{
    return bs2_asset($path);
}

/** Value of the contact details that is shown while the school has not given it. */
const BS2_CONTACT_PENDING = 'To be confirmed';

/**
 * Contact details of the school office (DR-14): config/public_contact.php, or a local copy
 * config/public_contact.local.php that git ignores. An empty value hides its line everywhere.
 * While 'example' is true, every page says that the details are examples.
 * $replace is for tests in the same PHP process only; no request value ever reaches it.
 */
function ps_contact(?array $replace = null): array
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

/** A photo in a fixed box. Width and height are the file's own size; the box decides the shape. */
function ps_photo(string $file, string $alt, int $w, int $h, string $class = '', bool $eager = false): void
{
    echo '<div class="ps-photo' . ($class !== '' ? ' ' . ps_e($class) : '') . '">'
        . '<img src="' . ps_e(ps_asset('img/' . $file)) . '" alt="' . ps_e($alt) . '" width="' . $w . '" height="' . $h . '"'
        . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async"></div>';
}

/** Section label above a heading. Not a heading itself; the icon is decoration. */
function ps_label(string $icon, string $text): void
{
    echo '<p class="ps-label"><img src="' . ps_e(ps_asset('icons/' . $icon)) . '" alt="" width="16" height="16">' . ps_e($text) . '</p>';
}

/** Public pages answer GET and HEAD only. */
function ps_methods(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        http_response_code(405);
        header('Allow: GET, HEAD');
        exit;
    }
}

/** True when at least one way to get an account is enabled. */
function ps_accounts_open(): bool
{
    foreach (BS2_PUBLIC_ACCOUNT_ROUTES as $key) {
        if (ps_url($key) !== null) {
            return true;
        }
    }
    return false;
}

/** Home page sections. On the home page they are in-page links; elsewhere they lead to the home page. */
function ps_sections(bool $onHome): array
{
    $prefix = $onHome ? '' : ps_base() . '/';
    $items = [
        ['About', $prefix . '#about'],
        ['What you can do', $prefix . '#what-you-can-do'],
    ];
    if (ps_accounts_open()) {
        $items[] = ['Accounts', $prefix . '#accounts'];
    }
    $items[] = ['Questions', $prefix . '#questions'];
    if (($help = ps_url('help')) !== null) {
        $items[] = ['Help', $help];
    }
    return $items;
}

function ps_security_headers(): void
{
    bs2_headers(false, false);
}

/** Loads the shared visual components (one implementation for the public site and the portals). */
function ps_components(): void
{
    require_once BS2_APP_ROOT . '/templates/ui/components.php';
}

/**
 * Draft pages (W-03 to W-05) answer only in the local environment and only to this computer, until
 * their text is approved and their destination is enabled. Anywhere else they are page not found.
 * Reads the environment through portal/lib/config.php, which starts no session and no database.
 */
function ps_draft_allowed(): bool
{
    require_once BS2_APP_ROOT . '/portal/lib/config.php';
    $client = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return config('app.env') === 'local' && in_array($client, ['127.0.0.1', '::1'], true);
}

/** Dark title band under the solid header (W-02 to W-05): one h1 and its lead line. */
function ps_title_band(string $title, string $lead): void
{
    ?>
<div class="ps-titleband ps-on-dark">
  <div class="ps-wrap ps-titleband__text">
    <h1 class="ps-titleband__title ps-display"><?= ps_e($title) ?></h1>
    <p class="ps-lead"><?= ps_e($lead) ?></p>
  </div>
</div>
<?php
}

/**
 * Page frame. $components loads the shared library styles (bs2-components.css) for pages that use
 * templates/ui/components.php, such as the inline alert; public-site.css still comes last.
 * $noindex keeps draft pages out of search engines.
 */
function ps_page_start(string $title, string $description, string $bodyClass = '', bool $components = false, bool $noindex = false): void
{
    ps_security_headers();
    $css = ['css/bs2-tokens.css', 'css/bs2-public-tokens.css'];
    if ($components) {
        $css[] = 'css/bs2-components.css';
    }
    $css[] = 'css/public-site.css';
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= ps_e($title) ?></title>
<meta name="description" content="<?= ps_e($description) ?>">
<?php if ($noindex): ?>
<meta name="robots" content="noindex">
<?php endif; ?>
<link rel="preload" href="<?= ps_e(ps_asset('fonts/Inter-4.1.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= ps_e(ps_asset('fonts/Bricolage-5.2.5-full.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php foreach ($css as $file): ?>
<link rel="stylesheet" href="<?= ps_e(ps_asset($file)) ?>">
<?php endforeach; ?>
<script src="<?= ps_e(ps_asset('js/public-site.js')) ?>" defer></script>
</head>
<body<?= $bodyClass !== '' ? ' class="' . ps_e($bodyClass) . '"' : '' ?>>
<a class="ps-skip" href="#main">Skip to main content</a>
<?php
}

function ps_page_end(): void
{
    echo "</body>\n</html>\n";
}

function ps_logo(bool $link): void
{
    $inner = '<span class="ps-logo__tile"><img src="' . ps_e(ps_asset('icons/school-on-dark.svg')) . '" alt="" width="20" height="20"></span>'
        . '<span class="ps-display">Baltimore Schools</span>';
    if ($link) {
        echo '<a class="ps-logo" href="' . ps_e(ps_base() . '/') . '">' . $inner . '<span class="ps-visually-hidden">, home page</span></a>';
    } else {
        echo '<span class="ps-logo">' . $inner . '</span>';
    }
}

/** Public header with the main navigation and, below 1024, the Menu button and mobile menu. */
function ps_header(bool $onHome, bool $solid): void
{
    $signIn = ps_url('sign_in');
    $sections = ps_sections($onHome);
    ?>
<header class="ps-header ps-on-dark<?= $solid ? ' ps-header--solid' : ' ps-header--overlay' ?>">
  <div class="ps-wrap ps-header__bar">
    <?php ps_logo(true); ?>
    <nav class="ps-nav" aria-label="Main">
      <ul>
<?php foreach ($sections as [$label, $href]): ?>
        <li><a class="ps-nav__link" href="<?= ps_e($href) ?>"><?= ps_e($label) ?></a></li>
<?php endforeach; ?>
<?php if ($signIn !== null): ?>
        <li><a class="ps-btn ps-btn--on-dark" href="<?= ps_e($signIn) ?>">Sign in</a></li>
<?php endif; ?>
      </ul>
    </nav>
    <button class="ps-menu-button" type="button" aria-haspopup="dialog" aria-controls="ps-menu" data-ps-menu-open>
      <img src="<?= ps_e(ps_asset('icons/menu.svg')) ?>" alt="" width="20" height="20">Menu
    </button>
  </div>
  <dialog class="ps-menu ps-on-dark" id="ps-menu" aria-label="Menu">
    <div class="ps-menu__inner">
      <div class="ps-menu__top">
        <?php ps_logo(false); ?>
        <button class="ps-menu-button" type="button" data-ps-menu-close>
          <img src="<?= ps_e(ps_asset('icons/close.svg')) ?>" alt="" width="20" height="20">Close
        </button>
      </div>
      <nav class="ps-menu__links" aria-label="Main">
        <ul>
<?php foreach ($sections as [$label, $href]): ?>
          <li><a href="<?= ps_e($href) ?>" data-ps-menu-link><?= ps_e($label) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
      <div class="ps-menu__actions">
<?php if ($signIn !== null): ?>
        <a class="ps-btn ps-btn--secondary" href="<?= ps_e($signIn) ?>">Sign in</a>
<?php endif; ?>
<?php if (ps_accounts_open()): ?>
        <a class="ps-btn ps-btn--on-dark" href="<?= ps_e(($onHome ? '' : ps_base() . '/') . '#accounts') ?>" data-ps-menu-link>Get an account</a>
<?php endif; ?>
      </div>
    </div>
  </dialog>
</header>
<?php
}

function ps_footer(bool $onHome): void
{
    $prefix = $onHome ? '' : ps_base() . '/';
    $website = [['About', $prefix . '#about'], ['What you can do', $prefix . '#what-you-can-do'], ['Questions', $prefix . '#questions']];
    if (($help = ps_url('help')) !== null) {
        $website[] = ['Help', $help];
    }
    $accounts = [];
    foreach ([
        'sign_in' => 'Sign in',
        'parent_account' => 'Parent account',
        'student_account' => 'Student account',
        'staff_activation' => 'Activate staff account',
        'staff_recovery' => 'Reset staff password',
    ] as $key => $label) {
        if (($url = ps_url($key)) !== null) {
            $accounts[] = [$label, $url];
        }
    }
    // Footer contact lines (DR-14). Example values say so; an empty value leaves its line out.
    $contact = ps_contact();
    $suffix = $contact['example'] ? ' (example)' : '';
    $contactLines = [];
    if ($contact['phone'] !== '') {
        $contactLines[] = 'Phone: ' . $contact['phone'] . $suffix;
    }
    if ($contact['email'] !== '') {
        $contactLines[] = 'Email: ' . $contact['email'] . $suffix;
    }
    if ($contact['hours'] !== '') {
        $contactLines[] = 'Hours: ' . ($contact['hours'] === BS2_CONTACT_PENDING ? 'to be confirmed' : $contact['hours']);
    }
    $legal = [];
    foreach (['privacy' => 'Privacy notice', 'terms' => 'Terms of use', 'accessibility' => 'Accessibility'] as $key => $label) {
        if (($url = ps_url($key)) !== null) {
            $legal[] = [$label, $url];
        }
    }
    ?>
<footer class="ps-footer ps-on-dark">
  <div class="ps-wrap">
    <div class="ps-footer__cols">
      <div class="ps-footer__about">
        <?php ps_logo(false); ?>
        <p>One clear place for the school day.</p>
      </div>
      <nav class="ps-footer__col" aria-labelledby="ps-footer-website">
        <h2 id="ps-footer-website" class="ps-display">Website</h2>
        <ul>
<?php foreach ($website as [$label, $href]): ?>
          <li><a href="<?= ps_e($href) ?>"><?= ps_e($label) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
<?php if ($accounts !== []): ?>
      <nav class="ps-footer__col" aria-labelledby="ps-footer-accounts">
        <h2 id="ps-footer-accounts" class="ps-display">Accounts</h2>
        <ul>
<?php foreach ($accounts as [$label, $href]): ?>
          <li><a href="<?= ps_e($href) ?>"><?= ps_e($label) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
<?php endif; ?>
<?php if ($contactLines !== []): ?>
      <div class="ps-footer__col">
        <h2 class="ps-display">Contact</h2>
<?php foreach ($contactLines as $line): ?>
        <p><?= ps_e($line) ?></p>
<?php endforeach; ?>
      </div>
<?php endif; ?>
    </div>
    <hr class="ps-footer__rule">
    <div class="ps-footer__bottom">
<?php if ($legal !== []): ?>
      <ul class="ps-footer__legal">
<?php foreach ($legal as [$label, $href]): ?>
        <li><a href="<?= ps_e($href) ?>"><?= ps_e($label) ?></a></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
      <p>© 2026 Baltimore Schools</p>
    </div>
  </div>
</footer>
<?php
}

/**
 * W-06 Page not found, always with HTTP 404. Used by not-found.php and by the draft pages (W-03 to W-05)
 * outside the local environment, so that they look like any address that does not exist.
 */
function ps_not_found(): void
{
    http_response_code(404);
    header('Cache-Control: no-store');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        ps_security_headers();
        return;
    }

    $help = ps_url('help');

    ps_page_start(
        'Page not found: Baltimore Schools',
        'We cannot find this page.',
        'ps-notfound'
    );
    ps_header(false, true);
    ?>
<main id="main" tabindex="-1">
  <div class="ps-wrap ps-notfound__message ps-on-dark">
    <h1 class="ps-notfound__title ps-display">We cannot find this page</h1>
    <p class="ps-lead">The address may be wrong, or the page has moved.</p>
    <div class="ps-actions ps-actions--stack">
      <a class="ps-btn ps-btn--secondary" href="<?= ps_e(ps_base() . '/') ?>">Go to the homepage</a>
<?php if ($help !== null): ?>
      <a class="ps-btn ps-btn--on-dark" href="<?= ps_e($help) ?>">Open Help</a>
<?php endif; ?>
    </div>
  </div>
</main>
<?php
    ps_footer(false);
    ps_page_end();
}

/**
 * Draft document page (W-03 to W-05): title band, "On this page" and a reading column.
 * $sections: [id, heading, [paragraph, ...]]. A paragraph in square brackets is text that the school,
 * a lawyer or a test must still supply; it is shown in the warning ink so nobody mistakes it for policy.
 * Outside the local environment the page is page not found, and it is never linked (BS2_PUBLIC_DESTINATIONS).
 */
function ps_document(string $title, string $lead, array $alert, array $sections): void
{
    ps_methods();
    if (!ps_draft_allowed()) {
        ps_not_found();
        return;
    }
    ps_components();
    header('Cache-Control: no-store');
    ps_page_start($title . ': Baltimore Schools', $lead, '', true, true);
    ps_header(false, true);
    ?>
<main id="main" tabindex="-1">
<?php ps_title_band($title, $lead); ?>
  <div class="ps-section">
    <div class="ps-wrap ps-document">
      <nav class="ps-document__toc" aria-labelledby="ps-toc-title">
        <h2 id="ps-toc-title" class="ps-display">On this page</h2>
        <ul>
<?php foreach ($sections as [$id, $heading]): ?>
          <li><a href="#<?= ps_e($id) ?>"><?= ps_e($heading) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
      <div class="ps-document__text">
        <?php ui_alert(['kind' => 'warning', 'title' => $alert[0], 'text' => $alert[1]]); ?>
<?php foreach ($sections as [$id, $heading, $paragraphs]): ?>
        <section id="<?= ps_e($id) ?>" class="ps-document__section" aria-labelledby="<?= ps_e($id) ?>-title">
          <h2 id="<?= ps_e($id) ?>-title" class="ps-display"><?= ps_e($heading) ?></h2>
<?php foreach ($paragraphs as $text): ?>
          <p<?= str_starts_with($text, '[') ? ' class="ps-pending"' : '' ?>><?= ps_e($text) ?></p>
<?php endforeach; ?>
        </section>
<?php endforeach; ?>
      </div>
    </div>
  </div>
</main>
<?php
    ps_footer(false);
    ps_page_end();
}
