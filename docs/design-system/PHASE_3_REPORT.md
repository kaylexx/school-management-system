# Phase 3 Report: Data Display, Feedback and Form Patterns

**Status:** **Approved on 2026-12-12 (D-033).** The text below is the report as delivered, with the outcome added.
**Owner:** Claude (D-028)
**File:** [Baltimore Schools — Design System](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2), pages 05, 06 and 07

Phase 3 adds 36 components with 123 variants. All 11 approved screens are still pixel-identical to their baselines. Seven of ten rebuilt areas match the approved design within the limit. The other three differ in one small detail each (CR-09 and CR-10 below, both approved).

## Components

| Page | Component (variants) |
|---|---|
| 05 Data Display | Table header cell (8), Table cell (11), Table header (1), Table row (10), Key value (2), Record item (1), Trend (3), Metric card (5), Count tile (5), Featured metric (3), Card (1), Meter fill (3), Meter (1), Coverage panel (1), Legend item (4), Chart column (6), Chart plot (2), Chart bar row (2), Data point (3), Chart tooltip (1), Insight panel (1) |
| 06 Feedback and Overlays | Skeleton (4), Inline alert (5), System banner (3), Toast (2), State panel (7), Dialog (3), Confirm dialog (4), Side panel (2) |
| 07 Complex Components | Data table (1), Table toolbar (2), Selection bar (1), Field group (2), Form section (2), Error summary (1), Form action bar (10) |

Properties are listed on each board. Elements, states and tokens for code are in [COMPONENT_API.md](COMPONENT_API.md).

## Boards

| Board | Figma | Preview |
|---|---|---|
| 5.1 Table architecture | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=89-2016) | [png](previews/phase-3/5.1-table-architecture.png) |
| 5.2 Table demonstrations | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=90-3100) | [png](previews/phase-3/5.2-table-demonstrations.png) |
| 5.3 Metric cards | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-6318) | [png](previews/phase-3/5.3-metric-cards.png) |
| 5.4 Charts | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-7049) | [png](previews/phase-3/5.4-charts.png) |
| 5.5 Composition tests | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=98-4142) | [png](previews/phase-3/5.5-composition-tests.png) |
| 6.2 Alerts, banners and toasts | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-4413) | [png](previews/phase-3/6.2-alerts-banners-toasts.png) |
| 6.3 State panels and loading | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-5028) | [png](previews/phase-3/6.3-state-panels-and-loading.png) |
| 6.4 Dialogs and side panel | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-5524) | [png](previews/phase-3/6.4-dialogs-and-side-panel.png) |
| 7.1 Table tools | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=92-1119) | [png](previews/phase-3/7.1-table-tools.png) |
| 7.2 Form patterns | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=92-1455) | [png](previews/phase-3/7.2-form-patterns.png) |
| 4.8 Navigation matrix | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=108-10654) | [png](previews/phase-3/4.8-navigation-inventory.png) |

Boards 2.0, 3.1, 3.7, 4.1, 4.3, 4.5, 4.6, 4.7, 12.0 and 99.0 were also updated. Their new previews are in the same folder.

## How the table works

- **Widths.** One column takes the remaining space. The others have a fixed width chosen by their content. Columns are never made equal.
- **Building a table in Figma.** The Data table has slots for the toolbar, columns, rows and footer. Each cell keeps the width set for its column, so any number of columns works without a new variant.
- **Narrow screens.** At 768 px, less important columns move under the name. Below 768 px, rows become a list. A table that must keep every column scrolls inside its own frame.
- **Attendance roster.** Shown with 28 students, Present, Absent and Late, an Unmarked draft state, Mark all present, Reset, search, No SMS and a save bar that stays in view.

## Checks

| Check | Result |
|---|---|
| Approved frames | 11 of 11 `IDENTICAL` |
| Rebuilt areas | 7 pass, 3 differ. Figures in [BASELINES.md](BASELINES.md#phase-3-check-2026-12-12). |
| Unbound colours and spacing in components | None, apart from the sample avatar drawing and the tab fade mask |
| Descriptions | Every component and variable has one |
| Earlier variables | 324 of 324 unchanged |
| Token file | No undefined, duplicate or circular names. Compact density and focus ring confirmed in a browser. |
| Overflow | 8,626 text and component layers on pages 03 to 07 checked. Only the scrolling table, the scrolling tabs and the open Select menu extend past their frames, by design. |
| Widths | 1440, 1280, 768, 390 and 320 px. Tables, metric cards and forms were composed at the sizes where their layout changes. |
| Contrast | All text pairs pass 4.5:1 (lowest 5.05:1). Bars and control edges pass 3:1 (lowest 3.34:1). |
| Chart colours | Green and amber are hard to tell apart with some colour vision. Highlighted bars therefore always have a worded legend and a value. |

**Not proven by this phase:** keyboard use, focus movement, screen-reader announcements, 200% zoom and real scrolling. Figma cannot test them. They are specified and need checking in working code.

## Change requests

### CR-09: Metric card side padding

| | |
|---|---|
| Current value | 15 px on the left, 13 px on the right |
| Proposal | 15 px on both sides |
| Reason | The uneven value looks accidental, and one padding value is simpler to build |
| Comparison | [Approved](previews/phase-3/compositions/cr-09-absent-approved.png), [library](previews/phase-3/compositions/cr-09-absent-library.png) |
| Accessibility | No effect |
| Existing designs | The icon tile moves 2 px left on two Principal dashboard cards when that screen is migrated |
| Recommendation | Approve |

### CR-10: Saved alert icon

| | |
|---|---|
| Current value | The check mark drawn for the Teacher V1 screen |
| Proposal | The library check icon |
| Reason | One icon family everywhere, as in CR-07 |
| Comparison | [Approved](previews/phase-3/compositions/cr-10-saved-alert-approved.png), [library](previews/phase-3/compositions/cr-10-saved-alert-library.png). 47 px differ, all inside the icon. |
| Accessibility | No effect |
| Existing designs | The icon changes slightly when the Teacher screen is migrated |
| Recommendation | Approve, as an exception limited to this icon |

## Decisions

All were approved in D-033. The navigation answers are in [NAVIGATION_INVENTORY.md](NAVIGATION_INVENTORY.md).

| ID | Decision | Recommendation made |
|---|---|---|
| P3-1 | Approve Phase 3 and start Phase 4 | Approve |
| CR-09, CR-10 | Above | Approve both |
| P3-2 | New sizes: dialogs 400 and 560, side panel 440, toast 360, horizontal bar 16 | Approve |
| P3-3 | Metric cards at 320 px. Two cards side by side are 136 px wide, below the approved 160 minimum (P1-04). | Accept 136 at 320 px only. The content fits. The alternative is one card per row, which doubles the scrolling. |
| P3-4 | Show grade distribution as horizontal bars instead of the doughnut used in the application today | Approve. Bars are easier to compare and read on a phone. |
| N-1 to N-4 | Navigation for the other portals | See [NAVIGATION_INVENTORY.md](NAVIGATION_INVENTORY.md) |

## Depends on Codex

| Item | Effect on the design |
|---|---|
| C-01 to C-04: how late marks, expected marks, weeks and trends are counted | Metric and chart values are samples. Trends stay off until the definitions are settled. |
| C-08: whether saving twice is safe | "Retry save" appears only when nothing was saved |
| Filters in the page address | Needed for Back and for sharing a filtered list |
| Which fields failed, returned by name | Needed for the Error summary links |
