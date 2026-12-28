<?php
declare(strict_types=1);

/*
 * Baltimore Schools 2.0: content components of the signed-in portals (library boards 5.x and 6.x),
 * rendered on the server. Styles: css/bs2-portal.css (pass it in shell_start(['css' => …])).
 * Values come from the approved pilot (Principal Dashboard Refined V2) and design system 5.0.1.
 *
 * Every value is plain text and is escaped here. A value that is unknown is passed as null and shown
 * as "Not available": never as 0 (roadmap, functional acceptance of V2-05).
 */

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/components.php';

const BS2_NOT_AVAILABLE = 'Not available';
const BS2_MARKS = [
    'present' => ['Present', 'check'],
    'late' => ['Late', 'clock'],
    'absent' => ['Absent', 'close'],
];

/** A whole number, or "Not available" when it is unknown. */
function bs2_count(?int $value): string
{
    return $value === null ? BS2_NOT_AVAILABLE : number_format($value);
}

/** A share as a whole percentage, or "Not available" when it is unknown. */
function bs2_percent(?float $ratio): string
{
    return $ratio === null ? BS2_NOT_AVAILABLE : (string) round($ratio * 100) . '%';
}

/** A card with a heading. Call ui_card_end() after its content. */
function ui_card_start(array $o): void
{
    $level = max(2, min(3, (int) ($o['level'] ?? 2)));
    $id = isset($o['id']) && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', (string) $o['id']) === 1 ? (string) $o['id'] : null;
    $class = 'ui-card' . (isset($o['class']) ? ' ' . preg_replace('/[^a-z0-9 _-]/', '', (string) $o['class']) : '');
    echo '<section class="' . $class . '"' . ($id !== null ? ' aria-labelledby="' . $id . '-title"' : '') . '>';
    if (isset($o['title'])) {
        echo '<div class="ui-card__head"><div>';
        echo "<h$level class=\"ui-card__title\"" . ($id !== null ? " id=\"$id-title\"" : '') . '>' . bs2_e((string) $o['title']) . "</h$level>";
        if (isset($o['sub']) && $o['sub'] !== '') {
            echo '<p class="ui-card__sub">' . bs2_e((string) $o['sub']) . '</p>';
        }
        echo '</div>';
        if (isset($o['aside']) && is_callable($o['aside'])) {
            echo '<div class="ui-card__aside">';
            $o['aside']();
            echo '</div>';
        }
        echo '</div>';
    }
}

function ui_card_end(): void
{
    echo '</section>';
}

/** Metric card (library 5.2): label, icon tile, value, detail. */
function ui_metric(array $o): void
{
    $tone = in_array($o['tone'] ?? 'neutral', ['neutral', 'warning', 'danger', 'success'], true) ? ($o['tone'] ?? 'neutral') : 'neutral';
    $value = (string) ($o['value'] ?? BS2_NOT_AVAILABLE);
    $unknown = $value === BS2_NOT_AVAILABLE;
    echo '<div class="ui-metric">';
    echo '<p class="ui-metric__label">' . bs2_e((string) ($o['label'] ?? '')) . '</p>';
    if (isset($o['icon'])) {
        echo '<span class="ui-metric__icon ui-metric__icon--' . $tone . '" aria-hidden="true">' . bs2_icon_svg((string) $o['icon']) . '</span>';
    }
    echo '<p class="ui-metric__value' . ($unknown ? ' ui-metric__value--unknown' : '') . '">' . bs2_e($value) . '</p>';
    if (isset($o['detail']) && $o['detail'] !== '') {
        echo '<p class="ui-metric__detail">' . bs2_e((string) $o['detail']) . '</p>';
    }
    echo '</div>';
}

/** The featured metric (dark green card of the pilot). */
function ui_feature_metric(array $o): void
{
    $value = (string) ($o['value'] ?? BS2_NOT_AVAILABLE);
    echo '<div class="ui-feature">';
    echo '<p class="ui-feature__label">' . bs2_e((string) ($o['label'] ?? '')) . '</p>';
    echo '<p class="ui-feature__value' . ($value === BS2_NOT_AVAILABLE ? ' ui-feature__value--unknown' : '') . '">' . bs2_e($value) . '</p>';
    if (isset($o['detail']) && $o['detail'] !== '') {
        echo '<p class="ui-feature__detail">' . bs2_e((string) $o['detail']) . '</p>';
    }
    echo '</div>';
}

