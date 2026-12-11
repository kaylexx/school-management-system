# Local Development Environment Plan

| | |
|---|---|
| **Status** | Proposal, awaiting owner approval |
| **Owner** | Claude Code (Engineering); steps marked **OWNER** need the project owner |
| **Related** | [SECURITY_REMEDIATION_PLAN](SECURITY_REMEDIATION_PLAN.md) R-01, R-02 · [IMPLEMENTATION_BATCH_01](IMPLEMENTATION_BATCH_01.md) · [SECURITY_AND_ENVIRONMENT_AUDIT §8](../audit/SECURITY_AND_ENVIRONMENT_AUDIT.md) |

Evidence tags: **[V]** verified · **[A]** assumption · **[R]** needs runtime check · **[P]** proposed.

---

## 1. Current state (verified 2026-12-11)

| Item | Observation | Tag |
|---|---|---|
| Services | Apache 2.4 (`Apache2.4` Windows service) and MariaDB 10.4 (`mysql` service), both running | [V] |
| Listening | Apache `0.0.0.0:80`, `0.0.0.0:443`; MariaDB `0.0.0.0:3306` (no `bind-address` in `my.ini`) | [V] |
| Firewall | On for all profiles; inbound **Allow** rules for `httpd.exe` and `mysqld.exe`, remote *Any*, **Public** profile | [V] |
| Document root | `C:/XAMPP/htdocs`, `Options Indexes`, `AllowOverride All`; `mod_authz_host`, `mod_rewrite` and `mod_headers` loaded | [V] |
| Other sites on this XAMPP | Only the XAMPP `dashboard`, `xampp`, `webalizer` defaults and `pgcps`; no virtual hosts | [V] |
| Exposed over HTTP | `/pgcps/.git/`, `/pgcps/portal/baltimoreschool.sql`, `/pgcps/docs/` return 200 | [V] |
| phpMyAdmin | Local-only (`Require local`), auto-login as the DB administrator without a password | [V] |
| PHP | XAMPP PHP 8.2.12 (Apache); a separate PHP 8.4.11 is first on PATH (CLI only) | [V] |
| `sql_mode` | Non-strict | [V] |
| App ↔ DB | **The application cannot connect** (access denied), from both the CLI and Apache | [V] |

## 2. The database connection issue explained

**What happens.** [essentials/config.php](../../essentials/config.php) connects to `localhost` / `baltimoreschool` with a non-default username and password. The local MariaDB server rejects that account (error 1045, access denied), so every page that includes `config.php` stops with "Connection failed". [V]

**Why (most likely).** [A]
- The account name follows a shared-hosting naming convention and does not match the XAMPP default (root, empty password) that the README documents.
- `config.php` was last modified on **2025-10-30**, the day before the "Security Fi" commit. It was probably replaced with **hosting** credentials during a deployment and never switched back.
- That account was never created on this local MariaDB server, so the credentials are valid only on the hosting server, if anywhere.

**Why the agent cannot fix it alone.**
- The only working local DB login is the administrator account used by phpMyAdmin.
- Using that account from the agent was declined by the permission policy on 2026-12-11. That boundary stands, and the agent will not retry or work around it.
- Creating a database user is a privileged action, so the owner must do it.

**Minimum owner-assisted steps** (about 5 minutes, all in phpMyAdmin at `http://localhost/phpmyadmin`):

