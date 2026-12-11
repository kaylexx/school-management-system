# Progress Log: Baltimore Schools 2.0

Reverse-chronological. Each agent appends its own entries, marked **[Claude]** or **[Codex]**. Keep entries factual: what changed, what was verified, what is blocked.

---

## 2026-12-11: B1-07 dev database + design contracts [Claude]

**Changed (working tree only; nothing committed; only `baltimoreschool_dev` was touched):**
- New: `database/migrate.php` (dev-only runner: status/up/down/seed/fresh, checksums), `database/migrations/001…009`, `database/seeds/seed_dev.php`, `database/README.md`.
- New: `tools/sql_schema_check.php` (prepares every SQL string found in `portal/` against the dev DB, executes nothing), `tests/cli/dev_dataset_test.php`.
- New: [DESIGN_ENGINEERING_CONTRACTS](DESIGN_ENGINEERING_CONTRACTS.md).
- `portal/lib/config.php` and `db.php`: school timezone America/New_York for PHP and the SQL session (D-019, proposed). `config/app.example.php` gains `app.timezone`.
- `.gitignore`: adds `.playwright-mcp/`.

**Verified:**
- Migrations up → down 9 → up all succeed.
- Schema check: 268/272 statements prepare; the remaining 4 are code defects CD-01…03.
- Dataset test: 43/43.
- Gateway test: 30/30 after the timezone change.
- HTTP: `database/`, `storage/`, `tests/`, `tools/`, `.playwright-mcp/` and `config/app.local.php` all return 403.
- Unauthenticated browser baseline: sign-in, parent registration and student enrolment load with no console errors; an anonymous visit to `principal/index.php` redirects to sign-in.

**Found:**
- With data present, admin pages and 5 principal pages render to anonymous local visitors (200), so B1-08/B1-09 are next.
- Code defects CD-01…05.
- Schema-model conflict UD-01; attendance duplicate policy UD-02.
- 8 design/contract conflicts (C-01…C-08) for owner review.
- `parent/index.php` writes student names to the error log (privacy; T-E-15).

**Seeding:** run once with a random throwaway password for verification; the owner sets `dev.seed_password` and re-seeds (T-O-12).

**Outstanding owner items:** T-O-01 (Twilio rotation), T-O-04 (hosted DB password rotation, then delete the backup), T-O-09 (git-history remediation), T-O-11 (decisions), T-O-12 (seed password).

## 2026-12-11: Dev environment verified (owner-guided) [Claude]

- Firewall: the 8 inbound Public-profile allow rules (Apache HTTP Server, httpd.exe, mysqld, mysqld.exe) were disabled by the owner. Verified: none remain enabled for XAMPP programs or for ports 80/443/3306.
- MariaDB: the owner enabled `bind-address="127.0.0.1"`. Verified: 3306 listens on 127.0.0.1 only; the LAN address is refused. Apache still listens on all interfaces (an optional change, deferred).
- LAN test by the owner from a phone: `/pgcps/`, `/` and `/phpmyadmin/` all failed to load.
- The owner created the `bs_dev` account (localhost) and an empty `baltimoreschool_dev`; a placeholder password was used first and then replaced. Grants were verified: ALL on `baltimoreschool_dev` only.
- `config/app.local.php` was created from the template: git-ignored, 403 over HTTP. Its contents were never read into the conversation.
- `tools/db_check.php`: connected to `baltimoreschool_dev`, MariaDB 10.4.32, env local, 0 tables. Notifications are simulated.
- A CLI check of simulated SMS and email (synthetic recipients only): `simulated=true`, SIM- ids, 0 real transport calls. The log shows a masked recipient, `body: null`, `delivery: simulated`.
- Notes:
  - `bs_dev` can also see MariaDB's default `test` database, through the server-wide default grant. This is harmless and left as is.
  - PHP's timezone setting differs from Windows (log times are +01:00).

**Outcome:** DB-dependent Batch 01B work may begin (D-018). Outstanding owner items: T-O-01 (Twilio rotation), T-O-04 (hosted DB password rotation, then delete the backup), T-O-09 (git-history remediation).

## 2026-12-11: Batch 01A, isolation and safeguards [Claude]

