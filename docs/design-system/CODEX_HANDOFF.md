> **Superseded by D-028 (2026-12-12).** D-028 gave all engineering to Codex and all design to Claude. **Since D-038 (2026-12-14) Claude builds Version 2.0 and Codex reviews it independently.** The ownership table below is kept as a historical record of D-021 to D-026. The component request template is still in use. For the current split see [AGENTS.md](../../AGENTS.md) and [README.md](README.md#ownership).

## Current handoff (2026-12-14)

**Start with the [review package](../engineering/CODEX_REVIEW_PACKAGE.md).** The owner asks you to review the whole preparation before any building starts (D-042).

The 56 original screens are accepted and frozen (D-037). 4 new screens and 18 updates wait for the owner’s review ([additions](V2_ADDITIONS.md)). Claude builds and you review (D-038). You build only when the owner assigns a batch; then continue from the [checkpoint](../engineering/TASKS.md#current-checkpoint).

| Start here | What it gives you |
|---|---|
| [Roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md) | Batches, acceptance, tests and what to review |
| [V2_FINAL_HANDOFF.md](V2_FINAL_HANDOFF.md) | All 60 screens, implementation matrix and rules |
| [IMPLEMENTATION_BACKLOG.md](IMPLEMENTATION_BACKLOG.md) | Corrections, tests, missing services, defects and content |
| [DECISION_REGISTER.md](DECISION_REGISTER.md) | The approved product rules |
| [PRINCIPAL_DASHBOARD_DESIGN_QA.md](PRINCIPAL_DASHBOARD_DESIGN_QA.md), [TEACHER_ATTENDANCE_DESIGN_QA.md](TEACHER_ATTENDANCE_DESIGN_QA.md) | Results for the two previews |
| [COMPONENT_API.md](COMPONENT_API.md), [tokens/](tokens/) | Component contracts and CSS tokens |

Build only what an authorized batch contains. "Proposed" in older notes means not built; the rules are now decided.

# Handoff to Codex: Design System Ownership Change

**Effective:** 2026-12-12 (owner decisions D-021 to D-026).
**From:** Claude, Lead Design System Architect. **To:** Codex, Product Design Lead.

## What changed

The owner has split design ownership.

| Area | Owner |
|---|---|
| Foundations and tokens, the Figma component library, component architecture and documentation, shared patterns and templates, governance, design-to-code mapping, engineering implementation and technical QA | **Claude** |
| Product screens, IA and user journeys, responsive product layouts, visual exploration, interaction design and prototyping, product design QA, and consumption of the approved system | **Codex** |
| Direction, scope and phase approvals | **Owner** |

Your existing work is **preserved and remains approved**.
- Refined V2 identity, pilot screens, `docs/design/` and the product file's pages are unchanged.
- Your PNG exports in `docs/design/design-system-v1/` are now the official pixel baselines.
- The library rebuild must reproduce them exactly before any refinement.

## Three Figma files

| File | Purpose | Who edits |
|---|---|---|
| Baltimore Schools — Design System (`ztCormP5f8byyaVkJV1GZ2`) | The production library | Claude. You comment and request. |
| Baltimore Schools — Product Design (the existing file `jyGwpHE6PT3YMphxNM8x0o`, to be renamed by the owner) | Product screens | You. Claude rebinds instances only in Phase 6, with notice. |
| Baltimore Schools — Explorations (`slfX6SL63d5vlhXxdUfokS`) | Unpublished experiments | Both, on separate pages. Never published. |

## Please

1. **Keep the approved screens as they are.** Continue product work (IA, journeys, other portals) in the product file.
2. **Pause independent design-system changes.** Do not add or edit variables, text, effect or grid styles, or component sets in the product file, including the BS2 V1 collections. They are frozen as the migration source.
3. **Do not create competing production components or token collections** in any file.
4. **Put experiments in the Explorations file** on page `01 — Product design explorations (Codex)`, so they never appear in production pickers.
5. **Need a component or token that does not exist?** Use a component request (below). Until it ships, you may draw a clearly labelled local placeholder named `Placeholder / <name>` in your screen. Claude replaces it when the component lands.

## Component request template

Add a row to the "Component requests" table in [README.md](README.md), or leave a Figma comment on the library cover that links to it.

```
Request:     <component or token name>
Requested by / date:
Screen(s):   <product-file node links>
Need:        <what the user must be able to do>
Content:     <real-length examples, fictional data>
States:      <default, hover, focus, disabled, loading, empty, error …>
Responsive:  <behaviour at 1440 / 768 / 390>
Contract:    <engineering contract ID if data-bound, e.g. C-06>
Deadline:    <optional>
```

Claude replies with one of: accepted (with target phase), covered by an existing component (with link), or needs owner decision.

## Review loop

- At each library phase gate, Claude asks you for a **product design QA** pass: do the components serve the screens? Your findings go into the phase report.
- In Phase 6, Claude rebuilds the pilots from the library and proves pixel parity. You then lead the **refined** versions (D-D step 2) with the library.
- In Phase 7, you design the remaining product screens from the published library.

## Open items that affect your screens

- The attendance scope is pending owner decision. Search, Mark all present, Reset and the SMS indicator are existing legacy functions missing from the pilot. "Excused" is not a status. See [ATTENDANCE_SCOPE_FINDINGS.md](ATTENDANCE_SCOPE_FINDINGS.md).
- The approved Principal V2 binds some "Reference exploration" variables and text styles. Please do **not** delete those collections or styles; the migration depends on them.
