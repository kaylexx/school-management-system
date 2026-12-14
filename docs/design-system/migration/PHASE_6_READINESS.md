# Phase 6 Migration Readiness

**Date:** 2026-12-12. **Owner:** Claude. **Status:** Phase 6 is complete (2026-12-14). Results: [PHASE_6_REPORT.md](../PHASE_6_REPORT.md). This page is kept as the plan.

The product file [`jyGwpHE6PT3YMphxNM8x0o`](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o) stays the only product design file. Copies are made on a new page inside it.

## Gate

| # | Needed before starting | Status |
|---|---|---|
| 1 | Named version "Pre-migration baseline 2026-12-12" in the product file | **Done** by Claude on 2026-12-12 (version 2432265543919175286). Saved right after all 11 frames matched their baselines. |
| 2 | Phase 5 approved | **Done** (D-035) |
| 3 | Library published | **Done** by the owner |
| 4 | Library turned on in the product file | **Done** by the owner. Confirmed through the API on 2026-12-14. |
| 5 | Every V1 value has a library equivalent | Done: 279 checked, 0 different ([mapping](v1-to-library.md)) |
| 6 | Every V1 component has a library equivalent | Done, below |

## Frames

| Frame | Node | Size | Old component instances | Differences allowed in step 3 |
|---|---|---|---|---|
| Principal 1440 | [22:52](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52) | 1440 × 960 | 9 | CR-07, CR-09 |
| Principal 1280 | [32:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-2) | 1280 × 980 | 7 | CR-07 |
| Principal 768 | [32:182](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-182) | 768 × 1290 | 6 | CR-07 |
| Principal 390 | [32:311](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-311) | 390 × 1754 | 6 | CR-07 |
| Principal states | [32:438](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-438) | 1120 × 442 | 5 | CR-07 |
| Teacher 1440 | [31:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-2) | 1440 × 966 | 26 | CR-07, CR-11 |
| Teacher 1280 | [31:218](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-218) | 1280 × 966 | 26 | CR-07, CR-11 |
| Teacher 768 | [31:434](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-434) | 768 × 946 | 21 | CR-07, CR-11 |
| Teacher 390 | [31:580](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-580) | 390 × 1690 | 25 | CR-07, CR-11 |
| Teacher states | [31:747](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-747) | 1440 × 1782 | 23 | CR-07, CR-10 |
| Teacher menu | [31:913](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-913) | 390 × 532 | 1 | CR-07 |

Any other difference above 0.1% stops the migration of that frame.

## Component mapping

| Old component | Library component | Board |
|---|---|---|
| Sidebar (Principal, Teacher), Approved Principal Navigation | Sidebar | [4.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-962); [4.7](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=77-1722) keeps the approved copy |
| Application header, Mobile application header, Approved Principal Account | Top bar, Account chip | [4.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1580), [4.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=55-982) |
| Mobile navigation drawer | Mobile navigation drawer | [4.5](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=56-1737) |
| Field, Approved Principal Period | Select, Text input | [3.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=53-500) |
| Button, Approved Principal Action | Button | [3.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=52-175) |
| KPI card | Metric card | [5.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-6318) |
| Chart legend and drawn bars | Charts | [5.4](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-7049) |
| Attendance option | Attendance mark | [8.1](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=117-884) |
| Status badge | Status chip | [3.6](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=54-1184) |
| Inline alert | Inline alert | [6.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-4413) |
| Content state | State panel | [6.3](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=91-5028) |

## Steps

| Step | Work | Check | If it fails |
|---|---|---|---|
| 1 | Copy the 11 frames to a new page, "Phase 6 migration" | Originals `IDENTICAL` | Delete the copies |
| 2 | Connect the copies to library variables and text styles | `IDENTICAL`, or at most 0.1% | Undo that binding and record why |
| 3 | Replace old components. Start with Principal 1440. | At most 0.1%, or an allowed difference above, in its allowed area only ([list](../BASELINES.md#intentional-differences-approved)) | Keep the old part and raise a change request |
| 4 | **Owner review** of the copies | — | — |
| 5 | Make refined versions: new navigation groups, horizontal grade bars, current attendance rules (28 students, search, Reset, Mark all present) | Owner review of each screen | Keep the step 3 copy |
| 6 | Mark the old variables and components as deprecated | Nothing uses them | Leave them |

The old collections and the original frames are not deleted in Phase 6.

## Known risks

| Risk | What happens |
|---|---|
| The first version of the sidebar, with the approved groups, must be used in step 3. The live sidebar has new groups. | Step 3 uses the copy on board 4.7. The new groups arrive in step 5. |
| Library avatar is 34 px; the approved phone and tablet screens use 36 | Keep 36 in the copies. If the component is to change, that needs a change request. |
| Principal 1280 uses slightly different icons and spacing from 1440 | Compare each width with its own baseline, not with 1440 |
| Accepting a component swap in Figma would change the approved frames | Do not accept "update" or "swap" prompts when turning the library on |

**Effort:** 2 to 3 sessions.
