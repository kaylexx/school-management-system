# Visual direction briefs

**Current review:** See the [reference-driven Principal Dashboard analysis and deliverables](VISUAL_REFERENCE_ANALYSIS.md). The earlier directions below are retained as exploration history.

## Refined Principal Dashboard exploration

**Status:** Ready for owner review. The initial three directions were declined. Their briefs and frames are retained below as exploration history.

[02 — Refined Visual Exploration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=11-2)

| Deliverable | Figma | Preview |
|---|---|---|
| A · Attendance Workspace | [Principal Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=11-109) | [PNG](visual-exploration/refined-a-attendance-workspace.png) |
| B · Principal Briefing | [Principal Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=11-281) | [PNG](visual-exploration/refined-b-principal-briefing.png) |
| Shared typography and directional color | [Foundation board](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=11-438) | [PNG](visual-exploration/refined-typography-color.png) |

Both concepts use the same fictional school, week, attendance totals and daily records. The principal name and school mark are fictional or provisional. The reporting period and attendance link are static design controls. School scope, metric definitions, date-filter behavior and destination readiness depend on engineering contracts.

- **Attendance Workspace** uses indigo, grouped sidebar navigation, and an integrated rate and line chart. Coverage and the lowest day sit next to the chart, with daily records below. The labelled 92–100% line axis makes daily changes easier to read. This is the recommended direction for an application shell that can support more school workflows.
- **Principal Briefing** uses evergreen, top navigation, and a consolidated weekly summary. A zero-based bar chart and adjacent records table support a weekly readout. The horizontal navigation has less capacity if more destinations become eligible.

The type system uses Bricolage Grotesque Medium 500 and Semibold 600 for headings, metrics and brand text, plus Inter Regular 400, Medium 500 and Semibold 600 for interface text. Both renders were inspected and refined. Figma confirmed named text styles throughout and zero missing fonts. Sampled white-on-action contrast was 7.55:1 for Workspace and 8.48:1 for Briefing. The reporting-period outline against white measured 3.73:1 and 3.98:1 respectively. Runtime accessibility remains unverified.

