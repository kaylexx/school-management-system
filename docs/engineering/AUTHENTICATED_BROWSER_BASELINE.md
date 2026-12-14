# Authenticated browser baseline

**2026-12-12 · Codex · T-E-08 · Owner review**

The guarded Administrator and Principal routes accepted compatible synthetic sign-ins. Sampled role denials, session continuity, refresh and Administrator sign-out matched the B1-09 contracts. The isolated browser exposed a CDN dependency and several pre-existing UI defects. This is sufficient to review B1-10 against a recorded baseline, with explicit gaps for the Principal dashboard, Principal logout and server-side timeout in the browser.

## Environment and reproduction

- XAMPP Apache at `http://localhost/pgcps/`, branch `redesign-v2`, PHP 8.2.12. The runner verified the local environment, loopback database host, `baltimoreschool_dev`, simulated `log` driver and live delivery disabled before login.
- Existing local Playwright package, Microsoft Edge Chromium 159.0.4402.55 headless, 1440 × 900 CSS pixels, device scale factor 1, fresh contexts per role, service workers disabled. The local package let the runner read the synthetic password internally without passing it through browser tool arguments or output. No packages installed.
- Preflight reviewed the [B1-09 inventory](B1_09_GUARD_VERIFICATION.md), shared guards at route entry, the Admin dashboard read actions and the school list handlers. Browser routing blocked external requests, unreviewed PHP paths and state-changing application POSTs. The Principal's legacy landing target was intercepted before dispatch.
- Repeat the isolated sign-in check with CDN requests aborted. Then fulfill only the exact Google jQuery request in memory from `portal/plugins/jquery/jquery.min.js`, with other remote requests still blocked. Read the fixture password inside the runner via `config('dev.seed_password')` and use the synthetic account manifest. For valid UI login, observe `POST portal/login.php` and the next navigation. Use a new context per role. For raw denial statuses, use the same context's request client with redirects disabled. Save only masked or aggregate evidence.
- For denied HTML use `GET admin/dashboard.php` and `GET principal/analytics.php`. For denied JSON use `POST admin/dashboarddata.php` with `action=school` and `POST principal/reports.php` with a non-dispatched sentinel action. For the authorized aggregate use only the school count and check that the body is numeric without recording its value. Test expiry in a dedicated session and never edit a shared session. The repeatable CGI fixture is `C:\xampp\php\php.exe tests/cli/route_guards_test.php`.

## Test inventory

Paths are relative to `portal/`. Page-load checks required HTTP 200, retention of the correct URL, substantial rendered content and no visible PHP warning markers. A page-load pass does not establish that its scripts or business actions work.

| ID | Expected and actual | Status |
| --- | --- | --- |
| A01 | Continue should dispatch AJAX sign-in. Isolated unmodified page made no request to `login.php` and threw `$ is not defined`. | Fail |
| A02 | Wrong password should be rejected. HTTP 200 JSON returned the legacy invalid-credentials response and `action: index.php`. | Pass |
| A03 | Show invalid-credential feedback. No inline error appeared and the success callback used the failure response's sign-in redirect. | Fail |
| A04–05 | Valid Administrator credentials return HTTP 200 JSON with `admin/index.php` and land there. Both occurred. | 2 pass |
| A06–07 | `admin/dashboard.php` should render and its authorized school-count handler should reply. Page returned 200 and the handler returned a numeric body with 200. | 2 pass |
| A08–09 | Administrator can use the School link and refresh. `admin/school.php` loaded by click and retained the session on refresh. | 2 pass |
| A10 | Administrator denied Principal HTML/action. Observed 302/403. | Pass |
| A11 | Administrator Logout should return to sign-in and invalidate access. Subsequent protected HTML/JSON returned 302/401. | Pass |
| P01–02 | Valid Principal login should return and attempt `principal/index.php`. JSON and browser navigation intent matched, with the request intercepted locally. | 2 pass |
| P03 | Principal dashboard render. Legacy landing route was outside authorized browser scope. | Blocked |
| P04–08 | Principal Analytics, Attendance, Communications, Reports and Administration returned 200. Attendance displayed a valid empty-state message for the current synthetic Saturday. | 5 pass |
| P05–08 links | In the offline shell, four expected sidebar clicks failed. Hit-testing confirmed another anchor received the pointer at each link center. The four requested destinations worked by direct navigation. | 4 fail |
| P09 | Principal Administration refresh should preserve sign-in and page URL. Observed 200 and retained URL. | Pass |
| P10 | Principal denied Administrator HTML/JSON. Observed 302/403. | Pass |
| P11 | Principal sign-out and post-sign-out assertions. Legacy logout route was outside scope. | Blocked |
| D-Teacher, D-Parent, D-Student | Compatible synthetic account authenticated without visiting its own portal. Each saw 302 on both guarded HTML targets and 403 on both JSON targets. | 3 pass |
| S01 | Idle session should deny access. Browser test could not age the dedicated Apache session. The previous CGI fixture verified expired HTML and JSON denial. | Blocked |
| S02 | Continue should show pending state while sign-in is in flight. Under a 1.1-second test delay, the button gained its loading class and became disabled. | Pass |
| X01 | Bcrypt fixture sign-in, reserved for B1-10. | Skipped |
| X02 | Authenticated mutations, communications, report generation and record/district isolation, outside scope. | Skipped |

