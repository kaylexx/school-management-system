# Security Remediation Plan

| | |
|---|---|
| **Status** | **Draft for review.** No implementation starts until this plan is approved. |
| **Owner** | Claude Code (Software Engineering Lead); credential and production actions belong to the authorized project owner |
| **Source findings** | [SECURITY_AND_ENVIRONMENT_AUDIT](../audit/SECURITY_AND_ENVIRONMENT_AUDIT.md) (finding IDs SEC-xx) |
| **Principles** | Student privacy first · deny by default · fix at shared choke points, not page by page · preserve business logic · every change has acceptance criteria and a regression check · no real SMS or email during development |

This plan describes **defensive changes only**. It contains no credentials, personal data or exploitation instructions.

---

## 1. Priority tiers

| Tier | Meaning | Target |
|---|---|---|
| **P0 — Immediate** | Credential exposure, unauthenticated access to student data or privileged functions, external-service isolation | Before any further testing or demo |
| **P1 — Urgent** | Authentication strength, session and CSRF integrity, data-integrity risks | Before any deployment beyond localhost |
| **P2 — Important** | Defense in depth, privacy hygiene, operability | Before production use |
| **P3 — Hardening** | Low-risk hygiene | Alongside the modernization phases |

## 2. Task list

### P0 — Immediate

| ID | Task | Findings | Affected areas | Proposed defensive improvement |
|---|---|---|---|---|
| **R-00** | **Rotate the exposed Twilio credentials** (owner action) | SEC-05 | Twilio account | The owner regenerates the auth token (and secondary keys) in the Twilio console, reviews the message logs for unexpected use, and stores the new values only outside the repository. |
| **R-01** | **Local environment isolation** | SEC-22, SEC-33, §8 | XAMPP, config | Project-level `.htaccess` (local-only, deny `.git`/docs/exports), then owner-side binding or firewall changes; see [LOCAL_ENVIRONMENT_PLAN](LOCAL_ENVIRONMENT_PLAN.md). Bind Apache and MariaDB to `127.0.0.1` (or a firewall rule); create a dedicated dev database with synthetic data; use local-only DB credentials in a git-ignored config; never start Ngrok during development. |
| **R-02** | **External-service kill switch** | SEC-06, §8 | `sms_functions.php`, registration and OTP mail | One notification gateway with drivers `log` (default in dev), `sandbox` and `live`. `live` requires an explicit environment flag and is impossible when `APP_ENV=local`. All `sendSMS()` and `mail()` calls route through it. |
| **R-03** | **Central authentication and authorization guard** | SEC-01, SEC-04 | All admin pages and endpoints; 5 principal pages; every portal page | `require_login()` and `require_role(int ...$roles)` in a shared bootstrap. **Deny by default**: every PHP entry point must include the bootstrap and declare its role, and a static check (a script listing files without a guard declaration) enforces this. JSON endpoints return 401/403 instead of redirecting. |
| **R-04** | **Restrict self-registration to parent and student** | SEC-02 | `register_handler.php`, `verify_otp_handler.php`, `resend_otp.php` | Server-side allow-list of roles (`parent`, `student`); staff accounts are created only by authorized staff. The role is never derived from client input for privileged categories. |
| **R-05** | **Enforce email verification at login; stop leaking OTPs** | SEC-02, SEC-16 | `login.php`, `resend_otp.php`, handlers | Login refuses unverified accounts with a neutral message; the code is removed from response bodies and logs. |
| **R-06** | **Remove or lock the developer tools and the legacy file-transfer endpoints** | SEC-03, SEC-06, SEC-15 | `teacher/test_sms.php`, `admin/download.php`, `admin/upload*.php` | Move `test_sms.php` out of the web root (replace it with a CLI tool that uses the log driver). Disable the legacy download and upload until rebuilt; if a download is needed later, it serves only IDs mapped in the database from a non-public directory, with an authorization check. |
| **R-07** | **Verified parent-student linking** | SEC-07 | Parent registration, principal parents page | Parents can no longer self-link by numeric ID. Option A (recommended): the link request is created as *pending* and a principal approves it. Option B: a school-issued, single-use, expiring enrollment code per student. Existence and names of students are never revealed to unauthenticated users. Existing self-created links are flagged for principal review. *(The owner chooses A or B.)* |
| **R-08** | **Purge personal data from the repository** (plan; execution needs owner approval) | SEC-14, SEC-28, SEC-05 | `portal/baltimoreschool.sql`, `public/assets/img/*`, git history | Replace the export with a **schema-only** export and a synthetic seed. The owner decides on a history rewrite (for example with git-filter-repo) and a force-push, coordinated with all clones. Rotation (R-00) is still required whatever happens to the history. |

