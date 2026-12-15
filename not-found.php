<?php
declare(strict_types=1);
// @public — W-06 Page not found (Batch V2-01). Always answers with HTTP 404.
// .htaccess sends public addresses that do not exist here. Static: no session, no database.

const BS2_PUBLIC_PAGE = true;
require __DIR__ . '/templates/public/site.php';

http_response_code(404);
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
    ps_security_headers();
    exit;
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
