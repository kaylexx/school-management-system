# Project Audit — Baltimore Schools 2.0

| | |
|---|---|
| **Scope** | Read-only technical audit of the existing school management platform |
| **Repository** | `C:\xampp\htdocs\pgcps` · branch `redesign-v2` (same commit as `main`, `3cd990d`) |
| **Audit date** | 2026-12-11 |
| **Author** | Claude Code (Software Engineering Lead) |
| **Related documents** | [FEATURE_INVENTORY](FEATURE_INVENTORY.md) · [INFORMATION_ARCHITECTURE](INFORMATION_ARCHITECTURE.md) · [DATABASE_ARCHITECTURE](DATABASE_ARCHITECTURE.md) · [UI_UX_AUDIT](UI_UX_AUDIT.md) · [SECURITY_AND_ENVIRONMENT_AUDIT](SECURITY_AND_ENVIRONMENT_AUDIT.md) · [MODERNIZATION_RECOMMENDATIONS](MODERNIZATION_RECOMMENDATIONS.md) · [SECURITY_REMEDIATION_PLAN](../engineering/SECURITY_REMEDIATION_PLAN.md) |

## How to read these documents

Every finding carries one evidence tag.

| Tag | Meaning |
|---|---|
| **[V]** | Verified by reading source code, configuration or the SQL export. |
| **[A]** | Assumption or inference. It is plausible from the evidence but not proven. |
| **[R]** | Needs runtime verification: a running application, a browser session or the live database. |
| **[P]** | Proposed improvement. It is not part of the current system. |

Implementation status labels (used in the feature inventory): **Implemented**, **Partial**, **Placeholder**, **Broken**, **Legacy/Orphaned**.

Severity labels: **Critical**, **High**, **Medium**, **Low**.

No application code, database record or schema was changed during this audit. No SMS, email or production service was contacted. Secret values and personal data are not reproduced anywhere in these documents.

---

## 1. Executive summary

1. **The platform is a working multi-role PHP application, not a prototype.** [V] The student, parent, teacher and principal portals are mostly database-driven. Principal user management, teacher attendance and grading, and parent/student read views run real queries through PDO prepared statements.
2. **Security is the main risk and blocks wider testing.** [V] There are seven Critical issues. They include admin data endpoints that need no login, public self-registration as Administrator, an unauthenticated arbitrary file download, five principal pages without an access check, an unauthenticated SMS sender, parent self-linking to any student, and live Twilio credentials in git history. See [SECURITY_AND_ENVIRONMENT_AUDIT](SECURITY_AND_ENVIRONMENT_AUDIT.md).
3. **The admin portal is legacy code from a different system.** [V] Seven of its modules query tables (`departmenttable`, `leveltable`, `programmetypetable`, `courseofstudytable`, `sessiontable`, `questiontable`, `programmetable`) that exist in neither the SQL export nor the application's domain.
4. **The code and the SQL export have drifted apart.** [V] The code uses 8 `usertable` columns and 2 tables that the export does not contain. The live local schema could not be inspected (see §9, Blockers).
5. **The frontend has no shared layer.** [V] Four portals copy their sidebar, topbar and CSS into every page. There are six visual languages and four Bootstrap versions, and about 8,700 lines of CSS sit in inline `<style>` blocks.
6. **Recommendation:** keep the PHP backend and the database. Fix security first, then introduce a thin shared PHP layer (bootstrap, guards, layout partials) and a token-based design system, and migrate one portal at a time. No framework migration is justified by the evidence. See [MODERNIZATION_RECOMMENDATIONS](MODERNIZATION_RECOMMENDATIONS.md).

---

## 2. Technology stack and versions