### P1 — Urgent

| ID | Task | Findings | Affected areas | Proposed defensive improvement |
|---|---|---|---|---|
| **R-09** | **Modern password hashing with transparent migration** | SEC-08, SEC-09 | `login.php`, all user-creation and password-change paths | `password_hash()`/`password_verify()` everywhere. On login, MD5 hashes are verified once and then immediately re-hashed (`password_needs_rehash`). One shared `hash_password()` helper. Remove the fixed default passwords: new staff-created accounts get a one-time set-password link or a forced change on first login. |
| **R-10** | **Session hardening** | SEC-10, SEC-29 | bootstrap | `session_regenerate_id(true)` on login and role change; cookie flags `HttpOnly`, `SameSite=Lax` and `Secure` when HTTPS is used, set centrally; idle timeout (for example 30 min) and absolute timeout; logout invalidates the server-side session. |
| **R-11** | **CSRF protection on all state-changing requests** | SEC-11 | All POST handlers and AJAX calls | A shared `csrf_field()`/`csrf_verify()` and a JS helper that adds the token header to `fetch`/`$.ajax`. Generalizes the pattern already in 4 principal pages. The Twilio webhook is excluded (it uses signature validation instead, R-12). |
| **R-12** | **Webhook authenticity and log minimization** | SEC-12, SEC-23 | `handle_sms_replies.php`, registration handlers | Validate the Twilio request signature (HMAC) against the configured webhook URL; reject unsigned requests; stop logging raw bodies, phone numbers, emails and codes. Use structured logs with personal data redacted. |
| **R-13** | **Stop the record-overwriting "ID reuse"** | SEC-13 | `register_handler.php` | Registration always inserts a new student. Any reuse of placeholder records becomes an explicit staff-only admin function. Existing reused records get an integrity review (owner, in production). |
| **R-14** | **Horizontal authorization for teacher actions** | SEC-17 | `teacher/grades.php`, `auto_absence.php`, `attendance.php`, `messages.php` | Helpers `teacher_can_access_student()` and `teacher_can_access_reply()` checked on every write; scope the message list to the teacher's own students. |
| **R-15** | **Error handling and disclosure** | SEC-18 | `config.php`, `login.php`, admin endpoints | A global exception handler: generic message to the client, details to the server log; `display_errors=Off` outside local; remove `error_reporting(0)`, which hides failures. |
| **R-16** | **Rate limiting and lockout** | SEC-27, SEC-16 | login, registration, OTP | DB-backed attempt counters per account and per IP; OTP generated with `random_int`, stored hashed, limited to 5 attempts and 10 minutes, then invalidated. |

### P2 — Important

| ID | Task | Findings | Proposed improvement |
|---|---|---|---|
| R-17 | Output encoding standard | SEC-19 | `e()` helper required in views; JS renders with `textContent` or a small escaping template helper; review all `innerHTML` sinks during migration |
| R-18 | School-level scoping | SEC-20 | Principal queries filtered by the session `schoolID`, centralized in repository helpers |
| R-19 | Remove fake-success security actions | SEC-25 | Principal "backup", "reset password" and "create user" either implemented properly or disabled with a clear label |
| R-20 | Re-authentication for sensitive changes | SEC-26 | The current password is required for password or email change |
| R-21 | Security headers and CSP | SEC-21 | `Content-Security-Policy` (start in report-only), `X-Content-Type-Options`, `Referrer-Policy`, `frame-ancestors`; SRI on CDN assets or local vendoring |
| R-22 | Health and sensitive data policy | SEC-24 | A product decision on collecting medical information; if collected, a separate table, a restricted role, consent text and a retention rule |
| R-23 | Audit logging | — | A log of security-relevant events (login success and failure, role changes, parent-link approvals, grade changes) without personal data in message text |

### P3 — Hardening

| ID | Task | Findings |
|---|---|---|
| R-24 | Deny direct HTTP access to library and include files (`.htaccess` rules, or move them outside the web root) | SEC-30 |
| R-25 | Remove the unused Twilio SDK, its examples and Dockerfiles from the web root | SEC-31 |
| R-26 | Replace the external placeholder-image service | SEC-32 |
| R-27 | Add a secret-scanning pre-commit hook (needs dependency approval) and a `.gitignore` review | SEC-05 |