/** Meter with a label and a "value of total" text. The ratio null leaves the track empty. */
function ui_meter(array $o): void
{
    $ratio = isset($o['ratio']) && $o['ratio'] !== null ? max(0.0, min(1.0, (float) $o['ratio'])) : null;
    echo '<div class="ui-meter">';
    echo '<p class="ui-meter__head"><span>' . bs2_e((string) ($o['label'] ?? '')) . '</span><strong>' . bs2_e((string) ($o['value'] ?? BS2_NOT_AVAILABLE)) . '</strong></p>';
    echo '<div class="ui-meter__track" aria-hidden="true"><span class="ui-pct-' . ($ratio === null ? 0 : (int) round($ratio * 100)) . '"></span></div>';
    foreach ((array) ($o['notes'] ?? []) as $i => $note) {
        echo '<p class="ui-meter__note' . ($i > 0 ? ' ui-meter__note--small' : '') . '">' . bs2_e((string) $note) . '</p>';
    }
    echo '</div>';
}

/**
 * Column chart (library 5.4) with its table (roadmap: each chart has a table).
 * bars: [['label' => 'Mon', 'name' => 'Monday 7 December', 'ratio' => 0.97|null, 'highlight' => bool], …]
 * The chart is drawn for sighted people; the table carries the same values for everyone.
 */
function ui_column_chart(array $o): void
{
    $bars = array_values((array) ($o['bars'] ?? []));
    $caption = (string) ($o['caption'] ?? 'Chart values');
    echo '<div class="ui-chart" aria-hidden="true"><div class="ui-chart__grid">';
    foreach (['100%', '75%', '50%', '25%', '0%'] as $tick) {
        echo '<span>' . $tick . '</span>';
    }
    echo '</div><div class="ui-chart__bars">';
    foreach ($bars as $bar) {
        $ratio = $bar['ratio'] ?? null;
        $high = !empty($bar['highlight']);
        echo '<div class="ui-chart__col' . ($high ? ' ui-chart__col--exception' : '') . ($ratio === null ? ' ui-chart__col--unknown' : '') . '">';
        echo '<span class="ui-chart__value">' . bs2_e($ratio === null ? '—' : bs2_percent((float) $ratio)) . '</span>';
        echo '<span class="ui-chart__bar ui-pct-' . ($ratio === null ? 0 : (int) round(max(0, min(1, (float) $ratio)) * 100)) . '"></span>';
        echo '<span class="ui-chart__label">' . bs2_e((string) ($bar['label'] ?? '')) . '</span></div>';
    }
    echo '</div></div>';
    if (empty($o['table_visible'])) {
        echo '<table class="bs2-visually-hidden"><caption>' . bs2_e($caption) . '</caption><thead><tr><th scope="col">Day</th><th scope="col">Present or late</th></tr></thead><tbody>';
        foreach ($bars as $bar) {
            $ratio = $bar['ratio'] ?? null;
            echo '<tr><th scope="row">' . bs2_e((string) ($bar['name'] ?? $bar['label'] ?? '')) . '</th><td>'
                . bs2_e($ratio === null ? BS2_NOT_AVAILABLE : bs2_percent((float) $ratio)) . (!empty($bar['highlight']) ? ' (lowest)' : '') . '</td></tr>';
        }
        echo '</tbody></table>';
    }
}

/** Attendance mark chip (library 4.x): Present, Late, Absent; null is "Not marked" (a draft state, D-030). */
function ui_mark(?string $mark): void
{
    if ($mark === null || !isset(BS2_MARKS[$mark])) {
        echo '<span class="ui-mark ui-mark--unmarked"><span>Not marked</span></span>';
        return;
    }
    [$label, $icon] = BS2_MARKS[$mark];
    echo '<span class="ui-mark ui-mark--' . $mark . '">' . bs2_icon_svg($icon, null, 16) . '<span>' . $label . '</span></span>';
}

/** Avatar, name and a second line; the name links when href is given. */
function ui_identity(array $o): void
{
    $name = trim((string) ($o['name'] ?? ''));
    $sub = trim((string) ($o['sub'] ?? ''));
    $text = isset($o['href']) ? '<a href="' . bs2_e(bs2_href((string) $o['href'])) . '">' . bs2_e($name) . '</a>' : bs2_e($name);
    echo '<span class="ui-identity"><span class="bs2-avatar" aria-hidden="true">' . bs2_e(bs2_initials_text($name)) . '</span>'
        . '<span class="ui-identity__text"><strong>' . $text . '</strong>' . ($sub !== '' ? '<small>' . bs2_e($sub) . '</small>' : '') . '</span></span>';
}

