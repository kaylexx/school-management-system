# Phase 6 Report: Migration of the Approved Screens

**Date:** 2026-12-14. **Owner:** Claude. **Authorized in:** D-035.

## Result

**Passed.** The 11 approved screens now have copies that use the published library. The original frames were not touched, and no unintended difference was found.

| Check | Result |
|---|---|
| Original frames against the saved baselines | 11 of 11 `IDENTICAL` |
| Copies within the 0.1% limit | 7 of 11 |
| Copies above the limit | 4 of 11, all from changes approved earlier (CR-07, CR-11) |
| Unintended regressions | None |
| Old components, styles or variables left in the copies | None |

The limit and the baseline images were not changed. The comparison tool still reports `FAIL` for the four copies below.

## Screens

Copies are on the page "Phase 6 — Library migration" in the [product file](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-2).

| Screen | Original | Copy | Difference | Result | Preview |
|---|---|---|---|---|---|
| Principal 1440 | [22:52](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52) | [107:3](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-3) | 0.0703% | Pass | [png](previews/phase-6/principal-1440.png) |
| Principal 1280 | [32:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-2) | [107:180](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-180) | 0.0348% | Pass | [png](previews/phase-6/principal-1280.png) |
| Principal 768 | [32:182](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-182) | [107:292](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-292) | 0.0091% | Pass | [png](previews/phase-6/principal-768.png) |
| Principal 390 | [32:311](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-311) | [107:397](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-397) | 0.0132% | Pass | [png](previews/phase-6/principal-390.png) |
| Principal states | [32:438](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-438) | [107:500](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-500) | 0.0737% | Pass | [png](previews/phase-6/principal-reporting-states.png) |
| Teacher 1440 | [31:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-2) | [107:517](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-517) | 0.1544% | Approved difference | [png](previews/phase-6/teacher-attendance-1440.png) |
| Teacher 1280 | [31:218](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-218) | [107:597](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-597) | 0.1738% | Approved difference | [png](previews/phase-6/teacher-attendance-1280.png) |
| Teacher 768 | [31:434](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-434) | [107:677](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-677) | 0.0935% | Pass | [png](previews/phase-6/teacher-attendance-768.png) |
| Teacher 390 | [31:580](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-580) | [107:747](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-747) | 1.6494% | Approved difference | [png](previews/phase-6/teacher-attendance-390.png) |
| Teacher states | [31:747](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-747) | [107:826](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-826) | 0.0265% | Pass | [png](previews/phase-6/teacher-attendance-states.png) |
| Teacher menu | [31:913](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-913) | [107:930](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=107-930) | 0.1359% | Approved difference | [png](previews/phase-6/teacher-mobile-drawer.png) |

## Approved differences

| Screen | Where | Cause |
|---|---|---|
| Teacher 1440 and 1280 | Field icons, option icons and status labels | CR-07 and CR-11 |
| Teacher 390 | Field icons. The contents of each student card move 1 px because the padding is now even. | CR-07 and CR-11 |
| Teacher menu | Icons only | CR-07 |

## Parts that stay drawn in the copies

Some library components are newer than the approved screens and look slightly different. In those places the copy keeps the drawn part, so that the approved appearance is preserved. These parts use library variables and text styles.

- Principal at 1440: the period control and the View attendance button.
- Both portals: the sidebar with the original groups, the headers and the mobile headers.
- Principal at 1280, 768 and 390: metric cards, chart, legend and table.
- Teacher: the save bar at 390, the Unmarked label, and the focused and disabled fields on the states board.

The current product versions use library components instead: [P-01 Dashboard](PHASE_7_HANDOFF.md#principal) and [T-02 Take attendance](PHASE_7_HANDOFF.md#teacher). They are not compared pixel by pixel with the old screens, because the approved new navigation groups and the 28-student roster change them on purpose.

## Old variables and components

The first version of the variables and components is **deprecated**: do not use it for new work. It stays in the product file because the original approved frames still use it. Deleting it needs a dependency check and owner approval (D-F).
