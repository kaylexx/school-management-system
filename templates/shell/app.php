<?php
declare(strict_types=1);

/*
 * Baltimore Schools 2.0: the signed-in shell (V2_SHARED_SHELL_INTERFACE.md §3).
 * Sidebar from 1280 px; below that a 64 px top bar with Menu and a drawer (native <dialog>).
 * Values come from the approved pilot (Principal Dashboard Refined V2) and library boards 4.1–4.5.
 *
 * shell_start([
 *   'title'    => 'Attendance',
 *   'portal'   => 'principal',           // admin | principal | teacher | parent | student
 *   'person'   => ['name' => …, 'role_label' => …, 'school_label' => … | null],
 *   'nav'      => [['label' => 'Daily work', 'items' => [
 *                    ['key' => …, 'label' => …, 'href' => …, 'icon' => …, 'current' => bool, 'count' => int|null]]]],
 *   'home'     => href | null,            // where the brand lockup leads (the portal home)
 *   'sign_out' => ['action' => …, 'csrf_field' => 'csrf', 'csrf_token' => …] | null,
 *   'header'   => ['description' => …, 'actions' => [ui_link_button() values], 'back' => link | null],
 *   'alerts'   => [ui_alert() values],
 *   'density'  => null | 'compact',
 * ]);
 * … content …
 * shell_end();
 *
 * The caller has authenticated, checked the role and scope, read the data and set the status code.
 * Navigation holds only what the person may open; each route still keeps its own guard.
 */

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../ui/components.php';

const BS2_PORTALS = [
    'admin' => 'Administrator portal', 'principal' => 'Principal portal', 'teacher' => 'Teacher portal',
    'parent' => 'Parent portal', 'student' => 'Student portal',
];

$GLOBALS['bs2_shell_open'] = null;

/** Two initials from a display name, for the avatar. */
function bs2_initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($words === []) {
        return '';
    }
    $first = mb_substr($words[0], 0, 1, 'UTF-8');
    $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1, 'UTF-8') : '';
    return mb_strtoupper($first . $last, 'UTF-8');
}

function bs2_lockup(string $portalLabel, ?string $home): void
{
    $inner = '<span class="bs2-tile" aria-hidden="true">' . bs2_icon_svg('school') . '</span>'
        . '<span class="bs2-lockup__text"><span class="bs2-lockup__name">Baltimore Schools</span>'
        . '<span class="bs2-lockup__portal">' . bs2_e($portalLabel) . '</span></span>';
    if ($home !== null) {
        echo '<a class="bs2-lockup" href="' . bs2_e(bs2_href($home)) . '">' . $inner
            . '<span class="bs2-visually-hidden">, home</span></a>';
    } else {
        echo '<span class="bs2-lockup">' . $inner . '</span>';
    }
}

function bs2_shell_nav(array $o, string $idPrefix): void
{
    $portalLabel = BS2_PORTALS[$o['portal']];
    ?>
<nav class="bs2-nav" aria-label="<?= bs2_e($portalLabel) ?> navigation">
<?php foreach (array_values((array) ($o['nav'] ?? [])) as $g => $group): // list indices only: ids stay predictable
        $items = (array) ($group['items'] ?? []);
        if ($items === []) {
            continue;
        }
        $labelId = $idPrefix . '-group-' . (int) $g;
        $label = trim((string) ($group['label'] ?? ''));
        ?>
  <div class="bs2-nav__group">
<?php if ($label !== ''): ?>
    <p class="bs2-nav__label" id="<?= $labelId ?>"><?= bs2_e($label) ?></p>
<?php endif; ?>
    <ul<?= $label !== '' ? ' aria-labelledby="' . $labelId . '"' : '' ?>>
<?php foreach ($items as $item):
            $current = !empty($item['current']);
            $count = isset($item['count']) && $item['count'] !== null ? (int) $item['count'] : null;
            $icon = isset($item['icon']) && $item['icon'] !== null ? bs2_icon_svg((string) $item['icon']) : '';
            ?>
      <li><a class="bs2-nav__item" href="<?= bs2_e(bs2_href((string) ($item['href'] ?? ''))) ?>"<?= $current ? ' aria-current="page"' : '' ?>><?= $icon ?><span class="bs2-nav__text" data-label="<?= bs2_e((string) ($item['label'] ?? '')) ?>"><?= bs2_e((string) ($item['label'] ?? '')) ?></span><?php if ($count !== null): ?><span class="bs2-nav__count"><?= $count ?></span><?php endif; ?></a></li>
<?php endforeach; ?>
    </ul>
  </div>
<?php endforeach; ?>
</nav>
<?php
    $out = $o['sign_out'] ?? null;
    if (is_array($out) && isset($out['action'], $out['csrf_token'])): ?>
<form class="bs2-signout" method="post" action="<?= bs2_e(bs2_href((string) $out['action'])) ?>">
  <?php ui_csrf_input((string) ($out['csrf_field'] ?? 'csrf'), (string) $out['csrf_token']); ?>
  <button class="bs2-nav__item" type="submit"><?= bs2_icon_svg('logout') ?><span class="bs2-nav__text">Sign out</span></button>
</form>
<?php endif;
}

