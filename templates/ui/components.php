<?php
declare(strict_types=1);

/*
 * Baltimore Schools 2.0: library components rendered on the server (V2_SHARED_SHELL_INTERFACE.md §4).
 * Names, states and accessibility follow docs/design-system/COMPONENT_API.md. Styles: css/bs2-components.css.
 *
 * Every value passed in is plain text and is escaped here; no parameter takes HTML.
 * Links are ['href' => …, 'label' => …] pairs whose href the caller built from an allowlisted route.
 * A wrong key value (an unknown variant, kind or icon) is a programming error and throws.
 */

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/base.php';

/** Icons of the library (Figma library page "02 — Iconography"), one file each in icons/ui/. */
const BS2_ICONS = [
    'alert-triangle', 'arrow-down', 'arrow-right', 'arrow-up', 'book', 'bookshelf', 'building', 'calendar',
    'calendar-check', 'chart', 'check', 'check-circle', 'chevron-down', 'chevron-left', 'chevron-right', 'clock',
    'close', 'download', 'edit', 'file-text', 'filter', 'graduation-cap', 'home', 'info', 'key', 'layers', 'lock',
    'logout', 'menu', 'message', 'message-off', 'minus', 'minus-circle', 'more-horizontal', 'note', 'people', 'plus',
    'refresh', 'route', 'school', 'search', 'settings', 'sort', 'table', 'user',
];

const BS2_BUTTON_VARIANTS = ['primary', 'secondary', 'quiet', 'danger'];
const BS2_ALERT_KINDS = ['info' => 'info', 'success' => 'check-circle', 'warning' => 'alert-triangle', 'error' => 'alert-triangle'];
const BS2_STATUS_KINDS = ['neutral' => null, 'info' => 'info', 'success' => 'check', 'warning' => 'alert-triangle', 'error' => 'alert-triangle'];
const BS2_STATE_KINDS = [
    'empty' => 'info', 'no_results' => 'search', 'loading' => 'clock', 'unavailable' => 'info',
    'error' => 'alert-triangle', 'denied' => 'lock', 'not_found' => 'info', 'signed_out' => 'lock',
];
const BS2_FIELD_TYPES = ['text', 'email', 'password', 'tel', 'search', 'url', 'number'];

function bs2_pick(array $values, string $key, string $default): string
{
    $value = array_key_exists($key, $values) && $values[$key] !== null ? (string) $values[$key] : $default;
    return $value;
}

/** The SVG of a library icon, as a string. Decorative unless a label is given. */
function bs2_icon_svg(string $name, ?string $label = null, int $size = 18): string
{
    static $cache = [];
    if (!in_array($name, BS2_ICONS, true)) {
        throw new InvalidArgumentException("Unknown icon: $name");
    }
    if (!isset($cache[$name])) {
        $svg = file_get_contents(BS2_APP_ROOT . '/public/assets/bs2/icons/ui/' . $name . '.svg');
        if ($svg === false || preg_match('#<path d="([A-Za-z0-9 .,-]+)"/>#', $svg, $m) !== 1) {
            throw new RuntimeException("Icon file is missing or changed: $name");
        }
        $round = str_contains($svg, 'stroke-linecap="round"') ? ' stroke-linecap="round" stroke-linejoin="round"' : '';
        $cache[$name] = [$m[1], $round];
    }
    [$d, $round] = $cache[$name];
    $a11y = $label === null || $label === '' ? ' aria-hidden="true" focusable="false"' : ' role="img" aria-label="' . bs2_e($label) . '"';
    return '<svg class="ui-icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65"'
        . $round . $a11y . '><path d="' . $d . '"/></svg>';
}

function ui_icon(array $o): void
{
    echo bs2_icon_svg((string) ($o['name'] ?? ''), isset($o['label']) ? (string) $o['label'] : null, (int) ($o['size'] ?? 18));
}