/** Two initials from a display name (the shell has the same rule for its avatar). */
function bs2_initials_text(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($words === []) {
        return '';
    }
    $first = mb_substr($words[0], 0, 1, 'UTF-8');
    $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1, 'UTF-8') : '';
    return mb_strtoupper($first . $last, 'UTF-8');
}

/** A row of a side list: title, detail, an optional chip, and a link over the whole row. */
function ui_list_row(array $o): void
{
    $href = isset($o['href']) ? bs2_href((string) $o['href']) : null;
    echo '<li class="ui-list__row">';
    echo $href !== null ? '<a class="ui-list__link" href="' . bs2_e($href) . '">' : '<div class="ui-list__link">';
    echo '<span class="ui-list__text"><strong>' . bs2_e((string) ($o['title'] ?? '')) . '</strong>';
    if (isset($o['detail']) && $o['detail'] !== '') {
        echo '<small>' . bs2_e((string) $o['detail']) . '</small>';
    }
    echo '</span>';
    if (isset($o['status'])) {
        ui_status((array) $o['status']);
    }
    if ($href !== null) {
        echo '<span class="ui-list__chevron" aria-hidden="true">' . bs2_icon_svg('chevron-right', null, 16) . '</span></a>';
    } else {
        echo '</div>';
    }
    echo '</li>';
}

/** Tabs that are links to sub-pages (the record pages). Only tabs with content are passed in. */
function ui_tabs(array $o): void
{
    echo '<nav class="ui-tabs" aria-label="' . bs2_e((string) ($o['label'] ?? 'Sections')) . '"><ul>';
    foreach ((array) ($o['items'] ?? []) as $item) {
        $current = !empty($item['current']);
        echo '<li><a href="' . bs2_e(bs2_href((string) $item['href'])) . '"' . ($current ? ' aria-current="page"' : '') . '>' . bs2_e((string) $item['label']) . '</a></li>';
    }
    echo '</ul></nav>';
}

/** A definition list of facts in a card ("Role · Principal"). Null values read "Not available". */
function ui_facts(array $facts, string $class = ''): void
{
    echo '<dl class="ui-facts' . ($class !== '' ? ' ' . preg_replace('/[^a-z0-9 _-]/', '', $class) : '') . '">';
    foreach ($facts as $label => $value) {
        echo '<div><dt>' . bs2_e((string) $label) . '</dt><dd>' . bs2_e($value === null ? BS2_NOT_AVAILABLE : (string) $value) . '</dd></div>';
    }
    echo '</dl>';
}

/**
 * A dialog for a confirmed action (library 6.4). Rendered open when the page was asked for it
 * (?correct=…), so it works without script; bs2-portal.js turns it into a modal and returns focus.
 */
function ui_dialog_start(array $o): void
{
    $id = preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', (string) ($o['id'] ?? '')) === 1 ? (string) $o['id'] : 'ui-dialog';
    // panel: the 440 px side panel for Create and Edit (library side panel); the caller adds the
    // .ui-sidepanel__form with .ui-sidepanel__body and .ui-sidepanel__actions.
    $panel = !empty($o['panel']);
    echo '<dialog class="ui-dialog' . ($panel ? ' ui-sidepanel' : '') . '" id="' . $id . '" aria-labelledby="' . $id . '-title" open data-bs2-modal'
        . (isset($o['return']) ? ' data-bs2-return="' . bs2_e(bs2_href((string) $o['return'])) . '"' : '') . '>';
    echo '<div class="' . ($panel ? 'ui-sidepanel__head' : 'ui-dialog__head') . '"><h2 class="' . ($panel ? 'ui-sidepanel__title' : 'ui-dialog__title') . '" id="' . $id . '-title">' . bs2_e((string) ($o['title'] ?? '')) . '</h2>';
    if (isset($o['return'])) {
        echo '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e(bs2_href((string) $o['return'])) . '" aria-label="Close">' . bs2_icon_svg('close') . '</a>';
    }
    echo '</div>';
    if (isset($o['text']) && $o['text'] !== '') {
        echo '<p class="ui-dialog__text">' . bs2_e((string) $o['text']) . '</p>';
    }
}

