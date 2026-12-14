# Principal Dashboard: Design QA

**Date:** 2026-12-12. **Reviewer:** Claude. **For:** Codex, with a summary for the owner.
**Reviewed:** the isolated pilot at `portal/development_preview.php?view=principal`, with the stylesheet saved at 20:52. An earlier pass at 20:19 is included to show what has been fixed.

## Result

**Not accepted yet, but close.** Page structure, spacing, colours, icons and fonts now match the approved design. Three P1 items and nine P2 items remain. All of them are CSS or markup changes, except the Bricolage font file. Nothing needs a new design decision.

| Priority | Meaning | Open |
|---|---|---|
| P1 | Misleads people or blocks access. Fix before the pilot is accepted. | 3 |
| P2 | Visibly different from the approved design. Fix before integration. | 9 |
| P3 | Small. Fix with the next change. | 8 |

Evidence: [1440](previews/phase-5/qa/principal-pilot-1440.png), [390](previews/phase-5/qa/principal-pilot-390.png), [menu](previews/phase-5/qa/principal-pilot-drawer.png), [error state](previews/phase-5/qa/principal-pilot-error.png).

## Recheck on 2026-12-14

**Nothing has changed yet: all 20 items are still open.** The pilot's stylesheet and markup are the same files as on 2026-12-12 (stylesheet saved at 20:52). The page was measured again in Chromium at 1440, 1280, 768 and 390.

| ID | Measured again | Status |
|---|---|---|
| P1-1 | **Bars are aligned to the grid lines; the labels are not.** At 1440 the 100% line is at 310.7 px and the centre of "100%" at 316.7, 6 px lower. 75% is about 4 px lower, 50% about 2 px. 0% is right. The cause is that the labels are spread between the top and bottom of the plot, instead of each being centred on its line. The pale track is still missing. | Open |
| P1-2 | People and Schedule: same colour, opacity 1 and weight 400 as the links that work. Only the mouse pointer differs. | Open |
| P1-3 | Menu button 44 × 42, account button 36 × 36, at 768 and 390 | Open |
| P2-1 | Title 429.7 px wide, approved 411 | Open |
| P2-2 | Gradient still used at 1280 and 768 | Open |
| P2-3 | Title 32 px at 768 | Open |
| P2-5 | Number cells 13 px, `font-variant-numeric: normal` | Open |
| P2-6 | Navigation 400; strong text 700 | Open |
| P2-7 | Outline only, no white ring | Open |
| P2-8 | "Of 500 recorded marks" is 14 px and takes two lines at 1280 | Open |
| P2-9 | Bars are `rgb(39, 111, 86)`, the fallback colour | Open |
| P2-4, P3-1 to P3-8 | Not measured again one by one. The files are unchanged. | Open |

**Please fix first:** P1-1 to P1-3. For P1-1, place each label at its own line, for example `bottom: calc(25% * n)` with `transform: translateY(50%)`, in the same box that draws the lines. Evidence: [1440, 2026-12-14](previews/phase-6/qa/principal-pilot-1440-recheck.png).

## Approved references

| Width or state | Approved frame | Baseline image |
|---|---|---|
| 1440 | [22:52](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52) | [png](../design/design-system-v1/principal-1440.png) |
| 1280 | [32:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-2) | [png](../design/design-system-v1/principal-1280.png) |
| 768 | [32:182](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-182) | [png](../design/design-system-v1/principal-768.png) |
| 390 | [32:311](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-311) | [png](../design/design-system-v1/principal-390.png) |
| Loading, empty, unavailable, error | [32:438](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-438) | [png](../design/design-system-v1/principal-reporting-states.png) |

There is no approved frame at 320. That width was checked for reflow only.

## Fixed since the first pass

| Item | Reported by | Now |
|---|---|---|
| Fallback fonts | Codex, Claude | Inter and Bricolage Grotesque load. One difference remains: see P2-1. |
| Solid metric tile at 1440 | Codex, Claude | Uses `--bs2-gradient-feature`. It is now also used where the design is solid: see P2-2. |
| Menu icon drawn by hand | Codex, Claude | Uses the exported icon |
| Bars taller than their grid lines | Claude | Bars match the grid. The labels do not yet: see P1-1. |

## P1: fix before the pilot is accepted

| ID | Finding | Fix | Reference |
|---|---|---|---|
| P1-1 | **The chart reads too high.** The axis labels do not sit on their grid lines: the "100%" label is centred 6 px below the 100% line. Against the labels, Monday's 97% bar looks like 101%. The pale full-height track that shows the missing part is also absent. | Centre each label on its line. Add the track at 100% height behind each bar: `--bs2-chart-full-scale-track`, 151 px, 50 px wide. | [22:52](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52), [board 5.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-7049) |
| P1-2 | **People and Schedule are disabled but look the same as working links.** Colour, opacity and weight are identical, and nothing says why. | Hide destinations that do not work yet, or link them to the [Part not available page](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=147-15939). | [Board 4.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=55-542), [board 9.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=149-321) |
| P1-3 | **Two touch targets are too small.** The menu button is 44 × 42 and the account button 36 × 36. | Make both areas at least 44 × 44. The avatar can keep its drawn size. | [Board 4.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1580) |

## P2: fix before integration