## 3. Dependencies between tasks

```mermaid
flowchart TD
    R00[R-00 Rotate Twilio creds<br/>owner] --> R02
    R01[R-01 Local isolation] --> R02[R-02 Notification kill switch]
    R01 --> R03[R-03 Central auth guard]
    R03 --> R04[R-04 Role allow-list]
    R03 --> R06[R-06 Remove dev tools / legacy file I/O]
    R03 --> R11[R-11 CSRF everywhere]
    R03 --> R14[R-14 Teacher horizontal authz]
    R03 --> R18[R-18 School scoping]
    R04 --> R05[R-05 Enforce verification]
    R05 --> R16[R-16 Rate limit + OTP hardening]
    R04 --> R07[R-07 Verified parent linking]
    R03 --> R10[R-10 Session hardening]
    R10 --> R09[R-09 Password migration]
    R02 --> R12[R-12 Webhook signature + log minimization]
    R01 --> R08[R-08 Repo PII purge<br/>owner approval]
    R03 --> R15[R-15 Error handling]
    R15 --> R17[R-17 Output encoding]
    R17 --> R21[R-21 Headers / CSP]
```

Key ordering notes:
- **R-01 and R-02 come before any runtime testing**, so no test can contact Twilio or real recipients.
- **R-03 is the foundation**: the shared bootstrap and guard are reused by nearly every later task, and they are also Phase 1 of the modernization.
- **R-09 depends on R-10** so the re-hash happens inside a fresh, regenerated session. It must also run **before** any production deployment, because it changes stored hashes progressively.
- **R-07** needs a product decision (approval workflow vs enrollment codes).
- **R-08** (history rewrite) and **R-00** (rotation) are owner-executed. The agent prepares the instructions and verifies the outcome locally.

## 4. Acceptance criteria

| ID | Acceptance criteria |
|---|---|
| R-00 | The owner confirms the old token is revoked; the new token is stored outside the repo; a secret scan of the working tree finds no credential patterns. |
| R-01 | Apache and MariaDB are not reachable from another LAN host; the app uses a dev DB containing only synthetic records; `config.php` holds dev-only credentials; Ngrok is not running. |
| R-02 | With `APP_ENV=local`, every SMS/email path (absent marking, auto-absence, teacher reply, webhook auto-response, OTP, resend) writes to the notification log and makes **zero** outbound network requests (checked by network monitoring or by stubbing the transport). `live` cannot be enabled while local. |
| R-03 | Automated inventory: 100% of PHP entry points declare a guard or an explicit `public` marker. Unauthenticated requests to every non-public route return a redirect (pages) or 401 (endpoints); a wrong role returns 403. The 5 principal pages and all admin routes are covered. |
| R-04 | Registration with any role other than parent or student is rejected server-side. Staff creation works only from an authenticated staff session. |
| R-05 | An unverified account cannot log in; OTP values appear in no HTTP response and no log file. |
| R-06 | `test_sms.php`, `download.php` and the upload endpoints are not reachable over HTTP; the CLI replacement uses the log driver only. |
| R-07 | A new parent account sees **no** child data until the link is approved or code-verified; responses never reveal whether a student ID exists; existing links are reported for review. |
| R-08 | The repository HEAD contains no row-level personal data or password hashes; the schema-only export and synthetic seed recreate a working dev DB; a history decision is recorded. |
| R-09 | MD5 accounts can log in once and are re-hashed to bcrypt/argon2; principal-created accounts can log in; no fixed default passwords remain in the code; a hash audit shows a decreasing MD5 count. |
| R-10 | The session ID changes at login; idle timeout is enforced; cookie flags are verified in the browser devtools or Playwright. |
| R-11 | Every state-changing request without a valid token is rejected with 403; all existing UI actions still succeed with a token. |
| R-12 | Unsigned or invalid webhook requests are rejected; valid signed requests are stored; logs contain no raw message body, phone number or email. |
| R-13 | Registration never updates an existing student row; a dedicated test confirms that a new registration creates a new ID. |
| R-14 | A teacher cannot modify the grades, attendance or SMS replies of students outside their roster (403); in-roster actions still work. |
| R-15 | No database or exception text reaches clients; errors are logged with a correlation ID. |
| R-16 | Login and OTP lock out after the configured attempts; the OTP is single-use, expires and is stored hashed. |
| R-17…R-27 | Defined in detail when those tasks are scheduled; each will follow the same format. |

