# Component API: Core and Navigation

This is the design contract for the 33 Phase 2 components. It tells Codex which element, states and tokens each component needs. **Nothing here is implemented in the application yet**, and the Phase 2 components are waiting for owner review.

- Figma library: [`ztCormP5f8byyaVkJV1GZ2`](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2), pages 03, 04 and 06
- Tokens: [tokens/bs2-tokens.css](tokens/bs2-tokens.css) and [tokens/bs2-tokens.json](tokens/bs2-tokens.json)
- Pictures of every state: [previews/phase-2/](previews/phase-2/)

The `<Name prop>` notation on the Figma boards is shorthand for parameters. It does not ask for a JavaScript framework; a PHP partial that takes the same parameters is fine. File names, class names and partial structure are Codex's choice.

## Rules for every component

| Rule | Detail |
|---|---|
| Tokens | Read `--bs2-component-*` first, then semantic tokens. Do not use primitives such as `--bs2-color-brand-800` in components. |
| Focus | Use `:focus-visible` with `box-shadow: var(--bs2-focus-ring-style)`. `--bs2-focus-ring` is only the colour. Inside containers that clip, draw the ring inside the item. Keep a transparent `outline` so the ring appears in forced-colours mode. |
| Density | Set `data-density="compact"` on the container of a desktop data view. The CSS applies it only from 1280 px, so touch layouts keep 44 px controls (CR-05). |
| Targets | 44 × 44 px on touch layouts. Where the drawing is smaller (checkbox 20, switch 24, navigation item 42), extend the clickable area without changing the drawing. |
| Disabled | Use the native `disabled` attribute. Explain nearby why an action is unavailable. |
| Motion | `--bs2-motion-fast` for hover, `--bs2-motion-interaction-duration` for state changes, `--bs2-motion-slow` for the drawer. Reduced motion is already handled in the CSS. |
| Status | Colour never carries meaning alone. Every status has a word. |
| Icons | Inline SVG, `viewBox="0 0 24 24"`, stroke 1.65 with `currentColor`, `aria-hidden="true"`. Icon-only buttons need `aria-label`. |

## Core components

### Button and Icon button
Board [3.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=52-175), [3.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=52-940)

| | |
|---|---|
| Parameters | `hierarchy`: primary, secondary, tertiary, destructive (Icon button has no destructive). `size`: medium, large. `label`, `iconStart`, `iconEnd`, `loading`, `disabled`, `type`. |
| Element | `<button type="button">` or `type="submit"`. Use `<a>` when it goes to a page. |
| States | Default, hover, pressed, focus, disabled, loading (Icon button has no loading state) |
| Loading | Keep the label and width, show the spinner, set `aria-busy="true"` and ignore repeat clicks. |
| Tokens | `--bs2-component-button-height`, `-large-height`, `-radius`, `-primary-*`, `-secondary-*`, `-destructive-*`; `--bs2-text-link` for tertiary; `--bs2-type-action-button` |
| Long labels | Set `max-width: 100%` and let the label end with an ellipsis. Keep labels under about 40 characters so nothing is cut at 320 px. In Figma, a longer label overflows a narrow container instead of truncating. |

### Text input, Search input and Textarea
Board [3.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=53-500)

| | |
|---|---|
| Parameters | `label` (required), `value`, `placeholder`, `helper`, `error`, `iconStart`, `iconEnd`, `disabled`, `readonly`, `required` |
| Element | `<label for>` with `<input>` or `<textarea>`. Search uses `type="search"`. |
| Error | `aria-invalid="true"`; the message replaces the helper and is linked with `aria-describedby`. |
| Search clear | A `<button aria-label="Clear search">`, shown only when there is text. Focus returns to the input. |
| States | Text input: default, hover, focus, error, disabled, read-only. Search: default, hover, focus, disabled. Textarea: default, focus, error, disabled. |
| Tokens | `--bs2-component-field-*`; gap `--bs2-space-inline-icon`; inset `--bs2-space-inset-m` |