function shell_start(array $o): void
{
    $title = trim((string) ($o['title'] ?? ''));
    $portal = (string) ($o['portal'] ?? '');
    if ($title === '' || !array_key_exists($portal, BS2_PORTALS)) {
        throw new InvalidArgumentException('shell_start() needs a title and a known portal.');
    }
    $o['portal'] = $portal;
    $GLOBALS['bs2_shell_open'] = $o;
    $portalLabel = BS2_PORTALS[$portal];
    $person = (array) ($o['person'] ?? []);
    $name = trim((string) ($person['name'] ?? ''));
    $role = trim((string) ($person['role_label'] ?? ''));
    $school = trim((string) ($person['school_label'] ?? ''));
    $home = isset($o['home']) && $o['home'] !== null ? (string) $o['home'] : null;
    $header = (array) ($o['header'] ?? []);
    $description = trim((string) ($header['description'] ?? ''));
    $back = $header['back'] ?? null;
    $actions = (array) ($header['actions'] ?? []);
    $hasForm = is_array($o['sign_out'] ?? null);
    $density = ($o['density'] ?? null) === 'compact' ? 'compact' : null;

    bs2_headers($hasForm, true);
    bs2_document_start($title, ['css/bs2-shell.css'], 'bs2-app bs2-app--' . $portal, $density);
    ?>
<div class="bs2-shell">
  <aside class="bs2-sidebar">
    <?php bs2_lockup($portalLabel, $home); ?>
    <?php bs2_shell_nav($o, 'bs2-side'); ?>
  </aside>
  <header class="bs2-topbar">
    <button class="bs2-icon-btn bs2-menu-btn" type="button" aria-label="Open navigation" aria-controls="bs2-drawer" aria-expanded="false" data-bs2-drawer-open><?= bs2_icon_svg('menu') ?></button>
    <div class="bs2-context">
<?php if ($school !== ''): ?>
      <span class="bs2-tile bs2-tile--neutral bs2-wide-only" aria-hidden="true"><?= bs2_icon_svg('school') ?></span>
      <p class="bs2-context__text"><strong><?= bs2_e($school) ?></strong><small><span class="bs2-wide-only">School workspace</span><span class="bs2-narrow-only"><?= bs2_e($portalLabel) ?></span></small></p>
<?php else: ?>
      <p class="bs2-context__text"><strong><?= bs2_e($portalLabel) ?></strong></p>
<?php endif; ?>
    </div>
<?php if ($name !== ''): ?>
    <details class="bs2-account-chip">
      <summary aria-label="<?= bs2_e($name . ($role !== '' ? ', ' . $role : '')) ?>">
        <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials($name)) ?></span>
        <span class="bs2-account-chip__text bs2-wide-only"><strong><?= bs2_e($name) ?></strong><?php if ($role !== ''): ?><small><?= bs2_e($role) ?></small><?php endif; ?></span>
        <span class="bs2-account-chip__arrow bs2-wide-only"><?= bs2_icon_svg('chevron-down') ?></span>
      </summary>
      <div class="bs2-account-chip__panel">
        <p><strong><?= bs2_e($name) ?></strong></p>
        <p><?= bs2_e(implode(' · ', array_filter([$role, $school]))) ?></p>
      </div>
    </details>
<?php endif; ?>
  </header>
  <main id="main" class="bs2-main" tabindex="-1">
    <div class="bs2-page-header">
<?php if (is_array($back) && isset($back['href'], $back['label'])): ?>
      <a class="bs2-back" href="<?= bs2_e(bs2_href((string) $back['href'])) ?>"><?= bs2_icon_svg('chevron-left') ?><span><?= bs2_e((string) $back['label']) ?></span></a>
<?php endif; ?>
      <div class="bs2-page-header__row">
        <div class="bs2-page-header__text">
          <h1 class="bs2-page-title"><?= bs2_e($title) ?></h1>
<?php if ($description !== ''): ?>
          <p class="bs2-page-header__description"><?= bs2_e($description) ?></p>
<?php endif; ?>
        </div>
<?php if ($actions !== []): ?>
        <div class="bs2-page-header__actions">
<?php foreach ($actions as $action) {
            ui_link_button((array) $action);
        } ?>
        </div>
<?php endif; ?>
      </div>
    </div>
<?php if (($o['alerts'] ?? []) !== []): ?>
    <div class="bs2-alerts">
<?php foreach ($o['alerts'] as $alert) {
            ui_alert((array) $alert);
        } ?>
    </div>
<?php endif; ?>
<?php
}

/** A whole-page state in the content slot. The caller has already set 403, 404, 500 or 200. */
function shell_state(array $o): void
{
    $kind = (string) ($o['kind'] ?? '');
    if (!in_array($kind, ['unavailable', 'denied', 'not_found', 'error', 'empty'], true)) {
        throw new InvalidArgumentException("Unknown page state: $kind");
    }
    echo '<div class="bs2-page-state">';
    ui_state($o);
    echo '</div>';
}

function shell_end(): void
{
    $o = $GLOBALS['bs2_shell_open'] ?? null;
    if ($o === null) {
        throw new LogicException('shell_end() without shell_start().');
    }
    $GLOBALS['bs2_shell_open'] = null;
    $home = isset($o['home']) && $o['home'] !== null ? (string) $o['home'] : null;
    ?>
  </main>
</div>
<dialog class="bs2-drawer" id="bs2-drawer" aria-label="Navigation">
  <div class="bs2-drawer__top">
    <?php bs2_lockup(BS2_PORTALS[$o['portal']], $home); ?>
    <button class="bs2-icon-btn bs2-icon-btn--plain" type="button" aria-label="Close navigation" data-bs2-drawer-close><?= bs2_icon_svg('close') ?></button>
  </div>
  <?php bs2_shell_nav($o, 'bs2-drawer'); ?>
</dialog>
<?php
    bs2_document_end();
}
