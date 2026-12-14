# Component API

This is the design contract for the 85 library components. It tells Codex which element, states and tokens each component needs. **Nothing here is implemented in the application yet.** Core and navigation components are approved (D-032), and data display, feedback and form components too (D-033). The 14 education components are approved too (D-034). The 2 page components are approved too (D-035).

- Figma library: [`ztCormP5f8byyaVkJV1GZ2`](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2), pages 03 to 10
- Tokens: [tokens/bs2-tokens.css](tokens/bs2-tokens.css) and [tokens/bs2-tokens.json](tokens/bs2-tokens.json)
- Pictures of every state: [previews/phase-4/](previews/phase-4/), [previews/phase-3/](previews/phase-3/) and [previews/phase-2/](previews/phase-2/); use the latest folder that has the board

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
| Long labels | Use `min-height` instead of `height`, with `white-space: normal`, `text-align: center` and `max-width: 100%`. The label wraps and the button grows. Never use an ellipsis. If a label needs more than two lines, shorten it. When two buttons do not fit side by side, stack them with the main action first. In Figma, labels wrap at 224 px. |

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

Parameters: `name`, `size` (s 24, m 34, l 44), `src` (optional photo). Show the initials first, then the photo once it has loaded. If it fails, keep the initials. With no name, show the person icon. The avatar is decorative when the name is beside it, so use `alt=""` or `aria-hidden="true"`. Tokens: `--bs2-component-avatar-size-*`.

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
| Content | Principal has three approved groups: Overview, School operations and Management. The other four portals are provisional. Every item and its page: [NAVIGATION_INVENTORY.md](NAVIGATION_INVENTORY.md). |
| Margins | 16 px on both sides. Draw the edge with `box-shadow: inset -1px 0 var(--bs2-border-divider)` so it takes no space. |
| Permissions | Showing or hiding a link is not access control. Each page keeps its own server-side guard. |
| Presets | Groups and page status for every portal: [NAVIGATION_INVENTORY.md](NAVIGATION_INVENTORY.md). Never render a Proposed or Unavailable page as a working link. |
| Tokens | `--bs2-layout-sidebar-width`, `--bs2-component-sidebar-section-gap`, `--bs2-surface-sidebar` |

### Top bar
Board [4.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1580)

Parameters: `schoolName`, `scope`, `account`. Element: `<header>`. The Desktop layout applies from 1280 px. The Mobile layout applies below it and adds a menu button (`aria-label="Open navigation"`, `aria-expanded`, `aria-controls`). It is 64 px high, with an outlined menu button and a 44 × 44 px account target. Long school names end with an ellipsis. Tokens: `--bs2-component-top-bar-height`, `-height-small`, `-context-gap`.

### Mobile navigation drawer
Board [4.5](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1737)

| | |
|---|---|
| Parameters | `portal`, `current`, `open` |
| Element | `<dialog aria-label="Navigation">` opened with `showModal()` |
| Selected style | Same as the sidebar: fill, indicator and semibold label |
| Behaviour | Focus moves to the current page link and stays in the drawer. Escape, the scrim, Close and following a link all close it. Focus returns to the menu button. The page behind does not scroll. The groups scroll on short screens; the header and Sign out stay in view. |
| Targets | Items are 42 px tall with a 3 px gap. Give each link 44 px of clickable height by using 2 px of that gap. |
| Tokens | `--bs2-component-drawer-width`, `--bs2-surface-scrim`, `--bs2-elevation-modal`, `--bs2-motion-slow` |

### Tabs, Breadcrumb and Pagination
Board [4.6](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=55-1215)

| Component | Parameters | Element | Narrow screens |
|---|---|---|---|
| Tabs | `items` (label, count, disabled), `selected` | `role="tablist"`, `tab`, `tabpanel`, `aria-selected`; arrow keys. If each tab is a page, use links with `aria-current="page"`. | Only the tab row scrolls (`overflow-x: auto`), with a 24 px fade on the side that has more. Keep the selected tab fully in view. Home and End go to the first and last tab. |
| Breadcrumb | `items` | `<nav aria-label="Breadcrumb"><ol>`; the last item has `aria-current="page"` | Shows a back link to the parent; otherwise wraps |
| Pagination | `page`, `pageCount`, `summary`, `showPageNumbers` | `<nav aria-label="Pagination">`; Previous and Next are named; the current page has `aria-current="page"` | `showPageNumbers` off |

Rosters of 25 to 30 students are never paginated (D-030).

## Data display

