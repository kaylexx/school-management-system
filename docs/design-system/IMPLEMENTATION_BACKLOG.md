# Implementation Backlog: Version 2.0

**Date:** 2026-12-14. **Status:** recorded, **not assigned and not started**. The project owner will give a separate implementation assignment (DR-01).

These items stayed open when the design closed (D-037). They do not change the approved design. Version 3.0 ideas are in a [separate list](V3_DESIGN_BACKLOG.md).

| When | Meaning |
|---|---|
| With the screen | Part of building that screen |
| Before release | The release cannot go out without it |

## 1. Corrections to the previews

| ID | Item | Screen | When |
|---|---|---|---|
| IB-01 | Show "No SMS" under the name of the student it is about | T-02 | With the screen |
| IB-02 | Keep the save bar visible at the bottom, without covering the row with the focus | T-02 | With the screen |
| IB-03 | Search, Mark all present and Reset at least 44 px high on phones | T-02 | With the screen |
| IB-04 | Use library icons and fields, and hide decorative icons from screen readers | T-02 | With the screen |
| IB-05 | Remove "Fictional data", and use the approved menu groups and links | P-01, T-02 | With the screen |

Details: [Take attendance QA](TEACHER_ATTENDANCE_DESIGN_QA.md), [Principal QA](PRINCIPAL_DASHBOARD_DESIGN_QA.md).

## 2. Tests that need working code

| ID | Test | Scope | When |
|---|---|---|---|
| IB-10 | Keyboard: order, visible focus, dialogs, menu | Every screen | With the screen |
| IB-11 | Screen readers: NVDA and VoiceOver | T-02, U-01 to U-03, F-01, W-01 at least | Before release |
| IB-12 | 200% text size, 320 px width, forced colors, reduced motion | Every screen | With the screen |
| IB-13 | Browsers: current Chrome, Edge, Firefox and Safari, also on iOS and Android | Every released screen. Only Chromium was used until now. | Before release |
| IB-14 | Visual comparison with the approved pictures | P-01 and T-02 have baselines. Compare the other screens with their Figma frames. | With the screen |
| IB-15 | Contrast on the real photos | W-01 | Before release |
| IB-16 | Long names, empty lists, rosters of 30, and real amounts of data | Lists and tables | With the screen |
| IB-17 | Loading speed of fonts and photos on a phone connection | W-01, U-01 | Before release |

The criteria are in the [final handoff](V2_FINAL_HANDOFF.md#accessibility-acceptance-criteria).

## 3. Services and data

Codex's [engineering handoff](../engineering/BATCH_01B_ENGINEERING_HANDOFF.md) is the source for the services that exist, their rules and the missing school data. Missing for the approved screens:

| ID | Missing | Screens |
|---|---|---|
| IB-20 | Reviewed lessons, class lists, calendar and reporting periods from the schools | P-01, P-03, T-01, T-02, T-07 |
| IB-21 | Student record page; teacher list; parent list; list of link requests with names | P-07, P-08, P-09 |
| IB-22 | Class list outside a lesson | T-06 |
| IB-23 | Account details and password change for each role | P-11, T-10, S-07, A-04 |
| IB-24 | Saving the grades of a whole class; refusing a score above the maximum (G-3, G-4) | T-04 |
| IB-25 | Creating and changing assignments (G-2) | T-05 |
| IB-26 | School-wide grade figures; class reports; list of reports | P-02, T-09, P-06 |
| IB-27 | Released summaries, attendance, work and timetable for families and students | F-01 to F-05, S-01 to S-06 |
| IB-28 | User list with filters; turning off an account instead of deleting it | A-02, P-08 |
| IB-29 | Storage for school years, terms and days without lessons | A-05 |
| IB-30 | School, grade and year for a class; school and status for a subject; reviewed access for teachers | A-06, A-07 |
| IB-31 | Timetable editing with a clash check for teacher, class and room (UD-01, S-2, S-3) | P-04 |
| IB-32 | Real sending, delivery results and history of messages (T-E-38, M-1 to M-5) | P-05, T-08, F-07 |
| IB-33 | One password rule of 8 to 72 characters on every page | U-02, U-03 |

## 4. Known defects in the old pages

These are recorded where they were found. Building the new screen on a new service should replace the old page instead of repairing it.

| ID | Defect | Recorded in |
|---|---|---|
| IB-40 | Principal and Administration pages cannot read the user details (CD-01, CD-02) | [database README](../../database/README.md) |
| IB-41 | Correcting an automatic absence fails; the absence count is one too high (CD-03, CD-05) | Same |
| IB-42 | Wrong totals for teachers and parents (CD-04, BL-05), and a fixed 53% for administrators (BL-03) | Same, and [browser baseline](../engineering/AUTHENTICATED_BROWSER_BASELINE.md) |
| IB-43 | The message form on the old roster page says "sent" but sends nothing (D7-2) | [Phase 7 handoff](PHASE_7_HANDOFF.md#findings-in-the-current-code) |
| IB-44 | Made-up or placeholder content in the old timetable of students, reports and messages (S-1, D7-7, M-1) | Same, and [Phase 4 report](PHASE_4_REPORT.md) |
| IB-45 | Three different grading scales (G-1) | [Phase 4 report](PHASE_4_REPORT.md) |
| IB-46 | Enrollment asks for health information and an address (D7-5) | [Phase 7 handoff](PHASE_7_HANDOFF.md#findings-in-the-current-code) |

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

All 24 are in the [decision register](DECISION_REGISTER.md). DR-01 stops all building. DR-02 to DR-12 stop only the screens named with them, and DR-13 to DR-19 are needed before production. Approval of the design did not answer them.
