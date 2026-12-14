<?php
declare(strict_types=1);

function pilot_brand(string $role, callable $icon): void
{ ?>
  <div class="brand"><span class="brand-icon"><?= $icon('school') ?></span><div><strong>Baltimore Schools</strong><small><?= $role ?> portal</small></div></div>
<?php }

function pilot_shell_open(string $role, string $name, string $initials, callable $icon, callable $navigation): void
{ ?>
<a class="skip" href="#main">Skip to content</a>
<div class="shell">
  <aside class="sidebar">
    <?php pilot_brand($role,$icon); $navigation(); ?>
  </aside>
  <header class="topbar">
    <button class="outline icon-button menu" id="menu" aria-label="Open navigation" aria-controls="drawer" aria-expanded="false"><?= $icon('menu') ?></button>
    <span class="school-icon"><?= $icon('workspace') ?></span>
    <div class="school"><strong>North Harbor Middle School</strong><small><span class="desktop-only">School workspace</span><span class="compact-only"><?= $role ?> portal</span> &middot; Fictional data</small></div>
    <details class="account">
      <summary aria-label="<?= $name ?>, <?= $role ?>"><span class="avatar"><?= $initials ?></span><span class="account-text"><strong><?= $name ?></strong><small><?= $role ?></small></span><span class="account-arrow"><?= $icon('chevron') ?></span></summary>
      <div class="account-panel"><?= $name ?><br><small><?= $role ?> &middot; Fictional account</small></div>
    </details>
  </header>
  <main id="main" tabindex="-1">
<?php }

function pilot_shell_close(string $role, callable $icon, callable $navigation): void
{ ?>
  </main>
</div>
<dialog id="drawer" aria-label="<?= $role ?> navigation">
  <div class="drawer-heading"><?php pilot_brand($role,$icon); ?>
    <button class="outline icon-button" id="close" aria-label="Close navigation" autofocus><img class="pilot-icon" src="?principal-icon=Close" alt=""></button>
  </div>
  <?php $navigation(); ?>
</dialog>
<script>
const menu = document.getElementById('menu');
const drawer = document.getElementById('drawer');
menu.addEventListener('click', () => {
    drawer.showModal();
    menu.setAttribute('aria-expanded', 'true');
});
document.getElementById('close').addEventListener('click', () => drawer.close());
drawer.addEventListener('close', () => {
    menu.setAttribute('aria-expanded', 'false');
    if (menu.getClientRects().length) menu.focus();
});
drawer.addEventListener('click', event => {
    const bounds=drawer.getBoundingClientRect();
    if (event.target.closest('a') || (event.target===drawer
        && (event.clientX>bounds.right || event.clientX<bounds.left
            || event.clientY>bounds.bottom || event.clientY<bounds.top))) drawer.close();
});
matchMedia('(min-width:1280px)').addEventListener('change', event => {
    if (event.matches && drawer.open) {
        drawer.close();
        document.querySelector('main').focus();
    }
});
</script>
<?php }