### Data table
Board [5.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=89-2016), [5.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=90-3100), [7.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=92-1119)

| | |
|---|---|
| Parameters | `caption`, `columns` (label, type, width, align, sortable, priority), `rows`, `sort`, `selectable`, `density`, `state`, `page` |
| Element | `<table>` with `<caption>`, `<th scope="col">` and `<th scope="row">` for the cell that names the record |
| Column widths | One column takes the remaining space; the rest have a fixed or minimum width from their content type. Never use equal widths. Use `<colgroup>` and `table-layout: fixed` with a minimum table width. |
| Alignment | Text and dates start-aligned. Numbers end-aligned with `font-variant-numeric: var(--bs2-numeric-tabular)`. |
| Sorting | `<button>` inside the `<th>`; `aria-sort` only on the sorted column |
| Selection | Checkbox column with "Select {name}" labels; the header checkbox is mixed when some rows are selected; the selection bar replaces the toolbar |
| Row actions | One visible action, the rest in a Menu named "More actions for {name}" |
| Long text | Names and emails wrap. Shorten only values that can be opened in full. |
| Too wide | The table scrolls in its own container with `tabindex="0"`, `role="region"` and a label. The page never scrolls sideways. |
| Below 768 px | Each row becomes a Record item in a list |
| States | loading (`aria-busy`), empty, no results, error, unavailable. The header row stays. |
| Tokens | `--bs2-component-table-*` |

### Table toolbar and Selection bar
Board [7.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=92-1119)

Parameters: `search`, `filters` (up to four), `resultCount`, `onClear`; selection bar `count`, `actions`. The result count is `role="status"`. Below 768 px the filters open in a Side panel, and the button says how many are on. Filtering on the server and in the page must give the same count.

### Metric card, Count tile and Featured metric
Board [5.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-6318)

| | |
|---|---|
| Parameters | `label`, `value`, `context` (what the number is out of, or its date), `icon`, `state`, `trend` |
| States | ready, attention, loading, empty, unavailable. Never show 0 for a value that could not be read. |
| Denominator | Required for any rate or share, such as "480 of 500 recorded marks" |
| Trend | Only when two periods use the same definition and both were recorded. Week and trend definitions are still open (C-03, C-04), so leave it out until they are settled. |
| Narrow screens | Minimum width 160 (D-031). At the 320 px viewport only, a simple card may be 136 px in two columns if its text stays readable and inside the card. A card with a chart, a long label or more supporting text takes the full width (D-033). |
| Numerals | Proportional (CR-06) |
| Tokens | `--bs2-component-metric-card-*`, `--bs2-component-feature-metric-*`, `--bs2-component-count-tile-inset` |

### Charts
Board [5.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-7049)

| | |
|---|---|
| Types | Columns over time; horizontal bars for categories; a stacked bar for a whole split into parts |
| Element | `<figure>` with `<figcaption>`, and a "View as table" button that shows the same values |
| Grade distribution | Horizontal bars, with the grade, the number of students and the percentage on each row (D-033). No doughnut. |
| Labels | Each bar has its value. A highlighted bar also has a worded legend, because green and amber are hard to tell apart for some people. |
| Scale | Starts at 0. Attendance uses 0 to 100%. |
| Tooltip | Opens on hover and keyboard focus. It never holds the only copy of a value. |
| Below 768 px | 182 px plot, 40 px bars at 390 |
| Tokens | `--bs2-component-chart-*` |

## Feedback

### Inline alert, System banner and Toast
Board [6.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-4413)

| Component | Use | Element | How it closes |
|---|---|---|---|
| Inline alert | A result or problem in one part of the page | `role="alert"` for errors, `role="status"` for the rest | Stays until it is resolved |
| System banner | Something that affects the whole portal | `<section aria-label>` above the content | Only if it can be ignored safely |
| Toast | A small success that needs no action | `role="status"` region that is always in the page | After at least 6 seconds; pauses on hover and focus; can be dismissed |

Errors never use a toast. "Attendance saved" and the state of text messages are separate messages. Locally, delivery is always simulated (D-016), so never say that a message was sent.

### State panel and Skeleton
Board [6.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-5028)

Parameters: `kind` (empty, no results, loading, unavailable, error, no access, signed out), `title`, `text`, `action`. Skeletons are `aria-hidden` inside an `aria-busy` area. Show a skeleton only if loading takes longer than half a second. After 10 seconds, say what is happening.

### Dialog, Confirm dialog and Side panel
Board [6.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-5524)

