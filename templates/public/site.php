<?php
declare(strict_types=1);

/*
 * Baltimore Schools 2.0: shared parts of the public website (Batch V2-01).
 * Header, mobile menu, footer, page frame and the list of destinations.
 * Included by index.php (W-01) and not-found.php (W-06). Never served directly:
 * .htaccess denies templates/, and this file stops when it is not included.
 *
 * No session, no database, no outside request. Everything on these pages is static.
 */

if (!defined('BS2_PUBLIC_PAGE')) {
    http_response_code(404);
    exit;
}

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
    // W-02 to W-05 are built in V2-03. Legal pages stay unlinked until their text is approved.
    'help'             => ['path' => 'help.php',                   'enabled' => false],
    'privacy'          => ['path' => 'privacy.php',                'enabled' => false],
    'terms'            => ['path' => 'terms.php',                  'enabled' => false],
    'accessibility'    => ['path' => 'accessibility.php',          'enabled' => false],
];

const BS2_PUBLIC_ACCOUNT_ROUTES = ['parent_account', 'student_account', 'staff_activation'];

/** Path of the site root as the browser sees it, without a trailing slash (e.g. "/pgcps"). */
function ps_base(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($dir, '/');
}

function ps_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
    return ps_base() . '/public/assets/bs2/' . $path;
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
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; font-src 'self'; style-src 'self'; script-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
}

function ps_page_start(string $title, string $description, string $bodyClass = ''): void
{
    ps_security_headers();
    $css = ['css/bs2-tokens.css', 'css/bs2-public-tokens.css', 'css/public-site.css'];
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= ps_e($title) ?></title>
<meta name="description" content="<?= ps_e($description) ?>">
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
      <div class="ps-footer__col">
        <h2 class="ps-display">Contact</h2>
        <!-- Example values from the approved design until the school supplies its own (DR-14). -->
        <p>Phone: 555-0100 (example)</p>
        <p>Email: office@example.test (example)</p>
        <p>Hours: to be confirmed</p>
      </div>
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