**Changed (code and configuration in the working tree only; nothing committed; no database touched):**
- New: `.htaccess` (local-only access and a deny-list), `config/app.example.php`, `portal/lib/config.php`, `portal/lib/db.php`, `portal/lib/notify.php`, `tools/check_guards.php`, `tools/db_check.php`, `tests/cli/notify_gateway_test.php` and its fixture.
- `essentials/config.php` is now a credential-free shim. The original was moved out of the web root and the repo (D-017).
- `.gitignore` now ignores the local config and `storage/`.
- SMS and email go through the gateway: `sms_functions.php`, `attendance.php`, `auto_absence.php`, `messages.php`, `resend_otp.php`, `register_handler.php`.
- OTP leaks and personal data were removed from responses and logs: `resend_otp.php`, `register_handler.php`, `verify_otp_handler.php`, `handle_sms_replies.php`.

**Verified:**
- `php -l` (XAMPP 8.2) passes on all changed and new PHP files.
- Local HTTP matrix: 35/35 as expected. `.git`, the SQL export, docs, config, lib, tools, tests, vendor and the dev endpoints return 403; the public pages and assets return 200.
- Without `app.local.php`, pages return a generic 503 that leaks no details; the reason goes to the server log only.
- Gateway tests: 30/30 pass.
  - SMS and email are simulated and masked.
  - No bodies or codes are logged.
  - Live delivery cannot run in local mode.
  - The DB guard refuses `baltimoreschool`.
  - No direct `mail()`, cURL or Twilio calls remain outside the gateway.
- The guard inventory lists 48 unguarded files. This is expected until Batch 01B.
- A secret-pattern scan of the working tree found 0 hits.

**Not verified:**
- Denial of LAN clients (needs another device).
- A DB connection, which needs T-O-02 and T-O-03.
- Whether Apache can write to `storage/logs`.
- Browser flows, which need the dev DB.

**Blocked / waiting on owner:** T-O-02, T-O-03, T-O-04 (rotation, then delete the backup), T-O-05/06, T-O-07 (Batch 01B, D-012, D-013).

## 2026-12-11: Engineering foundation planning [Claude]

**Changed (documentation only; no application code, database or system configuration was modified, and nothing was committed):**
- Added [LOCAL_ENVIRONMENT_PLAN](LOCAL_ENVIRONMENT_PLAN.md), [IMPLEMENTATION_BATCH_01](IMPLEMENTATION_BATCH_01.md), [TESTING_TOOLS_PROPOSAL](TESTING_TOOLS_PROPOSAL.md), [TASKS](TASKS.md), [DECISIONS](DECISIONS.md), this log, [AGENTS.md](../../AGENTS.md) and [CLAUDE.md](../../CLAUDE.md).
- Updated [SECURITY_AND_ENVIRONMENT_AUDIT](../audit/SECURITY_AND_ENVIRONMENT_AUDIT.md) with **SEC-33 (Critical)** and the environment facts below.

**Verified (read-only inspection; local HTTP checks recorded status codes or string matches only):**
- The web application **cannot connect to the database**: the credentials in `essentials/config.php` are rejected from both the CLI and Apache.
- `/pgcps/.git/`, `/pgcps/portal/baltimoreschool.sql` and `/pgcps/docs/` are served over HTTP (200).
- Windows Firewall has inbound allow rules for `httpd.exe`/`mysqld.exe` (remote *Any*, Public profile); both services listen on all interfaces.
- MariaDB `sql_mode` is non-strict (`my.ini`).
- No other sites besides the XAMPP defaults live in `htdocs`; no virtual hosts.
- `AllowOverride All` + `mod_authz_host`/`mod_rewrite`/`mod_headers` are available, so project-level `.htaccess` isolation works without system changes.
- `mail()` cannot deliver (no SMTP listener); Twilio constants are placeholders in the working tree.
- Tooling: Node 22/npm 11 present; Composer absent; XAMPP PHP 8.2.12 (a PHP 8.4 on PATH must not be used for tests).

**Blocked / waiting on owner:** T-O-02 (DB user), T-O-03 (local config), T-O-04, T-O-07 (Batch 01 approval), T-O-05/06 (isolation), T-O-01 (Twilio rotation).

**Permission boundary noted:** connecting with the local DB administrator account was declined by policy on 2026-12-11. It will not be retried; the plan uses an owner-created, least-privilege dev account instead.

## 2026-12-11: Technical audit [Claude]

- Produced the seven audit documents in [docs/audit](../audit/) and [SECURITY_REMEDIATION_PLAN](SECURITY_REMEDIATION_PLAN.md).
- Corrected the SQL-export table count (25, not 24).