function ui_dialog_end(): void
{
    echo '</dialog>';
}

/** A multi-line text field (library 3.x textarea). */
function ui_textarea(array $o): void
{
    $id = (string) ($o['id'] ?? '');
    if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $id) !== 1) {
        throw new InvalidArgumentException('ui_textarea() needs a valid id.');
    }
    $name = (string) ($o['name'] ?? $id);
    $hint = trim((string) ($o['hint'] ?? ''));
    $error = trim((string) ($o['error'] ?? ''));
    $described = array_filter([$hint !== '' ? "$id-hint" : null, $error !== '' ? "$id-error" : null]);
    echo '<div class="ui-field' . ($error !== '' ? ' ui-field--error' : '') . '">';
    echo '<label class="ui-field__label" for="' . $id . '">' . bs2_e((string) ($o['label'] ?? '')) . '</label>';
    echo '<textarea class="ui-field__control ui-field__control--area" id="' . $id . '" name="' . bs2_e($name) . '"'
        . (isset($o['maxlength']) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '')
        . (isset($o['placeholder']) && $o['placeholder'] !== '' ? ' placeholder="' . bs2_e((string) $o['placeholder']) . '"' : '')
        . (isset($o['autocomplete']) && $o['autocomplete'] !== '' ? ' autocomplete="' . bs2_e((string) $o['autocomplete']) . '"' : '')
        . (!empty($o['required']) ? ' required' : '')
        . ($error !== '' ? ' aria-invalid="true"' : '')
        . ($described !== [] ? ' aria-describedby="' . implode(' ', $described) . '"' : '') . '>'
        . bs2_e((string) ($o['value'] ?? '')) . '</textarea>';
    if ($hint !== '') {
        echo '<p class="ui-field__hint" id="' . $id . '-hint">' . bs2_e($hint) . '</p>';
    }
    if ($error !== '') {
        echo '<p class="ui-field__error" id="' . $id . '-error">' . bs2_e($error) . '</p>';
    }
    echo '</div>';
}

/** Previous and next page links of a list, with the page count. */
function ui_pager(array $o): void
{
    $page = max(1, (int) ($o['page'] ?? 1));
    $pages = max(1, (int) ($o['pages'] ?? 1));
    echo '<nav class="ui-pager" aria-label="Pages"><p>Page ' . $page . ' of ' . $pages . '</p><span>';
    foreach ([['prev', 'chevron-left', 'Previous page', $page > 1], ['next', 'chevron-right', 'Next page', $page < $pages]] as [$key, $icon, $label, $on]) {
        if ($on && isset($o[$key])) {
            echo '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e(bs2_href((string) $o[$key])) . '" aria-label="' . $label . '">' . bs2_icon_svg($icon) . '</a>';
        } else {
            echo '<span class="bs2-icon-btn bs2-icon-btn--plain ui-pager__off" aria-hidden="true">' . bs2_icon_svg($icon) . '</span>';
        }
    }
    echo '</span></nav>';
}

/**
 * Segmented control (library board 3.5): a fieldset with a legend and 2 to 4 radio segments.
 * Arrow keys come from the native radio group. o: name, legend, options [value => label], selected,
 * legend_hidden (when a visible heading already says it).
 */
function ui_segmented(array $o): void
{
    $name = (string) ($o['name'] ?? '');
    $options = (array) ($o['options'] ?? []);
    if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name) !== 1 || count($options) < 2 || count($options) > 4) {
        throw new InvalidArgumentException('ui_segmented() needs a name and 2 to 4 options.');
    }
    $selected = (string) ($o['selected'] ?? '');
    echo '<fieldset class="ui-segmented"><legend' . (!empty($o['legend_hidden']) ? ' class="bs2-visually-hidden"' : '') . '>'
        . bs2_e((string) ($o['legend'] ?? '')) . '</legend><div class="ui-segmented__track">';
    foreach ($options as $value => $label) {
        echo '<label class="ui-segmented__segment"><input type="radio" name="' . bs2_e($name) . '" value="' . bs2_e((string) $value) . '"'
            . ((string) $value === $selected ? ' checked' : '') . '><span>' . bs2_e((string) $label) . '</span></label>';
    }
    echo '</div></fieldset>';
}
