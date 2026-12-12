# Phase 3 Proposal: Data Display, Feedback and Complex Components

**Status:** Approved in D-032 and delivered on 2026-12-12. Results: [PHASE_3_REPORT.md](PHASE_3_REPORT.md). The rest of this page is the original proposal.
**Owner:** Claude (D-028)
**File:** Baltimore Schools — Design System, pages 05, 06 and 07

## Goal

Give every portal the parts it needs to show data and report results, using the Phase 2 components. The approved Principal dashboard remains the visual baseline.

## Scope

| Page | Components |
|---|---|
| 05 Data Display | Metric card (default and featured; ready, loading and unavailable), Card container, Description list, List row, Bar chart, Line chart, Legend, "View as table" |
| 06 Feedback and Overlays | Inline alert, Toast, Banner, Dialog, Confirm dialog, Empty state, Error state, Skeleton, Progress |
| 07 Complex Components | Table (header cell, cell, row and states), Filter bar, Date and period picker, Form section, Sticky save bar |

**Not included:** the attendance roster and status control, grade entry and timetable (Phase 4), and whole-page templates (Phase 5).

## Order of work

1. **Table.** This is the riskiest part, because Figma has no real column sizing. The column-width method is tested first with a 30-student list before any other table work.
2. **Metric card and charts**, compared with the approved dashboard.
3. **Feedback and overlays**, including separate messages for "attendance saved" and "notification simulated" (D-016).
4. **Filter bar, date picker, form section and save bar.**
5. Composition tests, documentation, previews and the report.

## How it will be checked

| Check | Pass condition |
|---|---|
| Composition | The Principal metric row, weekly chart and records panel are rebuilt from components. Pixel result is `PASS`, or each difference is explained by an approved change request. |
| Approved frames | 11 of 11 `IDENTICAL` |
| Card widths (P1-04) | 240 and 160 px hold with realistic long labels and large numbers |
| Tables | Usable at 1440, 1280, 768, 390 and 320 px in both densities |
| Charts | Readable without colour, with a table alternative |
| Construction | 0 unbound values, 0 missing descriptions |

## Decisions that affect it

| Decision | Effect | If undecided |
|---|---|---|
| CR-06 tabular figures | Number columns | Numbers stay proportional |
| CR-03 gutter 24 | Card rows | Gutter stays 16 |
| Metric definitions (T-O-11) | Wording and denominators on metric cards | Cards use neutral sample labels |
| New icons (filter, download, sort, info, success) | Table, filter and alert designs | Raised as proposals for approval |

## Engineering dependencies (for Codex)

Phase 3 needs no application change. Retry safety for saving attendance (C-08) affects the wording of the save bar's error state. The design will not promise that a retry is safe until Codex confirms it.
