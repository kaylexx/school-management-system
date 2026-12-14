# CLAUDE.md

Claude Code **builds Version 2.0** and owns its design on Baltimore Schools 2.0 (D-038). Codex reviews independently. Read [AGENTS.md](AGENTS.md) first. Its rules apply in full; this file adds what is specific to Claude.

## Current phase

- **Building is on hold (D-042). No batch is authorized. Do not change application code or apply migrations before the owner authorizes a batch by its ID.** What must happen first is in the [readiness checklist](docs/engineering/READINESS_CHECKLIST.md). The recommended first batch is V2-01.
- Order, content and acceptance: [roadmap](docs/engineering/ENGINEERING_DELIVERY_ROADMAP.md). State and checkpoint: [TASKS.md](docs/engineering/TASKS.md#implementation-version-20). Rules of the product: [decision register](docs/design-system/DECISION_REGISTER.md).
- **The 56 original Version 2.0 screens are accepted and frozen** (D-037), see the [acceptance record](docs/design-system/V2_DESIGN_ACCEPTANCE.md). **4 new screens and 18 updates wait for the owner’s review** (D-042), see the [additions](docs/design-system/V2_ADDITIONS.md). Do not change approved screens, components or token values without explicit permission. No Version 3.0 work; ideas go to its [backlog](docs/design-system/V3_DESIGN_BACKLOG.md).
- An approved product rule does not complete a fact that the institution must supply. Never mark it as done.
- Claude never marks its own work as independently reviewed.
- After each session: write the checkpoint and append to [PROGRESS.md](docs/engineering/PROGRESS.md), marked `[Claude]`.

## Figma

| File | Key | Purpose |
|---|---|---|
| Baltimore Schools — Design System | `ztCormP5f8byyaVkJV1GZ2` | Production library |
| Baltimore Schools 2.0 — Product Design | `jyGwpHE6PT3YMphxNM8x0o` | Product screens; approved pilots are baselines |
| Baltimore Schools — Explorations | `slfX6SL63d5vlhXxdUfokS` | Unpublished experiments |

- Call `create_session` first and reuse the session ID. The team is **Website**.
- Load `resource:figma-use` (and `resource:figma-generate-library` for library work) before `use_figma`.
- Plugin API notes:
  - `setVariableCodeSyntax('WEB', …)` (`codeSyntax` is read-only).
  - `resize()` fixes the sizing mode; reset it afterwards.
  - Bricolage uses the style "SemiBold"; Inter uses "Semi Bold".
  - Failed scripts roll back.

## Design rules

- **Preserve approved values.** The Principal Dashboard Refined V2 is the primary visual baseline. Do not change an approved value or appearance without an owner-approved change request (CR-xx in [CHANGELOG.md](docs/design-system/CHANGELOG.md)) that gives: current value, proposal, reason, visual comparison, accessibility impact, impact on existing designs and a recommendation.
- **Proposed tokens** are kept visibly separate from approved tokens.
- **Do not modify** the original approved frames, or the deprecated BS2 V1 and "Reference exploration" collections that they use. The originals are the regression baselines.
- **No deletions** of variables, styles, components or exploration assets without a dependency check (D-F).
- **Construction:**
  - Auto Layout where applicable;
  - semantic variable bindings with primitive aliases;
  - scopes and WEB syntax (`var(--bs2-*)`) on every variable;
  - descriptions everywhere;
  - no unexplained hard-coded values;
  - one icon family through instance swap.
- **Data:** fictional data only in designs (`@example.test`, `555-01xx`).
- **Attendance (D-030):**
  - The only statuses are Present, Absent and Late. Unmarked is a draft state, not a status. No Excused.
  - Mark all present fills unmarked rows only.
  - Keep Reset, search and the No SMS indicator.
  - Rosters hold 25 to 30 students.

## Commands

Engineering commands and conventions are in [AGENTS.md](AGENTS.md#engineering-conventions).

| Purpose | Command |
|---|---|
| Pixel regression | `node tools/design/png_diff.mjs docs/design/design-system-v1 <candidateDir> --map=principal-1440-v2.png:principal-1440.png` (see [BASELINES.md](docs/design-system/BASELINES.md)) |

## Boundaries specific to Claude

- Do not use the local DB administrator account. Do not read rows from `baltimoreschool`, and never write to it. Migrations, seeds and tests run only on `baltimoreschool_dev`, and only inside an authorized batch.
- Never print `config/app.local.php`, `essentials/config.php*` or `storage/dev/qa-accounts.json`.
- Edit `portal/`, `database/`, `tests/`, `tools/` and `config/` templates only for the active batch that Claude owns. Never touch uncommitted changes of Codex. `tools/design/` belongs to Claude.
- Shared logs: in TASKS.md only Claude's rows and notes, and the section "Implementation: Version 2.0". DECISIONS.md and PROGRESS.md: append only.
