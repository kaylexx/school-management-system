# Implementation Backlog: Version 2.0

**Date:** 2026-12-14. **Status:** planned, **not started**. Claude builds and Codex reviews (D-038). Each batch starts after the owner authorizes it.

These items stayed open when the design closed (D-037), or were added with D-039 to D-042. They do not change the approved design. The order, rules and tests are in the [roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md). Version 3.0 ideas are in a [separate list](V3_DESIGN_BACKLOG.md).

| When | Meaning |
|---|---|
| With the screen | Part of building that screen |
| Before release | The release cannot go out without it |

## 1. Corrections to the previews

| ID | Item | Screen | When | Batch |
|---|---|---|---|---|
| IB-01 | Show "No SMS" under the name of the student it is about | T-02 | With the screen | V2-04 |
| IB-02 | Keep the save bar visible at the bottom, without covering the row with the focus | T-02 | With the screen | V2-04 |
| IB-03 | Search, Mark all present and Reset at least 44 px high on phones | T-02 | With the screen | V2-04 |
| IB-04 | Use library icons and fields, and hide decorative icons from screen readers | T-02 | With the screen | V2-04 |
| IB-05 | Remove "Fictional data", and use the approved menu groups and links | P-01, T-02 | With the screen | V2-04, V2-05 |

Details: [Take attendance QA](TEACHER_ATTENDANCE_DESIGN_QA.md), [Principal QA](PRINCIPAL_DASHBOARD_DESIGN_QA.md).

## 2. Tests that need working code

| ID | Test | Scope | When | Batch |
|---|---|---|---|---|
| IB-10 | Keyboard: order, visible focus, dialogs, menu | Every screen | With the screen | Every batch |
| IB-11 | Screen readers: NVDA and VoiceOver | T-02, U-01 to U-03, F-01, W-01 at least | Before release | V2-04, V2-09, V2-17 |
| IB-12 | 200% text size, 320 px width, forced colors, reduced motion | Every screen | With the screen | Every batch |
| IB-13 | Browsers: current Chrome, Edge, Firefox and Safari, also on iOS and Android | Every released screen. Only Chromium was used until now. | Before release | V2-17 |
| IB-14 | Visual comparison with the approved pictures | P-01 and T-02 have baselines. Compare the other screens with their Figma frames. | With the screen | Every batch |
| IB-15 | Contrast on the real photos | W-01 | Before release | V2-03, V2-18 |
| IB-16 | Long names, empty lists, rosters of 30, and real amounts of data | Lists and tables | With the screen | Every batch |
| IB-17 | Loading speed of fonts and photos on a phone connection | W-01, U-01 | Before release | V2-03 |

