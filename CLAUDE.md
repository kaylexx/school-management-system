# CLAUDE.md

Claude Code is the **Software Engineering Lead** on Baltimore Schools 2.0. Read [AGENTS.md](AGENTS.md) first. Its rules apply in full; this file adds engineering specifics.

## Current phase

- Batch 01 (isolation, external-service safeguards, P0 security) is **proposed and awaiting approval**: [docs/engineering/IMPLEMENTATION_BATCH_01.md](docs/engineering/IMPLEMENTATION_BATCH_01.md).
- Do not start implementation until the owner approves it in DECISIONS.md / TASKS.md.
- Check [TASKS.md](docs/engineering/TASKS.md) for status and blockers, and append to [PROGRESS.md](docs/engineering/PROGRESS.md) after each work session.

## Commands

| Purpose | Command |
|---|---|
| PHP syntax check | `C:\xampp\php\php.exe -l <file>` (always the XAMPP 8.2 binary) |
| Guard inventory (after B1-06) | `C:\xampp\php\php.exe tools/check_guards.php` |
| Dev DB migrate / seed / reset | `C:\xampp\php\php.exe database/migrate.php status` · `up` · `down N` · `fresh --yes` (see database/README.md) |
| Dev DB checks | `C:\xampp\php\php.exe tests/cli/dev_dataset_test.php` · `tools/sql_schema_check.php` · `tools/db_check.php` |
| Browser tests | Playwright MCP against `http://localhost/pgcps/` with synthetic accounts |

## Engineering conventions

- **Shared library** under `portal/lib/` (`config.php`, `db.php`, `auth.php`, `notify.php`, later `csrf.php`, `view.php`). New code uses it; legacy pages migrate gradually.
- **Every PHP entry point** declares access: `require_role(...)`, or a `// @public` marker for intentionally public files. `tools/check_guards.php` must report zero unguarded files.
- **Database:**
  - PDO prepared statements only.
  - Schema changes go **only** through numbered migrations in `database/migrations/`, each with a `down` section.
  - Never create or alter tables from page code at runtime.
- **Passwords:** `hash_password()` / `verify_password_and_upgrade()` only; never `md5()`.
- **Notifications:** always `notify_sms()` / `notify_mail()`; never `curl` to Twilio or `mail()` directly.
- **Output:** escape with `htmlspecialchars` (later `e()`); in JS use `textContent` for data.
- **Errors:** generic messages to clients, details to the server log, and **no personal data in logs**.
- **Contracts:** keep existing function signatures and JSON response shapes when refactoring (D-003).
- **Visual design:** do not restyle anything. UI work follows approved Codex frames; interim functional UI reuses existing classes only (D-012).

## Boundaries specific to Claude

- The local DB administrator account must not be used. A connection attempt was declined by policy on 2026-12-11. Use the owner-created `bs_dev` account (rights on `baltimoreschool_dev` only).
- Never read rows from `baltimoreschool`; metadata only, and only with owner-approved access.
- Never print `config/app.local.php` or `essentials/config.php*`.
- Do not edit `docs/design/` (owned by Codex) or Codex's rows in TASKS.md.