### Select
Board [3.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=53-500)

| | |
|---|---|
| Parameters | As Text input, plus `options` and `selected` |
| Element | Native `<select>` first. Build a custom listbox only if a screen needs one. |
| States | Default, hover, focus, open, error, disabled. The open drawing applies to a custom listbox. |

### Checkbox, Radio and Switch
Board [3.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=53-1311)

| | |
|---|---|
| Parameters | `label`, `description`, `checked`, `disabled`; Checkbox also has `indeterminate` |
| Element | `<input type="checkbox">`, `<input type="radio">`; Switch is `<input type="checkbox" role="switch">` |
| Groups | `<fieldset>` with `<legend>` |
| Use | Switch only when the change applies immediately. In a form with a Save button, use Checkbox. |
| Tokens | `--bs2-component-selection-control-size`, `--bs2-component-switch-width`, `-height`, `-inset`; off outline `--bs2-border-strong` |

### Segmented control
Board [3.5](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=53-1881)

| | |
|---|---|
| Parameters | `legend`, `options` (2 to 4), `selected` |
| Element | `<fieldset>`, `<legend>` and radio inputs. Arrow keys come from the native radio group. |
| Note | This is not the attendance status control. That is a Phase 4 component with only Present, Absent and Late, where Unmarked is a draft state (D-030). |

### Badge, Status chip and Tag
Board [3.6](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=54-1184)

| Component | Parameters | Element |
|---|---|---|
| Badge | `count`, `tone`: neutral, brand, danger | `<span>` with hidden text that says what is counted, such as "3 unread messages" |
| Status chip | `tone`: neutral, info, success, warning, danger, present, absent, late, unmarked | `<span>`. Each tone has its own word. There is no Excused tone. |
| Tag | `label`, `removable`, `disabled` | `<span>` with `<button aria-label="Remove {label}">` |

Tokens: `--bs2-component-badge-height`, `--bs2-component-chip-height`, `--bs2-feedback-*`, `--bs2-attendance-*`.

### Avatar
Board [3.7](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=54-1507)

Parameters: `name`, `size` (s 24, m 34, l 44), `content` (initials, icon). The avatar is decorative when the name is beside it, so use `aria-hidden="true"`. There is no photo variant. Tokens: `--bs2-component-avatar-size-*`.

### Tooltip, Menu and Menu item
Board [6.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=54-1703)

| | |
|---|---|
| Tooltip | `text`, `placement` (top, bottom, left, right). `role="tooltip"` linked with `aria-describedby`. Opens on hover and focus, stays open while hovered, and closes with Escape. Never the only place for essential information. |
| Menu | The trigger has `aria-haspopup="menu"` and `aria-expanded`. The list is `role="menu"`. Arrow keys move, Home and End jump, Escape closes and returns focus to the trigger. |
| Menu item | `label`, `icon`, `tone` (default, destructive), `selected`, `disabled`. `role="menuitem"`, or `menuitemradio` with `aria-checked` for a choice. |
| Tokens | `--bs2-elevation-overlay`, `--bs2-component-tooltip-fill`, `-max-width`, `--bs2-component-menu-min-width` |

### Spinner
Used inside a loading Button. It is decorative; the button carries `aria-busy`.

## Navigation components

### Navigation item and Navigation group
Board [4.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=55-542)

| | |
|---|---|
| Item parameters | `href`, `label`, `icon`, `selected`, `badge` |
| Group parameters | `label`, `items`. The Figma group holds 2 to 6 items; code has no such limit. |
| Element | `<h2>` or a labelled `<ul>` of `<a>`. The current page has `aria-current="page"`. |
| Selected | Fill, 3 × 20 indicator, semibold label and green icon. Reserve the semibold width so labels do not shift. |
| Tokens | `--bs2-component-navigation-*` |

### School tile, Brand lockup and Account chip
Board [4.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=55-982)