The criteria are in the [final handoff](V2_FINAL_HANDOFF.md#accessibility-acceptance-criteria).

## 3. Services and data

Codex's [engineering handoff](../engineering/BATCH_01B_ENGINEERING_HANDOFF.md) is the source for the services that exist, their rules and the missing school data. Missing for the approved screens:

| ID | Missing | Screens | Batch |
|---|---|---|---|
| IB-20 | Reviewed lessons, class lists, calendar and reporting periods from the schools | P-01, P-03, T-01, T-02, T-07 | V2-16 |
| IB-21 | Student record page; teacher list; parent list; list of link requests with names | P-07, P-08, P-09 | V2-05, V2-09 |
| IB-22 | Class list outside a lesson | T-06 | V2-04 |
| IB-23 | Account details and password change for each role | P-11, T-10, S-07, A-04 | V2-04, V2-05, V2-07, V2-09, V2-10 |
| IB-24 | Saving the grades of a whole class; refusing a score above the maximum (G-3, G-4) | T-04 | V2-13 |
| IB-25 | Creating and changing assignments (G-2) | T-05 | V2-13 |
| IB-26 | School-wide grade figures; class reports; list of reports | P-02, T-09, P-06 | V2-14 |
| IB-27 | Released summaries, attendance, work and timetable for families and students | F-01 to F-05, S-01 to S-06 | V2-09, V2-10, V2-13, V2-14 |
| IB-28 | User list with filters; turning off an account instead of deleting it | A-02, P-08 | V2-07 |
| IB-29 | Storage for school years, terms and days without lessons | A-05 | V2-06 |
| IB-30 | School, grade and year for a class; school and status for a subject; reviewed access for teachers | A-06, A-07 | V2-06, V2-08 |
| IB-31 | Timetable editing with a clash check for teacher, class and room (UD-01, S-2, S-3) | P-04 | V2-08 |
| IB-32 | Real sending, delivery results and history of messages (T-E-38, M-1 to M-5) | P-05, T-08, F-07 | V2-15 |
| IB-33 | One password rule of 8 to 72 characters on every page | U-02, U-03 | V2-02 |

Added with the decisions of 2026-12-14 (D-039 to D-042). The screens of these services are designed and wait for approval, see the [additions](V2_ADDITIONS.md):

| ID | Missing | Screens | Decision | Batch |
|---|---|---|---|---|
| IB-34 | Registration without health information and without a required address | U-03 | DR-12 | V2-02 |
| IB-35 | A changed email must be confirmed again before it counts as confirmed. Needed before recovery for families. | F-08, S-07 | DR-21 | V2-02 |
| IB-36 | Requests for a correction of a final mark: ask, take back, decide, history | T-02, P-03 | DR-18 | V2-05 |
| IB-37 | Grading scale versions for each school year, with exceptions for a school | A-03 | DR-02 | V2-06 |
| IB-38 | District calendar with exceptions for a school | A-05 | DR-11 | V2-06 |
| IB-39 | Confirmed contact details of schools and district | A-03, W-01, W-02 | DR-14 | V2-03, V2-06 |
| IB-60 | Assignments of teachers by the principal, with dates | P-08 | DR-10 | V2-08 |
| IB-61 | Shared room with reason, period and check of places | P-04 | DR-08 | V2-08 |
| IB-62 | Release of final attendance and of the timetable to families | F-02, F-05, S-03, S-05 | DR-09 | V2-08, V2-09 |
| IB-63 | Online recovery for parents and students, and recorded help by the school | U-01, U-07, W-02, P-07, P-09, A-02 | DR-16, DR-21 | V2-11 |
| IB-64 | Documents: storage outside the public folders, upload check, versions, withdrawal, checked download, access log | S-08, F-06, T-11, P-12, A-08 | DR-24, DR-25 | V2-12 |
| IB-65 | Preparing and sending reports for a class, returning a subject, publishing many, taking back, report page | T-09, P-06, S-08, F-06 | DR-06 | V2-14 |
| IB-66 | Message queue: 30 minutes, checks before sending, no duplicates | T-02, P-05 | DR-05 | V2-15 |
| IB-67 | Suggested absences that a teacher confirms | T-03 | DR-07 | V2-15 |
| IB-68 | Reviewer access with reason, retention, archive, legal hold | P-05, T-08, F-07 | DR-03, DR-04 | V2-15 |
| IB-69 | Announcements that students can read, with an end date | P-05, S-01 | DR-20 | V2-15 |
| IB-70 | Documents: teacher drafts, review by the principal, audience and visibility, one access check for lists and files | T-11, P-12, S-08, F-06 | DR-25 | V2-12 |
| IB-71 | Documents: district documents and rules (types, size, who may prepare) as settings | A-08 | DR-25 | V2-12 |
| IB-72 | Family record: linked children, decisions and account of one family | P-09 | DR-16 | V2-09 |
| IB-73 | Account record of a parent or student for administrators, without student records | A-02 | DR-16 | V2-07 |
| IB-74 | One page for a lesson with marks, requests and history for the principal | P-03 | DR-18 | V2-05 |

## 4. Known defects in the old pages

These are recorded where they were found. Building the new screen on a new service should replace the old page instead of repairing it.

| ID | Defect | Recorded in | Batch |
|---|---|---|---|
| IB-40 | Principal and Administration pages cannot read the user details (CD-01, CD-02) | [database README](../../database/README.md) | V2-05, V2-07 |
| IB-41 | Correcting an automatic absence fails; the absence count is one too high (CD-03, CD-05) | Same | V2-05, V2-15 |
| IB-42 | Wrong totals for teachers and parents (CD-04, BL-05), and a fixed 53% for administrators (BL-03) | Same, and [browser baseline](../engineering/AUTHENTICATED_BROWSER_BASELINE.md) | V2-05, V2-07 |
| IB-43 | The message form on the old roster page says "sent" but sends nothing (D7-2) | [Phase 7 handoff](PHASE_7_HANDOFF.md#findings-in-the-current-code) | V2-04 |
| IB-44 | Made-up or placeholder content in the old timetable of students, reports and messages (S-1, D7-7, M-1) | Same, and [Phase 4 report](PHASE_4_REPORT.md) | V2-10, V2-14, V2-15 |
| IB-45 | Three different grading scales (G-1) | [Phase 4 report](PHASE_4_REPORT.md) | V2-13 |
| IB-46 | Enrollment asks for health information and an address (D7-5) | [Phase 7 handoff](PHASE_7_HANDOFF.md#findings-in-the-current-code) | V2-02 |
| IB-47 | The parent account page shows sample data and says “saved”, but saves nothing. Message choices do not exist as data. Found while reading the code on 2026-12-14. | This list | V2-09 |

Security work is tracked by engineering and is not repeated here.

## 5. Content and legal text for the public website

| ID | Item | Decision | When |
|---|---|---|---|
| IB-50 | Replace all 9 AI photos with real ones that have written permission | DR-15 | Before release |
| IB-51 | Real phone number, email and office hours. Leave out what is not supplied. | DR-14 | Before release |
| IB-52 | Privacy notice: complete and checked by a lawyer or the district | DR-13 | Before registration opens |
| IB-53 | Terms of use: the same. U-02 asks parents to agree to them. | DR-13 | Before registration opens |
| IB-54 | Accessibility page: real test results and a contact | IB-11 to IB-13 | Before release |
| IB-55 | Check every statement on the homepage against what works in production. Remove the ones that do not. | List in the [W-01 specification](SCREEN_SPECIFICATIONS.md#w-01-homepage) | Before release |
| IB-56 | How the school office helps families who forgot a password | DR-16 | Before release |

## 6. Decisions of the institution

All product rules are decided (D-038 to D-041). The [decision register](DECISION_REGISTER.md) lists what the institution must still supply. An approved rule does not complete any of those points.