/** Text field with a visible label. The error replaces the hint and is linked with aria-describedby. */
function ui_field(array $o): void
{
    $id = (string) ($o['id'] ?? '');
    $name = (string) ($o['name'] ?? $id);
    if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $id) !== 1 || $name === '') {
        throw new InvalidArgumentException('ui_field() needs an id made of letters, digits, - and _.');
    }
    $type = bs2_pick($o, 'type', 'text');
    if (!in_array($type, BS2_FIELD_TYPES, true)) {
        throw new InvalidArgumentException("Unknown field type: $type");
    }
    $error = trim((string) ($o['error'] ?? ''));
    $hint = trim((string) ($o['hint'] ?? ''));
    $describedBy = $error !== '' ? $id . '-error' : ($hint !== '' ? $id . '-hint' : '');

    $attrs = ' id="' . bs2_e($id) . '" name="' . bs2_e($name) . '" type="' . $type . '"';
    if (array_key_exists('value', $o) && $o['value'] !== null && $type !== 'password') {
        $attrs .= ' value="' . bs2_e((string) $o['value']) . '"';
    }
    // placeholder is a format hint only, never the label (board 3.3).
    foreach (['autocomplete', 'inputmode', 'pattern', 'placeholder'] as $key) {
        if (isset($o[$key]) && $o[$key] !== '') {
            $attrs .= ' ' . $key . '="' . bs2_e((string) $o[$key]) . '"';
        }
    }
    if (isset($o['maxlength'])) {
        $attrs .= ' maxlength="' . (int) $o['maxlength'] . '"';
    }
    if (!empty($o['required'])) {
        $attrs .= ' required';
    }
    if (!empty($o['disabled'])) {
        $attrs .= ' disabled';
    }
    if (!empty($o['busy'])) {
        $attrs .= ' aria-busy="true"';
    }
    if ($error !== '') {
        $attrs .= ' aria-invalid="true"';
    }
    if ($describedBy !== '') {
        $attrs .= ' aria-describedby="' . bs2_e($describedBy) . '"';
    }
    $class = 'ui-field' . ($error !== '' ? ' ui-field--error' : '') . (!empty($o['code']) ? ' ui-field--code' : '');
    ?>
<div class="<?= $class ?>">
  <label class="ui-field__label" for="<?= bs2_e($id) ?>"><?= bs2_e((string) ($o['label'] ?? '')) ?></label>
  <input class="ui-field__control"<?= $attrs ?>>
<?php if ($error !== ''): ?>
  <p class="ui-field__error" id="<?= bs2_e($id) ?>-error"><?= bs2_icon_svg('alert-triangle', null, 16) ?><span><?= bs2_e($error) ?></span></p>
<?php elseif ($hint !== ''): ?>
  <p class="ui-field__hint" id="<?= bs2_e($id) ?>-hint"><?= bs2_e($hint) ?></p>
<?php endif; ?>
</div>
<?php
}

/** A one-time code field: numeric keypad and the browser's code autofill. Paste is never blocked. */
function ui_code_field(array $o): void
{
    ui_field(array_merge($o, [
        'type' => 'text', 'autocomplete' => 'one-time-code', 'inputmode' => 'numeric', 'code' => true,
    ]));
}

/**
 * Select (board 3.3): a native <select> with the library chevron. options: [value => label, ...].
 * placeholder adds a first, empty choice ("Choose"); with required, the browser refuses it.
 * hint, error, required and disabled work as in ui_field().
 */
function ui_select(array $o): void
{
    $id = (string) ($o['id'] ?? '');
    $name = (string) ($o['name'] ?? $id);
    $options = $o['options'] ?? null;
    if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $id) !== 1 || $name === '' || !is_array($options) || $options === []) {
        throw new InvalidArgumentException('ui_select() needs an id made of letters, digits, - and _, and options.');
    }
    $selected = array_key_exists('selected', $o) && $o['selected'] !== null ? (string) $o['selected'] : null;
    $error = trim((string) ($o['error'] ?? ''));
    $hint = trim((string) ($o['hint'] ?? ''));
    $describedBy = $error !== '' ? $id . '-error' : ($hint !== '' ? $id . '-hint' : '');
    $attrs = ' id="' . bs2_e($id) . '" name="' . bs2_e($name) . '"'
        . (!empty($o['required']) ? ' required' : '') . (!empty($o['disabled']) ? ' disabled' : '')
        . ($error !== '' ? ' aria-invalid="true"' : '') . ($describedBy !== '' ? ' aria-describedby="' . bs2_e($describedBy) . '"' : '');
    $placeholder = trim((string) ($o['placeholder'] ?? ''));
    ?>
<div class="ui-field ui-field--select<?= $error !== '' ? ' ui-field--error' : '' ?>">
  <label class="ui-field__label" for="<?= bs2_e($id) ?>"><?= bs2_e((string) ($o['label'] ?? '')) ?></label>
  <div class="ui-field__select">
    <select class="ui-field__control"<?= $attrs ?>>
<?php if ($placeholder !== ''): ?>
      <option value=""<?= $selected === null || $selected === '' ? ' selected' : '' ?>><?= bs2_e($placeholder) ?></option>
<?php endif; ?>
<?php foreach ($options as $value => $label): ?>
      <option value="<?= bs2_e((string) $value) ?>"<?= $selected === (string) $value ? ' selected' : '' ?>><?= bs2_e((string) $label) ?></option>