Parameters: Brand lockup `portal`; Account chip `name`, `role`, `showName`. The Account chip is a menu button. When the name is hidden on mobile, the button still needs it in `aria-label`. Tokens: `--bs2-component-tile-*`, `--bs2-component-identity-*`.

### Sidebar
Board [4.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-962)

| | |
|---|---|
| Parameters | `portal`: principal, teacher, parent, student, administrator. `current`. |
| Element | `<nav aria-label="{Portal} navigation">`, preceded by a "Skip to main content" link |
| Breakpoint | Shown from 1280 px. Below that, use the drawer. |
| Content | The Principal preset is approved. The grouping and labels in the other four are **proposals for owner review**. |
| Permissions | Showing or hiding a link is not access control. Each page keeps its own server-side guard. |
| Tokens | `--bs2-layout-sidebar-width`, `--bs2-component-sidebar-section-gap`, `--bs2-surface-sidebar` |

### Top bar
Board [4.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1580)

Parameters: `schoolName`, `scope`, `account`. Element: `<header>`. The Desktop layout applies from 1280 px. The Mobile layout applies below it and adds a menu button (`aria-label="Open navigation"`, `aria-expanded`, `aria-controls`). Long school names end with an ellipsis. Tokens: `--bs2-component-top-bar-height`, `-context-gap`.

### Mobile navigation drawer
Board [4.5](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1737)

| | |
|---|---|
| Parameters | `portal`, `current`, `open` |
| Element | `<dialog aria-label="Navigation">` opened with `showModal()` |
| Behaviour | Focus moves into the drawer and stays there. Escape, the scrim and Close all close it. Focus returns to the menu button. The page behind does not scroll. |
| Targets | Items are 42 px tall with a 3 px gap. Give each link 44 px of clickable height by using 2 px of that gap. |
| Tokens | `--bs2-component-drawer-width`, `--bs2-surface-scrim`, `--bs2-elevation-modal`, `--bs2-motion-slow` |

### Tabs, Breadcrumb and Pagination
Board [4.6](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=55-1215)

| Component | Parameters | Element | Narrow screens |
|---|---|---|---|
| Tabs | `items` (label, count, disabled), `selected` | `role="tablist"`, `tab`, `tabpanel`, `aria-selected`; arrow keys. If each tab is a page, use links with `aria-current="page"`. | The list scrolls sideways; scroll the selected tab into view |
| Breadcrumb | `items` | `<nav aria-label="Breadcrumb"><ol>`; the last item has `aria-current="page"` | Shows a back link to the parent; otherwise wraps |
| Pagination | `page`, `pageCount`, `summary`, `showPageNumbers` | `<nav aria-label="Pagination">`; Previous and Next are named; the current page has `aria-current="page"` | `showPageNumbers` off |

Rosters of 25 to 30 students are never paginated (D-030).

## Approved measurements that look unusual

These come from the approved Principal V2. Use the tokens as they are and do not round them.

| Value | Where | Token |
|---|---|---|
| 22 | Gap between sidebar sections | `--bs2-component-sidebar-section-gap` |
| 10 | Navigation label inset; top bar context gap | `--bs2-component-navigation-label-inset`, `--bs2-component-top-bar-context-gap` |
| 9 and 3 | Navigation icon gap; gap between items | `--bs2-component-navigation-icon-gap`, `-item-spacing` |
| 7 and 6 | Brand lockup and account chip insets | `--bs2-component-identity-inset`, `-gap`, `-inset-end` |

## What design checked, and what code still has to prove

| Checked in Figma or by calculation | Needs a test in code |
|---|---|
| Contrast of every text and control pair | Keyboard order and shortcuts |
| Focus ring visible in every focus state | Focus movement in the drawer and menus |
| Sizes in both densities | Screen-reader names and announcements |
| Layout at 390 and 320 px | Text at 200% zoom and forced-colours mode |
| Pixel match with the approved sidebar and top bar | Reduced motion |
