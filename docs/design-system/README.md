# Baltimore Schools 2.0: Design System

## Ownership

Under D-028 (2026-12-12), **Claude** is Lead Product Designer and Design System Architect. Claude owns this folder, `docs/design/`, all three Figma files, design specifications, design assets and design QA. **Codex** owns all engineering: application source code, implementation, database, authentication and authorisation, engineering tests and engineering documentation. The handoff runs design → owner approval → Codex implementation → Claude design QA (see [AGENTS.md](../../AGENTS.md)). History: D-009 → D-022 → D-028.

## Figma files

| File | Key / link | Purpose | Edited by |
|---|---|---|---|
| Baltimore Schools — Design System | [`ztCormP5f8byyaVkJV1GZ2`](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2) | Production library: foundations, components, patterns, templates and documentation | Claude |
| Baltimore Schools — Product Design | `jyGwpHE6PT3YMphxNM8x0o` (existing file, to be renamed by the owner) | Product screens; approved pilots; frozen BS2 V1 collections (migration source) | Claude (read-only until Phase 6) |
| Baltimore Schools — Explorations | [`slfX6SL63d5vlhXxdUfokS`](https://www.figma.com/design/slfX6SL63d5vlhXxdUfokS) | Unpublished experiments, kept out of production pickers | Claude (Codex's earlier pages preserved) |

All three files are in the **Website** team (Professional plan). The new files are currently in drafts. Publishing a library requires them to be in a team project (see owner actions).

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
| 08 — Education Components | Attendance roster and status control, student row, class summary | 4 |
| 09 — Patterns | Page header, list-detail, form flow, bulk draft actions, state handling | 5 |
| 10 — Templates | Dashboard, roster, form and detail templates at every Layout mode | 5 |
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
| [COMPONENT_API.md](COMPONENT_API.md) | Element, states, accessibility and tokens for each Phase 2 component, for Codex |
| [PUBLISHING.md](PUBLISHING.md) | Steps for the owner to publish the library |
| [PHASE_3_PROPOSAL.md](PHASE_3_PROPOSAL.md) | Proposed next phase |
| [tokens/](tokens/) | Generated `bs2-tokens.css` and `bs2-tokens.json` for Codex |
| [migration/](migration/) | Parity report, V1 usage census, V1 → library mapping |
| [previews/phase-1/](previews/phase-1/), [previews/phase-2/](previews/phase-2/) | Full-resolution (1×) exports of every board, and the Phase 2 composition comparisons |
| [ATTENDANCE_SCOPE_FINDINGS.md](ATTENDANCE_SCOPE_FINDINGS.md) | D-E findings and recommendation |
| [CHANGELOG.md](CHANGELOG.md) | Library releases and proposed changes (CR-xx) |
| [../design/DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md](../design/DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md) | Approved architecture (D-A to D-F) with the ten refinements |
| [../design/CLAUDE_DESIGN_AUDIT.md](../design/CLAUDE_DESIGN_AUDIT.md) | Independent audit that led to the decisions |

## Phases and approval gates

Each phase ends at an owner approval checkpoint.

| Phase | Scope | Status |
|---|---|---|
| 0 | Setup, ownership, library file, baseline | **Approved (D-029)** |
| 1 | Foundations and iconography | **Approved (D-031)** |
| 2 | Core components and navigation | **Delivered 2026-12-12, awaiting review** |
| 3 | Data display, feedback, complex components | Proposed ([PHASE_3_PROPOSAL.md](PHASE_3_PROPOSAL.md)); not started |
| 4 | Education components | — |
| 5 | Patterns and templates | — |
| 6 | Pilot migration (pixel parity), then refined pilots | — |
| 7 | Product design from the library (Claude, D-028) | — |
| 8 | Design-to-code mapping (Claude) and implementation (Codex) | — |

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
- The product file's BS2 V1 and "Reference exploration" collections are **frozen** until Phase 6. The approved Principal V2 depends on both.
- The library is published only after the phase gate. Explorations are never published.

## Component requests

Codex (or the owner) requests missing components here. Use the template in [CODEX_HANDOFF.md](CODEX_HANDOFF.md#component-request-template).

| # | Request | By / date | Screens | Status |
|---|---|---|---|---|
| — | No requests yet | | | |

## Owner actions (manual; not possible through the API)

1. Rename the existing product file to **"Baltimore Schools — Product Design"**.
2. In the Website team, create a project **"Baltimore Schools"** and move all three files into it. This is required before the library can be published.
3. In the product file, save a named version: **"Pre-migration baseline 2026-12-12"**.
4. After approving Phase 2, publish the library and enable it in the product file. Exact steps: [PUBLISHING.md](PUBLISHING.md).
5. Provide the additional reference images listed in [PHASE_1_PLAN.md §12](PHASE_1_PLAN.md#12-additional-reference-images-requested-from-the-owner).