<?php endforeach; ?>
    </select>
    <?= bs2_icon_svg('chevron-down', null, 18) ?>
  </div>
<?php if ($error !== ''): ?>
  <p class="ui-field__error" id="<?= bs2_e($id) ?>-error"><?= bs2_icon_svg('alert-triangle', null, 16) ?><span><?= bs2_e($error) ?></span></p>
<?php elseif ($hint !== ''): ?>
  <p class="ui-field__hint" id="<?= bs2_e($id) ?>-hint"><?= bs2_e($hint) ?></p>
<?php endif; ?>
</div>
<?php
}

/**
 * Checkbox (board 3.4): a native checkbox with a 20 px box and the label beside it. The whole label
 * is the target, at least 44 px high, without changing the drawn 22 px line. description, error,
 * checked, required and disabled are optional; value defaults to "1".
 */
function ui_checkbox(array $o): void
{
    $id = (string) ($o['id'] ?? '');
    $name = (string) ($o['name'] ?? $id);
    if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $id) !== 1 || $name === '') {
        throw new InvalidArgumentException('ui_checkbox() needs an id made of letters, digits, - and _.');
    }
    $error = trim((string) ($o['error'] ?? ''));
    $description = trim((string) ($o['description'] ?? ''));
    $ids = array_filter([$description !== '' ? $id . '-description' : '', $error !== '' ? $id . '-error' : '']);
    $attrs = ' id="' . bs2_e($id) . '" name="' . bs2_e($name) . '" value="' . bs2_e((string) ($o['value'] ?? '1')) . '"'
        . (!empty($o['checked']) ? ' checked' : '') . (!empty($o['required']) ? ' required' : '')
        . (!empty($o['disabled']) ? ' disabled' : '') . ($error !== '' ? ' aria-invalid="true"' : '')
        . ($ids !== [] ? ' aria-describedby="' . bs2_e(implode(' ', $ids)) . '"' : '');
    ?>
<div class="ui-check<?= $error !== '' ? ' ui-check--error' : '' ?>">
  <label class="ui-check__label" for="<?= bs2_e($id) ?>">
    <span class="ui-check__box"><input class="ui-check__input" type="checkbox"<?= $attrs ?>><?= bs2_icon_svg('check', null, 16) ?></span>
    <span class="ui-check__text"><?= bs2_e((string) ($o['label'] ?? '')) ?></span>
  </label>
<?php if ($description !== ''): ?>
  <p class="ui-check__description" id="<?= bs2_e($id) ?>-description"><?= bs2_e($description) ?></p>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <p class="ui-field__error" id="<?= bs2_e($id) ?>-error"><?= bs2_icon_svg('alert-triangle', null, 16) ?><span><?= bs2_e($error) ?></span></p>
<?php endif; ?>
</div>
<?php
}

function bs2_button_class(array $o): string
{
    $variant = bs2_pick($o, 'variant', 'primary');
    if (!in_array($variant, BS2_BUTTON_VARIANTS, true)) {
        throw new InvalidArgumentException("Unknown button variant: $variant");
    }
    return 'ui-btn ui-btn--' . $variant . (($o['size'] ?? '') === 'large' ? ' ui-btn--large' : '');
}

function bs2_button_inner(array $o, bool $busy = false): string
{
    $icon = isset($o['icon']) && $o['icon'] !== null ? bs2_icon_svg((string) $o['icon']) : '';
    $spinner = $busy ? '<span class="ui-btn__spinner" aria-hidden="true"></span>' : '';
    return $spinner . $icon . '<span class="ui-btn__label">' . bs2_e((string) ($o['label'] ?? '')) . '</span>';
}

/** A button. Busy keeps the label, shows a spinner and sets aria-busy; it cannot be pressed again. */
function ui_button(array $o): void
{
    $type = bs2_pick($o, 'type', 'submit');
    if (!in_array($type, ['submit', 'button', 'reset'], true)) {
        throw new InvalidArgumentException("Unknown button type: $type");
    }
    $busy = !empty($o['busy']);
    $attrs = ' class="' . bs2_button_class($o) . '" type="' . $type . '"';
    if (isset($o['name']) && $o['name'] !== '') {
        $attrs .= ' name="' . bs2_e((string) $o['name']) . '"';
    }
    if (isset($o['value'])) {
        $attrs .= ' value="' . bs2_e((string) $o['value']) . '"';
    }
    if (!empty($o['disabled'])) {
        $attrs .= ' disabled';
    }
    if ($busy) {
        $attrs .= ' aria-busy="true" aria-disabled="true"';
    }
    echo '<button' . $attrs . '>' . bs2_button_inner($o, $busy) . '</button>';
}