**Totals.** 33 cases: 22 pass, 6 fail, 3 blocked, 2 skipped. First-pass retries and exploratory diagnostics counted once per case. Admin and Principal login, invalid feedback and loading results after A01 used the in-memory jQuery fixture.

## Console, network and PHP

- Blocked external domains included Google Fonts, Google AJAX, cdnjs, jsDelivr and the Ionicons host. No request was sent to those hosts. Principal Analytics and Attendance threw `Chart is not defined`. Missing external CSS affected Principal layout. Browser shell rendering and successful HTTP requests establish data access independently of chart rendering.
- Admin pages logged `$ is not defined` and other script errors. Local responses included 404 for Admin index Font Awesome and Tempus Dominus URLs, 403 for the malformed relative Ionicons URL, and 404 for the DataTables Buttons link under the site root. Font and PDF helper requests also failed during page transitions. Intercepted Principal dashboard and canceled in-flight resources during navigation are harness or browser events.
- No displayed PHP warning or fatal signature was observed on tested page loads. A sanitized scan of the Apache error tail found prior-day `LeftMenu.php` warnings on lines 8–9, outside this checkpoint. The scan did not attribute a current PHP error to the browser run. Some pages catch database errors or suppress error reporting, so an HTTP 200 does not prove all queries succeeded.

## Defects and risks

The pre-existing findings below are tied to legacy markup, scripts and queries already present before B1-08/B1-09. No new guard regression was identified in the exercised cases.

| ID | Role and route | Expected / actual and reproduction | Severity and evidence | Recommended remediation / blocking impact |
| --- | --- | --- | --- | --- |
| BL-01 | All roles, `index.php` | Sign-in should submit with trusted local dependencies. Abort CDN traffic and click Continue with valid-format inputs. The jQuery startup error prevents the AJAX login. | High for isolated testing. A01, console `$ is not defined`. | Serve the approved dependency locally or remove the runtime dependency. Blocks an unassisted isolated baseline, while B1-10 can proceed after approval using the fixture. |
| BL-02 | All roles, `index.php` and `login.php` | Incorrect credentials should give feedback. Submit a wrong password with the fixture. HTTP 200 carries `action: index.php` and the success handler sends users back to sign-in. | Medium. A02–03 and sanitized JSON fields above. | Coordinate the existing redirect contract with a distinct failure outcome and render accessible feedback. Add a B1-10 regression assertion. |
| BL-03 | Administrator, `admin/index.php`, `dashboard.php`, `school.php` | Local assets and read-only dashboard data should render. In the isolated context, bad asset URLs and missing dependencies emit errors. The dashboard shows a hard-coded 53% teacher value, unpopulated KPIs and a header-only recent-schools table while the count endpoint responds. | Medium. A06–08, local statuses and dashboard screenshot. | Correct paths and dependency order, then remove hard-coded values and distinguish loading, error and empty states. Blocks dashboard visual/data parity, independent of login hardening. |
| BL-04 | Principal, Analytics and Attendance | Charts should render and preserve readable fallback. With external assets blocked, the chart constructor fails and Analytics exposes its diagnostic metrics strip. | Medium. Chart exception and Analytics screenshot. | Serve chart/CSS dependencies locally, add a usable chart fallback and remove diagnostics from the page. Blocks isolated visual sign-off, independent of B1-10. |
| BL-05 | Principal, `administration.php` | Role totals should follow the five-role mapping and authorized scope. Source maps Parent to category 5 and Staff to 4, and starts from unrestricted counts. Page render passed, but totals were not asserted. | High, source-confirmed existing query defect. See lines 54–118. | Fix aggregates against agreed schema definitions and implement school-level scope under C-04. Blocks trusting the page's rollups and any release requiring school isolation. |
| BL-06 | Principal, guarded sidebar links | The named sidebar link should navigate to its target. With external CSS blocked, clicks on Attendance, Communications, Reports and Administration were intercepted by another anchor. | Medium under isolated conditions. P05–08 links, hit tests and Analytics screenshot. | Restore trusted local styles and add a keyboard and pointer navigation check. Blocks isolated navigation acceptance. B1-10 does not depend on these links. |
| BL-07 | Administrator, `admin/LeftMenu.php` | Profile navigation should reach an authorized page. The current User Profile entry is `href="#"`. Source inspection only. | Low. `LeftMenu.php:64`. | Confirm the intended destination and connect it or remove the placeholder with owner approval. Does not block B1-10. |