## 5. Regression testing requirements

**Preconditions:** R-01 and R-02 complete; dev DB with synthetic accounts for each role (at least two teachers with disjoint rosters, two parents, students with and without parent links).

| Suite | Scope | Method |
|---|---|---|
| **Access-control matrix** | Every route × {anonymous, admin, principal, teacher, parent, student} → expected 200, redirect, 401 or 403 | Scripted HTTP checks (PHP CLI or Playwright request context) |
| **Authentication flows** | Login per role; MD5 → bcrypt migration; lockout; logout; timeout | Playwright |
| **Registration and verification** | Parent and student registration; OTP verify, resend and expiry; privileged role rejected; pending parent link | Playwright, notification log assertions |
| **Core business flows (must be unchanged)** | Teacher manual attendance → absence notification **logged**; auto-absence run and manual override; grade entry → visible to that student and parent only; principal student, teacher and parent create/read/update/delete; schedule create and conflict check; parent and student dashboards | Playwright with DB state assertions |
| **CSRF** | Each state-changing action with and without a token | Scripted |
| **Notification isolation** | Every notification trigger produces zero outbound requests in local mode | Transport stub + log assertions |
| **Data scoping** | Parent sees only linked children; teacher only their roster; principal only their school | Playwright + DB fixtures |
| **Smoke on every page** | No PHP warnings or errors in the log during a full click-through per role | Playwright + log scan |

Baseline rule: the business-flow suite is recorded **before** the remediation changes (against the isolated environment) and must pass unchanged afterwards. Behavioral differences must be intended and documented.

Tooling note: Playwright is available through MCP for exploratory and scripted checks. Adding a project-level test runner (Playwright Test, PHPUnit) is a dependency installation and needs approval.

## 6. Local environment isolation requirements

These must be satisfied before any runtime testing.

1. **Network:** Apache and MariaDB bound to localhost or firewalled; no Ngrok/public tunnel; optionally block PHP's outbound HTTPS to `api.twilio.com` at the OS firewall as a second safeguard.
2. **Data:** a separate dev database (for example `baltimoreschool_dev`) created from the reconciled schema plus a **synthetic** seed. Do not use production exports. Synthetic phone numbers use reserved fictional ranges; emails use the `example.test` domain.
3. **Credentials:** dev-only DB user with least privilege; no production secrets on the dev machine; Twilio values empty in local config.
4. **Notifications:** gateway in `log` mode; mail transport disabled or pointed at a local catcher (if approved).
5. **Configuration:** `APP_ENV=local`; errors displayed only locally; a committed `config.example.php` documents the required keys without values.
6. **Agent access:** the agents (Claude, Codex) use only the dev database and dev accounts. Schema inspection uses a metadata-only account.

## 7. Production remediation recommendations (for the authorized project owner)

These actions are outside the agent's remit and must be carried out or authorized by the owner.

1. **Rotate the Twilio credentials immediately** and review the Twilio usage logs since the first push to the repository.
2. **If any copy of this application is deployed anywhere** (hosting, demo server, a tunnel), take it offline or restrict it (HTTP auth or an IP allow-list) until P0 is deployed. The Critical issues are exposed to anyone who reaches the server.
3. **Rotate the hosted database password** if the credentials found in the local `config.php` belong to a real hosting account. Confirm whether the hosted database holds real student data.
4. **Assess the repository's visibility.** If it is public, or has been shared, treat the committed SQL export (personal data and password hashes) as disclosed. Make it private, decide on a history rewrite, and get advice on notification obligations under the applicable student-privacy rules (for example FERPA and state law).
5. **Force a password reset** for all accounts once R-09 is deployed, because the MD5 hashes were exposed in the repository.
6. **Review existing parent-student links and any records affected by "ID reuse"** in any real dataset.
7. **Enable HTTPS** on any deployed environment before enabling `Secure` cookies and HSTS.
8. **Back up** before deploying the remediation, and keep a rollback plan for the password re-hash migration.

## 8. Approval checklist

- [ ] Plan approved by the project owner
- [x] R-07 option chosen: **A, principal approval** (D-004, 2026-12-11)
- [ ] R-00 rotation confirmed by the owner
- [ ] R-08 history-rewrite decision recorded
- [ ] Approval to change local XAMPP configuration (R-01)
- [ ] Approval to create a dev database and a metadata-only DB account
- [ ] Decision on test-tooling dependencies (Playwright Test / PHPUnit)
