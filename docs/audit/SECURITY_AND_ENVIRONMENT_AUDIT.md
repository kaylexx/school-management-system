# Security and Local Environment Audit

Evidence tags: **[V]** verified in source/config · **[A]** assumption · **[R]** runtime verification needed · **[P]** proposed.

> **Handling rules applied.** No credential, token, phone number, email address, password hash or personal record is reproduced here. Issues are described by **category and location** only, with no exploitation steps or payloads. Remediation sequencing is in [SECURITY_REMEDIATION_PLAN](../engineering/SECURITY_REMEDIATION_PLAN.md).

Related: [PROJECT_AUDIT](PROJECT_AUDIT.md) · [DATABASE_ARCHITECTURE](DATABASE_ARCHITECTURE.md)

---

## 1. Summary

| Severity | Count | Themes |
|---|---|---|
| **Critical** | 8 | Missing authentication/authorization, privilege escalation through registration, arbitrary file read, credential exposure in VCS, unauthenticated SMS sending, unverified parent-child linking, web-exposed `.git` and data export (SEC-33) |
| **High** | 11 | Weak password hashing, session fixation, missing CSRF protection, webhook trust, data-integrity overwrite, PII in the repository, insecure upload, OTP weaknesses, horizontal authorization, information disclosure |
| **Medium** | 9 | Output encoding gaps, missing school scoping, CDN integrity, LAN exposure, error verbosity, health-data handling |
| **Low** | 5 | Hygiene items |

The system processes **minors' personal data** (names, dates of birth, addresses, grades, attendance, guardian contact details). In the US, records like these are generally within the scope of FERPA, and in Maryland of state student-data-privacy law. [A] Legal applicability must be confirmed by the project owner. The Critical items therefore carry real privacy-harm potential if this code is deployed anywhere reachable.

---

## 2. Positive findings

| Finding | Tag |
|---|---|
| Database access consistently uses PDO prepared statements with bound parameters (326 `prepare()` calls). A pattern search found no request input concatenated into SQL. | [V] (pattern-based, not exhaustive) |
| Parent portal queries are scoped to the logged-in parent's linked children through `studentparenttable`. | [V] |
| Student portal queries are scoped to the session user. | [V] |
| Four principal pages implement session CSRF tokens. | [V] |
| `essentials/config.php` is git-ignored and has never been committed. | [V] |
| Output escaping (`htmlspecialchars`) is used widely in the teacher, student, parent and principal views (76 / 64 / 107 / 83 uses). | [V] |
| The working-tree Twilio constants were replaced with placeholders (commit `3cd990d`). | [V] |

---

## 3. Critical findings