| | |
|---|---|
| Parameters | `title`, `size` (s 400, m 560), `actions`, `busy`; Confirm adds `tone` |
| Element | `<dialog aria-labelledby>` opened with `showModal()` |
| Focus | Opens on the first field, or on the title if there is none. For a destructive confirmation, opens on the safe action. Returns to the control that opened it. |
| Closing | Escape, Close and the safe action. A click outside closes a Dialog only when nothing has changed, and never closes a Confirm dialog. Nothing closes while saving. |
| Wording | The title asks the question and names the thing. The button repeats the verb, such as "Delete assignment". Never "OK" or "Yes". |
| Below 768 px | Dialogs sit at the bottom, full width. The Side panel fills the screen. |
| Tokens | `--bs2-component-dialog-width-*`, `--bs2-component-side-panel-width`, `--bs2-surface-scrim`, `--bs2-elevation-modal` |

## Forms

### Field group, Form section, Error summary and Form action bar
Board [7.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=92-1455)

| | |
|---|---|
| Required | Fields are needed by default. Optional ones say "(optional)" in the label. Add `required` in code. |
| Checking | When leaving a field that has text, and on submit. Never while typing. Check on the server as well. |
| Errors | The Error summary takes focus and links to each field. The same words appear under the field. Entries are kept. |
| Groups | `<fieldset>` and `<legend>` |
| Read-only and disabled | Read-only is information that cannot be changed here. Disabled works later, and the helper text says what is missing. |
| Action bar states | no changes, unsaved, saving, saved, failed |
| Retry | Offer "Retry save" only when nothing was saved, or when saving twice is confirmed safe (C-08) |
| Leaving with changes | Ask with a Confirm dialog |
| Sticky bar | Set `scroll-padding-bottom` to its height so it never covers the focused field |

## Education components