/** A link that looks like a button, for moving to another page. */
function ui_link_button(array $o): void
{
    echo '<a class="' . bs2_button_class($o) . '" href="' . bs2_e(bs2_href((string) ($o['href'] ?? ''))) . '">'
        . bs2_button_inner($o) . '</a>';
}

/** Inline alert. Errors use role="alert"; the other kinds use role="status". */
function ui_alert(array $o): void
{
    $kind = bs2_pick($o, 'kind', 'info');
    if (!array_key_exists($kind, BS2_ALERT_KINDS)) {
        throw new InvalidArgumentException("Unknown alert kind: $kind");
    }
    $id = isset($o['id']) && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', (string) $o['id']) === 1 ? ' id="' . $o['id'] . '"' : '';
    $text = trim((string) ($o['text'] ?? ''));
    ?>
<div class="ui-alert ui-alert--<?= $kind ?>" role="<?= $kind === 'error' ? 'alert' : 'status' ?>"<?= $id ?>>
  <?= bs2_icon_svg(BS2_ALERT_KINDS[$kind]) ?>
  <div class="ui-alert__text">
    <p class="ui-alert__title"><?= bs2_e((string) ($o['title'] ?? '')) ?></p>
<?php if ($text !== ''): ?>
    <p class="ui-alert__detail"><?= bs2_e($text) ?></p>
<?php endif; ?>
  </div>
</div>
<?php
}

/** Status chip: a word always goes with the colour, and an icon for the warning and error kinds. */
function ui_status(array $o): void
{
    $kind = bs2_pick($o, 'kind', 'neutral');
    if (!array_key_exists($kind, BS2_STATUS_KINDS)) {
        throw new InvalidArgumentException("Unknown status kind: $kind");
    }
    // "icon" names an icon for a chip whose kind has none (the neutral chips with an info icon in P-07 and P-08).
    $name = isset($o['icon']) && is_string($o['icon']) ? $o['icon'] : BS2_STATUS_KINDS[$kind];
    $icon = $name !== null ? bs2_icon_svg($name, null, 16) : '';
    echo '<span class="ui-status ui-status--' . $kind . '">' . $icon . '<span>' . bs2_e((string) ($o['label'] ?? '')) . '</span></span>';
}

/**
 * State panel for a part of the page (library 6.3): empty, no results, loading, unavailable, error,
 * no access, not found, signed out. A reference is shown for errors so the office can trace them.
 */
function ui_state(array $o): void
{
    $kind = bs2_pick($o, 'kind', 'empty');
    if (!array_key_exists($kind, BS2_STATE_KINDS)) {
        throw new InvalidArgumentException("Unknown state kind: $kind");
    }
    $level = (int) ($o['heading_level'] ?? 2);
    $level = max(2, min(4, $level));
    $text = trim((string) ($o['text'] ?? ''));
    $reference = trim((string) ($o['reference'] ?? ''));
    $action = $o['action'] ?? null;
    $busy = $kind === 'loading' ? ' aria-busy="true"' : '';
    $role = $kind === 'loading' ? ' role="status"' : '';
    ?>
<section class="ui-state ui-state--<?= str_replace('_', '-', $kind) ?>"<?= $role . $busy ?>>
  <span class="ui-state__icon"><?= bs2_icon_svg(BS2_STATE_KINDS[$kind]) ?></span>
  <h<?= $level ?> class="ui-state__title"><?= bs2_e((string) ($o['title'] ?? '')) ?></h<?= $level ?>>
<?php if ($text !== ''): ?>
  <p class="ui-state__text"><?= bs2_e($text) ?></p>
<?php endif; ?>
<?php if ($reference !== ''): ?>
  <p class="ui-state__reference">Reference: <span><?= bs2_e($reference) ?></span></p>
<?php endif; ?>
<?php if (is_array($action) && isset($action['href'], $action['label'])): ?>
  <div class="ui-state__action"><?php ui_link_button([
      'href' => (string) $action['href'], 'label' => (string) $action['label'],
      'variant' => $kind === 'signed_out' ? 'primary' : 'secondary',
  ]); ?></div>
<?php endif; ?>
</section>
<?php
}

/** A form-token hidden input. The value is opaque: issued and checked by the session service (Codex). */
function ui_csrf_input(string $field, string $token): void
{
    if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $field) !== 1) {
        throw new InvalidArgumentException('Invalid form-token field name.');
    }
    echo '<input type="hidden" name="' . bs2_e($field) . '" value="' . bs2_e($token) . '">';
}