### 3.1 Admin endpoints require no authentication — SEC-01
- **Location:** every file in [portal/admin/](../../portal/admin/), notably the `*data.php` endpoints, including [userdata.php](../../portal/admin/userdata.php) (user creation, [line 51](../../portal/admin/userdata.php#L51)).
- **Issue:** no session or role check exists on any admin view or endpoint. The user-creation action accepts any role value, including Administrator, and assigns every new account the same fixed default password ([line 45](../../portal/admin/userdata.php#L45)).
- **Impact:** an unauthenticated party could create privileged accounts and read user and school data. [V]
- **Category:** Broken access control (OWASP A01).

### 3.2 Self-registration accepts privileged roles; verification not enforced — SEC-02
- **Location:** [portal/register_handler.php:27-41](../../portal/register_handler.php#L27-L41); [portal/login.php](../../portal/login.php); [portal/resend_otp.php:146](../../portal/resend_otp.php#L146).
- **Issue:** the role map accepts `admin`, `principal` and `teacher` from the client. The login step does not require `email_verified = 1`. The OTP-resend endpoint returns the code in its response body (marked "for testing").
- **Impact:** privilege escalation without any staff involvement. [V]
- **Category:** Broken access control / identification and authentication failures (A01, A07).

### 3.3 Unauthenticated arbitrary file download — SEC-03
- **Location:** [portal/admin/download.php:10-25](../../portal/admin/download.php#L10-L25).
- **Issue:** a request parameter is joined to a base directory and passed to `readfile()` without authentication, normalization or an allow-list.
- **Impact:** server files, including configuration containing database credentials, could be disclosed. [V]
- **Category:** Path traversal (A01).

### 3.4 Principal pages without an access check — SEC-04
- **Location:** [principal/administration.php](../../portal/principal/administration.php), [analytics.php](../../portal/principal/analytics.php), [attendance.php](../../portal/principal/attendance.php), [communications.php](../../portal/principal/communications.php), [reports.php](../../portal/principal/reports.php).
- **Issue:** `session_start()` is called, but there is no login or role check. The pages render school-wide student, attendance and contact aggregates.
- **Impact:** student personal data is exposed without logging in. [V]

### 3.5 Live third-party credentials in version-control history — SEC-05
- **Location:** git history of `portal/teacher/sms_functions.php` (initial commit `af45bd1`); the remote `origin` is hosted on GitHub. Whether that repository is public or private is unknown. [R]
- **Issue:** the Twilio account identifier, auth token and sender number were committed and pushed. The later commit replaced them only in the working tree. The history scan found 2 occurrences of an account-identifier pattern. [V]
- **Impact:** anyone with repository access can use the SMS account, which risks message spoofing to parents and toll fraud. **Rotation is mandatory whatever is done to the history.**

### 3.6 Unauthenticated SMS-sending page — SEC-06
- **Location:** [portal/teacher/test_sms.php](../../portal/teacher/test_sms.php) (`if ($_POST)` at [line 15](../../portal/teacher/test_sms.php#L15), send at [line 22](../../portal/teacher/test_sms.php#L22)).
- **Issue:** a developer test page with no authentication sends arbitrary text to arbitrary numbers through the school's SMS account, and can trigger absence notifications for any student ID.
- **Impact:** abuse of the messaging channel and parent-facing spoofing. [V]

### 3.7 Parent registration links to any student without proof — SEC-07
- **Location:** [portal/register_handler.php:104-130](../../portal/register_handler.php#L104), [line 484](../../portal/register_handler.php#L484); [portal/parent_register.php](../../portal/parent_register.php).
- **Issue:** a new parent account is linked to any numeric student ID that exists. IDs are sequential. Validation errors and responses reveal whether an ID exists and the student's name.
- **Impact:** an unrelated adult could gain the parent view of a minor's grades, attendance and schedule. [V]
- **Category:** Broken access control; privacy.

---

### 3.8 Repository internals and the data export are web-downloadable, and the firewall admits public networks — SEC-33 (added 2026-12-11)
- **Location:** the project sits directly under the Apache document root (`C:/XAMPP/htdocs`, `Options Indexes`, `AllowOverride All`). There is no `.htaccess` in the project.
- **Issue:** local HTTP requests confirmed (status codes only, no content read) that `/pgcps/.git/…`, `/pgcps/portal/baltimoreschool.sql` and `/pgcps/docs/…` are served (HTTP 200). Inbound Windows Firewall rules allow `httpd.exe` and `mysqld.exe` from **any remote address on the Public profile**, and both services listen on all interfaces. [V]
- **Impact:** on an untrusted network (for example public Wi-Fi), another device could retrieve the git history (which contains the exposed Twilio credentials, SEC-05) and the SQL export (personal data and password hashes, SEC-14), and reach MariaDB on port 3306. Whether MariaDB accounts accept remote logins was not inspected. [R]
- **Category:** Security misconfiguration (A05).

## 4. High findings

| ID | Finding | Location | Tag |
|---|---|---|---|
| SEC-08 | **Unsalted MD5 password hashing** in login, registration, admin user creation and principal password change. The export holds 153 user rows whose password field matches the MD5 format. | [login.php:26](../../portal/login.php#L26), [register_handler.php:147](../../portal/register_handler.php#L147), [admin/userdata.php:45](../../portal/admin/userdata.php#L45), [principal/profile.php:176](../../portal/principal/profile.php#L176) | [V] |
| SEC-09 | **Mixed hashing**: principal-created accounts use `password_hash()` with shared, predictable default passwords per role, and cannot log in under the MD5 check. This is both a functional failure and a weak-default issue. | [principal/parents.php:233](../../portal/principal/parents.php#L233), [students.php:396](../../portal/principal/students.php#L396), [teachers.php:55](../../portal/principal/teachers.php#L55) | [V] |
| SEC-10 | **No session ID regeneration** on login or privilege change (session fixation); no idle or absolute timeout | [login.php](../../portal/login.php) | [V] |
| SEC-11 | **CSRF protection missing** on every state-changing endpoint except 4 principal pages (teacher attendance, grades, messages, auto-absence; student/principal profile; registration; all admin) | multiple | [V] |
| SEC-12 | **Inbound SMS webhook trusts all callers**: no Twilio request-signature validation; logs the full POST body, including phone numbers and message text, to the error log | [teacher/handle_sms_replies.php:32](../../portal/teacher/handle_sms_replies.php#L32) | [V] |
| SEC-13 | **Student "ID reuse" overwrites existing records**: public registration selects an existing student row it judges incomplete and overwrites identity and credentials, keeping any linked grades and attendance | [register_handler.php:160-260](../../portal/register_handler.php#L160-L260) | [V] |
| SEC-14 | **Personal data and password hashes committed** in the SQL export (users, guardian links, attendance, grades, SMS replies) | [portal/baltimoreschool.sql](../../portal/baltimoreschool.sql) | [V] |
| SEC-15 | **Insecure upload handler**: unauthenticated; destination filename built from request fields without sanitization; no MIME or content validation; no size limit | [admin/uploaddata.php:181-195](../../portal/admin/uploaddata.php#L181-L195) | [V] (the module is non-functional because its table is missing) |
| SEC-16 | **OTP weaknesses**: `mt_rand` (not a cryptographically secure generator); no attempt limit or lockout; codes written to the error log when mail fails; the email-verification link reuses the OTP as a token | [register_handler.php:141, 647](../../portal/register_handler.php#L141), [resend_otp.php:70, 152](../../portal/resend_otp.php#L70), [verify_email.php](../../portal/verify_email.php) | [V] |
| SEC-17 | **Horizontal authorization gaps for teachers**: grade saving, manual attendance override and SMS-reply handling do not check that the student or reply belongs to the teacher | [teacher/grades.php:51-61](../../portal/teacher/grades.php#L51), [auto_absence.php:315](../../portal/teacher/auto_absence.php#L315), [messages.php:72-107](../../portal/teacher/messages.php#L72) | [V] |
| SEC-18 | **Information disclosure through errors**: database exception messages are echoed to clients | [essentials/config.php:12](../../essentials/config.php#L12), [login.php:83](../../portal/login.php#L83) | [V] |

## 5. Medium findings

| ID | Finding | Location | Tag |
|---|---|---|---|
| SEC-19 | Output encoding gaps: the admin views use almost no escaping (1 call); about 80 `innerHTML`/`.html()` sinks build markup from AJAX data | admin, principal, teacher pages | [V]; exploitability [R] |
| SEC-20 | Principal queries are not scoped by `schoolID`, so the multi-school model is not enforced | `portal/principal/*` | [V] |
| SEC-21 | CDN scripts and styles have no Subresource Integrity or Content Security Policy | all portals | [V] |
| SEC-22 | Apache listens on all interfaces (`0.0.0.0:80/443`), so the local copy, with the Critical issues above, is reachable from the LAN | XAMPP | [V] |
| SEC-23 | Verbose `error_log` of personal data during registration and OTP (emails, user IDs, codes) | registration handlers | [V] |
| SEC-24 | Health-related data (an enrollment "Medical Information" field) is collected but discarded, with no defined policy | [student_enroll.php:287](../../portal/student_enroll.php#L287) | [V] |
| SEC-25 | Fake success responses on principal administration (backup, reset password, create user) mislead operators into believing security-relevant actions happened | [principal/administration.php:280-299](../../portal/principal/administration.php#L280) | [V] |
| SEC-26 | Principal password change does not require the current password | [principal/profile.php:174-180](../../portal/principal/profile.php#L174) | [V] |
| SEC-27 | No rate limiting on login, registration or OTP endpoints | auth endpoints | [V] |

## 6. Low findings

| ID | Finding | Tag |
|---|---|---|
| SEC-28 | Unrelated personal academic files committed under [public/assets/img/](../../public/assets/img/) (a PDF letter and conference archives); contents not opened | [V] |
| SEC-29 | `ini_set` session hardening is applied inconsistently, on 2 files only | [V] |
| SEC-30 | Library files and helpers (`sms_functions.php`, `functions.php`) are directly reachable over HTTP | [V] |
| SEC-31 | The third-party Twilio SDK is present but unused, which adds attack surface (examples folder, Dockerfiles) | [V] |
| SEC-32 | External placeholder-image service used inside authenticated pages, which leaks referrer information [A] | [V] |

---

## 7. Category checklist

| Category | Status | References |
|---|---|---|
| Hardcoded credentials | Working tree: placeholders only. Git history: **live Twilio secrets**. DB credentials sit in a git-ignored file. The admin default password is hard-coded. | SEC-05, SEC-01 |
| Production database connections | The local `config.php` uses non-default credentials that follow a shared-hosting naming pattern [V], and they are **rejected by the local server** [V]. Likely copied from a hosted environment [A]. The host is `localhost`, so no remote DB connection is possible from this code [V]. | §8 |
| External APIs | Twilio REST (outbound) and webhook (inbound) | SEC-05, 06, 12 |
| SMS / email | SMS goes out automatically on absent marking and auto-absence; email via `mail()` | §8 |
| Authentication | MD5, no regeneration, no verification enforcement, privileged self-registration | SEC-02, 08–10, 16 |
| Authorization | Missing on admin and 5 principal pages; horizontal gaps for teachers | SEC-01, 04, 07, 17, 20 |
| Input validation | Mostly presence and format checks; role taken from the client | SEC-02 |
| SQL injection | Low risk (prepared statements) | §2 |
| XSS | Partial escaping; admin and JS sinks | SEC-19 |
| CSRF | 4 of about 30 state-changing pages | SEC-11 |
| Sensitive student data | Exposed through SEC-04 and SEC-07; committed in the SQL export | SEC-14 |
| File upload | Insecure (currently non-functional) | SEC-15 |
| Hardcoded production URLs | None found. The webhook URL is only a comment placeholder (`yourdomain.com`); the README references Ngrok | [V] |

---

## 8. Local environment assessment

### 8.1 Observed configuration [V]

| Item | Value |
|---|---|
| PHP (XAMPP CLI) | 8.2.12 |
| `display_errors` | On (STDOUT) |
| `session.cookie_secure` (php.ini) | Off; set to On at runtime only in `login.php` and admin `LeftMenu.php` |
| Mail transport | `SMTP=localhost`, `smtp_port=25`; **no listener on port 25**, so `mail()` cannot deliver |
| Listening services | Apache on `0.0.0.0:80` and `:443`; MariaDB on `0.0.0.0:3306` (all interfaces) |
| Database credentials in `config.php` | **Rejected** by the local server (access denied) from the PHP CLI **and through Apache**: a request to `portal/login.php` returns the connection-failed message (checked 2026-12-11 by string match only). The web app currently cannot reach the database. |
| MariaDB `sql_mode` (my.ini) | `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`, **non-strict**: inserts that omit `NOT NULL` columns succeed with implicit defaults, and invalid enum values are stored as `''` with a warning |
| Windows Firewall | Enabled on all profiles; inbound **allow** rules for `httpd.exe` and `mysqld.exe`, remote IP *Any*, Public profile |
| Other sites in `htdocs` | Only the XAMPP dashboard, `webalizer` and `pgcps`; no virtual hosts are configured |
| phpMyAdmin | Restricted to local requests (`Require local`); logs in automatically as the MariaDB administrator without a password |
| Twilio constants | Placeholder strings in the working tree |

### 8.2 Can the local application be tested without contacting production services?

**Yes, conditionally. It is not safe by default.** [V]/[A]

| Channel | Current behavior | Risk | Required control before testing |
|---|---|---|---|
| Database | Localhost only; it cannot reach a hosted DB | Low | Use a disposable copy (`baltimoreschool_dev`) with **synthetic** data; never point at a restored production dump |
| SMS (outbound) | Marking a student absent, auto-absence, teacher reply and the test page all make a **real HTTPS request to the Twilio API**. With placeholder credentials it fails authentication, but phone numbers from the database still leave the machine in the request. If real credentials are restored, **real texts go to real parents**. | **High** | A hard kill switch (`SMS_ENABLED=false`) at the single `sendSMS()` choke point that logs instead of sending; outbound HTTP blocked for PHP if possible |
| SMS (inbound) | The webhook is reachable only if an Ngrok tunnel is opened | Medium | Do not start Ngrok during testing |
| Email | `mail()` fails locally (no SMTP listener) | Low (today) | `MAIL_ENABLED=false` switch, or a local mail catcher (needs approval) |
| CDNs / fonts | Browsers fetch public CDNs | Low (not production) | Acceptable; vendor locally later |
| LAN exposure | Apache and MariaDB bind to all interfaces | Medium | Bind to `127.0.0.1` or firewall, at least until SEC-01…07 are fixed |
| Credentials | The `config.php` credentials appear to come from a hosting environment | Medium | Replace locally with dev-only credentials; the owner should rotate the hosted password if it is real [A] |

### 8.3 Runtime verification still required [R]
1. ~~Whether the browser application connects to the DB~~: **resolved, it does not** (see §8.1).
2. The live schema (see [DATABASE_ARCHITECTURE §9](DATABASE_ARCHITECTURE.md#9-live-schema-verification-procedure)).
3. Whether the GitHub remote is public.
4. Whether the Twilio credentials in history are still valid; this is the **owner's** check, done in the Twilio console and not by the agent.
5. Session cookie behavior over HTTP with `cookie_secure=1`.
6. ~~The `sql_mode` of the local server~~: **resolved**, non-strict per `my.ini` (assuming no runtime override [A]).
7. Whether any MariaDB account accepts logins from non-local hosts.
