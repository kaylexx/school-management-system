# Principal Dashboard: Final Design QA

**Date:** 2026-12-14. **Reviewer:** Claude. **Reviewed:** the preview at `portal/development_preview.php?view=principal`, after Codex's corrections.

## Result

**The preview matches the approved design. No finding has to be corrected before release.** Of the 20 findings from 2026-12-12, 18 are resolved and 2 have a small remainder that moves to Version 3.0.

This accepts the **look of the preview**, which uses made-up data. It does not say that the dashboard works with real data or is ready for production.

| Class | Findings |
|---|---|
| Resolved | 18 |
| Must be corrected before release | 0 |
| Small difference, Version 3.0 | 2 |
| Could not be checked | 0 of the 20. See [Not checked](#not-checked) for topics outside them. |

Measured in Chromium at 1440, 1280, 768, 390 and 320, with the phone menu and the loading, empty, unavailable and error states.

## Findings

| ID | Finding in 2026-12-12 | Measured now | Class |
|---|---|---|---|
| P1-1 | Chart labels not on their lines, pale track missing | Labels centred on their lines at all five widths. Track is there, 50 px wide. | Resolved |
| P1-2 | People and Schedule looked like working links | Both are hidden | Resolved |
| P1-3 | Menu and account buttons too small | Both 44 × 44 | Resolved |
| P2-1 | Title 4% too wide | 412 px, approved 411 | Resolved |
| P2-2 | Gradient at 1280 and 768 | Solid color at 1280, 768 and 390 | Resolved |
| P2-3 | Title 32/40 at 768 | 36/40 at 768 and 390 | Resolved |
| P2-4 | Wrong icons for error and loading | Red triangle for error, neutral clock for loading | Resolved |
| P2-5 | Figures in tables did not line up | 14 px with equal-width figures (13 px at 320) | Resolved |
| P2-6 | Text weights | Menu, groups, labels and values are right. Left over: count next to coverage, day names in the table, Retry label. | Version 3.0 |
| P2-7 | Focus ring without white part | White 2 px and blue 4 px | Resolved |
| P2-8 | "Of 500 recorded marks" on two lines at 1280 | One line | Resolved |
| P2-9 | Wrong green in the chart, fallback colors | `#287355`. No fixed or fallback colors left in the stylesheet. | Resolved |
| P3-1 | Brand card 68 high | 193 × 62, approved 192 × 62 | Resolved |
| P3-2 | Account 184 × 54, avatar 36 | 185 × 46, avatar 34 | Resolved |
| P3-3 | Chart legend and "Thu" | 124 × 26, "Thu" in the warning color | Resolved |
| P3-4 | Coverage tile | 105 high, one line below 1440 | Resolved |
| P3-5 | Table columns at 1440 | 262, 181, 164, 110. Approved 252, 174, 158, 106. | Version 3.0 |
| P3-6 | Icon tile of the review card | 30 px | Resolved |
| P3-7 | Corners | 14 and 12 px | Resolved |
| P3-8 | Phone menu | Brand, close icon and 288 px. Focus moves to Close, Escape closes it, and focus returns to Menu. | Resolved |

## Before real use

- Remove "Fictional data" from the top bar. At 320 it makes the line wrap.
- Use the approved menu groups from [P-01](V2_FINAL_HANDOFF.md#principal). The preview menu only moves inside the page.
- Nothing scrolls sideways at 320, and there are no browser warnings on the normal page. Keep it that way with real names and figures.

## Not checked

| Topic | Why |
|---|---|
| Screen readers, 200% text size, forced colors, other browsers | Not tested in this review. Part of the [acceptance criteria](V2_FINAL_HANDOFF.md#accessibility-acceptance-criteria). |
| Fonts in production | Only the preview exists |
| Whether figures are right | The preview uses made-up data |

## Pictures

[1440](previews/phase-8/qa/principal-1440.png) · [1280](previews/phase-8/qa/principal-1280.png) · [768](previews/phase-8/qa/principal-768.png) · [390](previews/phase-8/qa/principal-390.png) · [320](previews/phase-8/qa/principal-320.png) · [menu](previews/phase-8/qa/principal-menu.png) · [loading](previews/phase-8/qa/principal-loading.png) · [empty](previews/phase-8/qa/principal-empty.png) · [unavailable](previews/phase-8/qa/principal-unavailable.png) · [error](previews/phase-8/qa/principal-error.png)

Approved design: [22:52](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52) and its [baseline](../design/design-system-v1/principal-1440.png). Earlier versions of this report are in the Git history.