| ID | Area | Finding | Fix | Reference |
|---|---|---|---|---|
| P2-1 | Typography | Bricolage text is about 4% wider than approved. The page title is 429 px wide instead of 411. The font file has only a weight axis. The likely cause is the missing optical size axis (`opsz`); this is not proven. | Use the full variable file with `opsz` and keep `font-optical-sizing: auto`. Then measure the title again. | [Typography board](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=1-7) |
| P2-2 | Metric tile | The gradient also appears at 1280 and 768, where the approved tile is solid. | Use `--bs2-surface-feature` below 1360 px | [32:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-2), [32:182](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-182) |
| P2-3 | Page header | The title is 32/40 from 640 to 1279 px. Approved is 36/40 at 768 and 390. | Use `--bs2-type-display-page-title-compact` below 1280 px. The 32 px title below 360 px is fine. | [32:182](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-182) |
| P2-4 | States | The error state uses the grey information icon. Loading uses a brown clock, the warning colour. | Error: alert triangle in `--bs2-feedback-danger-ink`. Loading: clock in `--bs2-icon-default`. | [32:438](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-438), [board 6.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-5028) |
| P2-5 | Tables | Tabular figures do not apply. `font:` comes after `font-variant-numeric` in the same rule and resets it. Number cells are 13 px instead of 14. | Put `font-variant-numeric: var(--bs2-numeric-tabular)` after `font`, on number cells only | [Board 5.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=89-2016), CR-06 |
| P2-6 | Weights | See the table below | Use the named type tokens | [Component API](COMPONENT_API.md) |
| P2-7 | Focus | The ring is one blue outline. It has no white inner ring and overlaps the neighbouring item. | `box-shadow: var(--bs2-focus-ring-style)` plus a transparent `outline` | [Component API, rules](COMPONENT_API.md#rules-for-every-component) |
| P2-8 | Metric cards | At 1280, "Of 500 recorded marks" wraps because it is 14 px instead of 13. Both cards grow and the page is 32 px taller. | `--bs2-type-body-small` for the context line at every width | [32:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-2), [board 5.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-6318) |
| P2-9 | Tokens | `--bs2-color-brand-650` does not exist, so bars use the fallback `#276F56` instead of the approved `#287355`. Lines and amber use primitive colours. | `--bs2-chart-primary-series`, `--bs2-chart-exception`, `--bs2-border-divider`. Remove all fallback colours, so a missing token is noticed. | [bs2-tokens.css](tokens/bs2-tokens.css) |

**P2-6 weights**

| Element | Pilot | Approved | Token |
|---|---|---|---|
| Navigation item, not selected | 400 | 500 | `--bs2-type-navigation-item` |
| Navigation group | 13 px, 400 | 12 px, 600 | `--bs2-type-navigation-group` |
| Avatar initials; period label at 1440 | 400 | 600 | `--bs2-type-label-strong`, `--bs2-type-body-strong` |
| School name, coverage label, chart values, insight date (`<strong>`, `<b>`) | 700 | 600 | `--bs2-type-body-strong` |
| Insight value at 1440 | 36/40 | 34/38 | `--bs2-type-metric-insight` |
| Rate column and coverage text below 1440 | 600 | 400 | `--bs2-type-body-default` |

## P3: small differences

| ID | Area | Pilot | Approved |
|---|---|---|---|
| P3-1 | Sidebar at 1440 | Brand card 193 × 68; navigation starts about 7 px lower | 192 × 62 |
| P3-2 | Top bar | Account 184 × 54, avatar 36 | 185 × 46, avatar 34 |
| P3-3 | Chart | "Thu" is grey; the legend is 112 × 24 with a dark dot | "Thu" is `--bs2-feedback-warning-ink`; legend 124 × 26, dot `--bs2-chart-exception` |
| P3-4 | Coverage | Tile 102 high; 1280 and 768 show the count at the right | 105 high; "Recording coverage · 500 / 505" on one line |
| P3-5 | Table at 1440 | Columns 237, 186, 204, 90 | 252, 174, 158, 106 |
| P3-6 | Review card | Icon tile 36 | 30 |
| P3-7 | Corners | 13 px on inner tiles | 14 for the metric tile, 12 for the others |
| P3-8 | Mobile menu | No brand header; the close button is a typed "×"; 280 wide | Brand header, library close icon, 288 wide ([board 4.5](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1737)) |

## What is right

- The grid and panel sizes are within 1 to 2 px at 1440, and the order of sections is right at 1280, 768, 390 and 320.
- Nothing scrolls sideways at 320.
- Page, card, sidebar, selection and warning colours are correct.
- The menu closes with Escape, and focus returns to the menu button.
- The chart is hidden from screen readers and the table carries the same numbers.
- The lowest day is named in words, not only by colour.

## Accepted for the pilot

- "Fictional data" in the top bar. Remove it on integration.
- The current navigation groups. The new groups (D-032, D-033) are now designed in [P-01](PHASE_7_HANDOFF.md#principal). Use them when the pilot moves into the portal.

## Not checked

- Screen readers, 200% text zoom, forced colours, and browsers other than Chromium.
- Production font delivery. Only the preview was reviewed.
- Whether the figures are right. C-01 to C-03 are open, and the runtime endpoint correctly returns "unavailable".

## Next

Codex fixes P1 and P2, then Claude repeats this check. Integration remains a separate approval.
