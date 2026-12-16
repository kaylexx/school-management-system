<?php
declare(strict_types=1);

/*
 * Baltimore Schools 2.0: account page wrapper for U-01 to U-07 (V2_SHARED_SHELL_INTERFACE.md §4).
 * Frozen frames: U-01 Sign in 1440 (123:13901) and 390 (123:14047). Brand lockup, one card, help line.
 *
 * account_start([
 *   'title'  => 'Sign in',                 // <title> and the card's h1
 *   'lead'   => 'Use the email address…',  // optional line under the h1
 *   'back'   => ['href' => …, 'label' => 'Back to sign in'] | null,
 *   'alerts' => [ui_alert() values],         // shown under the heading, before the form
 *   'forms'  => true,                       // the page holds a form: CSP form-action 'self'
 *   'help'   => 'Need help? Call the school office on 555-0100.' | null,  // under the card; null hides it
 *   'wide'   => true,                       // 640 px card for the registration forms U-02 and U-03; default 440
 * ]);
 * … fields and buttons from templates/ui/components.php …
 * account_end();
 *
 * The caller sets the status code and does all checks first. Responses are never cached (form tokens).
 */

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../ui/components.php';

/** @var array|null Values of the open account page, for account_end(). */
$GLOBALS['bs2_account_open'] = null;

function account_start(array $o): void
{
    $title = trim((string) ($o['title'] ?? ''));
    if ($title === '') {
        throw new InvalidArgumentException('account_start() needs a title.');
    }
    $GLOBALS['bs2_account_open'] = ['help' => isset($o['help']) ? trim((string) $o['help']) : ''];
    bs2_headers(!empty($o['forms']), true);
    bs2_document_start($title, ['css/bs2-shell.css'], 'bs2-account');
    $back = $o['back'] ?? null;
    $lead = trim((string) ($o['lead'] ?? ''));
    ?>
<div class="bs2-account__page">
  <a class="bs2-lockup" href="<?= bs2_e(bs2_url()) ?>">
    <span class="bs2-tile" aria-hidden="true"><?= bs2_icon_svg('school') ?></span>
    <span class="bs2-lockup__text"><span class="bs2-lockup__name">Baltimore Schools</span><span class="bs2-lockup__portal">School portal</span></span>
    <span class="bs2-visually-hidden">, home page</span>
  </a>
  <main id="main" class="bs2-account__card<?= !empty($o['wide']) ? ' bs2-account__card--wide' : '' ?>" tabindex="-1">
<?php if (is_array($back) && isset($back['href'], $back['label'])): ?>
    <a class="bs2-back" href="<?= bs2_e(bs2_href((string) $back['href'])) ?>"><?= bs2_icon_svg('chevron-left') ?><span><?= bs2_e((string) $back['label']) ?></span></a>
<?php endif; ?>
    <div class="bs2-account__heading">
      <h1 class="bs2-account__title"><?= bs2_e($title) ?></h1>
<?php if ($lead !== ''): ?>
      <p class="bs2-account__lead"><?= bs2_e($lead) ?></p>
<?php endif; ?>
    </div>
<?php foreach (($o['alerts'] ?? []) as $alert) {
        ui_alert((array) $alert);
    } ?>
<?php
}

function account_end(): void
{
    $open = $GLOBALS['bs2_account_open'] ?? null;
    if ($open === null) {
        throw new LogicException('account_end() without account_start().');
    }
    $GLOBALS['bs2_account_open'] = null;
    ?>
  </main>
<?php if ($open['help'] !== ''): ?>
  <p class="bs2-account__help"><?= bs2_e($open['help']) ?></p>
<?php endif; ?>
</div>
<?php
    bs2_document_end();
}