Reference review informed reusable dashboard anatomy, quieter navigation, data-to-insight hierarchy, and explicit reporting scope. [Untitled UI](https://www.untitledui.com/components/dashboards) · [Linear](https://linear.app/now/behind-the-latest-design-refresh) · [Attio](https://attio.com/platform/reporting) · [Stripe Dashboard](https://support.stripe.com/questions/dashboard-home-page-charts-for-business-insights?locale=en-GB)

## Initial exploration archive

**Status:** Proposed for owner review. Baltimore Schools 2.0 is the working name. The palettes and font choices below are exploration inputs. Validate contrast, font metrics and implementation availability before approval. Both pilots use the same fictional content, labels, links and interaction rules in every direction.

## Fixed comparison fixture

| Principal Dashboard field | Fictional content |
|---|---|
| Context | North Harbor Middle School · 7–11 December 2026 |
| Summary cards | **96% attendance** (480/500 recorded marks present or late) · **20 absent marks** · **5 missing marks** (505 expected marks total) |
| Daily trend | Mon 97/100 (97%) · Tue 96/100 (96%) · Wed 98/100 (98%) · Thu 94/100 (94%) · Fri 95/100 (95%). The missing marks are outside these recorded denominators. |
| Text summary and action | “Thursday had the lowest recorded attendance at 94%.” · “View attendance” |
| Comparison states | Default · Loading · No records · Partial data · Unable to load. A valid zero belongs to a separate fixture from unavailable data. |

| Teacher Attendance field | Fictional content |
|---|---|
| Context | North Harbor Middle School · Friday, 11 December 2026 · Grade 7 Science · Period 2 |
| Initial roster | Avery Quinn — Present · Jordan Vale — Late · Casey Rowan — Absent (auto-marked) · Morgan Ellis — Unmarked |
| Script | Set Morgan to Present. Review “1 unsaved change.” Select “Save attendance.” Show “Attendance saved” after a successful fictional response. Replay with “Attendance wasn’t saved. Your change is still here. Try again.” |
| Additional states | Roster loading · No roster · Session expired · Auto-marked row. Use the same disabled or override behavior in all directions once policy is confirmed. Fixture save updates one row and sends no notification. |

The fictional attendance calculation counts late as attended. That convention, school scope and missing-mark denominator require production contract approval. Keep navigation labels, chart data, axis bounds, status words, action positions and tab order comparable across directions. Compare at 1440 and 390 CSS px, then stress-test at 320 CSS px. Use the same chart table and no school imagery or logo in the first comparison.

## Civic Editorial

**Experience.** An institutional publication adapted to daily school operations. Strong headings and ruled sections give users a predictable reading order. Warm paper and deep navy make the public identity feel related to the signed-in application.

| Aspect | Visual brief |
|---|---|
| Typography | Source Serif 4 for page titles and section headings, Source Sans 3 for controls, dense labels and body. Desktop page title around 36 px, section titles 22–24 px, body 16 px, utility labels 14 px. Use sans-serif tabular figures for tables and KPIs. |
| Palette | Warm background `#F7F4ED`, white panels `#FFFFFF`, ink `#172641`, navy action `#203B63`, secondary text `#4E5D70`, muted brass `#8A6318`, rule `#D9D5CC`. Brass accents section rules or callouts. Navy carries primary actions. |
| Layout and navigation | Twelve-column desktop grid with an eight-column content area and four-column summary at wide widths. A navy sidebar with text labels and a clear active marker. A compact mobile header opens the same menu. Serif hierarchy remains strongest at page level so dense controls stay legible. |
| Principal Dashboard | A ruled title and scope line lead into three number-first metric panels. The trend occupies the main column and the attendance summary and action sit alongside it. Stack in that reading order on mobile. |
| Data visualization | Navy trend line, clearly marked points, neutral rules and a brass accent for the lowest day paired with a direct label. Show the exact values in the shared text/table summary. |
| Teacher Attendance and components | White roster with fine dividers, restrained 6 px radii, opaque navy save control, inset focus indicator and text-labelled attendance selections. Use minimal elevation and quiet surface tints. Keep the serif out of individual rows. |

Evaluate whether the formal hierarchy reads naturally across age groups and whether titles leave enough room for the school scope and roster controls at 320 px.

## Operational Workspace

**Experience.** A focused workspace for repeated tasks and scanning. Keep controls aligned and activity density consistent across Principal Dashboard and Teacher Attendance.

| Aspect | Visual brief |
|---|---|
| Typography | Geist or Inter throughout, with semibold 28–32 px page titles, 18–20 px section titles, 15–16 px body and 14 px table labels. Align tabular numerals for percentages, counts and times. |
| Palette | Slate canvas `#F1F5F9`, white panels `#FFFFFF`, ink `#172538`, secondary text `#475569`, teal action `#0F5C55`, light teal selection `#DCEFEA`, rule `#CBD5E1`. Use a clearly outlined teal focus treatment with contrast checked against both canvas and panels. |
| Layout and navigation | Twelve-column grid, narrow labelled sidebar, concise title row and aligned filters. Use slab-like panels with crisp 4–6 px radii and subtle separation. On mobile, collapse filters into stacked controls and keep the primary action visible. |
| Principal Dashboard | Put three compact aligned KPI panels beneath the scope controls, with chart and attendance summary side by side at desktop widths. Give counts and denominators consistent alignment. |
| Data visualization | Teal line on white, direct lowest-day annotation, aligned axis labels and restrained gridlines. Put the chart summary next to the chart action on desktop and immediately below on mobile. |
| Teacher Attendance and components | Tight roster rhythm with visual column alignment. Keep large enough interaction targets in the desktop density. Use a full-width mobile save action and explicit per-row selection. Use clear border hierarchy, compact badges and little shadow. |

Evaluate time to mark, scanning mistakes and touch comfort. Check that the narrow layout preserves enough spacing for users with larger text settings.

## Community-First

**Experience.** A clear, welcoming interface with comfortable spacing and familiar language. Maintain the same task order and staff density options while carrying the visual language into future student and family screens.

| Aspect | Visual brief |
|---|---|
| Typography | Atkinson Hyperlegible Next for titles and UI. Use 32–34 px page titles, 20–22 px section titles, 16 px body and comfortable line height. Align numerals in metrics, and check the selected font's numeral features before handoff. |
| Palette | Warm blush canvas `#FAF5F2`, white panels `#FFFFFF`, ink `#2C2330`, plum action `#693455`, secondary text `#574A56`, pale plum selection `#F2E2EB`, rule `#DCCFD6`. Reserve pale tones for surfaces and reinforce selected states with an indicator and text. |
| Layout and navigation | Twelve-column desktop grid with a light sidebar, readable menu labels and a shaped active item. Space major sections generously. Use a drawer on narrow layouts with full-width menu targets. Content retains the same order as the other directions. |
| Principal Dashboard | Three softly separated cards share the same anatomy. The trend and plain-language summary sit in adjacent sections, with the summary using a light tint and a clear heading. |
| Data visualization | Plum line with clear points and a labelled lowest day. Keep axis labels close to their values and use light guides. Preserve the same chart table and text summary. |
| Teacher Attendance and components | Use a comfortable default density with a compact staff table variant. Rounded 10–12 px panels and controls, lightly tinted row feedback and clear button text. On mobile use stacked, labelled row controls so student identity stays attached to the choice. |

Evaluate whether the visual tone feels appropriate to families and school staff, and whether the compact roster preserves scan speed without losing the shared design language.

## Shared evaluation and recommendation

Use the same semantic status system across directions: text and icon or shape cues for Present, Absent, Late and Unmarked, independent of the brand action colour. Keep chart and table meanings stable. Measure whether reviewers can identify the correct school, time range and lowest attendance day, and complete the attendance save and failure scenarios. Check visual hierarchy, text and focus contrast, layout at narrow width, and suitability for extension to all five roles.

Use **Operational Workspace** as the first comparison baseline because attendance provides a concrete test of scanning and action clarity. Compare it with Civic Editorial for institutional identity and Community-First for reading comfort. The owner selects a direction after the same-fixture comparison. [Product foundation](PRODUCT_DESIGN_FOUNDATION.md)

## Phase 1 Figma exploration

[Product Design file](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o) · [Visual Exploration page](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-2)

| Direction | Principal Dashboard | Teacher Attendance | Foundation board |
|---|---|---|---|
| Civic Editorial | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-101) · [PNG](visual-exploration/a-civic-principal.png) | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-216) · [PNG](visual-exploration/a-civic-teacher.png) | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-344) · [PNG](visual-exploration/a-civic-foundation.png) |
| Operational Workspace | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-588) · [PNG](visual-exploration/b-operational-principal.png) | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-702) · [PNG](visual-exploration/b-operational-teacher.png) | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-829) · [PNG](visual-exploration/b-operational-foundation.png) |
| Community-First | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-1072) · [PNG](visual-exploration/c-community-principal.png) | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-1185) · [PNG](visual-exploration/c-community-teacher.png) | [Editable frame](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=2-1312) · [PNG](visual-exploration/c-community-foundation.png) |

The six screen frames are 1440 × 888 px. The three directions use the same fictional scope, metrics, daily chart values, role navigation and roster changes. Teacher Attendance shows the moment after Morgan changes from Unmarked to Present and before saving. Each board documents the initial mark, save success, retry copy and the simulated-notification message. The concepts are static and editable. A chart's vector, axes, labels and data summary can be edited separately.

**Review recommendation.** Use Operational Workspace for the next iteration. Its compact navigation, smaller vertical footprint and aligned controls fit repeated roster work. Civic Editorial offers the strongest institutional character, with a heavier navigation rail. Community-First offers the most comfortable visual rhythm, with a lower density for longer rosters.

**Engineering boundary.** Batch 01A reports simulated SMS and email under D-016. When a local notification is triggered, the sample copy explicitly says no message was sent. This fictional scenario saves one Present mark and does not trigger delivery. School scope, metric definitions and automatic override behavior remain implementation dependencies. Authenticated QA waits for Claude's synthetic environment confirmation. [Engineering decisions](../engineering/DECISIONS.md) · [Batch 01A progress](../engineering/PROGRESS.md)

These are exploration frames for direction approval. Final library publication, prototype wiring, responsive and runtime accessibility validation, and implementation handoff follow a later approval.