1. **OWNER:** open the *SQL* tab (server level, no database selected) and run the following. Replace the placeholder with a password of your choice and do not share it in chat:
   ```sql
   CREATE USER 'bs_dev'@'localhost' IDENTIFIED BY '<choose-a-local-password>';
   GRANT ALL PRIVILEGES ON `baltimoreschool_dev`.* TO 'bs_dev'@'localhost';
   -- Optional, for the schema-only comparison of the ORIGINAL database (metadata only):
   GRANT SHOW VIEW ON `baltimoreschool`.* TO 'bs_dev'@'localhost';
   ```
   - The account can reach **only** `baltimoreschool_dev` (which it may create) plus, optionally, metadata for the original database.
   - It cannot read rows from `baltimoreschool`, because it has no `SELECT` there.
   - Whether `SHOW VIEW` alone exposes column metadata on MariaDB 10.4 will be checked [R]. If it does not, the owner exports the metadata query instead (see [DATABASE_ARCHITECTURE §9](../audit/DATABASE_ARCHITECTURE.md#9-live-schema-verification-procedure)). **Do not grant `SELECT` on the original database.**
2. **OWNER:** create the git-ignored file `config/app.local.php` from the template that Batch 01 adds (`config/app.example.php`), and enter the password there. The agent reads the file only through PHP and never prints it.
3. **OWNER (decision):** keep or delete the hosted credentials currently in `essentials/config.php`. Batch 01 turns that file into a credential-free shim; the original is kept as a git-ignored local backup unless you prefer deletion. If the hosted credentials are real, rotate them on the hosting side.

After step 1 the agent can create, migrate and seed `baltimoreschool_dev` itself. **The original `baltimoreschool` database is never written to.**

## 3. Network isolation: options and impact

Goal: nothing on this machine that serves `pgcps` (web, DB, repository files) is reachable from another device. Other XAMPP projects must not be disrupted; today there are none besides the XAMPP defaults. [V]

| Option | Change | Scope / impact | Who | Recommendation |
|---|---|---|---|---|
| **A. Project `.htaccess`** | `pgcps/.htaccess`: `Require local`; deny `.git`, `docs`, `*.sql`, `*.md`, `config/`, `storage/`, `database/`, `tools/`, `portal/twilio/` | **Only `/pgcps`**; other sites unaffected; no service restart (`.htaccess` is read per request) | Agent (Batch 01, project file) | **Do first** |
| **B. Bind MariaDB to localhost** | `my.ini` `[mysqld]`: `bind-address=127.0.0.1`; restart the `mysql` service | System-wide: every app on this machine still works through `localhost`; remote DB clients and LAN tools stop working; phpMyAdmin already uses `127.0.0.1` | **OWNER** (system file, admin rights) | Recommended |
| **C. Bind Apache to localhost** | `httpd.conf` `Listen 127.0.0.1:80` and `Listen [::1]:80`; `httpd-ssl.conf` `Listen 127.0.0.1:443`; restart `Apache2.4` | System-wide: **no LAN testing from phones or tablets** (Codex responsive checks must use device emulation in Playwright); other local sites keep working on `localhost` | **OWNER** | Recommended; reversible |
| **D. Firewall rules** | Disable or remove the inbound Allow rules for `httpd.exe` and `mysqld.exe` on the Public profile (or limit to `LocalSubnet` on Private only) | System-wide, non-destructive, reversible in Windows Defender Firewall | **OWNER** | Recommended as defense in depth |

**Recommended minimum:** A (agent) + B + D (owner). Add C if LAN device testing is not needed.
**Rollback:** A means deleting or renaming `.htaccess`. B and C mean restoring the original line and restarting the service; the owner should back up `my.ini` / `httpd.conf` first. D means re-enabling the rules.

Additional rules (no configuration needed):
- Never start Ngrok or another tunnel while the Critical findings are open.
- Never commit `config/app.local.php`, `storage/` or database dumps.

## 4. External-service safeguards

| Layer | Safeguard | Batch |
|---|---|---|
| 1. Application | A single notification gateway (`portal/lib/notify.php`). `sendSMS()` and every `mail()` call route through it. Driver `log` by default; `live` can only be enabled when `APP_ENV=production` **and** `NOTIFY_LIVE=true` are both set. In `local`, live is refused even if credentials exist. | 01 |
| 2. Configuration | Twilio and SMTP keys stay **empty** in `config/app.local.php`; the gateway refuses `live` when they are missing | 01 |
| 3. Code paths | `teacher/test_sms.php` is disabled over HTTP; the inbound webhook rejects requests (no tunnel, plus a signature check later in R-12) | 01 / 02 |
| 4. Mail transport | `mail()` cannot deliver today (no SMTP listener on :25) [V]; the gateway prevents calls anyway | — |
| 5. Network (optional, OWNER) | An outbound firewall rule blocking `httpd.exe` from reaching `api.twilio.com` (resolved IPs change, so this is best-effort only) | optional |
| 6. Verification | Playwright and CLI tests assert that the notification log has an entry and that no outbound request was made (the gateway counts transport calls, and the `log` driver has no transport) | 01 |

Notification log: `storage/logs/notifications.log`, web-denied, git-ignored. Phone numbers are masked to the last 2 digits and email addresses to `a***@domain`. Message bodies are logged, because the data is synthetic in dev. [P]

## 5. Development database `baltimoreschool_dev`

### 5.1 Principles
- **Structure only** comes from the committed SQL export (its `CREATE TABLE` / `ALTER TABLE` statements). **No `INSERT` row from the export is used.** [P]
- The columns and tables that the code needs (see [DATABASE_ARCHITECTURE §6](../audit/DATABASE_ARCHITECTURE.md#6-schema-drift-code-expectations-vs-export)) are added by numbered migrations, so the schema of record becomes explicit.
- All records are **synthetic**, produced by a deterministic seeder (fixed random seed, so the data is reproducible for regression tests).
- A hard safety check: the migration and seed tools **refuse to run unless the connected database name is exactly `baltimoreschool_dev`.**

### 5.2 Proposed layout

```
database/
├── schema/000_base_from_export.sql      # structure only, extracted from portal/baltimoreschool.sql
├── migrations/
│   ├── 001_reconcile_usertable.sql      # dateOfBirth, address, parentName, relationship,
│   │                                    # email_verified, verification_token, verification_expiry, created_at
│   ├── 002_reconcile_student.sql        # columns written by register_handler
│   ├── 003_studentschedule_enrollment.sql
│   ├── 004_sms_replies_status.sql       # add 'responded' to enum (code writes it)
│   ├── 005_parent_link_requests.sql     # new table for pending/approved/rejected link requests;
│   │                                    # studentparenttable keeps holding APPROVED links only
│   └── 006_school_events.sql            # moved out of runtime CREATE TABLE
├── seeds/seed_dev.php                   # synthetic data generator
├── migrate.php                          # CLI runner, records applied migrations in schema_migrations
└── README.md
```

Each migration ships with a matching `down` section for rollback. Migrations 001–004 and 006 reproduce what the code **already expects**, so they change no behavior. Migration 005 supports the approved parent-approval model.

### 5.3 Synthetic seed (proposal)

| Entity | Count | Rules |
|---|---|---|
| Schools | 1 | Fictional name; the brand placeholder "Baltimore Schools 2.0 Demo School" |
| Administrators | 1 | `admin1@example.test` |
| Principals | 1 | `principal1@example.test` |
| Teachers | 4 | Two with disjoint rosters (needed for authorization tests) |
| Students | 24 | Across 3 grade levels; some without parent links; generated names from a fixed fictional list |
| Parents | 12 | Mix of approved, **pending** and multi-child links |
| Subjects / assignments / grades | 6 / 18 / per student | — |
| Teacher and student schedules | Full week, 4 periods | Drives auto-absence |
| Attendance | 4 weeks of history | — |
| SMS replies | A handful | Synthetic text |

- Emails use only the reserved `example.test` domain.
- Phones use only the fictional `555-01xx` range.
- Addresses and dates of birth are fictional and generated.
- Dev login passwords are **not** committed. The seeder reads `DEV_SEED_PASSWORD` from `config/app.local.php` and hashes it with `password_hash()`.
- Two legacy-format accounts (MD5) are seeded on purpose to test the R-09 re-hash path.

### 5.4 What is never copied
No rows, password hashes, emails, phones, names or SMS content from `baltimoreschool` or from `portal/baltimoreschool.sql`. No hosted or Twilio credentials.

## 6. Owner-assisted actions (summary)

| # | Action | Needed for | Urgency |
|---|---|---|---|
| O-1 | Create the `bs_dev` DB user (§2 step 1) | Dev DB, all runtime testing | **Blocking** |
| O-2 | Create `config/app.local.php` with the dev DB password and `DEV_SEED_PASSWORD` (after Batch 01 adds the template) | Same | **Blocking** |
| O-3 | Decide on the hosted credentials in `essentials/config.php` (keep a local backup or delete; rotate on the host if real) | Batch 01 | High |
| O-4 | Firewall: disable the Public-profile allow rules for `httpd.exe` and `mysqld.exe` (§3 D) | Isolation | **High** |
| O-5 | `my.ini` `bind-address=127.0.0.1` and service restart (§3 B) | Isolation | High |
| O-6 | Optional: Apache `Listen 127.0.0.1` (§3 C) | Isolation | Medium |
| O-7 | Rotate the Twilio credentials (owner already plans this) | SEC-05 | **High** |
| O-8 | Optional: export live-schema metadata (if `SHOW VIEW` is insufficient) | Schema of record for the original DB | Medium |
