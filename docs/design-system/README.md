# Baltimore Schools 2.0: Design System

> **The 56 original screens of Version 2.0 are accepted and frozen (2026-12-14, D-037).** See the [acceptance record](V2_DESIGN_ACCEPTANCE.md). 4 new screens and 18 updates are designed and wait for the owner’s review (D-042): see the [additions](V2_ADDITIONS.md). Claude builds and Codex reviews (D-038); building has not started. Approved screens change only with the owner's written permission.

## Ownership

Claude is Lead Product Designer and Design System Architect. Claude owns this folder, `docs/design/`, all three Figma files, design specifications, design assets and design QA. Since D-038 (2026-12-14) Claude also builds Version 2.0, and **Codex** reviews code, security, permissions and tests independently. Codex builds when the owner assigns it. The steps from design to a finished screen are in [AGENTS.md](../../AGENTS.md). History: D-009 → D-022 → D-028 → D-038.

## Figma files

| File | Key / link | Purpose | Edited by |
|---|---|---|---|
| Baltimore Schools — Design System | [`ztCormP5f8byyaVkJV1GZ2`](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2) | Production library: foundations, components, patterns, templates and documentation | Claude |
| Baltimore Schools 2.0 — Product Design | [`jyGwpHE6PT3YMphxNM8x0o`](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o) | Product screens for every portal; approved pilots; deprecated BS2 V1 collections | Claude |
| Baltimore Schools — Explorations | [`slfX6SL63d5vlhXxdUfokS`](https://www.figma.com/design/slfX6SL63d5vlhXxdUfokS) | Unpublished experiments, kept out of production pickers | Claude (Codex's earlier pages preserved) |

All three files are in the **Website** team, in the folder **Baltimore Schools Product Design** (confirmed by the owner on 2026-12-12). The library is published and turned on in the product file (confirmed on 2026-12-14).

## Library pages

| Page | Contents | Phase |
|---|---|---|
| 00 — Cover and Getting Started | Files, ownership, how to use, board template | 0–1 |
| 01 — Foundations | Colour, typography, spacing, radius, elevation, layout, density, motion | 1 |
| 02 — Iconography | Single outline family, `Icon/*` components | 1 |
| 03 — Core Components | Button, inputs, select, checkbox, radio, switch, badge, avatar, tooltip | 2 |
| 04 — Navigation | Sidebar (all 5 portals), top bar, tabs, breadcrumbs, pagination, mobile drawer | 2 |
| 05 — Data Display | Metric card, table cells and rows, lists, charts (shells), key-value | 3 |
| 06 — Feedback and Overlays | Alerts, toasts, modals, drawers, empty, loading, error, unavailable | 3 |
| 07 — Complex Components | Data table, filter bar, form sections, save bar | 3 |
| 08 — Education Components | Attendance mark and roster, class picker, grades, timetable, people, family links, messages | 4 |
| 09 — Patterns | Page header, page shell, page behaviour, proposed requirements | 5 |
| 10 — Templates | Eleven page templates in 75 frames | 5 |
| 11 — Accessibility | Contrast tables, focus, targets, keyboard, reflow results | Ongoing |
| 12 — Developer Handoff | Token to CSS mapping (Phase 1), property to parameter tables and SVG list (Phase 8) | 1, 8 |
| 99 — Changelog and Deprecations | Mirror of [CHANGELOG.md](CHANGELOG.md) | Ongoing |

## Documents

| Document | Purpose |
|---|---|
| [PHASE_1_PLAN.md](PHASE_1_PLAN.md) | Foundations plan, validation policy, acceptance criteria, MCP limits |
| [BASELINES.md](BASELINES.md) | The 11 baseline frames, their hashes, and how to compare |
| [CODEX_HANDOFF.md](CODEX_HANDOFF.md) | Superseded by D-028; kept for history and the component request template |
| [PHASE_2_PLAN.md](PHASE_2_PLAN.md) | Phase 2 plan and its outcome |
| [COMPONENT_API.md](COMPONENT_API.md) | Element, states, accessibility and tokens for every component, for Codex |
| [NAVIGATION_INVENTORY.md](NAVIGATION_INVENTORY.md) | Navigation matrix: every destination in the five portals, its status and where it belongs |
| [PUBLISHING.md](PUBLISHING.md) | Steps for the owner to publish the library |
| [PHASE_3_PROPOSAL.md](PHASE_3_PROPOSAL.md) | Phase 3 plan, as proposed |
| [PHASE_3_REPORT.md](PHASE_3_REPORT.md) | Phase 3 results, differences and decisions needed |
| [PHASE_4_PROPOSAL.md](PHASE_4_PROPOSAL.md) | Phase 4 plan, as proposed |
| [PHASE_4_REPORT.md](PHASE_4_REPORT.md) | Phase 4 results, CR-11 and decisions |
| [PHASE_5_REPORT.md](PHASE_5_REPORT.md) | Phase 5 templates, findings and proposed requirements |
| [PHASE_6_REPORT.md](PHASE_6_REPORT.md) | Migration of the 11 approved screens: links, differences, deprecated parts |
| [V2_FINAL_HANDOFF.md](V2_FINAL_HANDOFF.md) | **Start here to build:** all 60 screens, implementation matrix, rules for forms, states and accessibility |
| [V2_ADDITIONS.md](V2_ADDITIONS.md) | New screens, every change of an approved screen, links and previews. Waits for the owner’s review |
| [Readiness checklist](../engineering/READINESS_CHECKLIST.md) | What must be true before building, before real use and before production |
| [Review package](../engineering/CODEX_REVIEW_PACKAGE.md) | Everything Codex needs for the independent review |
| [Roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md) | Batches V2-01 to V2-18: order, content, tests, review |
| [SCREEN_SPECIFICATIONS.md](SCREEN_SPECIFICATIONS.md) | Actions, states, dialogs and accessibility notes of every screen |
| [PUBLIC_WEBSITE_SPEC.md](PUBLIC_WEBSITE_SPEC.md) | Components, tokens and layout of the public website |
| [IMPLEMENTATION_BACKLOG.md](IMPLEMENTATION_BACKLOG.md) | Work left for building: corrections, tests, services, defects, content |
| [V2_DESIGN_ACCEPTANCE.md](V2_DESIGN_ACCEPTANCE.md) | What the owner accepted, and what that does not mean |
| [DECISION_REGISTER.md](DECISION_REGISTER.md) | The approved product rules, the access model for documents, and what the institution must still supply |
| [V3_DESIGN_BACKLOG.md](V3_DESIGN_BACKLOG.md) | Ideas moved to Version 3.0 |
| [PHASE_8_REPORT.md](PHASE_8_REPORT.md) | Public website, Administrator setup, audit and closure |
| [PHASE_7_HANDOFF.md](PHASE_7_HANDOFF.md) | The first handoff of the 47 screens, with code findings. Status columns are replaced by the final handoff. |
| [PRINCIPAL_DASHBOARD_DESIGN_QA.md](PRINCIPAL_DASHBOARD_DESIGN_QA.md) | Final design QA of the Principal dashboard preview |
| [TEACHER_ATTENDANCE_DESIGN_QA.md](TEACHER_ATTENDANCE_DESIGN_QA.md) | Design QA of the Take attendance preview |
| [DESIGN_ROADMAP.md](DESIGN_ROADMAP.md) | Remaining phases, effort, screens, and what Codex can build when |
| [tokens/](tokens/) | `bs2-tokens.css` and `bs2-tokens.json` for the library, `bs2-public-tokens.css` for the public website |
| [migration/](migration/) | Phase 6 readiness, parity report, V1 usage census, V1 → library mapping |
| [previews/phase-1/](previews/phase-1/), [previews/phase-2/](previews/phase-2/), [previews/phase-3/](previews/phase-3/), [previews/phase-4/](previews/phase-4/), [previews/phase-5/](previews/phase-5/), [previews/phase-6/](previews/phase-6/), [previews/phase-7/](previews/phase-7/), [previews/phase-8/](previews/phase-8/), [previews/phase-9/](previews/phase-9/) | Full-resolution (1×) exports of every board. Phase 7 to 9 previews are reduced. Later folders have the updated versions of earlier boards. |
| [ATTENDANCE_SCOPE_FINDINGS.md](ATTENDANCE_SCOPE_FINDINGS.md) | D-E findings and recommendation |
| [CHANGELOG.md](CHANGELOG.md) | Library releases and proposed changes (CR-xx) |
| [../design/DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md](../design/DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md) | Approved architecture (D-A to D-F) with the ten refinements |
| [../design/CLAUDE_DESIGN_AUDIT.md](../design/CLAUDE_DESIGN_AUDIT.md) | Independent audit that led to the decisions |

## Phases and approval gates

Each phase ends at an owner approval checkpoint. Approval covers the design. What is built and tested is in the [implementation matrix](V2_FINAL_HANDOFF.md#implementation-matrix).

| Phase | Scope | Status |
|---|---|---|
| 0 | Setup, ownership, library file, baseline | **Approved (D-029)** |
| 1 | Foundations and iconography | **Approved (D-031)** |
| 2 | Core components and navigation | **Approved (D-032)** |
| 3 | Data display, feedback, dialogs and form patterns | **Approved (D-033)** ([PHASE_3_REPORT.md](PHASE_3_REPORT.md)) |
| 4 | Education components | **Approved (D-034)** ([PHASE_4_REPORT.md](PHASE_4_REPORT.md)) |
| 5 | Patterns and templates | **Approved (D-035)** ([PHASE_5_REPORT.md](PHASE_5_REPORT.md)) |
| 6 | Pilot migration (pixel parity), then refined pilots | **Approved (D-036)** ([PHASE_6_REPORT.md](PHASE_6_REPORT.md)) |
| 7 | Product design from the library (Claude, D-028) | **Approved (D-036)**, all 47 screens |
| 8 | Public website, Administrator setup, final audit and handoff | **Approved and closed (D-037)** ([PHASE_8_REPORT.md](PHASE_8_REPORT.md)) |
| 9 | Additions for Version 2.0: documents, recovery for families and the gaps of D-039 | **Waits for the owner’s review (D-042)** ([V2_ADDITIONS.md](V2_ADDITIONS.md)) |

## Governance

**Change classes**

| Class | Examples | Approval |
|---|---|---|
| Refactor | Re-pointing an alias to a primitive with the same value, renaming with a migration note, adding a description | Claude, logged in the changelog |
| Addition | A new component, variant, token or style that does not change existing output | Claude, reviewed at the phase gate |
| Visual change | Any change to a value or appearance used by an approved screen | **Owner**, raised as a CR-xx entry |
| Breaking change | Removing or renaming a published component or property | **Owner**, plus a deprecation period on page 99 |

**Rules**

- No deletions of variables, styles, components or exploration assets without a dependency check (D-F). Deprecate first, then remove after the check.
- The product file's BS2 V1 and "Reference exploration" collections are **deprecated**: do not use them for new work. They stay, because the original approved frames depend on both.
- The library is published only after the phase gate. Explorations are never published.

## Component requests

Codex (or the owner) requests missing components here. Use the template in [CODEX_HANDOFF.md](CODEX_HANDOFF.md#component-request-template).

| # | Request | By / date | Screens | Status |
|---|---|---|---|---|
| — | No requests yet | | | |

## Owner actions (manual; not possible through the API)

| # | Action | Status |
|---|---|---|
| 1 | Name the product file | **Done** (2026-12-12): "Baltimore Schools 2.0 — Product Design" |
| 2 | Put all three files in one team folder | **Done** (2026-12-12): "Baltimore Schools Product Design" |
| 3 | In the product file, save a named version: "Pre-migration baseline 2026-12-12" | **Done** by Claude (2026-12-12) |
| 4 | Publish the library and turn it on in the product file ([steps](PUBLISHING.md)) | **Done** (confirmed through the API on 2026-12-14) |
| 5 | Provide the additional reference images listed in [PHASE_1_PLAN.md §12](PHASE_1_PLAN.md#12-additional-reference-images-requested-from-the-owner) | Optional |
