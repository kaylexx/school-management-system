# AGENTS.md: Baltimore Schools 2.0

Shared operating guide for every AI agent working in this repository (Codex, Claude Code and any others). Agent-specific files (for example `CLAUDE.md`) add to this file and never override it.

## Project

- **What:** a multi-role school management platform (Administrator, Principal, Teacher, Parent, Student) undergoing modernization. "Baltimore Schools 2.0" is the temporary name (D-002).
- **Stack:** plain PHP 8.2 (XAMPP) + MariaDB 10.4, Bootstrap 5.1 portals, an AdminLTE 3 legacy admin, jQuery and vanilla JS. No framework, no build step (D-001).
- **Local URL:** `http://localhost/pgcps/` · **Branch:** `redesign-v2`
- **Start here:** [docs/audit/PROJECT_AUDIT.md](docs/audit/PROJECT_AUDIT.md), then [docs/engineering/TASKS.md](docs/engineering/TASKS.md).

## Roles and ownership (D-009)

| Area | Owner | Other agent may |
|---|---|---|
| Architecture, security, database, authentication/authorization, backend, frontend **implementation**, functional testing | **Claude Code** | Review and comment |
| Product/UX analysis, information architecture, visual direction, Figma design system, high-fidelity screens, component specs, developer handoff, visual QA | **Codex** | Review and comment |
| Credentials, production systems, system-wide configuration, approvals | **Project owner** | Prepare instructions only |

- Claude implements **only Figma designs that Codex has delivered and the owner has approved**, and does not set visual direction.
- Codex may build **isolated design concepts with fictional data**, and does not change application code or the database.

## Documentation map and ownership

| Path | Owner | Purpose |
|---|---|---|
| `docs/audit/` | Claude | Technical audit (evidence-tagged) |
| `docs/engineering/` | Claude | Plans, batches, decisions, tasks, progress |
| `docs/design/` | **Codex** | Design direction, design-system docs, handoff specs (Claude does not edit) |
| `docs/engineering/TASKS.md` | Shared | Each agent edits **only its own rows/section** |
| `docs/engineering/DECISIONS.md` | Shared | Append-only; the owner approves |
| `docs/engineering/PROGRESS.md` | Shared | Append-only; mark entries `[Claude]` / `[Codex]` |
| `DESIGN_SPECS.md` | Legacy design notes | Superseded by `docs/design/` once Codex publishes |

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

## Handoff protocol (design → engineering)

1. Codex publishes the design-system variables and components (Figma) plus a handoff note in `docs/design/`, with frame links, states, breakpoints and accessibility notes.
2. The owner approves; the decision is recorded in DECISIONS.md.
3. Claude implements the tokens and partials, then screens, and reports in PROGRESS.md.
4. Codex runs visual QA (Playwright MCP screenshots vs Figma) and files findings as `T-D-` notes; Claude fixes them.

## Testing

- Browser testing uses **Playwright MCP** against `http://localhost/pgcps/` with **synthetic dev accounts only** (D-006).
- PHP CLI checks use the XAMPP binary `C:\xampp\php\php.exe` (8.2), not the PHP 8.4 on PATH.

## Security status

Open Critical findings exist (see [SECURITY_AND_ENVIRONMENT_AUDIT](docs/audit/SECURITY_AND_ENVIRONMENT_AUDIT.md)). Until Batch 01 is done:
- Do not expose this machine's web server or database to other networks.
- Do not start tunnels (Ngrok).
