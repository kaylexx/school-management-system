# Implementation Batch 01: Safe Foundation and P0 Security

| | |
|---|---|
| **Status** | **Proposal, awaiting approval.** No application file has been changed. |
| **Branch** | `redesign-v2` (uncommitted working-tree changes; the owner decides on commits) |
| **Owner** | Claude Code |
| **Implements** | R-01 (project part), R-02, R-03 (admin + principal gaps), R-04, R-05, R-06, R-07 (principal approval), R-09 (login and hash helper), R-10 (login part), R-13 · see [SECURITY_REMEDIATION_PLAN](SECURITY_REMEDIATION_PLAN.md) |
| **Prerequisites** | 01A: none. 01B: owner actions **O-1, O-2** in [LOCAL_ENVIRONMENT_PLAN §6](LOCAL_ENVIRONMENT_PLAN.md#6-owner-assisted-actions-summary) |
| **Out of scope** | Visual changes, CSRF on all pages (Batch 02), teacher horizontal authorization (02), rate limiting (02), schema changes to the **original** DB (never) |

The batch is split so that work can start before the dev database exists:
- **01A — Isolation and safeguards:** no database needed; changes behavior only for blocked or dangerous paths.
- **01B — Authentication, authorization, privacy, integrity:** needs `baltimoreschool_dev`.

Design rules for this batch:
- Fix at **choke points** (shared files), and keep page diffs to a few lines.
- **Keep the existing function signatures and return shapes**, so the business logic and UI stay untouched.
- **No visual changes.** The only UI addition, the principal's pending-request list, reuses existing page markup and classes and is flagged to Codex for design (see B1-14).

---

## Batch 01A: Isolation and external-service safeguards

### B1-01 Project-level web access rules
| | |
|---|---|
| **Files** | **New** `/.htaccess`; **new** `/storage/.htaccess` (deny all) |
| **Change** | `Require local` for the whole `/pgcps` tree. A deny-list (403) covers `.git/`, `docs/`, `database/`, `config/`, `storage/`, `tools/`, `tests/`, `portal/twilio/`, `node_modules/` and the files `*.sql`, `*.md`, `*.log`, `*.bak`, `*.ini`, `*.lock`, `*.json` (the app serves no JSON files), plus `teacher/test_sms.php`, `admin/download.php`, `admin/upload.php`, `admin/uploaddata.php` (see B1-05). `Options -Indexes`. |
| **Expected behavior** | Every request from another device gets 403; local browsing is unchanged. Repository internals, docs and the export return 403 locally too. |
| **Acceptance** | `curl` from localhost: `/pgcps/.git/HEAD`, `/pgcps/portal/baltimoreschool.sql`, `/pgcps/docs/…` → 403; `/pgcps/index.html` and `/pgcps/portal/index.php` → 200. (A LAN check from a second device is optional and done by the owner.) |
| **Rollback** | Delete or rename `.htaccess`; it takes effect immediately, no restart. |

### B1-02 Configuration separation (secure credential handling)
| | |
|---|---|
| **Files** | **New** `config/app.example.php` (tracked, no secrets); **owner-created** `config/app.local.php` (git-ignored); **new** `portal/lib/config.php` (`config('db.name')`, `app_env()`); **edit** `.gitignore` (`config/app.local.php`, `storage/`, `essentials/*.bak`, `node_modules/`); **edit** `essentials/config.php` → credential-free shim |
| **Change** | `essentials/config.php` (included by 54 files) is reduced to `require_once __DIR__ . '/../portal/lib/db.php'; $dbh = db();`, so every legacy page keeps its global `$dbh` without any page edits. `portal/lib/db.php` builds PDO from `config/app.local.php` (`charset=utf8mb4`, `ERRMODE_EXCEPTION`). Connection errors give a **generic message** to the client and the details go to the error log (part of R-15). A safety check refuses any DB name other than the one configured; local config ships with `baltimoreschool_dev`. |
| **Expected behavior** | Once the owner fills in `app.local.php`, the app connects to `baltimoreschool_dev`. **Until then the app fails exactly as it does today**, but without echoing DB details. |
| **Decision needed** | `essentials/config.php` is git-ignored today. To track the credential-free shim it must be removed from `.gitignore` (**D-010**, proposed). The original file, with hosted credentials, is kept as a git-ignored local backup `essentials/config.php.orig.bak` **unless the owner prefers deletion** (O-3). |
| **Acceptance** | `php -l` passes; `git grep` finds no credential values; with `app.local.php` absent, the pages show a generic error and nothing about the DB; with it present (01B), login works against the dev DB. |
| **Rollback** | Move the original `config.php` back from the private backup outside the web root (D-017) and re-ignore it; delete the new files; revert `.gitignore`. |

### B1-03 Notification gateway with kill switch
| | |
|---|---|
| **Files** | **New** `portal/lib/notify.php`; **edit** [portal/teacher/sms_functions.php](../../portal/teacher/sms_functions.php) (body of `sendSMS()` only; the Twilio constants are moved to config); **edit** [portal/register_handler.php:629](../../portal/register_handler.php#L629) and [portal/resend_otp.php:142](../../portal/resend_otp.php#L142) (`@mail(...)` → `notify_mail(...)`) |
| **Change** | `notify_sms($to, $body, $context)` and `notify_mail($to, $subject, $html, $context)`. The driver comes from config: **`log` (default)** or `live`. **`live` is refused unless `APP_ENV === 'production'` and `NOTIFY_LIVE === true` and the credentials are non-empty.** The `log` driver appends a JSON line to `storage/logs/notifications.log` (phone masked to the last 2 digits, email masked) and returns the **same array shape** `sendSMS()` returns today (`success`, `message_sid` = `LOG-<uuid>`, `status` = `logged`). |
| **Why same shape** | Attendance, auto-absence, teacher replies and the webhook auto-response keep working unchanged and can be regression-tested end to end, with zero outbound traffic. |
| **Expected behavior** | Marking a student absent shows the same UI result; the notification log gets an entry; no request leaves the machine. Registration shows the same success message; the OTP is **not** emailed and **not** written to the general error log. For local testing, the OTP appears only in the notification log (masked recipient, synthetic accounts). |
| **Acceptance** | (1) `grep` shows no remaining direct `curl_init` to Twilio and no direct `mail(` in the first-party PHP. (2) Each trigger (manual absent, auto-absence, teacher reply, webhook auto-reply, registration, resend) produces exactly one log line. (3) The gateway's transport counter stays at 0. (4) With `APP_ENV=local` and `NOTIFY_LIVE=true`, the gateway still refuses live mode (unit check). |
| **Rollback** | Revert the three edited files (`git restore`); delete `notify.php`. |

### B1-04 Remove OTP leakage
| | |
|---|---|
| **Files** | **Edit** [resend_otp.php:146, 152, 156](../../portal/resend_otp.php#L146), [register_handler.php:647](../../portal/register_handler.php#L647), [verify_otp_handler.php](../../portal/verify_otp_handler.php) (debug logging) |
| **Change** | Remove `$response['otp']`; remove codes and emails from `error_log`; generate OTPs with `random_int`. |
| **Acceptance** | No HTTP response body or `error_log` line contains a 6-digit code; registration and OTP still work (code read from the notification log in local mode). |
| **Rollback** | `git restore` the files. |

### B1-05 Disable dangerous developer and legacy endpoints
| | |
|---|---|
| **Files** | Rules in `/.htaccess` (B1-01); **no deletion in this batch** |
| **Change** | Deny HTTP access to `teacher/test_sms.php`, `admin/download.php`, `admin/upload.php` and `admin/uploaddata.php`. The legacy upload/download module is already non-functional (its table is missing). A CLI replacement for the SMS test (`tools/notify_test.php`, log driver only) is offered. |
| **Acceptance** | These 4 URLs → 403; nothing else in the admin portal depends on them (the upload menu item is not in the sidebar). |
| **Rollback** | Remove the rules. |

### B1-06 Guard inventory tool
| | |
|---|---|
| **Files** | **New** `tools/check_guards.php` (CLI only, web-denied) |
| **Change** | Lists every PHP entry point and whether it declares `require_role(...)`, the legacy inline guard, or an explicit `// @public` marker. Exit code ≠ 0 if any entry point has none. |
| **Acceptance** | Before 01B it reports the known gaps (admin, the 5 principal pages, public auth files marked `@public`); after 01B it reports **0 unguarded**. |

---

## Batch 01B: Authentication, authorization, privacy, integrity (needs dev DB)

### B1-07 Dev database: schema of record, migrations, synthetic seed
| | |
|---|---|
| **Files** | **New** `database/` (layout in [LOCAL_ENVIRONMENT_PLAN §5](LOCAL_ENVIRONMENT_PLAN.md#5-development-database-baltimoreschool_dev)) |
| **Change** | Structure-only base schema extracted from the export; migrations 001–006; deterministic synthetic seed; `migrate.php` with a hard check that the database name is `baltimoreschool_dev`. |
| **Acceptance** | `php database/migrate.php up` + `seed` build a working DB from scratch; `down` reverses each migration; a scan of the seed finds only `example.test` emails and `555-01xx` phones; **the original `baltimoreschool` database is not touched** (the dev account has no write privilege there). |
| **Rollback** | `DROP DATABASE baltimoreschool_dev` (the dev account owns it); re-run to recreate. |

### B1-08 Shared authentication library
| | |
|---|---|
| **Files** | **New** `portal/lib/auth.php` |
| **Change** | `session_bootstrap()` (HttpOnly, SameSite=Lax, Secure only on HTTPS, strict mode, 30-minute idle timeout); `require_login()`; `require_role(int ...$roles)` (pages → redirect to sign-in; JSON/AJAX requests → 401/403 JSON); `current_user()`; `hash_password()` (`PASSWORD_DEFAULT`); `verify_password_and_upgrade($user, $plain)` (accepts bcrypt/argon, plus **legacy MD5 once**, then re-hashes immediately). |
| **Acceptance** | Unit checks run with the PHP CLI (no framework): MD5 → upgrade path, bcrypt path, wrong password, role mismatch → 403 JSON. |

### B1-09 Apply guards to the unguarded areas
| | |
|---|---|
| **Files** | **Edit** every admin entry file (`index.php`, the view pages and the `*data.php` endpoints, about 24 files: one line each, `require_role(ROLE_ADMIN)`); **edit** [principal/administration.php](../../portal/principal/administration.php), [analytics.php](../../portal/principal/analytics.php), [attendance.php](../../portal/principal/attendance.php), [communications.php](../../portal/principal/communications.php), [reports.php](../../portal/principal/reports.php) (`require_role(ROLE_PRINCIPAL)`); add a `// @public` marker to the intentionally public files |
| **Not changed** | Teacher, student and parent pages and 7 principal pages keep their existing inline guards. They work, and migrating them is Batch 02 (together with CSRF). |
| **Expected behavior** | Anonymous users and wrong roles can no longer reach admin or those principal pages. Correct roles see no change. |
| **Acceptance** | `tools/check_guards.php` → 0 unguarded; the HTTP access matrix (anonymous / each role × each changed route) returns the expected 302/401/403/200. |
| **Rollback** | `git restore` the files (each change is a single line). |

### B1-10 Login hardening
| | |
|---|---|
| **Files** | **Edit** [portal/login.php](../../portal/login.php) |
| **Change** | Fetch the user by email, then `verify_password_and_upgrade()` (replaces the SQL comparison with MD5). `session_regenerate_id(true)` on success. Refuse accounts with `email_verified = 0` (`NULL`, meaning a legacy staff account, is treated as verified). Generic error message (no DB text). **Same JSON contract** (`action`, `response`), so the sign-in page is untouched. |
| **Fixes** | SEC-08 progressively, SEC-09 (principal-created bcrypt accounts can now log in), SEC-10, SEC-02 (verification), SEC-18 (login part). |
| **Acceptance** | The seeded MD5 account logs in once and its stored hash becomes `$2y$…`; bcrypt accounts log in; an unverified parent is refused; the session ID changes after login (Playwright cookie check); wrong credentials give the generic message. |
| **Rollback** | `git restore portal/login.php`. Upgraded hashes stay valid under the old code? **No.** The old code only understands MD5, so rollback on the dev DB means re-seeding. This matters only for the dev DB, and the original DB is never involved. |

### B1-11 Registration: role allow-list and no record overwriting
| | |
|---|---|
| **Files** | **Edit** [portal/register_handler.php](../../portal/register_handler.php) |
| **Change** | Server-side allow-list `['parent', 'student']` (SEC-02). **Remove the "student ID reuse" branch**, so new students are always inserted (SEC-13). Passwords via `hash_password()`. Parent registration creates **pending link requests** (B1-12) instead of `studentparenttable` rows. Error messages never reveal whether a student ID exists or the student's name (SEC-07). |
| **Expected behavior** | Parent and student registration still succeed with the same screens and messages, except the parent's success message adds that the school will confirm the child link. Privileged roles get a generic "Invalid registration role." |
| **Acceptance** | `role=admin/principal/teacher` → rejected, no row created; a student registration always creates a new `userID`; parent registration creates N pending requests and **0** `studentparenttable` rows; the parent dashboard shows no child data until approval. |
| **Rollback** | `git restore`; reseed the dev DB. |

### B1-12 Verified parent-child relationships: principal approval (approved model)
| | |
|---|---|
| **Files** | Migration `005_parent_link_requests.sql`; **edit** [portal/principal/parents.php](../../portal/principal/parents.php) (3 new actions in its existing AJAX switch, behind its existing CSRF check); **edit** `register_handler.php` (B1-11) |
| **Data model** | `parent_link_requests(requestID PK, parentID, studentID_claimed, student_name_claimed, relationship, status ENUM('pending','approved','rejected'), requested_at, reviewed_by, reviewed_at, review_note)`. **`studentparenttable` keeps meaning "approved link"**, so the 16 files that read it (parent portal, SMS lookup, webhook, principal pages) need **no change**, and SMS only ever goes to approved guardians. |
| **Actions** | `list_link_requests`, `approve_link_request` (inserts into `studentparenttable` in a transaction; duplicate-safe), `reject_link_request`. All require the principal role and CSRF. |
| **UI** | A **minimal functional** "Pending link requests" list on the existing Parents page, built from the page's existing table, button and modal classes. No new styles. **Codex owns the final design** (task T-D-04). |
| **Acceptance** | A pending request gives the parent zero access; approval gives access to exactly that child; rejection leaves no link; duplicate approval creates no duplicate row; a non-principal calling the actions gets 403. |
| **Rollback** | `git restore` both PHP files; migration `down` (drops `parent_link_requests`). |

### B1-13 Password writes use the shared helper
| | |
|---|---|
| **Files** | **Edit** [principal/profile.php:176](../../portal/principal/profile.php#L176) (password change → `hash_password`, and it now **requires the current password**, SEC-26); [admin/userdata.php:45](../../portal/admin/userdata.php#L45) (hash via helper; the fixed default password stays until the Batch 02 set-password flow, and the endpoint is now admin-only) |
| **Acceptance** | A changed password works at login; a wrong current password is rejected. |

### B1-14 Codex hand-off items raised by this batch
- **T-D-04:** design of the principal "Pending link requests" queue and the parent-side "awaiting school confirmation" state.
- **T-D-05:** a message pattern for the "Not available yet" states that will replace the fake-success actions (Batch 02).

---

## Regression and testing requirements

| Level | What | How | Tooling (already available, no install) |
|---|---|---|---|
| Syntax | Every changed PHP file | `C:\xampp\php\php.exe -l` (PHP 8.2, the same as Apache) | XAMPP PHP |
| Static | Guard coverage; no direct `mail(`/Twilio `curl`; no secrets | `tools/check_guards.php`, `git grep` patterns | PHP, git |
| Unit-style | `notify.php` driver selection, `auth.php` hashing/upgrade/role helpers | Small CLI assertion scripts in `tests/cli/` | PHP CLI |
| HTTP access matrix | Anonymous + 5 roles × changed routes → expected status | Scripted `curl` against `localhost` with seeded sessions | curl |
| End-to-end (01B) | Login per role; MD5 upgrade; parent registration → pending → principal approval → parent sees the child; student registration; teacher marks absent → notification logged, attendance row present; auto-absence run; grade entry visible to that student and parent | **Playwright MCP** with the synthetic accounts | Playwright MCP |
| Isolation | Zero outbound requests during all of the above | Gateway transport counter + notification log assertions | — |
| Non-regression | The same e2e flows are recorded **before** 01B on the dev DB (after B1-07) and must pass after | Playwright MCP | — |

A test run is a pass only if all checks succeed **and** the PHP error log shows no new warnings for the exercised pages.

## Rollback plan (whole batch)

1. Every change is uncommitted on `redesign-v2`. Run `git restore <files>` for tracked edits and delete the new paths (`.htaccess`, `config/`, `portal/lib/`, `database/`, `storage/`, `tools/`, `tests/`).
2. Restore `essentials/config.php` from the private backup outside the web root (D-017), if it was kept.
3. `DROP DATABASE baltimoreschool_dev` (affects only synthetic data).
4. The original `baltimoreschool` database is never modified, so no DB rollback is needed for it.
5. Recommendation [P]: the owner commits each sub-batch (01A, then 01B) after review, so a rollback can also be `git revert`.

## Implementation order and effort (estimate)

| Step | Items | Needs | Estimate |
|---|---|---|---|
| 1 | B1-01, B1-05, B1-06 | approval | small |
| 2 | B1-02, B1-03, B1-04 | approval, O-3 decision | medium |
| 3 | B1-07 | **O-1, O-2** | medium |
| 4 | Baseline e2e recording on the dev DB | step 3 | small |
| 5 | B1-08 → B1-09 → B1-10 → B1-11 → B1-12 → B1-13 | step 4 | medium–large |
| 6 | Full regression + report in PROGRESS.md | step 5 | small |

## Approval requested

- [ ] Batch 01A as specified
- [ ] Batch 01B as specified
- [ ] D-010: track the credential-free `essentials/config.php` shim (remove it from `.gitignore`)
- [ ] O-3: keep the original `config.php` as a git-ignored local backup, or delete it
- [ ] Log-driver behavior: logged notifications report `success` to the business flow (D-011)
- [ ] Minimal functional UI for pending link requests before the Codex design (D-012)