Approved in D-034. Build them with made-up data. Parts marked **concept** need an engineering decision first; the list is in [PHASE_4_REPORT.md](PHASE_4_REPORT.md#depends-on-codex).

### Attendance mark
Board [8.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=117-884)

| | |
|---|---|
| Parameters | `student`, `mark` (present, late, absent, unmarked), `locked`, `layout` (row, grid). Mark option is its inner part and is not used alone. |
| Element | `<fieldset>` with the student name as `<legend>`, and four `<input type="radio">` in the order Present, Late, Absent, Unmarked |
| Keyboard | Tab enters a student, arrow keys change the mark, Tab goes to the next student |
| States | Default, hover, focus, selected, locked |
| Unmarked | Clears the draft. It is not a status and is never saved as one. There is no Excused (D-030). |
| Locked | For marks made by Auto-absence. `disabled`, with the reason in text. Override waits for C-07 and CD-03. |
| Layout | Row from 768 px; two by two below |
| Tokens | `--bs2-attendance-*`, `--bs2-component-attendance-mark-icon-gap` |

### Roster row and Roster header
Boards [8.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=117-884) and [8.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=117-2035)

| | |
|---|---|
| Parameters | `student`, `mark`, `source` (Manual, Auto-marked), `noSms`, `showStatus`, `state` (default, unsaved, not saved) |
| Element | From 768 px a `<table>` with the student as `<th scope="row">`. Below 768 px a list of cards. |
| Form | One form for the class. Send only marks that changed. |
| Mark all present | Fills unmarked rows only (CR-08). Announce once: "3 students marked present". |
| Reset | Returns to what was last saved. Ask first if something changed. |
| Search | Hides rows on screen. Hidden rows keep their marks and are still saved. |
| Not saved | Keep the choice, mark only the failed rows and link the error with `aria-describedby` |
| After saving | Report saving and messages as two separate results |
| Density | Compact from 1280 px for long rosters |
| Tokens | `--bs2-component-roster-row-*` for the column widths and phone card padding |

### Class picker
Board [8.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=117-2035)

A form with a date input and native selects, stacked below 768 px. Each field stays disabled until the one before it has an answer. Put loading text in a `role="status"` area and leave focus where it is. Date and class choice are a **concept** until C-05 and C-06 are settled.

### Grade value and Score field
Board [8.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=120-4987)

| | |
|---|---|
| Grade value | `percentage`, `letter`, `state` (graded, pending, missing, unavailable). Percentage first, then the letter. Never show 0% or an empty cell for work without a score. "Missing" reads "Nothing recorded", because the application does not know whether work was handed in. |
| Letter | Calculated by the application, not by the component. Scales are configurable per school (D-034), so never write the limits into a component. |
| Score field | `points`, `outOf`, `error`, `state` (empty, filled, focus, changed, error, locked). `<input type="text" inputmode="decimal">` named "Score for (student), (assignment), out of (total)". |
| Entry | Enter moves to the next student and does not save. Keep a wrong value so that it can be corrected. |
| Saving | Per row today. Saving the whole class is a **concept** (G-3). |
| Tokens | `--bs2-component-score-field-width`, `--bs2-numeric-tabular` |

### Timetable row, Timetable header and Lesson block
Board [8.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=124-6211)

| | |
|---|---|
| Lesson block | `subject`, `detail`, `period`, `time`, `stateText`, `layout` (cell, row), `state` (scheduled, now, conflict, free) |
| Element | From 768 px one `<table>`: days are column headers, periods are row headers, free cells say "No class". Below 768 px, day tabs with a list that opens on today. |
| Detail | Teachers see class and room. Students and parents see teacher and room. |
| Conflict | A word, an icon and colour. A teacher or room clash cannot be saved (D-034). A shared room must be chosen explicitly. Today the application only warns about rooms (S-3). Marking clashes in the grid is a **concept** (S-2). |
| Weeks | No previous or next week: the timetable repeats |
| Tokens | `--bs2-component-timetable-period-column`, `--bs2-component-lesson-min-height` |

### Person summary
Board [8.5](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=125-6956)

`name`, `detail`, `photo`, `status`, `facts`, `actions`. A `<header>` with the name as `<h1>` and the facts as a `<dl>`. One component serves every role. The server decides which facts a reader may see. Show "Not recorded" for an empty fact.

### Family link
Board [8.5](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=125-6956)

| | |
|---|---|
| Parameters | `name`, `relationship`, `date`, `state` (waiting, approved, not approved, cancelled), `actions` |
| Element | `<li>`. Button names include both people: "Approve Sam Quinn for Avery Quinn". |
| Privacy | Before approval, the parent sees no child information, including the name. A parent never sees why a request was declined. |
| Ended links | Show "Link ended". The stored request still reads "approved", so check the link as well (R-2). |
| Status | The approval service is tested in development, but no page uses it (B1-12). Names in the review list are a **concept** (R-1). |

### Message item and Message entry
Board [8.6](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=125-7864)

| | |
|---|---|
| Message item | `from`, `time`, `topic`, `preview`, `status`, `sender` (person, school), `state` (read, unread, selected). `<li>` with one link. Unread adds the word "New". |
| Message entry | `author`, `time`, `body`, `delivery`, `direction`. `<article>` in an `<ol>`, oldest first. |
| Delivery words | Sent, Not sent, Simulated, No phone number. Never "Delivered" or "Read": the application does not know. |
| Principal sending | **Concept.** The page reports success today but sends nothing (M-5). |

## Page components

Board [9.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=149-321)

### Page header

| | |
|---|---|
| Parameters | `title`, `description`, `breadcrumb`, `actions` |
| Element | A `<div>` with the only `<h1>`. At most one primary action; more actions go into a menu. |
| Below 1280 px | Actions move under the title. Below 768 px, a "Back to …" link replaces the breadcrumb. |
| Tokens | `--bs2-type-display-page-title` from 1280 px, `--bs2-type-display-page-title-compact` below it. `-mobile` (32/40) only on signed-out pages and below 360 px. |

### Page shell

| | |
|---|---|
| Parameters | `portal`, `currentPage`, `school`, `account`, `content` |
| Element | Skip link, `<header>`, `<nav>`, `<main tabindex="-1">`. A new page starts at the `<h1>`. |
| From 1280 px | Sidebar 224, top bar 72 |
| Below 1280 px | Menu drawer 288, top bar 64 |
| Tokens | `--bs2-layout-*` for margins, gaps and sidebar; `--bs2-component-top-bar-height` and `-height-small` |
| Behaviour | Moving, filtering, saving, leaving and failing follow the table on board 9.1. The page never reports success before the server confirms it. |

Page types and their examples: [PHASE_5_REPORT.md](PHASE_5_REPORT.md#templates). Grading scale settings, shared rooms and parent messages are **proposed requirements** (board [9.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=149-928)). Do not build them until their rules are agreed.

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
| Layout at 1440, 1280, 768, 390 and 320 px | Text at 200% zoom and forced-colours mode |
| Compact density and the focus ring in the token file (browser test) | Table sorting, selection and scrolling with a keyboard |
| Wording of every state | Live announcements for saving, results and errors |
| Pixel match with the approved sidebar and top bar | Reduced motion |
