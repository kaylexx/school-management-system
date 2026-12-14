# Version 2.0: Implementation Roadmap

**Date:** 2026-12-14. **Decisions:** D-038 (who builds), D-039 (product rules), D-040 (scope), D-041 (documents), D-042 (design additions). **For:** the project owner, Claude and Codex.

**Status: plan only. Nothing here has started, and product implementation is on hold.** First come the owner’s review of the added designs, the independent review by Codex and the correction of its findings: see the [readiness checklist](READINESS_CHECKLIST.md). Then each batch starts after the owner authorizes it. This is the one roadmap for Version 2.0. The proposal of 12 December is at the end as history.

## Roles

| Role | Who |
|---|---|
| Builds | Claude |
| Reviews code, security, permissions and tests independently | Codex |
| Builds when Claude is not available, if the owner assigns it | Codex. Claude then reviews. |
| Authorizes batches, accepts the product, decides about production | Project owner |

An agent never approves its own work as an independent review. The rules for working and for handing over are in [AGENTS.md](../../AGENTS.md#implementation-rules). The state of each batch is in [TASKS.md](TASKS.md#implementation-version-20).

## What already exists

Sources: the [engineering handoff](BATCH_01B_ENGINEERING_HANDOFF.md), and reading the code on 2026-12-14. The test results are from Codex and cover made-up records in `baltimoreschool_dev` only. **Nothing is proven for production.**

### Use as it is

| Service | Where |
|---|---|
| Sign-in, roles, 30-minute limit, sign-out, ending all sessions of a person (`auth_epoch`) | `lib/auth.php`, `login.php`, migration 015 |
| School authority: certified principals, school grants, student placement, transfer between schools | `lib/school_authority.php`, migrations 010, 011, 013, 014 |
| Family links: approve, decline, end | `school_review()`, `school_parent_children()` |
| Permission to read single records, with access logs | `lib/record_authority.php`, migrations 016, 019, 021 |
| Attendance: draft, final, corrections by the principal, full history | `lib/attendance_session.php`, migration 022 |
| Attendance figures for a reviewed period | `lib/attendance_reporting.php`, migrations 020, 024 |
| Publishing one reviewed report, and hiding it when a grade changes | `academic_report.php`, migration 023 |
| Staff invitation, activation, online and assisted recovery | `lib/staff_*.php`, migrations 012, 015, 017, 018 |
| Simulated messages that hide personal data in logs | `lib/notify.php` |
| Test suites, made-up data, guard check, five QA accounts | `tests/cli/`, `tools/` |

### Extend

| Service | What is missing | Batch |
|---|---|---|
| Registration | Less personal data, one password rule, protected email codes, limit on tries | V2-02 |
| Password change | Exists for principals only | V2-04, V2-07, V2-09, V2-10 |
| Student list | Filters and a record page | V2-05 |
| Day timetable | Editing, clash check, version for families | V2-08 |
| Release to families | Exists for single checked old records. New final marks have no release. | V2-09 |
| Staff recovery | Who may use it: today staff only. The code table, the limit on tries and the end of sessions also fit families. | V2-11 |
| Notifications | Queue, waiting time, delivery result | V2-15 |
| Reviewed intake | Works in development only | V2-16 |

### Missing

- **Setup:** school years, terms, closed days, grading scale versions, subject list by school, teacher assignments with dates, rooms.
- **Accounts:** turning an account off, confirmed contacts, message choices. The old parent account page shows sample data and saves nothing.
- **Teaching:** correction requests, creating assignments, saving the scores of a class, preparing and submitting reports, publishing a whole class.
- **Communication:** conversations, reviewer access, retention, announcements.
- **Documents:** everything: storage, upload check, review, release, withdrawal and access check for five roles.

### Do not build on

Old pages that check only the role. When a new screen is ready, its old page is closed in the same batch. Closed pages stay closed.

## Batches in order

A session is one focused pass of building or reviewing with a clear result. It is not a day.

| Batch | Content | Screens | Needs first | Build | Review |
|---|---|---|---|---|---|
| [V2-01](#v2-01-shared-frame-sign-in-and-first-real-page) | Shared frame, sign-in and first real page | U-01, W-06, T-07 | — | 2–3 | 1 |
| [V2-02](#v2-02-accounts-and-registration) | Accounts and registration | U-02, U-03, U-04, U-05, U-06, U-07 | V2-01 | 2–3 | 1 |
| [V2-03](#v2-03-public-website) | Public website | W-01, W-02, W-03, W-04, W-05 | V2-01, V2-02 | 1–2 | 1 |
| [V2-04](#v2-04-teacher-day) | Teacher day | T-01, T-02, T-06, T-10 | V2-01 | 3–4 | 1 |
| [V2-05](#v2-05-principal-daily-work-and-corrections) | Principal daily work and corrections | P-01, P-03, P-07, P-08, P-11 | V2-04 | 3–5 | 1–2 |
| [V2-06](#v2-06-schools-and-academic-setup) | Schools and academic setup | A-03, A-05, A-06, A-07 | V2-01 | 3–4 | 1 |
| [V2-07](#v2-07-users-and-school-administration) | Users and school administration | A-01, A-02, A-04, P-10 | V2-06 | 2–3 | 1 |
| [V2-08](#v2-08-timetable-and-teacher-assignments) | Timetable and teacher assignments | P-04 | V2-05, V2-06, V2-07 | 3–4 | 1 |
| [V2-09](#v2-09-family-links-and-parent-portal) | Family links and Parent portal | P-09, F-01, F-02, F-05, F-08 | V2-02, V2-05, V2-08 | 3–4 | 1–2 |
| [V2-10](#v2-10-student-portal) | Student portal | S-01, S-03, S-05, S-06, S-07 | V2-09 | 2–3 | 1 |
| [V2-11](#v2-11-account-recovery-for-families) | Account recovery for families | — | V2-02, V2-07, V2-09 | 2–3 | 1 |
| [V2-12](#v2-12-documents) | Documents | F-06, S-08, T-11, P-12, A-08 | V2-08, V2-09, V2-10 | 4–6 | 1–2 |
| [V2-13](#v2-13-assignments-and-grades) | Assignments and grades | T-04, T-05, F-04, S-04 | V2-06, V2-08, V2-10 | 3–4 | 1 |
| [V2-14](#v2-14-academic-reports-and-analytics) | Academic reports and analytics | P-02, P-06, T-09, F-03, S-02 | V2-12, V2-13 | 4–5 | 1 |
| [V2-15](#v2-15-notifications-messages-and-absence-suggestions) | Notifications, messages and absence suggestions | P-05, T-03, T-08, F-07 | V2-04, V2-07, V2-09 | 4–6 | 1–2 |
| [V2-16](#v2-16-operational-data-integration) | Operational data integration | — | V2-08, V2-13 | 2–3 | 1 |
| [V2-17](#v2-17-final-acceptance) | Final acceptance | — | V2-01 to V2-16 | 3–4 | 2–3 |
| [V2-18](#v2-18-production-readiness) | Production readiness | — | V2-17 | 3–5 | 1 |

```mermaid
flowchart LR
  B1[V2-01 Frame] --> B2[V2-02 Accounts] --> B3[V2-03 Website]
  B1 --> B4[V2-04 Teacher] --> B5[V2-05 Principal]
  B1 --> B6[V2-06 Setup] --> B7[V2-07 Users]
  B5 --> B8[V2-08 Timetable]
  B7 --> B8
  B2 --> B9[V2-09 Parents]
  B8 --> B9 --> B10[V2-10 Students]
  B9 --> B11[V2-11 Recovery]
  B10 --> B12[V2-12 Documents]
  B10 --> B13[V2-13 Grades] --> B14[V2-14 Reports]
  B12 --> B14
  B9 --> B15[V2-15 Messages]
  B13 --> B16[V2-16 Data]
  B3 --> B17[V2-17 Acceptance]
  B11 --> B17
  B12 --> B17
  B14 --> B17
  B15 --> B17
  B16 --> B17
  B17 --> B18[V2-18 Production]
```

**Recommended first batch: V2-01.** It is small, needs no migration and no open decision, and uses services that were already tested. It shows early whether the whole chain works, and every other batch depends on it.

V2-06 does not depend on the teacher and principal batches, so it can move earlier. Two batches at the same time need two different owners and different files. Tests share one database, so they run one after another.

## Estimate

| Work | Sessions |
|---|---|
| Design for the approved additions and gaps | Finished, waits for the owner’s review |
| Building, V2-01 to V2-17 | 46–66 |
| Independent review, V2-01 to V2-17 | 18–23 |
| Production preparation, V2-18 | 4–6 |
| **Together** | **68–95** |

These are planning figures, not a promise.

**Changed on 2026-12-14 (D-041, D-042):** V2-12 from 2–3 to 4–6 sessions, because documents now cover five roles, review and district rules instead of one family page. V2-14 from 3–4 to 4–5, because preparing and publishing reports for whole classes is now drawn and is larger than planned. The design work of 1–2 sessions is done and no longer counted. All other batches keep their estimate: their additions were already part of the plan. Before: 66–93 sessions together.

Codex estimated 20–37 sessions on 12 December. That was before the 56 screens, Administrator setup, recovery for families and documents were in scope, and it did not count independent review separately. Estimate again after V2-01 and V2-04. Waiting for the institution, legal advice and a server is not included.

## Standard set for every batch

“Standard set” and “Standard review” in the batch tables mean the following. The tables add what is special.

**Functional.** Every action and state in the [screen specification](../design-system/SCREEN_SPECIFICATIONS.md) works with the real service. No sample data. No success message before the server confirms.

**Responsive and accessibility.** The [11 criteria](../design-system/V2_FINAL_HANDOFF.md#accessibility-acceptance-criteria), at 1440, 1280, 768, 390 and 320. Screen readers and other browsers are tested fully in V2-17, except where a batch names them.

**Tests**
1. Automated checks in `tests/cli/` for every new service: allowed use, signed out, wrong role, other school, unrelated record, missing CSRF token and outdated version.
2. All existing suites, one after another, and `tools/check_guards.php --only=NONE`.
3. Browser check of every screen with Playwright MCP and the QA accounts, and a comparison with the approved picture.
4. Each new migration is applied, taken back and applied again in `baltimoreschool_dev`, before it holds data.

**Independent review.** The other agent reads the change, looks for missing permission checks, repeats the tests, tries to get around each rule, and writes the findings in TASKS.md. Critical and high findings are corrected before the batch is “Reviewed”. Until then it stays “Waiting for review”, even if the next batch has started.

**Handoff.** A full [checkpoint](TASKS.md#current-checkpoint), an entry in PROGRESS.md, and a commit with only the files of the batch when the owner allows commits.

**Limits.** Made-up data only. `baltimoreschool_dev` only. Simulated messages only. No installation, push or deployment without permission. Approved screens do not change; a gap in the design gets a [DN number](../design-system/V2_FINAL_HANDOFF.md#design-additions).

## Batch details

### V2-01 Shared frame, sign-in and first real page

| # | Field | Content |
|---|---|---|
| 1 | Objective | One frame that every later screen uses, proved by one complete path: sign in, open the Teacher portal, see real authorized lessons, sign out. |
| 2 | Approved screens | U-01 Sign in, W-06 Page not found, T-07 Schedule (read only). Page states from template 10.11. |
| 3 | Existing services to reuse | `lib/auth.php`, `login.php`, role `logout.php`, `verified_timetable.php`. Markup and CSS of `pilot-shell.php` and its preview CSS, local fonts and exported icons. `bs2-tokens.css`. |
| 4 | Frontend work | Serve tokens, fonts and icons from a public asset folder (`docs/` is closed to the browser). PHP partials for sidebar, top bar, menu drawer, page header, state panel, alert, dialog, button and field. The menu for each of the five roles shows only pages that exist. |
| 5 | Backend work | One shared helper for CSRF and one for escaping output (R-11, R-17). One error page without technical detail (R-15). `login.php` keeps its contract. No new framework and no build step. |
| 6 | Database | None. |
| 7 | Authorization | Guards from `auth.php` on every page. A teacher sees only lessons assigned to that teacher. Partials cannot be opened directly. |
| 8 | Functional acceptance | All five QA roles sign in and reach their own portal. Wrong email and wrong password give the same message. A session ends after 30 minutes without use. T-07 shows the reviewed lessons, and the empty and unavailable states. |
| 9 | Responsive and accessibility | Standard set. Also the menu drawer: focus, Escape, and return to the Menu button. |
| 10 | Tests | Standard set. New: partials render without a database; T-07 refuses another teacher, another role and a signed-out person; 403 and 404 pages reveal nothing. |
| 11 | Independent review | Standard review. Focus: the partials and the CSRF helper, because every later batch depends on them. |
| 12 | Handoff and completion | Partials documented with one example each. `teacher/schedule.php` stays closed and the menu points to the new page. The two previews still work. |
| 13 | Dependencies and blockers | None for development. Optional: T-O-08 (test tools). |

### V2-02 Accounts and registration

| # | Field | Content |
|---|---|---|
| 1 | Objective | Safe registration for parents and students, and activation and recovery for staff, in the approved design. |
| 2 | Approved screens | U-02, U-03, U-04, U-05, U-06, U-07. |
| 3 | Existing services to reuse | `register_handler.php`, `verify_otp_handler.php`, `resend_otp.php`, `verify_email.php`, `lib/staff_activation.php`, `lib/staff_recovery.php`, `lib/staff_credential_authority.php`, `recovery_budget()`. |
| 4 | Frontend work | Six screens with field errors, code entry and a waiting time before a new code. |
| 5 | Backend work | Student registration stops asking for health information, and stops requiring a home address (DR-12). One password rule of 8 to 72 characters (IB-33). Email codes stored as a digest, with a limit on tries (R-16, T-E-28). A changed email is not trusted until it is confirmed again. This is required before V2-11. |
| 6 | Database | Small: storage for code digests and tries. The address may stay empty. Existing values are kept. |
| 7 | Authorization | Public pages. Only Parent and Student can be registered. Registration gives no access to student records. Staff codes keep their checks. |
| 8 | Functional acceptance | A parent or student registers, confirms the email and signs in. A link request waits for the school. No answer shows whether an account or a student ID exists. |
| 9 | Responsive and accessibility | Standard set. Password fields allow paste and password managers. Codes use `one-time-code`. |
| 10 | Tests | Standard set. New: too many tries, old code, used code, missing address, wrong role, changed email. |
| 11 | Independent review | Standard review. Focus: guessing codes, finding accounts, and the trust in a confirmed email. |
| 12 | Handoff and completion | Old forms replaced at the same addresses. The registration suite is updated without weakening any check. |
| 13 | Dependencies and blockers | **Production only:** terms and privacy notice (DR-13) before registration opens. Real email sending. |

### V2-03 Public website

| # | Field | Content |
|---|---|---|
| 1 | Objective | The approved public website in place of the old home page. |
| 2 | Approved screens | W-01, W-02, W-03, W-04, W-05. |
| 3 | Existing services to reuse | Account pages of V2-02. `bs2-public-tokens.css`. The maintenance banner of the library. |
| 4 | Frontend work | Five pages with header, mobile menu, footer and the ten website components. |
| 5 | Backend work | A small configuration for contact details (DR-14). An empty value hides its line. No contact form (DR-22). |
| 6 | Database | None. Contact details for each school follow in V2-06. The texts about online recovery on W-02 follow in V2-11; until then the approved text stays. |
| 7 | Authorization | Public pages without personal data. The application stays local-only until production is approved. |
| 8 | Functional acceptance | Every account link opens the right page. Legal pages without final text are not linked. No statement claims more than works in production (IB-55). |
| 9 | Responsive and accessibility | Standard set. Skip link first, and text on photos has at least 4.5:1 contrast. |
| 10 | Tests | Standard set. New: links, missing photo, missing contact detail. Loading speed (IB-17). |
| 11 | Independent review | Standard review. Focus: statements, privacy wording, and no real contact details. |
| 12 | Handoff and completion | `index.html` replaced. The old version stays in the Git history. |
| 13 | Dependencies and blockers | **Production only:** legal text (DR-13), contact details (DR-14), own photos (DR-15), test results for W-05. |

### V2-04 Teacher day

| # | Field | Content |
|---|---|---|
| 1 | Objective | A teacher takes attendance for a whole class and saves once, with the rules that Codex tested. |
| 2 | Approved screens | T-01, T-02, T-06, T-10. |
| 3 | Existing services to reuse | `attendance_session.php`, `lib/attendance_session.php` (draft, final, revisions), `verified_timetable.php`. The pattern of `staff_change_password()`. |
| 4 | Frontend work | T-02 with search, Mark all present for unmarked rows only, Reset, No SMS and a save bar (IB-01 to IB-05). T-01 with real lessons and an honest state for grades. Roster and account page. |
| 5 | Backend work | Choose a lesson by date. Roster outside a lesson (IB-22). Account details, and password change for teachers. A sign that a family has no phone number, without showing a number. |
| 6 | Database | None expected. The roster reads `verified_class_roster` and current placements. |
| 7 | Authorization | Only the assigned teacher, only for the dated roster. A teacher cannot change a final mark (DR-18). |
| 8 | Functional acceptance | All marks are saved or none. If someone else saved first, the unsaved marks stay on the page and the new version loads. A student without a mark is never recorded as absent. |
| 9 | Responsive and accessibility | Standard set. Rosters of 25 to 30. Each student is a radio group. The save bar never covers the focused row. Screen-reader test of T-02. |
| 10 | Tests | Standard set. New: two people saving at once, connection lost, draft and final, changed roster, closed school day. |
| 11 | Independent review | Standard review. Focus: version conflicts and roster limits. Design check against the approved T-02 picture. |
| 12 | Handoff and completion | `teacher/attendance.php` stays closed. `teacher/index.php`, `students.php` and `profile.php` are replaced and closed. |
| 13 | Dependencies and blockers | **Real use:** reviewed lessons and class lists (DR-19). The saved view of T-02 with “Ask for a correction” is built in V2-05. |

### V2-05 Principal daily work and corrections

| # | Field | Content |
|---|---|---|
| 1 | Objective | A principal sees correct attendance for the own school, finds students and teachers, and corrects final marks with a reason. |
| 2 | Approved screens | P-01, P-03, P-07, P-08, P-11. Additions: P-03 (requests, lesson page) and the saved view of T-02. |
| 3 | Existing services to reuse | `principal/attendance_reporting.php`, `student_directory.php`, `school_authority.php` (placement, transfer), correction in `attendance_session.php`, `staff_change_password()`. The pattern of `staff_invite_principal()`. |
| 4 | Frontend work | Dashboard connected to the reporting service. Attendance by class and lesson, with the request card, the lesson page and the correction dialogs. Saved view of T-02 with “Ask for a correction”. Student and teacher lists with record pages. Account page. |
| 5 | Backend work | Student record page, teacher list (IB-21), filters by class and grade, list of lessons without attendance. Correction requests: ask, decide, take back, and link to the revision (DR-18). One open request for each mark. Teacher invitation within the own school. |
| 6 | Database | New: correction request with lesson, revision, reason, decision and time. Revisions stay as they are. |
| 7 | Authorization | Only the current verified school of the principal. A teacher may ask only for the own lesson. Only the principal changes a final mark. |
| 8 | Functional acceptance | Dashboard figures equal the reporting service. Missing data says “not available”, never 0. Every correction keeps the old mark, the reason, the person and the time. |
| 9 | Responsive and accessibility | Standard set. Each chart has a table. Lists work with long names. |
| 10 | Tests | Standard set. New: second school refused for every list, record and action; request for an old revision; request decided twice; teacher of another class. |
| 11 | Independent review | Standard review with extra security time, because this batch opens student records. |
| 12 | Handoff and completion | `principal/index.php` and `profile.php` replaced. `students.php`, `teachers.php` and `attendance.php` stay closed. |
| 13 | Dependencies and blockers | Owner approval of the additions to P-03 and T-02. **Real use:** reviewed reporting periods (DR-19). |

### V2-06 Schools and academic setup

| # | Field | Content |
|---|---|---|
| 1 | Objective | School years, terms, closed days, classes, subjects and grading scales become data instead of fixed text. |
| 2 | Approved screens | A-03 with the grading scale, A-05, A-06, A-07. Additions: A-03 (district scale, exceptions, contact details), A-05 (exceptions), A-07 (panel without teacher). |
| 3 | Existing services to reuse | `school_manage_grant()`, `organization_school_scope`, `schooltable`, `classtable`, `subjects`, `gradetable`. |
| 4 | Frontend work | Four list screens with panels, the year page, and the grading scale page. |
| 5 | Backend work | Years, terms and closed days for the district, with approved exceptions for one school (DR-11). Grading scale versions by school year: district default and approved school exception (DR-02). Subject catalogue without teacher choice (DR-10). Contact details for each school with the date of confirmation (DR-14). |
| 6 | Database | New: school year, term, closed day, school exception, grading scale with version and approval. A class gets school, grade and year; a subject gets school and status. Old rows stay, and missing links are not guessed (IB-29, IB-30). |
| 7 | Authorization | Administrator with a current grant for that school. This gives no access to student records. Every change is recorded. |
| 8 | Functional acceptance | Exactly one current year. No overlaps. A scale in use cannot be edited: a new version starts with a new year, and old grades keep their scale. |
| 9 | Responsive and accessibility | Standard set. Dates can be typed. |
| 10 | Tests | Standard set. New: overlap, closing a year, second current year, school exception without approval, old grade after a new scale. |
| 11 | Independent review | Standard review. Focus: migrations, kept history, and that a new class or subject gives nobody access. |
| 12 | Handoff and completion | `admin/school.php`, `session.php`, `level.php` and `course.php` replaced and closed. The fixed year in the code is removed. |
| 13 | Dependencies and blockers | Owner approval of the additions to A-03, A-05 and A-07. **Institution:** official scale (DR-02) and calendar (DR-11). Development uses a scale marked as an example. |

### V2-07 Users and school administration

| # | Field | Content |
|---|---|---|
| 1 | Objective | Administrators and principals manage accounts without deleting records or knowing passwords. |
| 2 | Approved screens | A-01, A-02, A-04, P-10. |
| 3 | Existing services to reuse | `lib/staff_activation.php`, `lib/staff_credential_authority.php`, `staff_account.php`, `school_authority.php`, `auth_epoch`. |
| 4 | Frontend work | User list with filters, user page, dashboard, password page, and school settings with rooms. |
| 5 | Backend work | Turn an account off and on again instead of deleting it (DR-17). Correct totals (IB-42). Password change for administrators. Settings without a real function are removed (R-19). Log of security events (R-23). |
| 6 | Database | New: account status with reason, date and person. Rooms with number of places. Event log without personal text. |
| 7 | Authorization | Administrator: granted schools. Principal: own school, and only roles below the own role. Nobody turns off the own account or the last administrator. |
| 8 | Functional acceptance | A person who is turned off is signed out everywhere at once and cannot sign in or recover the account. All records stay. |
| 9 | Responsive and accessibility | Standard set. |
| 10 | Tests | Standard set. New: open session after turning off, last administrator, account of another school, filter that finds nothing. |
| 11 | Independent review | Standard review. Focus: raising the own rights, and sign-out everywhere. The record of a parent or student on A-02 is built here; its button “Help with sign-in” follows in V2-11. |
| 12 | Handoff and completion | `admin/index.php`, `admin/user.php` and `principal/administration.php` replaced and closed. |
| 13 | Dependencies and blockers | **Production only:** rules and periods for closing accounts (DR-17). |

### V2-08 Timetable and teacher assignments

| # | Field | Content |
|---|---|---|
| 1 | Objective | A principal builds the timetable and decides who teaches what, for the own school only. |
| 2 | Approved screens | P-04. Additions: P-04 (dialog “Allow a shared room?”) and P-08 (panel “Subjects and classes”, ending an assignment). |
| 3 | Existing services to reuse | `verified_timetable.php`, `verified_class_session`, overlap checks in `intake_verified_session()`. |
| 4 | Frontend work | Week by teacher, class or room. Panel to add and change a lesson. Dialog for a shared room. Teacher assignment. |
| 5 | Backend work | Weekly plan that becomes dated lessons, with the calendar of V2-06. Clash check for teacher, class and room. Shared room only by the principal, with reason, start, end and number of places (DR-08). Publishing a version for families (DR-09). One timetable model (UD-01). |
| 6 | Database | New: teacher assignment with dates, weekly plan with version, shared-room approval. `verified_class_session` stays the only source for attendance. |
| 7 | Authorization | Principal of the own school (DR-10). An assignment opens a class to a teacher only between its start and end date. |
| 8 | Functional acceptance | A clash is refused with the reason. A shared room stops working after its end date. A lesson with attendance cannot be deleted. |
| 9 | Responsive and accessibility | Standard set. The week is a real table, and a list on phones. |
| 10 | Tests | Standard set. New: each kind of clash, changed calendar, ended assignment, too many students for a shared room, two people editing. |
| 11 | Independent review | Standard review, and a check of the data model before coding: this batch decides how lessons are created from now on. |
| 12 | Handoff and completion | Old `principal/schedule.php` and `teacher/schedule.php` stay closed. UD-01 is closed in the records. |
| 13 | Dependencies and blockers | Owner approval of the additions to P-04 and P-08. **Real use:** confirmed classes and assignments (DR-19). |

### V2-09 Family links and Parent portal

| # | Field | Content |
|---|---|---|
| 1 | Objective | A school confirms a family link. The parent then sees only released information about the own child. |
| 2 | Approved screens | P-09, F-01, F-02, F-05, F-08. Addition: P-09 (family record). |
| 3 | Existing services to reuse | `school_review()`, `school_parent_children()`, `parent/verified_children.php`, `attendance_record.php`, the published timetable of V2-08. |
| 4 | Frontend work | Request list, family record and review for the principal. Parent overview with child choice, attendance, timetable and account. |
| 5 | Backend work | Names for link requests (IB-21), and cancelling a request. Release of final attendance from new lessons, and of the published timetable for the own class (DR-09). Real account details and message choices (IB-47): **the old parent account page saves nothing, so this is a new service, not a new form.** |
| 6 | Database | New: release of a final attendance revision, contact with confirmation, and message choices with date. No link is created from old rows. |
| 7 | Authorization | Confirmed link, right child and released record, checked on every request. Drafts are never shown. Access stops as soon as a link ends. |
| 8 | Functional acceptance | A parent without a link sees no child information. After a correction the family sees the new mark. Message choices are really saved. |
| 9 | Responsive and accessibility | Standard set. The name of the child is in the page title. Screen-reader test of F-01. |
| 10 | Tests | Standard set. New: waiting, declined and ended link; child of another family; draft; child moved to another school; two children at two schools. |
| 11 | Independent review | Standard review with extra security time: first batch that opens records to families. |
| 12 | Handoff and completion | Old parent pages are replaced or stay closed. The parent start page is F-01. F-06 and F-07 show their approved notices until V2-12 and V2-15. |
| 13 | Dependencies and blockers | **Real use:** how a school checks a relationship, and reviewed data (DR-19). |

### V2-10 Student portal

| # | Field | Content |
|---|---|---|
| 1 | Objective | A student sees the own day, attendance, timetable and courses. |
| 2 | Approved screens | S-01, S-03, S-05, S-06, S-07. |
| 3 | Existing services to reuse | Release rules of V2-09, `attendance_record.php`, the password service of V2-04. |
| 4 | Frontend work | Five screens. Parts for grades and work show the approved “not available” state until V2-13 and V2-14. |
| 5 | Backend work | Own-record services for summary, attendance, timetable and courses. Account page where name and email are read only. |
| 6 | Database | None expected. |
| 7 | Authorization | Only the own released records. The server takes the student from the session, never from the address. |
| 8 | Functional acceptance | No sample data. Students cannot write messages (DR-20). |
| 9 | Responsive and accessibility | Standard set. Short words and full sentences. |
| 10 | Tests | Standard set. New: another student, unreleased record, student without a class, student moved to another school. |
| 11 | Independent review | Standard review. Focus: own-record rule, and no way to change name or email. |
| 12 | Handoff and completion | Old student pages for these five screens replaced and closed, with their role-only queries. Grades and assignments close in V2-13 and V2-14. |
| 13 | Dependencies and blockers | None for development. Announcements come in V2-15, and the menu entry Documents in V2-12. **Real use:** reviewed data (DR-19). |

### V2-11 Account recovery for families

| # | Field | Content |
|---|---|---|
| 1 | Objective | Parents and students get back into their account, online or with help from the school (DR-16, DR-21). |
| 2 | Approved screens | No new screen. Additions: U-07 (one page for all roles), W-02, and the dialog “Help with sign-in” on P-09, P-07 and A-02. U-01 looks the same and links to the shared page. The footer link of W-01 to W-06 changes its label. |
| 3 | Existing services to reuse | Directly: `credential_recovery`, `recovery_budget()`, `recovery_rate_bucket`, `auth_epoch`, `notify_mail()`. With changes: the eligibility check and redemption in `lib/staff_recovery.php`. |
| 4 | Frontend work | Request and set-password pages for all roles, and one “Help with sign-in” dialog for staff. |
| 5 | Backend work | Eligibility for parents and students with a confirmed email. The same one-use code of 15 minutes. Help by the school: check identity, record the reference, hand over a one-time code in private. Staff rules do not become weaker. |
| 6 | Database | `credential_recovery` fits as it is. New: authorization for family recovery with account, school, helper, reference, use and end. `staff_credential_authority` accepts staff only and stays so. |
| 7 | Authorization | Public request with the same answer for everyone. Help only by the principal of the school of that student or of the linked child, or by an administrator with a grant for that school, and never for the own account. Recovery gives no new access to records. |
| 8 | Functional acceptance | A code works once and ends after 15 minutes. A new code ends the old one. All open sessions end. A person without a confirmed email is sent to the school office. |
| 9 | Responsive and accessibility | Standard set. Same rules as U-07. |
| 10 | Tests | Standard set. New: unknown email, account turned off, code used, too old or replaced, too many tries, helper of another school, staff code for a family account. |
| 11 | Independent review | Standard review with a security review. Nothing is released before both are finished. |
| 12 | Handoff and completion | Help page and sign-in name the new way. Both ways write to the event log. |
| 13 | Dependencies and blockers | Owner approval of the additions. The list of accepted ways to check identity is a setting with an example value. **Institution:** how the office checks identity (DR-16). **Production:** real email. |

### V2-12 Documents

| # | Field | Content |
|---|---|---|
| 1 | Objective | Schools and the district release documents to exactly the people they choose. Parents and students open only what was released to them (DR-24, DR-25). |
| 2 | Approved screens | New screens S-08 Student, T-11 Teacher, P-12 Principal, A-08 Administrator. F-06 with its update. The report pages of S-08 and F-06 are filled in V2-14. |
| 3 | Existing services to reuse | `school_parent_children()`, school authority and placement in `lib/school_authority.php`, `verified_record_scope()` and `lib/record_authority.php`, the release pattern of `verified_academic_report`, the access logs, teacher assignments of V2-08. The old upload and download code is **not** reused and stays closed. |
| 4 | Frontend work | List, details and states for families and students from the same partials. Teacher list with the panel “Add document” and the returned document. Principal: review list, all documents, review page. Administrator: district documents and rules. Menu entry “Documents” in five portals. |
| 5 | Backend work | One document service for all roles: draft, send, take back, return, release, withdraw, new version. One access check, used by every list and every file request. File upload with a check of type by content and of size. Files are kept outside the public folders under random names and are sent only through PHP, with the right type, without shared caching. Rules of the district as settings. |
| 6 | Database | New: document, version with file data, audience, visibility (students, parents, or both), review decision with reason, release, withdrawal, access log, district rules. Audiences point to existing students, classes, grades and schools. No old table is changed. |
| 7 | Authorization | See the [access model](../design-system/DECISION_REGISTER.md#documents-who-may-do-what). Checked on every request, for lists and for files: role, school, relationship, audience, visibility, release state. A document for parents only is never listed for a student, not even its title. An administrator cannot open school documents. A teacher cannot release. |
| 8 | Functional acceptance | A released document is visible at once to the right people, and withdrawing stops access at once. A guessed address gives the same answer as a missing document. A new version hides the old one. After a class change the documents of the old class are gone. Nobody sees a document without a chosen audience and visibility. |
| 9 | Responsive and accessibility | Standard set. Links name the document. “Who can see it” is a radio group with nothing chosen. The file panel works with the keyboard and tells the name of the chosen file. |
| 10 | Tests | Standard set. New: a table test of every role against every audience and visibility; other child, other class, other grade, other school; ended link; student moved; not released, withdrawn, old version; guessed ID; direct address of the file; wrong type with a right ending; too large; decided twice; teacher without the class. |
| 11 | Independent review | Standard review with a security review of upload, storage and download. Nothing is released before both are finished. |
| 12 | Handoff and completion | Old `parent/documents.php` is replaced and closed. Rules for backup, deletion and retention are written down, with “not set” as the state until the institution decides. |
| 13 | Dependencies and blockers | Owner approval of S-08, T-11, P-12, A-08 and the update of F-06. Types, size and who may prepare them are settings with example values. **Production:** file storage, virus check, retention (DR-17), official list of types. |

### V2-13 Assignments and grades

| # | Field | Content |
|---|---|---|
| 1 | Objective | Teachers create work and enter the scores of a whole class with one approved scale. |
| 2 | Approved screens | T-04, T-05, F-04, S-04. |
| 3 | Existing services to reuse | `assignments`, `student_grades`, `verified_grade_record`, `grade_record.php`. The save-and-revision pattern of attendance. |
| 4 | Frontend work | Assignment list and panel, score entry with save bar, results. Read-only lists for parents and students. |
| 5 | Backend work | Create, change and close work (IB-25). Save a class at once and refuse a score above the maximum (IB-24). The server calculates with the scale version of that year (DR-02) and the share of the term grade that T-05 offers. History of changed scores. |
| 6 | Database | New: score revision and the scale version that was used. An assignment gets class, term and status. Old grades are not recalculated. |
| 7 | Authorization | Teacher: only with a current assignment to the class and subject. Families: only released work and grades. |
| 8 | Functional acceptance | One scale everywhere (IB-45). Without an approved scale only the percentage is shown. Saving sends no message. |
| 9 | Responsive and accessibility | Standard set. Each score field is named after the student, the work and the maximum. |
| 10 | Tests | Standard set. New: limits between letters, zero, no score, more than the maximum, two people saving, old year, assignment ended. |
| 11 | Independent review | Standard review. Focus: calculation, kept history, and teacher limits (R-14). |
| 12 | Handoff and completion | `teacher/grades.php`, `teacher/assignments.php` and the old assignment pages of families and students replaced or closed. |
| 13 | Dependencies and blockers | **Institution:** official grading scale (DR-02) before real grades. Development uses the example scale. |

### V2-14 Academic reports and analytics

| # | Field | Content |
|---|---|---|
| 1 | Objective | Teachers submit, the principal reviews and publishes, families read (DR-06). |
| 2 | Approved screens | P-02, P-06, T-09, F-03, S-02. Additions: T-09 (prepare the reports of a class), P-06 (publish, review one report). The report page of S-08 and F-06. |
| 3 | Existing services to reuse | `academic_report.php`, `verified_academic_report`, `intake_verified_report()`, `attendance_report()`. |
| 4 | Frontend work | Prepare results and comments of a class, send, returned state. Classes to publish, report page for review, publish one or many. The same report page for families and students, with print. Report tables, charts with a table, grade pages. |
| 5 | Backend work | Submission for one class and subject, with comments and versions. Return with a reason. A report puts together the subjects of a student. Publishing many in one transaction. Taking a report back. School figures for grades (IB-26). **Keep the existing rule:** when a source grade changes, the report is hidden until the principal has checked it and published a new version. |
| 6 | Database | New: submission for a class and subject with comments, status, person and version; report parts; withdrawal. Versions and publication of one report exist. |
| 7 | Authorization | Teacher: assigned class and subject. Principal: own school. Students: the own published report. Parents: published reports of a confirmed child. Figures for small groups never reveal one student. |
| 8 | Functional acceptance | Publishing is all or nothing for the chosen classes, and the result gives the number. A published version never changes; a correction makes a new version. Missing parts give a warning before publishing. |
| 9 | Responsive and accessibility | Standard set. Each chart has a table with the same numbers. |
| 10 | Tests | Standard set. New: one report of a group fails, published twice, changed while being reviewed, grade changed after publishing, report of another school, unpublished report opened by a parent. |
| 11 | Independent review | Standard review. Focus: publication rules and correct figures. |
| 12 | Handoff and completion | `principal/analytics.php`, `teacher/reports.php` and `student/grades.php` replaced and closed. |
| 13 | Dependencies and blockers | Owner approval of the additions to T-09 and P-06. **Institution:** report content and dates (DR-19). |

### V2-15 Notifications, messages and absence suggestions

| # | Field | Content |
|---|---|---|
| 1 | Objective | Families get correct absence messages, and families and staff write to each other under clear rules. |
| 2 | Approved screens | P-05, T-03, T-08, F-07. Additions: P-05 (students as audience, review of a conversation), T-03 (texts), S-01 (announcements), T-02 (message about families after saving). |
| 3 | Existing services to reuse | `lib/notify.php` (simulated), message choices of V2-09, `attendance_session_revision`. Conditions in the [defect list](ENGINEERING_DEFECTS.md#principal-notification-delivery-acceptance). |
| 4 | Frontend work | Compose, review and result. Conversations. Suggestion list for absences. Announcements for students. |
| 5 | Backend work | Queue with a command-line worker. An absence message waits 30 minutes after the final save; then the mark, the link, the contact and the choice are checked again (DR-05). One message for one event. Suggestions are never saved without the teacher (DR-07). Reviewer access with a reason (DR-03). Configurable retention, archive and legal hold (DR-04). Only signed answers from the message provider (R-12). |
| 6 | Database | New: message event, queue, delivery result, conversation, participant, reviewer access, retention rule and hold, announcement. |
| 7 | Authorization | Participants only. A reviewer needs a named permission and a reason, and each opening is recorded. Students cannot write (DR-20). |
| 8 | Functional acceptance | A correction within 30 minutes stops the message. A retry never sends twice. Simulated, waiting, accepted, delivered and failed are different words. The system alone marks nobody absent. |
| 9 | Responsive and accessibility | Standard set. New messages are announced politely and never move the focus. |
| 10 | Tests | Standard set. New: mark corrected in time, choice switched off, link ended, worker started twice, false delivery answer, reviewer without a reason, message under legal hold. |
| 11 | Independent review | Standard review with extra time for privacy and for duplicate messages. Real sending is not part of it. |
| 12 | Handoff and completion | `principal/communications.php`, `teacher/messages.php`, `auto_absence.php` and the old reply handler replaced and closed. |
| 13 | Dependencies and blockers | Owner approval of the additions to P-05, T-02, T-03 and S-01. Reviewers are a setting: until somebody is named, nobody has this access. **Institution:** retention period and reviewers (DR-03, DR-04). **Production:** a timer on the server, a message provider, T-O-01. |

### V2-16 Operational data integration

| # | Field | Content |
|---|---|---|
| 1 | Objective | A safe and repeatable way to bring in reviewed school data for one school and one term. |
| 2 | Approved screens | None. The approved setup screens show the result. |
| 3 | Existing services to reuse | `tools/intake_reviewed_dev.php`, `lib/reviewed_intake.php`, the source table in the [engineering handoff](BATCH_01B_ENGINEERING_HANDOFF.md#source-reconciliation-and-required-evidence). |
| 4 | Frontend work | None. |
| 5 | Backend work | Import with a trial run: calendar, classes, enrollment, assignments and lessons. A report of conflicts. Unclear rows are refused, and nothing is replaced silently. |
| 6 | Database | Possibly a staging area for imports. Evidence tables do not change. |
| 7 | Authorization | Command line only, named operator, independent review of the data. Not reachable from the website. |
| 8 | Functional acceptance | The same file twice changes nothing. One wrong row stops its group and is explained. An import can be taken back while it is unused. |
| 9 | Responsive and accessibility | Not applicable: no screen. |
| 10 | Tests | Standard automated tests with made-up files: duplicates, gaps, wrong school, clashes, moved students. |
| 11 | Independent review | Standard review. Focus: refusing unclear data. |
| 12 | Handoff and completion | Description of the files for the schools, and a rehearsal with made-up data. |
| 13 | Dependencies and blockers | **Institution:** the data of DR-19 and the people who confirm it. Real data needs separate permission from the owner. |

### V2-17 Final acceptance

| # | Field | Content |
|---|---|---|
| 1 | Objective | Proof that the whole product works, is accessible and protects its records. |
| 2 | Approved screens | All 60 screens with their approved updates. |
| 3 | Existing services to reuse | All test suites, `check_guards.php`, `png_diff.mjs`, the [security plan](SECURITY_REMEDIATION_PLAN.md). |
| 4 | Frontend work | Corrections only. |
| 5 | Backend work | Corrections only. Remaining parts of R-17, R-21 and R-24 to R-26. No old page with role-only access can be reached. |
| 6 | Database | No new tables expected. Rehearsal of all migrations in a separate empty test database, and back. |
| 7 | Authorization | Every address tested with every role, a second school and a signed-out person. |
| 8 | Functional acceptance | One full school day for each role from start to end. No open critical or high finding. |
| 9 | Responsive and accessibility | All 11 criteria for every screen. NVDA and VoiceOver, 200% text, 320 px, forced colors, reduced motion. Chrome, Edge, Firefox, Safari, iOS and Android (IB-10 to IB-17). |
| 10 | Tests | Full regression and visual comparison, with as much made-up data as a real school has. |
| 11 | Independent review | The reviewer repeats the security and permission tests without using the results of the builder. |
| 12 | Handoff and completion | Acceptance report with open points. **The project owner accepts the product.** |
| 13 | Dependencies and blockers | An accessibility test by a person who did not build it. Devices for Safari and VoiceOver. Permission for test tools. |

### V2-18 Production readiness

| # | Field | Content |
|---|---|---|
| 1 | Objective | Everything that must be true before real people use the product. The owner leads; the agents prepare. |
| 2 | Approved screens | None new. |
| 3 | Existing services to reuse | `.htaccess` rules, the configuration template, migration runner, notification drivers. |
| 4 | Frontend work | Final photos, contact details and legal text. |
| 5 | Backend work | Settings for production, secure cookies and HTTPS headers, timer for the message worker, monitoring, logs without personal data, a plan for incidents. |
| 6 | Database | A reviewed way to run migrations outside development. Backup and restore, tested. |
| 7 | Authorization | First administrators and school authority from confirmed records. Access to server and database is limited and named. |
| 8 | Functional acceptance | Rehearsal on a test server: install, restore, go back. |
| 9 | Responsive and accessibility | Short repeat on the test server with the final texts and photos. |
| 10 | Tests | Short test for each role, restore test, real messages to test numbers only. |
| 11 | Independent review | The reviewer checks settings and rehearsal. A security test by an outside person is recommended. |
| 12 | Handoff and completion | **Deployment happens only with separate written permission from the owner.** |
| 13 | Dependencies and blockers | DR-02, DR-04, DR-13 to DR-19, T-O-01, T-O-04, T-O-09, server and operations staff. |

## Security plan in the batches

| Task | Batch |
|---|---|
| R-11 CSRF, R-15 errors, R-17 output | V2-01, then every batch |
| R-16 limits, R-22 health data | V2-02 |
| R-14 teacher limits, R-18 school limits | V2-04, V2-05, V2-13, and every batch with records |
| R-19 false settings, R-20 password check, R-23 log | V2-04, V2-07 |
| R-12 signed answers from the message provider | V2-15 |
| R-21 browser protection, R-24 to R-26 clean-up | V2-17 |
| R-00, R-08, and the owner tasks T-O-01, T-O-04, T-O-09 | Project owner, before production |
| R-27 check for secrets before a commit | Needs permission for a new tool |

Together, these rows take the place of one large “Batch 02” (T-E-15).

## What only the owner or the institution can supply

The product rules are decided. The facts below are not supplied yet. **No missing fact from the institution blocks development**: every batch can be built and tested with example settings and made-up data. What they block is listed in the last column and in the [readiness checklist](READINESS_CHECKLIST.md).

| Needed | From | Blocks |
|---|---|---|
| Review and approval of the added designs (4 screens, 18 updates) | Owner | V2-12 completely; single parts of V2-05 to V2-09, V2-11, V2-14 and V2-15 |
| Result of the independent review, and correction of its findings | Codex, then Claude | All building (owner’s condition, D-042) |
| Permission to start V2-01 | Owner | All building |
| Official grading scale (DR-02) and calendar (DR-11) | Institution | Real grades and lessons |
| Reviewed school data (DR-19) | Each school | Real use of every record |
| Retention period and legal hold (DR-04), rules for closing accounts (DR-17), retention and official types of documents (DR-24) | Institution, legal | Production |
| Named message reviewers (DR-03), identity check at the office (DR-16) | Institution | Production |
| Privacy notice and terms (DR-13) | Legal | Opening registration |
| Contact details (DR-14) and own photos (DR-15) | School office, owner | Public website |
| New message credentials, hosted password, repository history (T-O-01, T-O-04, T-O-09) | Owner | Production |
| Server, backup, email and message provider, operations staff | Owner | Production |

## Every screen and its batch

Each of the 60 screens has exactly one batch that builds it. The second table lists later parts of a screen.

| Batch | Screens | Number |
|---|---|---|
| V2-01 | U-01, W-06, T-07 | 3 |
| V2-02 | U-02, U-03, U-04, U-05, U-06, U-07 | 6 |
| V2-03 | W-01, W-02, W-03, W-04, W-05 | 5 |
| V2-04 | T-01, T-02, T-06, T-10 | 4 |
| V2-05 | P-01, P-03, P-07, P-08, P-11 | 5 |
| V2-06 | A-03, A-05, A-06, A-07 | 4 |
| V2-07 | A-01, A-02, A-04, P-10 | 4 |
| V2-08 | P-04 | 1 |
| V2-09 | P-09, F-01, F-02, F-05, F-08 | 5 |
| V2-10 | S-01, S-03, S-05, S-06, S-07 | 5 |
| V2-12 | F-06, S-08, T-11, P-12, A-08 | 5 |
| V2-13 | T-04, T-05, F-04, S-04 | 4 |
| V2-14 | P-02, P-06, T-09, F-03, S-02 | 5 |
| V2-15 | P-05, T-03, T-08, F-07 | 4 |
| **Together** | | **60** |

| Screen | Later part | Batch |
|---|---|---|
| T-02 | Saved view, “Ask for a correction” | V2-05 |
| T-02 | Text about families after 30 minutes | V2-15 |
| P-08 | Subjects and classes | V2-08 |
| P-07, P-09, A-02 | Help with sign-in | V2-11 |
| U-01, U-07, W-01 to W-06 | Recovery for all roles, link text | V2-11 |
| S-08, F-06 | Report page | V2-14 |
| S-01 | Announcements | V2-15 |
| S-01, T-01, F-01 | Parts for grades and work | V2-13, V2-14 |
| All portals | Menu entry Documents | V2-12 |
| A-01 to A-04 | Menu group Academic setup | V2-06 |

---

## History: proposal of 2026-12-12

Replaced by the roadmap above. It is kept as a record and authorizes nothing.

### Status before D-038

The owner accepted Batch 01B as development-complete for the verified scoped workflows. [Engineering handoff](BATCH_01B_ENGINEERING_HANDOFF.md) is complete. Operational acceptance is pending institutional evidence and release decisions. Broader product implementation is on hold, implementation ownership awaits the project owner's decision, and production deployment is unauthorized.

The milestones and estimates below describe the historical proposal. They do not activate work, set a schedule, or supersede the freeze.

Keep the PHP/MariaDB application and migrate it in usable, tested slices. Finish the scoped authority and Parent workflow first. Prepare shared frontend foundations alongside backend work once Claude delivers an approved versioned handoff. No milestone is authorized by this document.

### Milestones

| Milestone | Dependencies | Deliverables and acceptance | Active engineering |
| --- | --- | --- | ---: |
| 1. Finish Batch 01B | Owner approves the bounded scope and resolves authoritative grant issuance, enrollment evidence, legacy relationship treatment and provisioned credentials. Migration 010 already applied locally. | Implement scoped certification, current placement, independently verified Parent links and password writers. Reopen only verified paths. One synthetic integration and rollback report. [Detailed exit criteria](BATCH_01B_COMPLETION_PLAN.md) | 3–5 weeks |
| 2. Release-scope backend and data integrity | Scope and privacy decisions, T-O-11 grouped contract review for dashboard/attendance, metadata-only schema evidence or agreed clean migration path. | Extend C-04 to every enabled portal action, scope Admin/district, Teacher roster and Student/Parent reads, migrate remaining guards, CSRF and logout, close activation/rate-limit/OTP/webhook risks, reconcile scheduling and attendance, fix dashboard metrics and notification retry behavior. Acceptance includes two-school and two-district negative tests, consistent records under retry, scoped exports and simulated/disabled notifications. | 4–7 weeks |
| 3. Shared code design system | Claude's approved handoff for the components used, T-DS-08 or an approved equivalent for the slice, runtime dependencies and baseline references. Can overlap milestone 2. | Token mapping, reusable PHP partials, same-origin assets, application shell, forms/tables/feedback and responsive navigation. Verify representative content on phone/tablet/desktop, keyboard/focus, contrast and semantic structures. Isolated shell can use fixtures before live route wiring. | 1–2 weeks |
| 4. Two working pilot journeys | Milestones 2–3 for the affected routes, approved Principal Dashboard and Teacher Attendance frames, contract and handoff for each. | Scoped Principal Dashboard and Teacher Attendance. D-030 statuses and actions, accessible long-list saving, no duplicate marks or notifications, real loading/empty/error states. Responsive and visual comparison to approved frames plus positive and negative end-to-end checks. | 2–4 weeks |
| 5. Remaining five-portal delivery and entry flows | Per-slice security and data contracts, approved screens/navigation per role, shared components from 3, lessons from the pilots. | Parent verified child views, Student own-record views, Teacher remainder, Principal operational screens, Administrator scoped configuration, and release-scope public/authentication flows. Each wave has responsive coverage, keyboard and screen-reader checks, role/record tests and Claude design QA. Defer unsupported placeholders unless approved as requirements. | 5–9 weeks |
| 6. Integrated acceptance and release rehearsal | Enabled scope agreed, all relevant P0s closed or affected routes inaccessible, approved staging and operational access, owner rotation and repository decisions. | Full role journey and misuse regression, deployment and DB rehearsal with synthetic data, backups and restore evidence, secrets and environment checks, dependency and asset review, accessibility/visual QA, monitoring/audit runbook and controlled release plan. Authorize production separately. | 2–4 weeks |

Proposed rollout within milestones 4–5: pilots first, then shared authentication and Parent/Student reads when their record checks are ready, then Teacher and Principal operational workflows and Administrator tools. Public marketing content is sized only as an agreed release-scope refresh. Launch can omit unsupported or unsafe surfaces if they are inaccessible and clearly excluded from the owner-approved release scope.

### Effort and elapsed time

| Workstream | Net active implementation |
| --- | ---: |
| Remaining Batch 01B | 3–5 engineer-weeks |
| Additional backend engineering after Batch 01B | 4–7 engineer-weeks |
| Design system integration into PHP/CSS/JS | 1–2 engineer-weeks |
| Frontend screen implementation, pilots and portal waves | 7–13 engineer-weeks |
| Integrated testing and release rehearsal | 2–4 engineer-weeks |
| **Total from current state to production-ready release candidate** | **17–31 engineer-weeks** |

One effective full-time engineering lane, synthetic testing, no platform rewrite, supported core workflows, routine turnaround on decisions and a design lane running in parallel. Feature work includes its local tests. Integrated testing is the final cross-workflow phase. Design effort and owner operations are excluded from engineering totals. Under these assumptions, budget **21–38 elapsed weeks after approval**, allowing for integration, review and handoff waits. More scope or extended waits move the window. Production go-live requires a separate operational decision.

No calendar commitment yet. Missing inputs include the release screen count and public-site scope, verified environment and metadata path, district provisioner and historical-access policies, actual team capacity, design handoff dates, and whether staging and operations are staffed. Reforecast after Batch 01B and the two pilots using observed cycle times. Do not sum design-export work or count proposals as completed screens.

### Parallel work with Claude

After authorization, engineering can advance the school grant model, scoped SQL and guards, enrollment and password writers, fixture reliability, notification simulation, attendance data integrity and contracts while Claude continues design. Engineering can also inventory compatible assets and prepare test harnesses independently. Claude owns all visual decisions, Figma changes, design QA and handoff artifacts.

For frontend implementation of each slice require approved Figma frames and navigation, source component/variable mapping and checked token export, assets and fonts, breakpoints and density rules, keyboard/focus expectations, states and copy, interaction notes and authorized data contracts. Shell components can be built with fixtures as soon as their handoff is approved. Wire real workflows only after their backend and auth gates pass. Use smaller approved handoffs where ready. Keep provisional or blocked pages behind development isolation.

### One approval per delivery milestone

Approve one scope brief containing allowed changes and environments, explicit product decisions, dependencies, acceptance checks, rollback boundaries and the completion gate. The engineer then makes routine schema/index choices within the approved model, implementation details, regression fixes, safe retries and docs updates without stopping for routine approval. Keep a shared decision record with evidence. Report substantial findings while continuing authorized independent work.

Stop on a significant business policy decision, irreversible change, major architecture change, production impact, unresolved security/privacy blocker for the affected work, or completion of the approved milestone. Batch authorization does not authorize production writes, history rewrites, new external services or access outside its approved boundaries. Preserve control and review gates. Request related product decisions together at the start rather than serially per change.

[Engineering status](ENGINEERING_STATUS.md) · [Batch 01B completion plan](BATCH_01B_COMPLETION_PLAN.md) · [Design handoff](../design-system/CODEX_HANDOFF.md)

The owner accepted this roadmap. The [AI-assisted execution supplement](BATCH_01B_SCOPED_EXECUTION.md#ai-assisted-execution-roadmap) records the revised sequence and current implementation evidence.
