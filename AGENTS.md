# AGENTS.md: Baltimore Schools 2.0

Shared operating guide for every AI agent working in this repository (Codex, Claude Code and any others). Agent-specific files (for example `CLAUDE.md`) add to this file and never override it.

## Project

- **What:** a multi-role school management platform (Administrator, Principal, Teacher, Parent, Student) undergoing modernization. "Baltimore Schools 2.0" is the temporary name (D-002).
- **Stack:** plain PHP 8.2 (XAMPP) + MariaDB 10.4, Bootstrap 5.1 portals, an AdminLTE 3 legacy admin, jQuery and vanilla JS. No framework, no build step (D-001).
- **Local URL:** `http://localhost/pgcps/` · **Branch:** `redesign-v2`
- **Start here:** the current checkpoint in [TASKS.md](docs/engineering/TASKS.md#current-checkpoint), then the [roadmap](docs/engineering/ENGINEERING_DELIVERY_ROADMAP.md), the [engineering handoff](docs/engineering/BATCH_01B_ENGINEERING_HANDOFF.md) and the [design handoff](docs/design-system/V2_FINAL_HANDOFF.md). Background: [PROJECT_AUDIT.md](docs/audit/PROJECT_AUDIT.md).
- **State (2026-12-14):** all 60 screens accepted and permanently frozen (D-043), product rules decided (D-039, D-041, D-044), implementation planned. Next: independent review by Codex. **Building is on hold until the [readiness checklist](docs/engineering/READINESS_CHECKLIST.md) is met. No batch is authorized.**

## Roles and ownership (D-038; history: D-009 → D-022 → D-028 → D-038)

| Area | Responsible | Other agent |
|---|---|---|
| **Building Version 2.0:** public website, shared application shell and visual components, Principal and Teacher | **Claude** | Codex independently reviews Claude's slices |
| **Building Version 2.0:** authentication and registration, Administrator, Parent, Student and migration coordination | **Codex** | Claude independently reviews Codex's slices |
| **Engineering foundation** of Batch 01B and its documents | Codex wrote it. Both keep it and extend it. | — |
| **Design:** design system, Figma, specifications, design checks | **Claude** | Codex reports findings |
| Direction, scope, start of each batch, acceptance, credentials, production, system settings | **Project owner** | Prepare instructions only |

- **No agent approves its own work as an independent review.** If the reviewer is not available, local work may continue where the dependencies allow it, and the review stays marked as outstanding.
- If the same agent built and also designed a part, the design check does not replace the independent review.
- Approved appearance changes only with permission from the owner ([CHANGELOG](docs/design-system/CHANGELOG.md), CR-xx). A gap in the design gets a [DN number](docs/design-system/V2_FINAL_HANDOFF.md#design-additions).

## Implementation rules

1. **Permission first.** A batch starts only after the owner authorizes it by its ID. Permission for one batch is not permission for the next.
2. **One owner per batch or explicitly assigned slice.** The [task board](docs/engineering/TASKS.md#implementation-version-20) records the builder and reviewer. Shared batches use separate path ownership. Use the approved [parallel workflow](docs/engineering/V2_PARALLEL_IMPLEMENTATION_PLAN.md).
3. **Same sources for both:** [roadmap](docs/engineering/ENGINEERING_DELIVERY_ROADMAP.md), [decision register](docs/design-system/DECISION_REGISTER.md), [design handoff](docs/design-system/V2_FINAL_HANDOFF.md), [engineering handoff](docs/engineering/BATCH_01B_ENGINEERING_HANDOFF.md). If two sources disagree, stop that part and write it down. For data and permissions, the engineering handoff is right.
4. **Look before work:** `git status`, the last commits, the checkpoint and the migration status. Never overwrite, revert, stage or commit changes of the other agent.
5. **Extend, do not replace.** Use the existing guards, transactions, school authority and record checks. No second version of a shared component or service, no new framework, no weaker check to make a test pass.
6. **Record:** progress, decisions about architecture, tests with results, known defects and what is left.
7. **Commits** are small, belong to one batch and name it, for example `V2-04: …`. Only with permission from the owner.
8. **Never without separate permission:** push, deploy, real messages, real data, new tools or Version 3.0 functions.

## Engineering conventions

For whoever builds. The rules for data, authority and errors in the [engineering handoff](docs/engineering/BATCH_01B_ENGINEERING_HANDOFF.md#authentication-authorization-and-failures) apply as well and come first.

- **Shared library** in `portal/lib/`. New code uses it. A helper is added once and reused.
- **Every PHP entry point** declares its access with `require_role(...)`, `require_role_json(...)` or the marker `// @public`. A role check alone is never enough for a record: check the school and the relationship too.
- **Database:** PDO prepared statements only. Schema changes only through numbered migrations in `database/migrations/`, each with a `down` part. Never create or change tables from page code.
- **Passwords:** `hash_password()` and `verify_password_and_upgrade()` only.
- **Messages:** always `notify_sms()` or `notify_mail()`. Never call a provider or `mail()` directly.
- **Output:** escape with `htmlspecialchars`; in JavaScript use `textContent` for data.
- **Errors:** general messages for people, details in the server log, no personal data in logs.
- **Contracts:** keep existing function signatures and JSON answers (D-003).

| Purpose | Command |
|---|---|
| PHP syntax | `C:\xampp\php\php.exe -l <file>` |
| Guard inventory | `C:\xampp\php\php.exe tools/check_guards.php --only=NONE` |
| Migrations, development only | `C:\xampp\php\php.exe database/migrate.php status` · `up` · `down N` (see [database/README.md](database/README.md)) |
| Suites, one after another | `C:\xampp\php\php.exe tests/cli/<name>_test.php` |

Database commands run only inside an authorized batch.

## Checkpoint and handover

Either agent must be able to continue from the repository alone, without any chat history. Write the [current checkpoint](docs/engineering/TASKS.md#current-checkpoint) at the end of every session, before a review, and before a change of agent.

| # | Field | Write |
|---|---|---|
| 1 | Active batch | ID, name and state |
| 2 | Builder | Claude or Codex, and since when |
| 3 | Last finished task | One sentence that can be checked |
| 4 | Commit or working tree | Commit hash and branch, or "not committed" |
| 5 | Changed files | List, also new and deleted files |
| 6 | Migrations | Last applied number, what is new, and whether it can be taken back |
| 7 | Test results | Suite, passed, failed, skipped, date, who ran it. Say what was not run. |
| 8 | Known defects | ID or short description, severity |
| 9 | Waiting for review | What, since when, for whom |
| 10 | Open dependencies | Decisions, design, data, owner actions |
| 11 | Exact next task | File or function, the expected result, and the first command |

**Change of agent**
1. The agent that stops finishes or takes back half-done work, runs the tests and writes the checkpoint. If it had no time, it says so in the checkpoint.
2. The owner assigns the next agent. The builder in the batch table is changed.
3. The agent that starts reads the checkpoint, compares it with `git status` and the migration status, repeats the tests, and notes differences before changing anything.

**States of a batch:** Planned → Authorized → In progress → Waiting for review → Changes needed → Reviewed → Accepted by the owner. Only the reviewer sets "Reviewed". Only the owner sets "Authorized" and "Accepted".

**Review record** (in TASKS.md): batch, commit, reviewer, date, what was checked and how, findings with severity, result, and what was not checked.

### Figma files (D-023)

| File | Owner |
|---|---|
| Baltimore Schools — Design System (`ztCormP5f8byyaVkJV1GZ2`) | Claude |
| Baltimore Schools 2.0 — Product Design (`jyGwpHE6PT3YMphxNM8x0o`) | Claude (Codex's approved screens are preserved as baselines) |
| Baltimore Schools — Explorations (`slfX6SL63d5vlhXxdUfokS`) | Claude; never published |

## Documentation map and ownership

| Path | Owner | Purpose |
|---|---|---|
| `docs/audit/` | Codex (written by Claude before D-028; history preserved) | Technical audit (evidence-tagged) |
| `docs/engineering/` | Shared since D-038. Reports of finished batches stay as their author wrote them. | Roadmap, contracts, engineering documentation |
| `docs/engineering/ENGINEERING_DELIVERY_ROADMAP.md` | Claude writes, Codex may propose changes in TASKS.md | The one roadmap for Version 2.0 |
| `portal/`, `database/`, `tests/`, `tools/`, `config/` templates | The builder of the active batch | Application |
| `docs/design/` | **Claude** (since D-028; Codex's earlier documents are preserved as history) | Product design direction, screen specs, product handoff |
| `docs/design-system/` | **Claude** | Design-system plans, governance, baselines, changelog, migration mapping, developer handoff |
| `tools/design/` | Claude | Design validation tools (`png_diff.mjs`) |
| `docs/engineering/TASKS.md` | Shared | Each agent edits its own rows. The section "Implementation: Version 2.0" is edited by the builder and the reviewer of the batch. |
| `docs/engineering/DECISIONS.md` | Shared | Append-only; the owner approves |
| `docs/engineering/PROGRESS.md` | Shared | Append-only; mark entries `[Claude]` / `[Codex]` |
| `DESIGN_SPECS.md` | Legacy design notes | Superseded by `docs/design-system/` |

Never overwrite or reformat another agent's documents. To propose a change, add a note in TASKS.md or PROGRESS.md.

## Non-negotiable rules

1. **Privacy.** The database contains minors' personal data.
   - Never read, copy, print or export personal records, password hashes, contact details or SMS content from the original data.
   - Use fictional data (`@example.test` emails, `555-01xx` phones) in designs, tests and documents.
2. **Databases.**
   - `baltimoreschool` (original) is **never written** and is read only through owner-approved metadata access.
   - All development uses `baltimoreschool_dev` with synthetic records (D-008).
3. **No outbound communication.** Do not send SMS or email or contact production services or Twilio. Local notifications go through the log driver.
4. **Credentials.**
   - Never place secrets in code, documents, chat or commits.
   - Secrets live only in the git-ignored `config/app.local.php`.
   - Do not print the contents of config files.
5. **Permission boundaries.** If a privileged operation is declined, do not retry it or work around it; record it and ask the owner.
6. **Git.** No commits, pushes or history rewrites without explicit owner instruction.
7. **Dependencies.** No installation (npm, phar, Composer, system software) without an approved proposal (D-007).
8. **System configuration.** No changes to XAMPP, the firewall or OS settings; prepare instructions for the owner.
9. **Business logic.** Preserve working behavior (D-003); record a regression baseline before refactoring.
10. **Evidence.** Distinguish verified facts, assumptions, runtime-pending items and proposals (`[V]`, `[A]`, `[R]`, `[P]`).

## From design to a finished screen

1. The approved Figma screen, its specification and the decision register are the source.
2. The builder implements the screen with the shared components and the existing services.
3. The builder checks the screen against the approved picture and the accessibility criteria.
4. The other agent reviews it independently. Findings go into TASKS.md and are corrected.
5. A limit that affects the design is written down as a DN item or a change request. The owner decides.

## Testing

- Browser testing uses **Playwright MCP** against `http://localhost/pgcps/` with **synthetic dev accounts only** (D-006).
- PHP CLI checks use the XAMPP binary `C:\xampp\php\php.exe` (8.2), not the PHP 8.4 on PATH.

## Security status

Open Critical findings exist (see [SECURITY_AND_ENVIRONMENT_AUDIT](docs/audit/SECURITY_AND_ENVIRONMENT_AUDIT.md)). Until the project owner authorizes production (batch V2-18):
- Do not expose this machine's web server or database to other networks.
- Do not start tunnels (Ngrok).
