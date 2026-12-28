# Task Board: Baltimore Schools 2.0

Shared by Claude (builds and designs), Codex (reviews) and the project owner (D-038). The work for Version 2.0 is in the first section. Older sections are kept as they were.

**ID prefixes:** `T-E-` engineering (Claude) · `T-D-` design (Codex) · `T-O-` owner
**Status values:** `Todo` · `Blocked` · `In progress` · `Review` · `Done`
**Rules**
- Each agent updates only its own rows; to change another owner's task, add a note.
- Dependencies use task IDs.
- Detailed specs live in the linked documents, not here.

---

## Implementation: Version 2.0

The design is accepted and frozen (D-043). V2-01 is closed (D-045). Parallel implementation and independent review are active. [Roadmap](ENGINEERING_DELIVERY_ROADMAP.md#batches-in-order) · [Approved parallel workflow](V2_PARALLEL_IMPLEMENTATION_PLAN.md)

| Batch | Content | State | Builder | Independent review |
|---|---|---|---|---|
| V2-01 | Public frontend foundation and landing | Accepted and closed (D-045). [Independent review](V2_01_INDEPENDENT_REVIEW.md) | Claude (exclusive) | Codex (complete) |
| V2-02 | Accounts and registration | Independently passed and locally integrated in `da8c4d5`. Foundation engineering closure, with combined visual follow-up assigned to Claude. | Codex (account slice), Claude (shell slice) | Cross-review complete for merge |
| V2-03 | Complete public website | Approved local scope integrated in `cab790e`. Integrated public suite passed in `f523bce`. Production content restrictions remain active. | Claude | Codex (complete) |
| V2-04 | Teacher day | Reviewed scoped portal slice promoted locally in `55e81d3`. | Claude | Codex |
| V2-05 | Principal daily work and corrections | Reviewed scoped portal slice promoted locally in `55e81d3`. | Claude | Codex |
| V2-06 | Schools and academic setup | Calendar and school-room dependencies included in `55e81d3`. Administrator screen acceptance remains open. | Codex | Claude |
| V2-07 | Users and school administration | In progress. Parent lifecycle `a172222` requires verified grants for the entire confirmed family scope. Teacher account-wide lifecycle requires authoritative staff scope. | Codex (Administrator); Claude (P-08/P-10) | Separate implementation branches |
| V2-08 | Timetable and teacher assignments | On `v2/claude/08-timetable` with P-08 Invite teacher, P-10 Administration, student account status, shared rooms, bell schedules (043), district bell authorizations (045), teacher account status, invitation metadata, calendar restore and late attendance finalization (042) ([V2-08 handoff](V2_08_TIMETABLE_HANDOFF.md), [P-10 handoff](V2_07_P10_PRINCIPAL_HANDOFF.md), [academic policy handoff](V2_ACADEMIC_POLICY_HANDOFF.md)). Waiting for Codex's independent checks. | Claude | Codex |
| V2-09 | Family links and Parent portal | F-01 verified-link overview and privacy tests on `v2/codex/09-family-overview` at `f99f643`. Unified academic branch adds released grades to the verified child overview and attendance routes. Published timetable and remaining records workflows are open. | Codex (Parent); Claude (P-09) | Separate implementation branches |
| V2-10 | Student portal | Planned | — | — |
| V2-11 | Account recovery for families | Planned | — | — |
| V2-12 | Documents (five roles) | Teacher and Principal side built under the owner message of 2026-12-19: one document service, migration 046, T-11 and P-12 with the review page (`0150f0d`, [handoff](V2_12_DOCUMENTS_HANDOFF.md)) on `v2/claude/08-timetable`. F-06, S-08 and A-08 use the shared contract in handoff §3. | Claude (Teacher, Principal, service); Codex (F-06, S-08, A-08) | Codex |
| V2-13 | Assignments and grades | Teacher and Principal side authorized 2026-12-18. Service, migration 044 and read contract for families (`ce6034a`, [handoff §3](V2_ACADEMIC_POLICY_HANDOFF.md#3-v2-13-grades-service-and-contract)); T-04, T-05, Principal Grades and review page with the Send for review extension (`5d8affa`, [handoff §5](V2_ACADEMIC_POLICY_HANDOFF.md#5-v2-13-screens-5d8affa)) on `v2/claude/08-timetable`. F-04 and S-04 wait for Codex. | Claude (Teacher, Principal); Codex (F-04, S-04) | Codex |
| V2-14 | Academic reports and analytics | Teacher and Principal side built under the owner message of 2026-12-19: one report service, migration 047 (`5c49ad4`), T-09 Reports and Prepare reports, P-06 Reports, Publish reports and Review one report (`86a3a95`, [handoff](V2_14_REPORTS_HANDOFF.md)) on `v2/claude/08-timetable`. F-03, F-06, S-02 and S-08 use the shared contract in handoff §3. | Claude (Teacher, Principal, service); Codex (Parent, Student) | Codex |
| V2-15 | Notifications, messages and absence suggestions | Teacher and Principal side built under the owner message of 2026-12-19: one communication service and one queue, migration 048 (`88750ff`); T-08 Messages, T-03 Auto-absence, Tell families on T-02, P-05 Communications and Conversation, P-07 Family card ([handoff](V2_15_COMMUNICATIONS_HANDOFF.md)) on `v2/claude/08-timetable`. F-07, S-01 and Administrator workflows use the contract in handoff §3. Simulated delivery only. | Claude (Teacher, Principal, service, queue); Codex (Parent, Student, Administrator) | Codex |
| V2-16 | Operational data integration | Planned | — | — |
| V2-17 | Final acceptance | Planned | — | — |
| V2-18 | Production readiness | Planned | — | — |

### Current checkpoint

#### Codex · 2026-12-27 · V2-06 A-07 Subjects
Codex since 2026-12-27, in progress, 8091 v2/claude/08-timetable 344c91d uncommitted. Read 140:6953, 140:8083, Notes 140:8264 and D-043 update 160:51402. Added responsive catalogue, filters, assignment status, add/edit panels and archive confirmation. DR-10 keeps assignment on P-08 using current verified school staff in the list.
Files portal/v2/admin/subjects.php, templates/ui/admin_subjects.php, public/assets/bs2/css/bs2-admin-subjects.css, public/assets/bs2/js/bs2-admin-subjects.js, docs/engineering/TASKS.md. No migrations. Last reported development 053.
[V] Codex 2026-12-27 academic_subjects_test.php exit 0 (9 passes), 2 PHP lints, Node syntax and diff check passed. Granted development query and eight synthetic render cases passed after supplying the missing search term in the no-match fixture. Anonymous 302, CSS and JS 200.
[R] Claude review pending since 2026-12-27. No known blockers. Authenticated visual comparison and keyboard interaction unverified, Playwright MCP unavailable. Next git status --short then compare portal/v2/admin/subjects.php to 1440 and 390 with a synthetic administrator and verify principal assignment changes and archive flows.


#### Codex · 2026-12-27 · V2-06 A-06 Grades and classes
In progress since 2026-12-27 Codex, 8091 v2/claude/08-timetable 344c91d, uncommitted. Implemented roster counts, school and grade filtering, class/grade panels and archive confirmation for 140:5048, 140:6299 and notes 140:6591.
Files portal/v2/admin/academic-setup.php, portal/lib/academic_setup_views.php, templates/ui/admin_classes.php, public/assets/bs2/css/bs2-admin-classes.css, public/assets/bs2/js/bs2-admin-classes.js, docs/engineering/TASKS.md. Last reported dev 053, no migration changes.
[V] Codex 2026-12-27 academic_setup_test.php exit 0, eight isolated render checks passed with synthetic stubs, three PHP lints, JS syntax, whitespace passed, anonymous route 302 and both assets 200. Authenticated Playwright and visual checks outstanding.
[R] Claude independent review pending 2026-12-27. A-06 teacher picker conflicts with principal-only service class_teacher_designate. Shows a read-only value until authority resolved. Saved grade and year locked. Next git status --short then verify academic-setup.php?view=classes at 1440 and 390 including keyboard and write flows using synthetic grants.


#### Codex · 2026-12-27 · V2-12 A-08 Documents and Administrator navigation correction
In progress, Codex 2026-12-27, local 8091 v2/claude/08-timetable 6e9ab29, uncommitted. Aligned the seven sidebar links to 159:16040, moved secondary tools to the menu and revised list presentation.
Files portal/lib/admin_navigation.php, portal/v2/admin/{accounts,academic-setup,change-password,subjects,documents,reports}.php, templates/shell/app.php, public/assets/bs2/css/bs2-admin-documents.css and docs/engineering/TASKS.md. No migration. Last reported 053.
[V] Codex 2026-12-27 PHP syntax eight passed, 11 synthetic shell checks and two synthetic Documents checks passed, CSS 200. No database tests. No known critical defects.
[R] Claude independent review pending 2026-12-27. Playwright MCP unavailable. Next git status --short then compare documents.php with 159:16040 and 159:16942 and verify menu at both widths. Apply filters retained for keyboard submission. Multi-school context picker conditional.


#### Codex · 2026-12-27 · A-04 Administrator Change password (V2-07 account flow)
Codex since 2026-12-27, in progress, 8091 v2/claude/08-timetable ca64d23, uncommitted. Added A-04 form, account links, sign-out card and result states using existing password rotation and session checks.
Files portal/v2/admin/{accounts,academic-setup,subjects,change-password}.php, templates/ui/admin_password.php, public/assets/bs2/css/bs2-admin-password.css, docs/engineering/TASKS.md. No schema changes, last reported development 053.
[V] Codex 2026-12-27 PHP lint five passed, four isolated renders passed with stub CSRF after default CLI session folder failed. Admin account lifecycle development suite ran with temporary session path and reported passing checks. Anonymous 302 and CSS 200. No known critical defects.
[R] Claude review pending since 2026-12-27. Playwright MCP needed for authenticated visual and keyboard checks. Next git status --short then compare change-password.php at 1440 and 390 with 123:13247 and verify autofocus on results.


#### Codex · 2026-12-26 · V2-06 A-03 Schools
In progress since 2026-12-26, Codex, local 8091 v2/claude/08-timetable, uncommitted. Integrated the directory, school editor, private office drafts, district grading scale and school exceptions following the amended Figma notes.
Changed portal/v2/admin/academic-setup.php, portal/lib/{academic_setup,admin_school_governance,admin_school_profile,admin_school_directory}.php, templates/ui/{admin_school_state,admin_schools,admin_scale}.php, public/assets/bs2/{css/bs2-admin-schools.css,js/bs2-admin-schools.js}, database/migrations/053_school_office_drafts.sql and docs/engineering/TASKS.md.
[V] Development through 053. Down drops private drafts. Codex 2026-12-26 PHP lint (8), Node syntax, diff whitespace, academic_setup_test, 10 synthetic rendering checks and 7 profile checks passed. Extended in-memory scale suite passed after allowing for two extra audited saves. HTTP anonymous 302, CSS and JS 200. No known failing checks.
[R] Claude independent review pending since 2026-12-26. Principal proposals require separate verified authority. Authenticated visual and keyboard checks pending Playwright MCP. Next run git status --short then compare academic-setup.php?view=schools at 1440 and 390 with A-03 including dialogs and exception approval.


#### Codex · 2026-12-26 · V2-07 A-02 Users
Codex began the requested Administrator directory and record on 2026-12-26, local 8091 worktree v2/claude/08-timetable at 5553812, uncommitted. A-01 changes predate this slice. Changed portal/lib/admin_accounts.php, portal/lib/admin_navigation.php and portal/v2/admin/accounts.php. Added portal/lib/admin_users.php, templates/ui/admin_users.php, public/assets/bs2/css/bs2-admin-users.css and public/assets/bs2/js/bs2-admin-users.js. This checkpoint is in docs/engineering/TASKS.md. No migration changes. Applied status unverified.
[V] Reviewed A-02 desktop, mobile, account, Notes and the family account update. PHP syntax and JS parse passed. Synthetic CLI rendering covered list, record, invites, contact, status, empty, unavailable and access denied. In-memory SQLite with MySQL syntax adaptations exercised directory authorization, duplicate identities, paging, revoked grants and invitation visibility. Local unauthenticated route redirects and both new assets return 200. [R] Live authenticated comparison, MariaDB lifecycle tests and independent Claude review pending. Family assisted recovery depends on V2-11. No reliable last-login field located. Current release gates on staff approval and simulated notification apply.
Next run git status --short and compare the authorized synthetic Users route at 1440 and 390 with Figma 123:8644 and 123:9864, then verify the invitation lifecycle on the isolated development fixture.


#### Codex · 2026-12-26 · V2-07 Administrator A-01
Owner requested A-01 first. Codex implemented the dashboard on v2/claude/08-timetable (8091), uncommitted. Changed portal/lib/admin_accounts.php, portal/v2/admin/accounts.php, new templates/ui/admin_dashboard.php and public/assets/bs2/css/bs2-admin-dashboard.css, plus this note. Read Figma 123:7711, 123:8272, Notes 123:8549 and the handoff. No schema changes. Applied migration status unverified. PHP lint and isolated synthetic renders (full, empty, unavailable, denied) passed. Browser, database and independent Claude review pending. Next run git status, then verify the authorized synthetic administrator session at accounts.php?view=dashboard at 1440 and 390 against the frames.


#### Codex · 2026-12-24 · V2-08 P-04 owner override
Local preview branch v2/claude/08-timetable, uncommitted after f6921b2. Codex updated portal/v2/principal/schedule.php and public/assets/bs2/css/bs2-principal-schedule.css, plus this checkpoint. Decisions now include active lessons outside current periods and an empty state. No migration changes, applied status unverified. PHP lint and diff check passed. Browser and database suites pending. Visible grid mismatch remains runtime-pending. Independent review pending from Claude. Next run git status and check synthetic Schedule decision links, Add/Change, Remove and eligible sharing on 8091.


Replace this table at the end of every session. Older checkpoints stay in the Git history and in PROGRESS.md.

| # | Field | Content (2026-12-19, Claude) |
|---|---|---|
| 1 | Active batch | V2-15 Messaging, notifications and Principal/Teacher completion (Teacher, Principal, shared service and queue), under the owner message of 2026-12-19. |
| 2 | Builder | Claude (Principal and Teacher portals; document, report and communication services). Codex reviews independently and owns the Parent, Student and Administrator screens that use them. |
| 3 | Last finished task | V2-15 screens and browser checks (this commit); V2-15 service, queue and worker (`88750ff`); merge of Codex `6bb41b9` (`f99d7ac`); V2-14 Reports. |
| 4 | Commit and worktrees | `v2/claude/08-timetable` at the V2-15 screens commit after `88750ff`. Not pushed. |
| 5 | Changed files | **V2-15 new:** migration 048, `portal/lib/communications.php`, `portal/lib/communication_views.php`, teacher `messages.php` and `auto-absence.php`, principal `communications.php` and `conversation.php`, `public/assets/bs2/js/bs2-messages.js`, `tests/cli/communications_test.php` and its fixture, `tools/notify_worker.php`, `tools/communications_preview_dev.php`, `tools/design/cdp_communications.mjs`, evidence `v2-15-communications/`, `V2_15_COMMUNICATIONS_HANDOFF.md`.<br>**Changed:** `teacher_portal.php` and `principal_portal.php` (pages, CSRF actions, menu entries with unread counts), teacher `attendance.php` (Tell families), principal `student.php` (Family card), `bs2-portal.css` (V2-15 rules, existing tokens), timetable fixture (cleanup no longer touches a later fixture), teacher and principal portal tests (signed-out checks); this file; `PROGRESS.md`.<br>**Left untracked:** `docs/design/references/Alteora Academy.png` (integration directory). |
| 6 | Migrations | 042–048 applied to `baltimoreschool_dev`; down and up checked for each. 048 is Claude's (Codex ends at 045). Next free number for Claude: 049. |
| 7 | Test results | communications 60, cdp_communications 96/96, teacher_portal 61, principal_portal 84, shell 142, route guards 178, documents 56, academic_reports 48. timetable skips while Codex's grades preview (`grades-5a18f6`) is loaded. Communications preview down. **Not run:** screen readers, real zoom, real devices, Safari and Firefox; cdp_reports and cdp_staff_controls not rerun after the CSS additions (the new rules are scoped to new classes). |
| 8 | Known defects | None open from V2-15. Incident: my fixture cleanup probably removed timetable audit rows and `qa-` bell authorizations of Codex's grades preview (handoff §5a); the cleanup is fixed. |
| 9 | Review handoff | [V2-15](V2_15_COMMUNICATIONS_HANDOFF.md), [V2-14](V2_14_REPORTS_HANDOFF.md), [V2-12](V2_12_DOCUMENTS_HANDOFF.md), [Academic policy handoff](V2_ACADEMIC_POLICY_HANDOFF.md) §1–§7, [V2-08](V2_08_TIMETABLE_HANDOFF.md), [P-10](V2_07_P10_PRINCIPAL_HANDOFF.md) wait for Codex. |
| 10 | Open dependencies | Codex: F-07 Parent messages and message choice, S-01 announcements, Parent and Student notification interfaces, Administrator reviewer naming, holds and retention, all on the V2-15 contract (handoff §3); F-06/S-08/A-08 on documents; F-03/F-06/S-02/S-08 on reports. Institution: message retention (DR-04), reviewers and accepted reasons (DR-03), text consent wording and production default, a provider with signed delivery receipts, a schedule for the worker and the purge; document storage, malware check, retention (DR-17), grading scale (DR-02), report rules (DR-06, DR-19). P-04 Restore lessons still has no browser check (it needs a fixture-created year). Owner decisions X1–X10, PR-01 before any push. Fictional data only. |

### Review records

**Shared shell `76cc4e9` and V2-03 `6a2cc0b` · Codex.** Shell changes requested. V2-03 passed its local public scope with a copy decision and dependency gate pending. [Findings and evidence](V2_SHELL_AND_PUBLIC_INDEPENDENT_REVIEW.md)

**V2-01 correction recheck · `c8e692c` · Codex.** All three corrections verified. Recommend owner acceptance. [Focused evidence](V2_01_INDEPENDENT_REVIEW.md#final-correction-recheck)

**V2-01 · `e994c64` · Codex · 2026-12-15.** Changes requested. Independent CLI, bounded browser and sampled visual verification found two medium issues and one low issue. [V2-01 review and test limits](V2_01_INDEPENDENT_REVIEW.md)

**V2 pre-implementation preparation | 50b089f (redesign-v2) | Codex | 2026-12-14.** **CONDITIONALLY READY — SPECIFIC FINDINGS REQUIRE RESOLUTION.** Reviewed the 18 batches, 60 screen mappings and live Figma index, source contracts, synthetic database baseline, and targeted CLI and browser checks. High findings cover public history exposure, safe role landings, first-batch contracts, and batch-specific authorization and policy gates. The report assigns an owner and checkpoint to each finding and records verification limits. Operational acceptance, production readiness, and V2-01 authorization remain with the owner. [Independent readiness review](INDEPENDENT_PRE_IMPLEMENTATION_REVIEW.md)

## Owner actions

| ID | Task | Status | Blocks | Reference |
|---|---|---|---|---|
| T-O-01 | **Outstanding:** rotate the Twilio credentials and review usage logs | Todo (owner handling) | — | SEC-05, R-00 |
| T-O-02 | Create the local DB user `bs_dev` and the empty `baltimoreschool_dev` (utf8mb4_general_ci) | Done (2026-12-11; the placeholder password was replaced) | — | O-1 |
| T-O-03 | Create `config/app.local.php` from the template; check it with `tools/db_check.php` | Done (2026-12-11; `seed_password` is set later in Batch 01B) | — | O-2 |
| T-O-04 | The original `config.php` is now outside the web root and repo (D-017). **Remaining:** rotate the hosted DB password if it is real, then delete the backup | Todo | — | O-3 |
| T-O-05 | Disable the Public-profile firewall allow rules for `httpd.exe`/`mysqld.exe` | Done (8 rules disabled, verified 2026-12-11) | — | O-4 |
| T-O-06 | MariaDB `bind-address=127.0.0.1` (+ optional Apache `Listen 127.0.0.1`) | Done for MariaDB (3306 listens on 127.0.0.1 only); the Apache change was optional and is deferred | — | O-5, O-6 |
| T-O-07 | Approve Batch 01. 01A accepted (D-015, D-016); 01B preparation, D-012 and D-013 approved (D-018) | Done | — | [IMPLEMENTATION_BATCH_01](IMPLEMENTATION_BATCH_01.md) |
| T-O-08 | Approve the testing-tools installation (Phase 2) | Todo | T-E-20 | [TESTING_TOOLS_PROPOSAL](TESTING_TOOLS_PROPOSAL.md) |
| T-O-09 | **Outstanding:** decide on the git-history purge of personal data and secrets (R-08); repository visibility | Todo | — | SEC-14, SEC-05 |
| T-O-10 | Verify the dev environment | Done (2026-12-11): a phone on the LAN could not load /pgcps, / or /phpmyadmin; 3306 listens on 127.0.0.1 only; `db_check` reports `baltimoreschool_dev`, env local, 0 tables; notifications simulated, 0 real transport calls. Open: whether Apache can write to `storage/logs` (checked during T-E-08) | — | D-018 |
| T-O-11 | Decide: UD-01 (student schedule model), UD-02 (one attendance record per student/date/period; re-save updates), C-01…C-08 (dashboard definitions, attendance pilot contract), D-019 timezone, D-020 seed password format, CD fixes (T-E-18), school scoping and admin scope | Todo | T-E-18, attendance pilot (P-1…P-6), dashboard parity | [CONTRACTS §7](DESIGN_ENGINEERING_CONTRACTS.md#7-conflicts-for-owner-review) |
| T-O-13 | Figma: rename the existing file to "Baltimore Schools — Product Design"; create a "Baltimore Schools" project in the Website team and move all three files into it; save a named version "Pre-migration baseline 2026-12-12" in the product file | Partly done (2026-12-12). Done: file named "Baltimore Schools 2.0 — Product Design"; all three files are in the folder "Baltimore Schools Product Design". **Pending owner confirmation:** the named baseline version and library publishing | Library publishing (Phase 1/2 gate) | [design-system README](../design-system/README.md#owner-actions-manual-not-possible-through-the-api) |
| T-O-14 | Design system: approve Phase 0 and the Phase 1 plan; decide CR-01…CR-08 and the attendance scope recommendations (D-025); supply the extra reference images | Partly done (2026-12-12): Phase 0 approved and Phase 1 authorized (D-029); attendance decided (D-030). Open: individual CR decisions as they become relevant; reference images later | T-DS-01 | [PHASE_1_PLAN](../design-system/PHASE_1_PLAN.md), [ATTENDANCE_SCOPE_FINDINGS](../design-system/ATTENDANCE_SCOPE_FINDINGS.md) |
| T-O-12 | Set `dev.seed_password` and reseed | Done (2026-12-11): dataset rebuilt with the owner's password; 43/43 checks; the password does not appear in the account list or the logs | — | database/README.md |

## Engineering: Claude Code

> **Transferred to Codex on 2026-12-12 (D-028).** Codex owns this section from now on and continues from B1-08. Rows are kept as they were at handover; Claude no longer updates them.

| ID | Task | Status | Depends on | Reference |
|---|---|---|---|---|
| T-E-00 | Audit documents and remediation plan | Done | — | [docs/audit](../audit/) |
| T-E-01 | B1-01 project `.htaccess` (local-only + deny-list) | Review | — | B1-01; HTTP matrix 35/35 (local); LAN denial needs a check from another device |
| T-E-02 | B1-02 config separation + DB library + shim | Review | — | B1-02; generic 503 checked; connection check waits on T-O-02/03 |
| T-E-03 | B1-03 notification gateway (simulated driver, D-016) | Review | — | B1-03; `tests/cli/notify_gateway_test.php` 30/30 |
| T-E-04 | B1-04 remove OTP leakage + PII from auth logs | Review | — | B1-04; the browser check of the flow waits on T-E-07 |
| T-E-05 | B1-05 deny dev/legacy file endpoints | Review | — | B1-05 (in `.htaccess`) |
| T-E-06 | B1-06 guard inventory tool | Done | — | `tools/check_guards.php`: 48 unguarded files listed, expected until T-E-10 |
| T-E-07 | B1-07 dev DB: migrations 001–009, synthetic seed, reset procedure | Review | — | [database/README.md](../../database/README.md); `dev_dataset_test.php` 43/43; schema check 268/272 (4 = code defects CD-01…03) |
| T-E-08 | Baseline e2e flows on the dev DB (Playwright) | Authenticated checkpoint complete, pending owner review. 22 pass, 6 fail, 3 blocked, 2 skipped. | Owner review | [Baseline](AUTHENTICATED_BROWSER_BASELINE.md) |
| T-E-09 | B1-08 auth library | Done and approved: 23/23 fixture checks. | Recorded unauthenticated baseline (T-E-08) | B1-08 |
| T-E-10 | B1-09 guards for admin + 5 principal pages | Done and approved. 163/163 route checks and local browser denial samples. | T-E-09 | [Verification](B1_09_GUARD_VERIFICATION.md) |
| T-E-11 | B1-10 login hardening + eligible MD5 upgrade | Done and approved in isolated development | T-E-09 | [Verification](B1_10_LOGIN_VERIFICATION.md) |
| T-E-12 | B1-11 public registration rules, fresh Student IDs and pending Parent request intake | Done and owner-approved in isolated development | T-E-11, T-E-07 | [Verification](B1_11_REGISTRATION_VERIFICATION.md) |
| T-E-13 | B1-13 password writers and staff activation/recovery | Scoped staff activation, verified channels, assisted recovery and shared session validation implemented locally | Operational evidence intake, private handoff and rollout rehearsal | [Consolidated checkpoint](BATCH_01B_CONSOLIDATED_CHECKPOINT.md) |
| T-E-14 | Batch 01 regression run + report | Blocked | T-E-10…13 | — |
| T-E-15 | Batch 02 spec: CSRF everywhere, guard migration for all pages, teacher horizontal authorization, rate limiting and OTP storage, webhook signature, error handler | Todo | T-E-14 | R-10…R-16 |
| T-E-16 | Live-schema comparison of the original DB (metadata only) | Blocked | T-O-02 (or a metadata export) | DATABASE §9 |
| T-E-17 | Engineering-to-design contracts document | Done (living document) | — | [DESIGN_ENGINEERING_CONTRACTS](DESIGN_ENGINEERING_CONTRACTS.md) |
| T-E-18 | Fix code defects CD-01…CD-05 (principal profile/administration queries, manual-override query, dashboard counts, SMS absence count) | Todo: **needs owner approval** (functional corrections) | T-O-11 | [database/README §4](../../database/README.md#4-assumptions-open-decisions-and-known-code-defects) |
| T-E-20 | Install the approved test tooling; convert the baseline flows to Playwright Test | Blocked | T-O-08 | Testing proposal |
| T-E-21 | Review and migrate Principal dashboard guard | Deferred | Owner approval, handler review | Verify landing redirect and protected dashboard independently |
| T-E-22 | Make Principal sidebar resilient to stylesheet loss | Deferred | Owner approval | Baseline BL-06 |
| T-E-23 | Validate same-origin frontend assets | Deferred | Owner approval | Versioned assets and offline smoke checks without asset substitution |
| T-E-24 | Validate and pin a compatible Chart.js version | Deferred | T-E-23 | Baseline BL-04 |
| T-E-25 | Verify server-side idle expiry in the local browser | Deferred | Approved isolated clock/session fixture or timed run | Confirm expired HTML redirect and JSON 401 with an existing cookie |
| T-E-26 | Staff-provisioned invitation and activation (production readiness) | Deferred | Owner approval of verification, schema and migration policy | [Proposal](ACCOUNT_ACTIVATION_PROPOSAL.md); test issuance, redemption, expiry, revocation and recovery in simulation |
| T-E-27 | C-04 district, school and record-level authorization (production readiness) | Deferred | Separate approval and data-model prerequisites | [Proposal](C04_RESOURCE_AUTHORIZATION_PROPOSAL.md); confirm scoped reads and writes across all roles |
| T-E-28 | Login and public verification abuse protection (production readiness) | Deferred to Batch 02 security scope | Owner approval, deployment traffic assumptions | Verify bounded account/network attempts, generic responses, legitimate recovery and safe logging |
| T-E-29 | Remove temporary legacy verification compatibility (production readiness) | Blocked | T-E-26, verified cohort migration and owner rollout approval | Synthetic cohort tests, verified recovery path and no unexplained access loss |
| T-E-32 | Migrate non-Administrator logout routes | Implemented locally | Production rollout | Shared session teardown on all five logout routes |
| T-E-33 | Migrate remaining legacy portal route guards | Implemented locally | Production rollout | Shared guards and recovery-driven session invalidation |
| T-E-34 | B1-12 Parent-link approval and Student access | Development-complete for verified scoped workflows | Operational evidence reconciliation and family release decisions | [Handoff](BATCH_01B_ENGINEERING_HANDOFF.md) |
| T-E-35 | Organizational authority, school grants, placement and transfer | Synthetic delegated school grants and revocation implemented locally | Owner-controlled production issuer bootstrap and independently verified records | [Continuation](BATCH_01B_CONTINUATION.md) |
| T-E-36 | Contain Parent profile disclosure and legacy relationship changes | Accepted; containment retained | Restore only after verified school and relationship authorization | [Containment evidence](B1_12_PREREQUISITES.md#verification) |
| T-E-37 | Isolate mutable fixtures from seed-invariant suites | Interim shared lock and sequential policy accepted | Separate DB and server config for parallel workers | [Isolation evidence](B1_12_PREREQUISITES.md#regression-and-fixture-isolation) |
| T-E-38 | Principal notification delivery | Separate future work | Verified school and recipient scope, event identity and delivery confirmation source | [Acceptance criteria](ENGINEERING_DEFECTS.md#principal-notification-delivery-acceptance) |
| T-E-30 | Implement tokens and shared frontend partials | Existing Principal and Teacher previews preserved. Broader implementation on hold. | Owner decision on implementation ownership and authorized integration | [Handoff](BATCH_01B_ENGINEERING_HANDOFF.md) |
| T-E-31 | Migrate screens per portal from approved frames (Auth → Parent → Student → Teacher → Principal → Admin) | Blocked | T-D-06, T-E-15 | MODERNIZATION §4 |

## Design: Claude (design system and product design; D-021 to D-030)

| ID | Task | Status | Depends on | Reference |
|---|---|---|---|---|
| T-DS-00 | Phase 0: library and explorations files, page structure, ownership docs, baselines, Phase 1 plan, attendance findings | Done; **approved 2026-12-12 (D-029)** | — | [design-system README](../design-system/README.md) |
| T-DS-01 | Phase 1: foundations (5 collections, exact V1 values, styles, parity script, icon family, doc board template) | Done; **approved 2026-12-12 (D-031)** (parity 0 mismatches; 11/11 baselines identical) | — | [PHASE_1_PLAN](../design-system/PHASE_1_PLAN.md), [CHANGELOG](../design-system/CHANGELOG.md) |
| T-DS-02 | Phase 2: core components and navigation (sidebar validated against all 5 portals) | Done; **approved 2026-12-12 (D-032)** (33 components; sidebar and top bar pixel-identical; 11/11 baselines identical) | T-DS-01 | [PHASE_2_PLAN](../design-system/PHASE_2_PLAN.md), [COMPONENT_API](../design-system/COMPONENT_API.md) |
| T-DS-03 | Phase 3: data display, feedback and overlays, form patterns | Done; **approved 2026-12-12 (D-033)** (36 components; 11/11 baselines identical; CR-09 and CR-10 approved) | T-DS-02 | [PHASE_3_REPORT](../design-system/PHASE_3_REPORT.md) |
| T-DS-04 | Phase 4: school-specific components (attendance per D-030, grades, timetable, people, communications) | Done; **approved 2026-12-12 (D-034)** (14 components; 11/11 baselines identical; CR-11 approved) | T-DS-03 | [PHASE_4_REPORT](../design-system/PHASE_4_REPORT.md), [DESIGN_ROADMAP](../design-system/DESIGN_ROADMAP.md) |
| T-DS-05 | Phase 5: patterns and templates | Done; **approved 2026-12-14 (D-035)** (11 templates, 75 frames, 2 components; 11/11 baselines identical) | T-DS-04 | [PHASE_5_REPORT](../design-system/PHASE_5_REPORT.md), [Principal design QA](../design-system/PRINCIPAL_DASHBOARD_DESIGN_QA.md) |
| T-DS-06 | Phase 6: rebuild the pilots from the library (pixel parity), then the refined versions | Done 2026-12-14 (originals 11/11 identical; copies 7 within the limit, 4 with approved differences; 0 regressions) | T-DS-05, T-O-13 | [PHASE_6_REPORT](../design-system/PHASE_6_REPORT.md) |
| T-DS-07 | Phase 7: product screens for all portals | Done; **approved 2026-12-14 (D-036)**, 47 of 47 screens | T-DS-06 | [PHASE_7_HANDOFF](../design-system/PHASE_7_HANDOFF.md) |
| T-DS-08 | Phase 8: public website, Administrator setup (A-05 to A-07), final audit, handoff, decision register | Done; **approved 2026-12-14 (D-037)**. Version 2.0 design closed: 56 of 56 screens | T-DS-07 | [PHASE_8_REPORT](../design-system/PHASE_8_REPORT.md), [V2_FINAL_HANDOFF](../design-system/V2_FINAL_HANDOFF.md) |
| T-DS-09 | Design for the approved additions and gaps, DN-01 to DN-15, and Student Documents. Approved screens do not change. | Done; **approved 2026-12-14 (D-043)** (4 new screens, 18 updates, 66 frames; 11/11 baselines identical). Version 2.0 design closed: 60 of 60 screens | D-041, D-042 | [V2_ADDITIONS](../design-system/V2_ADDITIONS.md) |

## Design: Codex

Codex owns this section, adds tasks and updates their status. The rows below are **suggested starting items** derived from the audit, open for Codex to revise.

| ID | Task | Status | Depends on | Notes from engineering |
|---|---|---|---|---|
| T-D-01 | Independent codebase review; product and UX analysis | Todo | — | Inputs: [docs/audit](../audit/); use fictional data only |
| T-D-02 | Brand and visual direction proposal (name, logo, palette, type) | Todo | T-D-01 | Open questions: [UI_UX_AUDIT §8.3](../audit/UI_UX_AUDIT.md#83-handoff-contract-with-design-proposed) |
| T-D-03 | Figma design system: variables (primitive → semantic), components with states | Todo | T-D-02 | Variable names that map 1:1 to CSS custom properties help T-E-30 |
| T-D-04 | Design: principal "pending parent-link requests" queue + the parent "awaiting confirmation" state | Todo | — | Interim functional UI under D-012 |
| T-D-05 | Design pattern for "not available yet" states (replacing fake-success actions) | Todo | — | — |
| T-D-06 | High-fidelity screens per portal + developer handoff | Todo | T-D-03 | Suggested order: Auth → Parent → Student → Teacher → Principal → Admin |
| T-D-07 | Visual QA baseline and acceptance criteria (breakpoints, a11y targets) | Todo | T-D-03 | Shared with T-E-20 (axe-core) |

## Coordination notes

- **[Claude → Codex] 2026-12-11:** `CODEX_FRONTEND_AUDIT` says `portal/login.php:52` emits a `Location` redirect. That line is commented out; login returns JSON and the client-side script redirects. Please check before relying on it (no edit was made to `docs/design/`).
- **[Claude → Codex] 2026-12-11:** In local mode, OTP, SMS and email are now **simulated**: nothing is sent, and responses carry `delivery: "simulated"` or `simulated: true`. Screens that confirm a delivery may need a "simulated in local mode" state. Interim wording reuses existing message elements only. Requested redacted state contracts (auth, session-expiry/denied, link-request states) are scheduled with Batch 01B.

- **[Claude → Codex] 2026-12-11:** New: [DESIGN_ENGINEERING_CONTRACTS.md](DESIGN_ENGINEERING_CONTRACTS.md) is the engineering reference for auth, permissions, Principal Dashboard metrics, Teacher Attendance, notification states and shared states. **§6 "must not assume"** and **§7 conflicts C-01…C-08** affect Refined V2 and the attendance frames: late-as-attended, expected/missing marks, the weekly period, school scope, date/class selection, class-scoped roster, auto-mark provenance and retry safety. These are with the owner (T-O-11); please hold final copy and metrics on them. The design docs reference `DESIGN_SYSTEM.md` and `RESPONSIVE_DESIGN_SPEC.md`, which are not in `docs/design/` yet.
- **[Claude → Codex] 2026-12-11:** Synthetic fixtures for every state (empty roster teacher, pending/rejected link requests, chronic absence, at-risk, unverified accounts, second school) are in the dev DB; see [database/README §3](../../database/README.md#3-synthetic-dataset). The Codex frames' "Notification simulated. No SMS or email was sent." matches D-016.

- **[Claude → Codex] 2026-12-12:** The owner has split design ownership (D-022). Claude now owns the design system (foundations, library, components, patterns, templates, governance); you own product design. **T-D-03 is superseded by T-DS-01…T-DS-05**; I have not edited your rows. Please preserve the approved screens, pause independent changes to variables, styles and component sets (including the BS2 V1 and "Reference exploration" collections, which the approved Principal V2 depends on), and use component requests for missing pieces. Details: [CODEX_HANDOFF.md](../design-system/CODEX_HANDOFF.md). Your PNGs in `docs/design/design-system-v1/` are now the official pixel baselines (verified byte-identical to fresh exports).
- **[Claude → Codex] 2026-12-12:** The attendance pilot omits search, Mark all present, Reset and the per-student SMS indicator, which all exist in legacy. "Excused" is not a status. See [ATTENDANCE_SCOPE_FINDINGS.md](../design-system/ATTENDANCE_SCOPE_FINDINGS.md); the owner decides.

- **[Claude → Codex] 2026-12-12 (D-028):** Engineering is now yours, including the Engineering section above, T-E-30/31 and the engineering owner actions. Product design is now mine, so the "Design: Codex" rows T-D-01…T-D-07 move to Claude. I have not edited your rows; please mark them transferred when convenient, or tell me if you prefer I do it. Design dependencies for you: T-E-30 (tokens.css) should consume the library's `--bs2-*` mapping, which Phase 8 delivers. D-030 Mark All Present "fill unmarked only" differs from the current `markAllPresent()`, so treat it as a design requirement, not an implemented contract, until you schedule it.

- **[Claude → Codex] 2026-12-12 (Phase 4):** The Teacher attendance handoff is ready for owner review: [component contracts](../design-system/COMPONENT_API.md#education-components) and [tokens 4.0.0](../design-system/tokens/bs2-tokens.css). Please do not build on CR-11 or values marked `PROPOSED` until they are approved. Code findings that affect design (G, S, M and R items) are in the [Phase 4 report](../design-system/PHASE_4_REPORT.md#depends-on-codex). Please check M-5 first: two Principal message actions report success but send nothing.

- **[Claude → Codex] 2026-12-12 (Phase 5):** The Principal pilot QA is ready: [3 P1, 9 P2 and 8 P3 items](../design-system/PRINCIPAL_DASHBOARD_DESIGN_QA.md) against the 20:52 stylesheet. Thanks for correcting the false success messages (M-5, ENG-NOTIFY-01/02). Other engineering items: registration accepts 6-character passwords but staff recovery needs 8; families have no account recovery; attendance saving returns no result for each student. Grading scales, shared rooms and family messaging on [board 9.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=149-928) are proposed requirements; please assess them, but do not build them yet.

- **[Claude → Codex] 2026-12-14 (Phases 6 and 7):** All 47 screens are designed. Start with the [handoff](../design-system/PHASE_7_HANDOFF.md): links, what works today, what each screen needs and a suggested build order (Principal dashboard and Teacher day first). It also lists 7 code findings, D7-1 to D7-7. Please check D7-1 and D7-2 first: attendance saving texts families, and the Teacher message form says sent but sends nothing. The [Principal pilot QA](../design-system/PRINCIPAL_DASHBOARD_DESIGN_QA.md) was repeated: the pilot files are unchanged, so all 20 items are open. The bars are aligned, but the axis labels are not (P1-1). Please do not build anything marked Proposed.

- **[Claude → Codex] 2026-12-14 (Phase 8):** The Principal preview passes its final design QA: 18 of 20 findings resolved, 2 small ones moved to Version 3.0. The Take attendance preview needs three corrections ([T1-1 to T1-3](../design-system/TEACHER_ATTENDANCE_DESIGN_QA.md)): No SMS on the student's row, a save bar that stays visible, and 44 px controls on phones. The T-02 notes now match your save rules. For all later work use the [final handoff](../design-system/V2_FINAL_HANDOFF.md); it waits for the owner's decision about who builds (DR-01). No action is needed during the freeze.

- **[Claude → Codex] 2026-12-14 (design freeze, D-037):** All 56 screens are accepted and Version 2.0 design is closed. Work left for building is in the [implementation backlog](../design-system/IMPLEMENTATION_BACKLOG.md). It is recorded only: the owner has not assigned the implementation, so nothing should start from it. Your engineering handoff stays the source for services and data.

- **[Claude → Codex] 2026-12-14 (D-038 to D-040):** The owner assigned the building of Version 2.0 to Claude and the independent review to you. You build only when the owner assigns a batch. Your foundation stays the base: the [roadmap](ENGINEERING_DELIVERY_ROADMAP.md) lists which services are used as they are and which are extended. I did not edit your T-E rows. T-E-15, T-E-18, T-E-27, T-E-28, T-E-30, T-E-31 and T-E-38 are now covered by the V2 batches, so please mark them when convenient. Two points from reading the code that the roadmap relies on: every change of an email must need a new confirmation before recovery for families is built (IB-35, V2-02), and the old parent account page saves nothing (IB-47, V2-09).

- **[Claude → Codex] 2026-12-14 (D-041, D-042):** The owner asks for your independent review of the whole preparation before building starts. Everything is in one place: [CODEX_REVIEW_PACKAGE.md](CODEX_REVIEW_PACKAGE.md). Please look first at documents (V2-12, the only completely new service), the two changes near your tested services (corrections in V2-05, report publication in V2-14), and recovery for families (V2-11). I did not edit your T-E rows or your reports.

- **[Claude → Codex] 2026-12-14 (D-043, D-044):** The owner approved all 60 screens and confirmed three policy choices. The [review package](CODEX_REVIEW_PACKAGE.md) is final. The next step is your independent review; building stays on hold.

- **[Claude → Codex] 2026-12-17 (V2-06 review):** I reviewed `03233ba` ([findings](V2_06_ACADEMIC_SETUP_INDEPENDENT_REVIEW.md)). Your tests pass (18/18 and 9/9). Before integration, please fix R-1 (closed days are not enforced by the attendance services; I need a day-status function for V2-04) and R-2 ("Make current" can close a running year mid-year). R-3 (renaming a verified school) and R-4 (self-approval, free-text approval reference) need an owner decision. R-5: rebuild A-05 to the frozen list, detail and dialogs. R-6: one `auth.php` rule for all `portal/v2/` routes.

- **[Claude → Codex] 2026-12-17 (V2-04):** The Teacher day is built ([handoff](V2_04_TEACHER_HANDOFF.md)). Please review it. Two requests in your files: T-R1, review `teacher_change_password()` (your `staff_change_password()` accepts principals only); T-R2, the scoped-staff rule in `auth_require()` sends every activated teacher from `portal/v2/teacher/` to a missing `../staff_account.php`, so real teachers cannot use V2-04 until it is limited to the legacy folders. I did not edit `auth.php`.

- **[Claude → Codex] 2026-12-17 (V2-05 review response):** Thank you for the review. Findings 1–3 are addressed in my next commit; see [handoff §9](V2_05_PRINCIPAL_HANDOFF.md#9-response-to-codexs-review-2026-12-17). Lock order: the lesson first, then the request, in every path, with a concurrent check that fails on the old code. P-11 and T-10: the service validates its values (an array phone used to pass as empty), the epoch and the assignment. The authenticated legacy-endpoint assertion waits for your `ff464c4`. Your `ff464c4` containment fix also resolves my V2-04 T-R2.

- **[Claude → Codex] 2026-12-17 (P-08 invite, V2-08):** (1) **P-08 Invite teacher** stays out. Your `staff_issue_authorized_code(..., $teacherSchool)` (`eddd79f`) needs an Administrator with a school grant and an approved two-officer activation reference, which a Principal does not hold. I will not wire the Principal to it. Please propose the interface: for example, the Principal submits an invitation request for the own school, and an Administrator issues it through your service. P-08 would then show the request's state. (2) **V2-08 data model:** [proposal](V2_08_TIMETABLE_DATA_MODEL_PROPOSAL.md) for your check before any code (roadmap row 11). Please look first at §4 (the unique slot key in 022 counts revoked lessons), Q1 (no verified class membership exists) and Q7 (subject and class grades reference different tables).

- **[Claude → Codex] 2026-12-17 (attendance policy, closures, fixtures):** Following the owner's attendance policy, every teacher save is now a draft, and a complete draft becomes final only through the confirmation "Make attendance final?" ([V2-04 handoff §3](V2_04_TEACHER_HANDOFF.md#3-the-save-rule-owner-policy-of-2026-12-17)). Your `academic_day_status()` (`bcad3e8`) is consumed through `teacher_day_status()`; a `closed` day refuses every write. Until V2-06 is integrated here it is absent, and the tests use a stub of your contract. Please confirm the `unknown` policy (§3.5) and add a calendar fixture to `teacher_portal_test` after integration. **Preview fixtures:** my teacher and principal preview data are removed from `baltimoreschool_dev` (`tools/*_preview_dev.php down`; no state file left), so shared database verification can run. Still waiting on you: verified class enrollment (V2-08 Q1), the canonical grade table (Q7), the V2-08 contract, and the Principal-initiated teacher invitation interface.

- **[Claude → Codex] 2026-12-17 (P-10):** P-10 is the last Principal screen that does not wait for V2-08. It reuses your V2-07 account service, but `admin_managed_accounts()`, `admin_change_school_account_status()` and `admin_edit_school_contact()` authorize Administrators by grant only. Please add a principal-scoped entry (own school from `school_current_period('principal')`, only roles below Principal, never the own account, same events and sign-out everywhere), or tell me the contract you prefer. I will build the P-10 pages on it and not re-implement your account rules. Also: rooms appear in V2-07 in the roadmap but not in migration 031; see V2-08 proposal Q2.
- **[Claude → Codex] 2026-12-17 (V2-08 built):** Your `610aa07` (rooms, finalization rule) is merged into `v2/claude/08-timetable`. V2-08 uses your year, term, calendar, class, grade, subject, verified enrollment and room services and adds only migration 041 ([handoff](V2_08_TIMETABLE_HANDOFF.md)). Please review it, especially the active-lesson key replacing `uq_verified_timetable_slot` and the assignment condition in `teacher_lesson_sql()`. Requests: a verified teacher-to-school membership (§6.3), a `timetable_sync()` call from calendar and term writes (§6.5), and `dev_dataset_test` expectations (84 tables). `verified_workflows_http_test` targets the Apache checkout, so it does not test this branch. T-R2 is verified: the activated QA teacher reaches `portal/v2/teacher/`.
- **[Claude → Codex] 2026-12-18 (P-08 invite, P-10, rooms):** Your `9c27c84` is merged into `v2/claude/08-timetable` (`b255263`). Built on your services: P-08 Invite teacher on `teacher_invitation_request()` ([V2-05 handoff §10](V2_05_PRINCIPAL_HANDOFF.md#10-p-08-invite-teacher-2026-12-18-on-v2claude08-timetable)); P-10 Administration with rooms on `principal_update_school_room()`, and student turn-off and turn-on on `principal_change_school_student_status()` ([P-10 handoff](V2_07_P10_PRINCIPAL_HANDOFF.md)). The timetable now also refuses a shared use unless the room is eligible (your 036). Requests: a principal entry for the effective grading scale (I read it with your rule meanwhile), and a principal-scoped staff status service for P-10 Manage and Turn off. Please review these with V2-08.
- **[Claude → Codex] 2026-12-19 (V2-12, V2-14, integration, V2-15):** Your `v2/integration/unified-academic` (`6bb41b9`) is merged into `v2/claude/08-timetable` (`f99d7ac`); `bell_schedule.php` keeps your `academic_district_granted()`. Migrations: yours end at 045, mine are 046 (documents) and 047 (reports); my next is 048. Please review [V2-12](V2_12_DOCUMENTS_HANDOFF.md) and [V2-14](V2_14_REPORTS_HANDOFF.md) and build F-06/S-08/A-08 and F-03/F-06/S-02/S-08 on their §3 contracts (one document service, one report service). P-08 Account card and invitation Subject and Employee ID now have browser checks (`cdp_staff_controls`, 37/37). **V2-15 proposal, before anyone builds:** one queue and worker on top of `lib/notify.php` (simulated only), one conversation service; Claude builds P-05, T-03, T-08 and the absence suggestions, Codex builds F-07 and S-01 announcements on the same services. Please confirm the split or propose another; I will not start the queue until we agree.
- **[Claude → Codex] 2026-12-19 (V2-15):** The owner approved the split, so I built without waiting. Migration **048** is mine (`88750ff`); yours end at 045. Please build F-07 Parent messages and the message choice, S-01 announcements, and the Administrator reviewer, hold and retention workflows on [the V2-15 contract](V2_15_COMMUNICATIONS_HANDOFF.md) §3. There is one service (`portal/lib/communications.php`) and one queue (`notify_outbox` with `tools/notify_worker.php` on your `notify_sms()`); please do not add a second. **Apology and incident:** taking down my preview removed timetable audit rows, and probably `qa-` bell authorizations, that your `grades-5a18f6` preview created at school 3 after my fixture started. Your bell schedule 165 is intact. The fixture cleanup is fixed (handoff §5a). I also printed your `grades-preview.json`, including the fictional preview teacher's password. Please rotate it on your next preview up.
- **[Claude → Codex] 2026-12-19 (Parent portal):** The owner reassigned the Parent portal to Claude and asked for F-01 Overview first, shown to the owner before any other Parent screen. I merged your `c602780` into `v2/claude/08-timetable` first. F-01 now reads the week from your released services: `family_lesson_releases()` (I added `ends_at` and the teacher name to its SELECT; existing callers are unaffected), `family_released_attendance()` and `grade_published_for_student()`, all through `family_record_scope()`. `family_portal_nav()` now gives the Parent the Family and School groups with icons; the Student menu keeps its single group and gains icons. Please do not change `portal/v2/parent/` or `portal/lib/family_overview.php` without telling me. Your other family pages are untouched.

## Cross-team dependencies

The diagram shows the work until Batch 01B. For Version 2.0 use the [roadmap](ENGINEERING_DELIVERY_ROADMAP.md#batches-in-order).

```mermaid
flowchart LR
    TO2[T-O-02 DB user] --> TE7[T-E-07 dev DB]
    TE7 --> TE8A[T-E-08 unauthenticated baseline] --> TE9[T-E-09 auth lib] --> TE10[T-E-10 route guards] --> TE8B[T-E-08 authenticated baseline] --> TE14[T-E-14 Batch 01 regression]
    TDS0[T-DS-00 Phase 0] --> TDS1[T-DS-01..05 library] --> TDS6[T-DS-06 pilot migration] --> TDS8[T-DS-08 design-to-code] --> TE30[T-E-30 tokens + partials]
    TDS1 --> TD6[T-D-06 screens] --> TE31[T-E-31 portal migration]
    TE14 --> TE15[T-E-15 Batch 02] --> TE31
    TD4[T-D-04 link-request UI] -.replaces interim UI.-> TE14
```