## Six remaining unclassified paths

| Path | Purpose and current authentication | Proposed treatment |
| --- | --- | --- |
| `portal/components/otp_modal.php` | OTP UI partial included by public Parent registration and Student enrollment. No standalone guard or reason to expose the include directly. | Deny direct HTTP access and preserve server-side inclusion. Keep OTP verification and resend rules in their own reviewed handlers. |
| `portal/parent/registration.php` | Legacy course registration UI. It checks for a session login string without a Parent role or approved parent-child authorization. The referenced `registrationdata.php` is absent from the tree. | Confirm retirement with the owner and deny direct access if obsolete. If retained, require Parent role, approved child scope, an explicit read/write contract and reviewed CSRF protection. |
| `portal/principal/logout.php` | Standalone logout, currently role-neutral. Clears session and cookie, logs identity details and displays a client countdown. | Move to the shared session termination flow with an explicit request contract and minimal audit metadata. Confirm countdown behavior before swapping. |
| `portal/teacher/logout.php` | Role-neutral session destruction and redirect. | Migrate through the same shared logout contract and test invalidation and back/refresh. |
| `portal/parent/logout.php` | Role-neutral session destruction and redirect. | Migrate with the Parent shell and test logout with linked and unlinked fixtures. |
| `portal/student/logout.php` | Role-neutral session destruction and redirect. | Migrate with the Student shell and test post-logout protected access. |

All six are `NONE` in the current source inventory. Recommend a shared logout operation that can handle an already-expired caller gracefully, rejects unintended cross-site requests and avoids logging names. No route classification or implementation was changed here.

## Legacy guard migration and C-04

The static audit returned **27 shared, 31 legacy, 10 intentional public, 18 blocked and six unclassified**. Legacy entries group into Principal **6** (dashboard, parents, profile, schedule, students, teachers), Teacher **10** (assignments, attendance, automated absence, grades, dashboard, messages, profile, reports, schedule, students), Parent **8** (assignments, attendance, documents, grades, dashboard, messages, profile, schedule) and Student **7** (assignments, attendance, courses, grades, dashboard, profile, schedule).

Review Principal landing and logout first, then the Teacher attendance pilot with its associated AJAX and automated notifications. Move other portals in reviewed vertical slices. Use `require_role` or `require_role_json` before output or database work, preserve response formats, audit GET/POST branches separately and run anonymous/wrong-role/expired/correct-role checks before browser access. Inventory each read and write for relationship checks and CSRF requirements.

B1-09 and the browser checks cover **route-level role authorization**. Cross-school and cross-district isolation, teacher roster ownership, approved Parent–child links and Student record ownership remain unverified and require the separate [C-04 proposal](C04_RESOURCE_AUTHORIZATION_PROPOSAL.md). No resource-scope experiment or real-data test was performed.

## Sanitized browser evidence

- [Sign-in entry](evidence/authenticated-baseline/01-sign-in.png) with input fields masked. This records the entry state.
- [Administrator dashboard](evidence/authenticated-baseline/02-admin-dashboard.png) with synthetic account identity and dashboard placeholders.
- [Principal Analytics](evidence/authenticated-baseline/03-principal-analytics.png) showing aggregate fictional metrics and the isolated rendering conditions.

**Readiness.** Review and accept this checkpoint before starting B1-10. Retain the working success redirects, add explicit invalid-credential and expiry regression coverage, then exercise the bcrypt fixture under the approved upgrade plan. Full Principal landing and logout verification remain gated by route review. Preserve the separate C-04 release gate.