| Layer | Technology | Version / evidence | Tag |
|---|---|---|---|
| Runtime | PHP (XAMPP) | CLI reports **8.2.12**; the SQL export header also says PHP 8.2.12. `.vscode/settings.json` points the linter at a separate PHP 8.4.11. | [V] |
| Minimum PHP | — | `str_starts_with()` in [portal/teacher/sms_functions.php](../../portal/teacher/sms_functions.php) needs PHP ≥ 8.0. The README states 7.4+, which is wrong. | [V] |
| Database | MariaDB | **10.4.32** (export header, phpMyAdmin 5.2.1) | [V] |
| Data access | PDO (MySQL driver) | 326 `prepare()` calls; no ORM | [V] |
| Web server | Apache (XAMPP) | Listening on `0.0.0.0:80` and `:443`, so it is reachable from the LAN | [V] |
| Admin UI | AdminLTE **3.2.0** + Bootstrap **4.6.1** + jQuery **3.6.0** | `portal/dist/css/adminlte.min.css`, `portal/plugins/` | [V] |
| Portal UI | Bootstrap **5.1.3** (jsDelivr CDN) + Font Awesome **6.0.0** (cdnjs) | teacher, student, parent, principal pages | [V] |
| Auth pages | Custom CSS (Lato) + Font Awesome 6.4.0 + jQuery 3.6.0; one page also loads Bootstrap **4.1.1** | [portal/index.php](../../portal/index.php), [portal/student_enroll.php](../../portal/student_enroll.php), [portal/parent_register.php](../../portal/parent_register.php) | [V] |
| Public template | eLEARNING (HTML Codex) on Bootstrap **5.0.0** + Owl Carousel, WOW, Waypoints | [public/](../../public/) | [V] |
| Charts | Chart.js (CDN) and Chart.js 2.9.4 (bundled plugin); FullCalendar 5.11.3 on the principal schedule | [V] |
| SMS | Twilio REST API through hand-written cURL | [portal/teacher/sms_functions.php](../../portal/teacher/sms_functions.php) | [V] |
| Email | PHP `mail()` | [portal/register_handler.php:629](../../portal/register_handler.php#L629), [portal/resend_otp.php:142](../../portal/resend_otp.php#L142) | [V] |
| Package management | None | no `composer.json` / `package.json` for the app itself | [V] |
| Build tooling | None | `scss/` contains Bootstrap SCSS sources, but there is no build script and no compiled output in use | [V] |

## 3. Directory structure

```
pgcps/
├── index.html                # Root landing page (custom, Lato, Figma-derived)          [V]
├── css/                      # landing.css, signin.css, student_enroll.css, login.css (empty)
├── js/landing.js             # Empty file                                                [V]
├── assets/
│   ├── design-reference/     # 10 Figma PNG exports (sign-in, registration, OTP, landing)
│   ├── images/               # 14 marketing/auth images
│   └── svg/                  # 14 icons
├── essentials/
│   ├── config.php            # Live DB connection (git-ignored)                          [V]
│   ├── config1.php           # Alternate connection helper, unused                       [V]
│   └── checklogin.php        # Session helpers, unused                                   [V]
├── dist/                     # AdminLTE dist copy #1 (72 files), unused by portal pages  [A]
├── scss/                     # Bootstrap SCSS sources, no build                          [V]
├── public/                   # eLEARNING template pages, orphaned                        [V]
├── DESIGN_SPECS.md           # Auth/registration design spec only
└── portal/
    ├── index.php             # Sign-in page (?role=parent|student|staff)
    ├── login.php             # AJAX login endpoint (JSON)
    ├── parent_register.php   # Parent registration form
    ├── student_enroll.php    # Student enrollment form
    ├── register_handler.php  # Registration back end (JSON)
    ├── verify_otp.php        # OTP entry page
    ├── verify_otp_handler.php, resend_otp.php, verify_email.php
    ├── components/otp_modal.php
    ├── baltimoreschool.sql   # Schema + data export (committed)
    ├── admin/                # AdminLTE portal, partly legacy (31 files)
    ├── principal/            # 12 pages
    ├── teacher/              # 14 files incl. SMS functions and webhook
    ├── parent/               # 10 pages + assets/css
    ├── student/              # 8 pages + assets/css
    ├── dist/                 # AdminLTE dist copy #2 (97 files)
    ├── plugins/              # AdminLTE plugin bundle (2,133 files, ~60 libraries)
    ├── twilio/               # Twilio PHP SDK source (2,555 files), never loaded       [V]
    └── pix/                  # 10 images
```

Size: about **48,300 lines** of first-party PHP across 77 page and endpoint files. The largest are [portal/principal/schedule.php](../../portal/principal/schedule.php) (2,582 lines), [teachers.php](../../portal/principal/teachers.php) (2,156) and [students.php](../../portal/principal/students.php) (2,149). [V]

## 4. Application entry points

| Entry point | Purpose | Tag |
|---|---|---|
| `/pgcps/index.html` | Public landing page. It links to the sign-in, parent registration and student enrollment pages. | [V] |
| `/pgcps/portal/index.php` | Sign-in page. `?role=` changes only the page title and the Sign Up link. | [V] |
| `/pgcps/portal/login.php` | POST endpoint. It returns JSON `{action, response}`, and the client redirects to `action`. | [V] |
| `/pgcps/portal/{role}/index.php` | Role dashboards | [V] |
| `/pgcps/portal/register_handler.php`, `verify_otp_handler.php`, `resend_otp.php`, `verify_email.php` | Public registration and verification endpoints | [V] |
| `/pgcps/portal/teacher/handle_sms_replies.php` | Public Twilio inbound-SMS webhook (exposed through Ngrok according to the README) | [V] |
| `/pgcps/portal/admin/*data.php`, `download.php` | AJAX/data endpoints for the admin UI. None checks authentication. | [V] |
| `/pgcps/public/*.html` | Template pages. Nothing links to them. | [V] |

There is no front controller, router or `.htaccess`. Every PHP file is directly reachable by URL. [V]

## 5. PHP architecture

- **Page-script pattern.** [V] Each file runs `session_start()`, checks the role inline, includes `essentials/config.php`, runs its queries at the top, handles POST/AJAX actions in a `switch` or `if` chain inside the same file, and then renders HTML with embedded `<style>` and `<script>`.
- **Mixed responsibilities.** [V] One file often holds data access, business rules, the JSON API and the view. For example, [portal/principal/parents.php](../../portal/principal/parents.php) answers 8 AJAX actions and renders a 1,900-line page.
- **Admin portal.** [V] It is the only portal that separates view files (`user.php`) from data endpoints (`userdata.php`, each with an `action` switch), and the only one that uses include partials (`head.php`, `header.php`, `LeftMenu.php`, `footer.php`, `buttom.php`).
- **Helper functions** are defined per file. The only shared function file is [portal/teacher/sms_functions.php](../../portal/teacher/sms_functions.php). [V]
- **Error handling** is inconsistent. Admin endpoints call `error_reporting(0)`. The registration endpoints log heavily with `error_log()`. Some pages echo exception messages to the user. [V]

## 6. Database connection architecture

- [essentials/config.php](../../essentials/config.php) builds a global `$dbh` PDO object with `ERRMODE_EXCEPTION`. When the connection fails it **echoes the exception message and exits**. [V]
- It is included through relative paths (`../../essentials/config.php`, `../essentials/config.php`). [V]
- The file is listed in `.gitignore` and has never been committed. [V]
- **The credentials in `config.php` are rejected by the local MariaDB server** (access denied, error 1045) when the file is used from the PHP CLI. The configured username follows a shared-hosting naming pattern, not the XAMPP default. [V] Whether the web application can currently connect through Apache needs confirmation. [R]
- [essentials/config1.php](../../essentials/config1.php) defines a better `getDBConnection()` (static singleton, `FETCH_ASSOC`) with XAMPP default credentials, but no file includes it. [V]
- No charset is set in the DSN (for example `charset=utf8mb4`). [V]

## 7. Authentication, authorization and sessions

| Aspect | Current implementation | Tag |
|---|---|---|
| Login | [portal/login.php](../../portal/login.php): `md5($password)` is compared in SQL `WHERE email = :email AND password = :password` | [V] |
| Session data | `login`, `userID`, `categoryID`, `surName`, `firstName`, `schoolID` | [V] |
| Session ID rotation | None (`session_regenerate_id` is never called) | [V] |
| Cookie flags | `login.php` and `admin/LeftMenu.php` set `cookie_httponly`, `cookie_secure` and `use_strict_mode` through `ini_set` just before `session_start()`. Other pages rely on php.ini, where `cookie_secure` is Off. | [V] |
| Effect of `cookie_secure=1` on HTTP localhost | Browsers may or may not send the cookie back | [R] |
| Role guard | Copied inline: `if (!isset($_SESSION['userID']) \|\| $_SESSION['categoryID'] != N) header(...)`. Present on teacher, student, parent and 7 of 12 principal pages. **Missing** on all admin pages and endpoints and on 5 principal pages. | [V] |
| Shared guard | [essentials/checklogin.php](../../essentials/checklogin.php) has `check_login()` / `check_session()`, but it is unused and checks `$_SESSION['alogin']`, which is never set | [V] |
| Session timeout | None in effect (the unused helper defines 3,000 s) | [V] |
| Email verification | Registration sets `email_verified = 0`, but `login.php` does not check it | [V] |
| Password hashing | MD5 in login, admin user creation, registration and principal password change. `password_hash()` in principal create-parent/student/teacher, so those accounts cannot log in. | [V] |
| CSRF | A session token is generated and checked only in principal `parents`, `schedule`, `students` and `teachers` | [V] |
| Logout | Each portal has its own `logout.php`. They clear the session and expire the cookie. | [V] |
| Multi-school scoping | `schoolID` is stored in the session, but no principal query filters on it | [V] |

## 8. Shared components, dependencies and integrations

**Reusable includes** [V]
- `portal/admin/{head,header,LeftMenu,footer,buttom}.php` (admin only)
- `portal/components/otp_modal.php` (used by both registration pages)
- `portal/teacher/sms_functions.php` (teacher attendance, auto-absence, messages, webhook, test page)

**Third-party libraries in use** [V]

| Library | Where | Delivery |
|---|---|---|
| Bootstrap 5.1.3, Font Awesome 6.0.0 | 4 portals | CDN, no SRI |
| Bootstrap 4.6.1, AdminLTE 3.2, DataTables, Summernote, Tempus Dominus, jQVMap, OverlayScrollbars, Moment, pdfmake, JSZip, Sparklines | admin | local `portal/plugins`, `portal/dist` |
| Chart.js | teacher, student, principal | CDN + local |
| FullCalendar 5.11.3 | principal schedule | CDN |
| jQuery 3.3.1 / 3.4.1 / 3.6.0 | auth pages, public, admin | CDN + local |
| Google Fonts (Lato, Source Sans Pro) | auth, landing, admin | CDN |
| `via.placeholder.com` images | several portal pages | CDN (an external placeholder service) [V] |

**Unused or redundant dependencies** [V]: `portal/twilio/` (2,555 files, never loaded), most of the ~60 plugin folders in `portal/plugins/`, `dist/` (duplicate of `portal/dist/`), duplicate `*.map` files with " (1)" suffixes, and `scss/` (no build).

**External integrations** [V]

| Integration | Mechanism | Trigger points |
|---|---|---|
| Twilio SMS (outbound) | cURL POST to `api.twilio.com` with Basic Auth | absent marking ([teacher/attendance.php:56](../../portal/teacher/attendance.php#L56)), auto-absence ([teacher/auto_absence.php](../../portal/teacher/auto_absence.php)), teacher reply ([teacher/messages.php:99](../../portal/teacher/messages.php#L99)), webhook auto-response, [teacher/test_sms.php](../../portal/teacher/test_sms.php) |
| Twilio SMS (inbound) | Webhook → `sms_replies` table | [teacher/handle_sms_replies.php](../../portal/teacher/handle_sms_replies.php) |
| Email | `mail()` → php.ini `SMTP=localhost:25` | registration OTP, OTP resend |
| Ngrok | Documented in the README for webhook testing | — |

Current credential state: the Twilio constants in the working tree hold placeholder strings. Real values exist in git history (see the security audit). [V]

## 9. Frontend styling and JavaScript

- **Styling:** six visual languages and no shared tokens. CSS lives mostly in per-page `<style>` blocks (teacher ≈ 2,440 lines, principal ≈ 2,860, parent ≈ 2,220, student ≈ 1,200) plus per-portal `assets/css` files. Details are in [UI_UX_AUDIT](UI_UX_AUDIT.md). [V]
- **JavaScript:** inline `<script>` blocks per page that use jQuery `$.ajax` (admin, auth pages) or `fetch()` (portals) against the same page or the `*data.php` endpoints. Results are rendered through string concatenation into `innerHTML` / `.html()` (about 80 sinks). Feedback uses `alert()`/`confirm()` (199 calls). [V]
- **Polling:** auto-absence refreshes its status every 120 s ([teacher/auto_absence.php:958](../../portal/teacher/auto_absence.php#L958)). [V]
- **No module system, bundler, linting or tests.** [V]

## 10. Risk register (summary)

| # | Area | Severity | Document |
|---|---|---|---|
| 1 | Unauthenticated admin endpoints, including privileged user creation | Critical | Security §3.1 |
| 2 | Self-registration with privileged roles; email verification not enforced | Critical | Security §3.2 |
| 3 | Unauthenticated arbitrary file download (path traversal) | Critical | Security §3.3 |
| 4 | Principal pages without an access check expose student data | Critical | Security §3.4 |
| 5 | Twilio credentials in pushed git history | Critical | Security §3.5 |
| 6 | Unauthenticated SMS sending endpoint | Critical | Security §3.6 |
| 7 | Parent self-links to any student ID | Critical | Security §3.7 |
| 8 | MD5 passwords; mixed hashing breaks principal-created logins | High | Security §4 |
| 9 | Schema drift between code, export and live DB | High | Database §6 |
| 10 | `config.php` credentials do not work against local MariaDB | High (environment) | §6 above, Security §8 |
| 11 | Admin portal is a legacy system | Medium | Feature inventory §8 |
| 12 | No shared layout/CSS; six visual languages | Medium | UI/UX |

## 11. Blockers and open questions

1. **Live schema comparison was not completed.** [R] The credentials in `essentials/config.php` are rejected locally. An attempt to connect with the XAMPP default local `root` account was declined by the agent's permission policy and was not retried. The project owner needs to either (a) provide or approve a read-only database account, or (b) run the schema-only query in [DATABASE_ARCHITECTURE §9](DATABASE_ARCHITECTURE.md#9-live-schema-verification-procedure) in phpMyAdmin and share the metadata output.
2. **The "24 tables vs 25 tables" discrepancy came from an audit counting error.** [V] The SQL export contains **25** `CREATE TABLE` statements, the same number phpMyAdmin shows. The earlier summary said 24. Column-level drift is still expected (§4 of the database document).
3. **Brand name decision.** The README says "PGCPS / Prince George's County", the project and database say "Baltimore", and the UI says "Maryland Public School". The product owner and the design lead (Codex) need to settle this.
4. **Twilio credential rotation** is an action for the account owner (see the remediation plan).
