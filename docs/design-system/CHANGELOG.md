# Design System Changelog

The newest entries come first. Proposed changes stay under "Proposed" until the owner approves them.

## Change requests

| ID | Change | Current approved value | Status |
|---|---|---|---|
| CR-01 | Page title 36/44 | Display 44/52 | Deferred (D-032) |
| CR-02 | Sidebar width 240 | 224 | Deferred (D-032) |
| CR-03 | Desktop gutter 24 | 16 | Deferred (D-032) |
| CR-04 | Consolidate overlay shadow colour #17261F into #18261F | Two near-identical values | Deferred (D-032) |
| CR-05 | Compact density (36 / 44 / 16 / 48 / 8 / 16 / 12 / 8), desktop only | Comfortable only | **Approved (D-031)**. The CSS applies it from 1280 px only. |
| CR-06 | Tabular figures for numeric table cells and comparable numeric columns | Proportional figures | **Approved (D-032)**. Dashboard metrics and display type stay proportional. Figma cannot set this through its API, so it is applied in code with `--bs2-numeric-tabular`. Evidence: [board](previews/phase-2/CR-06-tabular-figures-proposal.png), [real rendering](previews/phase-2/CR-06-real-rendering.png). |
| CR-07 | Icon stroke 1.65 on the 24 px grid | Mixed 1.65, 1.70 and 1.80 | **Approved (D-031)** for the library. Product screens unchanged until migration. The Teacher field row difference is an accepted exception, limited to its three icons (D-032, [BASELINES.md](BASELINES.md)). Evidence: [v1-usage-census.json](migration/v1-usage-census.json) |
| CR-08 | Mark all present fills only unmarked rows | Legacy overwrites the draft | **Design approved (D-030, D-031)**. Not implemented until Codex confirms it. [Findings](ATTENDANCE_SCOPE_FINDINGS.md) |
| CR-09 | Metric card: equal 15 px side padding. The icon tile moves 2 px left. | 15 px left, 13 px right | **Approved (D-033).** Intentional difference. [Evidence](PHASE_3_REPORT.md#cr-09-metric-card-side-padding) |
| CR-10 | Saved alert: use the library check icon | Teacher V1 check icon, slightly different shape | **Approved (D-033).** Intentional difference. [Evidence](PHASE_3_REPORT.md#cr-10-saved-alert-icon) |
| CR-11 | Teacher roster: library icons, Status chip, and 10 px on both sides of the phone card | Teacher V1 icons and label; 11 px left, 9 px right | **Approved (D-034).** Exception limited to the option icons, the status label and the 1 px padding. [Evidence](PHASE_4_REPORT.md#cr-11-teacher-roster-rebuilt-from-the-library) |

### Phase 1 additions, approved in D-031

| ID | Token | Value |
|---|---|---|
| P1-01 | `Surface/Scrim` → `Color/Overlay/Scrim` | #101B15 at 48% |
| P1-02 | `Elevation/Modal` | 0 16 48, #18261F 16% |
| P1-03 | `Elevation/Floating` | 0 −4 16, #18261F 8% |
| P1-04 | `Layout/Card/Min width` | 240 (Desktop XL, Desktop, Tablet), 160 (Mobile). Subject to realistic-content tests in Phase 3. |

## Version 2.0 final acceptance (2026-12-14)

- All 60 screens in 213 frames are approved and permanently frozen (D-043). Final product file version: `2433006820938802442`. The library stays at 5.0.1, the tokens at 5.0.0.
- Only status texts of the handoff index changed for this step.

## Product file: additions for Version 2.0 (2026-12-14)

**Approved (D-043).** The library did not change. It stays at 5.0.1 and does not need to be published again. No token changed.

- Added on page 13: Documents for students, teachers, principals and administrators (S-08, T-11, P-12, A-08), and updates of 18 approved screens. Full list: [V2_ADDITIONS.md](V2_ADDITIONS.md).
- The approved frames were not edited. The handoff index on page 12 has two new tables for the additions.
- The menu entry Documents uses hidden entries of the library’s sidebar as an override. The sidebar sets of the library could show it as a standard entry in a later release (V3-35). Nothing depends on it.

## Version 2.0 design freeze (2026-12-14)

- All 56 screens, the design system and the handoff are accepted (D-037).
- `bs2-tokens.css` and `bs2-tokens.json` did not change. They stay at 5.0.0.
- From now on, a visual change needs written permission from the owner. CR-01 to CR-04 move to the [Version 3.0 backlog](V3_DESIGN_BACKLOG.md).

## Product file: Phase 8 (2026-12-14)

The library did not change. It stays at 5.0.1 and does not need to be published again.

**Added in the product file**

- Public website: 6 pages, 10 local parts, 9 temporary photos.
- Administrator setup: A-05 School years, A-06 Grades and classes, A-07 Subjects.
- Handoff index on page 12.
- Five variables in the collection "Public website (proposed)" and the text style Public/Hero 72/76. **Approved later the same day (D-037)** and exported to [bs2-public-tokens.css](tokens/bs2-public-tokens.css). The Figma names keep the word "proposed" because the file is frozen.

**Corrected**

- Notes of T-02: one save for the whole class, no message to families, corrections by the principal. Reason: the attendance rules built by Codex. The approved frames did not change.

## 5.0.1: Phase 6 Migration and Phase 7 Screens (2026-12-14)

**Added in the product file**

- Copies of the 11 approved screens that use the library. The originals are unchanged (11 of 11 `IDENTICAL`). See [PHASE_6_REPORT.md](PHASE_6_REPORT.md).
- 47 product screens in 123 layouts. See [PHASE_7_HANDOFF.md](PHASE_7_HANDOFF.md).

**Corrected in the library**

- Template 10.4 said that saving attendance never sends a message. In the current code it does, so the note now says so. Text only: no component, token or published value changed, so the library does not need to be published again. The Phase 5 preview image is older than this correction.

**Deprecated**

- The BS2 V1 and "Reference exploration" variables, styles and components in the product file. Nothing was deleted.

## 5.0.0: Phase 5 Page Templates (2026-12-12, approved in D-035)

**Added**

- Page header and Page shell on page 09. The library now has 85 components.
- Eleven templates on page 10, in 75 frames. See [PHASE_5_REPORT.md](PHASE_5_REPORT.md).
- Boards 9.1 (page anatomy and behaviour) and 9.2 (proposed requirements for grading scales, rooms and messaging, D-034).
- 2 variables (396 in total): `Size/Top bar small` and `Component/Top bar/Height small`, both 64. No earlier variable changed value.
- [PRINCIPAL_DASHBOARD_DESIGN_QA.md](PRINCIPAL_DASHBOARD_DESIGN_QA.md) and [migration/PHASE_6_READINESS.md](migration/PHASE_6_READINESS.md).

**Corrected to match the approved screens**

| Component | Was | Now | Approved source |
|---|---|---|---|
| Top bar, Mobile | 72 px high; tertiary menu button; 13 px scope text; account chip with border | 64 px; outlined menu button; 12 px scope text; account without border | 32:182, 32:311, 31:434, 31:580 |
| Page header, Mobile | Title 32/40 during Phase 5 | 36/40 | 32:311, 31:580 |

The approved screens did not change. Only library boards and Phase 5 templates use these parts.

**Changed wording:** boards 8.3, 8.4, 8.6, 8.7, 12.0 and 99.0 now show the D-034 decisions.

**Checks:** 11 of 11 approved frames `IDENTICAL`.

## 4.0.0: Phase 4 School-Specific Components (2026-12-12, approved in D-034)

**Added**

- 14 components with 90 variants on page 08: attendance, grades, timetable, people and messages. The library now has 83 components and 446 variants. See [PHASE_4_REPORT.md](PHASE_4_REPORT.md).
- 18 variables (394 in total): Primitives 8, Component 10. Most carry sizes measured in the approved Teacher screens. Three new sizes, approved in D-034: timetable period column 112, lesson minimum height 84, score field 112. The phone card padding of 10 is approved with CR-11.
- Boards 8.1 to 8.7. Boards 12.0 and 99.0 are updated.
- [DESIGN_ROADMAP.md](DESIGN_ROADMAP.md).

**Design decisions made under D-033**

| Decision | Reason |
|---|---|
| One Person summary for student, teacher and parent | The layout is the same; only the facts differ |
| No new component for counts, save bar, assignments, conflicts or the sending form | Existing parts cover them |
| Rosters hide the Status column; the component can still show it | The control already shows the mark (D-024) |
| "Nothing recorded" instead of "Missing" for grades | The application does not know whether work was handed in |
| No previous or next week in the timetable | Lessons repeat every week, and those buttons do nothing today |
| No child name on a parent's waiting request | It would confirm that the student exists |
| Delivery words are Sent, Not sent, Simulated and No phone number | Nothing records whether a message arrived |

**Unchanged**

- All 376 earlier variables keep their values. Pixel regression: 11 of 11 `IDENTICAL`. The product file was read only.

## 3.0.0: Phase 3 Data Display, Feedback and Form Patterns (2026-12-12, approved in D-033)

**Approval outcome**

- CR-09 and CR-10 approved as intentional visual differences. Baseline images and the 0.1% limit are unchanged.
- Dialog 400 and 560, side panel 440, toast 360 and horizontal bar 16 approved as **preferred** sizes. Components shrink to fit smaller viewports.
- Metric cards: at the 320 px viewport, a simple card may be 136 px wide in two columns if its text stays readable and inside the card. Any card with a chart, a long label or more supporting text takes the full width. `Layout/Card/Min width` stays 240 and 160.
- Grade distribution: horizontal bars preferred. The approved doughnut screen stays as a historical baseline until migration.
- Teacher sidebar: Overview; Attendance (Take attendance, Auto-absence); My classes (Grades, Assignments, Roster, Schedule); Follow-up (Messages, Reports).
- Navigation group: new property `Show item 2`, so a group can hold one item.

**Added**

- 36 components with 123 variants on pages 05, 06 and 07: tables, metric cards, charts, alerts, banners, toasts, loading and empty states, dialogs, side panel and form patterns. The library now has 69 components and 356 variants.
- 52 variables (376 in total): Primitives 23, Component 29. Most carry values measured in the approved screens. New sizes: dialog widths 400 and 560, side panel 440, toast 360, horizontal chart bar 16.
- 19 icons (45 in total), on the same 24 px grid and 1.65 stroke.
- Boards 4.8, 5.1 to 5.5, 6.2 to 6.4, 7.1 and 7.2.

**Changed, as decided in D-032**

| Component | Change |
|---|---|
| Sidebar, drawer | Principal has three groups: Overview, School operations, Management. The drawer uses the same selected style as the sidebar. |
| Sidebar | 16 px margins on both sides. This is an **intentional refinement** of the approved 17 and 15 px. A frozen copy of the Phase 2 version stays on board 4.7. |
| Administrator sidebar | Each setup item has its own icon. Book is no longer used twice. |
| Avatar | Optional photo and a loading state. Initials stay the default and the fallback. |
| Tabs | Scrolls inside its own row when the tabs do not fit, with a fade on the side that has more. |
| Button | Long labels wrap and the button grows. Labels are no longer cut with an ellipsis. |

**Fixed**

- Text input, Textarea and Select: the error message and placeholder could not be edited as properties. They now can (`Error text`, `Placeholder`). The 123 existing instances kept their text.

**Tokens**

- `bs2-tokens.css` and `.json` regenerated as 3.0.0. The focus-ring and Compact density corrections from 2.0.0 are kept and listed in both files. Checked in a browser: Compact applies at 1300 px and not at 1000 px, and the focus ring renders.

**Unchanged**

- All 324 earlier variables keep their values. Pixel regression: 11 of 11 `IDENTICAL`. The product file was read only.

## 2.0.0: Phase 2 Core Components and Navigation (2026-12-12, approved in D-032)

**Added**

- 33 components with 224 variants and 121 properties on pages 03, 04 and 06. See [COMPONENT_API.md](COMPONENT_API.md).
- 70 variables (324 in total): Primitives 24, Semantic 4, Density 1, Component 41. Most carry values already present in the approved designs.
- **New sizes for owner review**, with no equivalent in the approved screens: small and large avatar (24, 44), count badge (20), checkbox and radio (20), switch (40 × 24), textarea minimum (96), tooltip maximum width (280), menu minimum width (200), badge micro padding (2), Compact navigation item (36).
- Boards 3.1 to 3.7, 4.1 to 4.7, 6.1 and the CR-06 proposal. Board 12.0 gained the component-to-code mapping.
- Documents: COMPONENT_API, PHASE_3_PROPOSAL, PUBLISHING, and `previews/phase-2/`.

**Fixed in the token export**

- `--bs2-focus-ring` was declared twice, and the second declaration referred to itself, so the focus ring would not have rendered. The shadow is now `--bs2-focus-ring-style`.
- Compact density did not reach component tokens inside a compact container. They are now declared again there.
- Compact density now applies only from 1280 px.

**Unchanged**

- No approved value changed. All 254 Phase 1 variables keep their values. Pixel regression: 11 of 11 `IDENTICAL`. The product file was read only.

## 1.0.0: Phase 1 Foundations (2026-12-12)

**Added (library `ztCormP5f8byyaVkJV1GZ2`)**

- Variables (254): Primitives 102 (hidden from publishing), Semantic 113, Density 8 × 2 modes (Comfortable, Compact), Layout 12 × 4 modes (Desktop XL, Desktop, Tablet, Mobile), Component 19. Every variable has a description, scopes and WEB code syntax `var(--bs2-*)`.
- Styles: 22 text, 7 effect, 4 grid, 1 paint (`Gradient/Feature`).
- 17 icon components (`Icon/*`) migrated from the V1 geometry.
- Documentation kit (board header, section heading, status badge, guideline, note) and 16 boards: 1.0–1.10b, 2.0, 11.0, 12.0, 99.0.
- Page headers on all 14 pages rebound from literal scaffold colours to variables.
- Additions with no new value: `Text/Link`, `Icon/Subdued`, `Icon/On feature`, `Attendance/Unmarked *`, `Attendance/No SMS *`, `Brand/25` and `Neutral/160` ramp steps, `Label/Strong`, `Body/Supporting`, two layout booleans.
- `docs/design-system/tokens/bs2-tokens.css` and `.json`, `migration/` reports, `previews/phase-1/`.

**Unchanged**

- No approved value changed. Parity: 279 values, 0 mismatches. Pixel regression: 11 of 11 `IDENTICAL`.
- The product file was read only.

## 0.0.1: Phase 0 (2026-12-12)

**Added**

- The library file "Baltimore Schools — Design System" with 14 pages (00 to 12, 99), each with a page header that states its scope and status.
- The file "Baltimore Schools — Explorations" with separate Codex and Claude exploration pages and an archive page.
- `docs/design-system/`: README, Phase 1 plan, Codex handoff, baselines manifest, attendance scope findings, and this changelog.
- `tools/design/png_diff.mjs` for pixel regression.

**Unchanged**

- The product file `jyGwpHE6PT3YMphxNM8x0o`: all pages, the V1 collections and styles, the approved pilots, and the Claude POC page (47:2), which is preserved under D-F.
