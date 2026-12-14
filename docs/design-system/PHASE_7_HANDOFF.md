# Phase 7: Screen Designs and Developer Handoff

**Date:** 2026-12-14. **From:** Claude. **For:** Codex, with the decisions for the owner at the end.

> **Approved by the owner on 2026-12-14 (D-036).** To build, use the [final handoff](V2_FINAL_HANDOFF.md). The whole design is frozen (D-037). The columns "Today" and "Needs from Codex", the build order and the findings below describe the code as it was before Codex closed several old pages the same day.

All 47 screens in the [inventory](NAVIGATION_INVENTORY.md) are designed in the [product file](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o). Nothing here is built yet, and the prototype page is empty: interactions are described in the notes, not clickable.

## How to read a screen

Each screen is one section in Figma with:

- a desktop frame (1440) and a phone frame (390), and a second pair where the screen has a detail page;
- **What people can do**: every action, what happens, and whether it exists today;
- **States**: the loading, empty, error and no-access states that apply;
- **Dialogs and panels**, and accessibility notes.

Widths of 1280 and 768 follow the [page templates](PHASE_5_REPORT.md), which include those sizes. The dashboard and attendance screens also have approved frames at 1280 and 768 ([Phase 6](PHASE_6_REPORT.md)).

| Word used | Meaning |
|---|---|
| **Design approved** | The look was approved earlier. The screen adds the approved navigation and rules. |
| **Works today** | The page exists and does its main job, mostly from reading code. Not every part was tested. |
| **Needs fixes** | The page exists but has a fault, a missing action or sample content |
| **Closed for now** | The page is blocked or must show a notice until real data exists |
| **Proposed** | There is no working page or function. Do not build it before it is approved. |

Inside a screen, single actions can also be marked Proposed. Those marks count more than the status of the page.

## Count

| Portal | Screens designed | Layouts |
|---|---|---|
| [Principal](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-5) | 11 of 11 | 28 |
| [Teacher](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-6) | 10 of 10 | 25 |
| [Parent](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-8) | 8 of 8 | 22 |
| [Student](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-7) | 7 of 7 | 16 |
| [Administrator](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-9) | 4 of 4 | 12 |
| [Sign in and registration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-10) | 7 of 7 | 20 |
| **Total** | **47 of 47** | **123** |

By status: design approved 2, needs fixes 19, closed for now 4, works today 21, proposed 1.

## Suggested build order

1. **Shared frame:** sidebar, top bar, page header, state panels. Use the [tokens](tokens/bs2-tokens.css) and [component contracts](COMPONENT_API.md).
2. **Principal dashboard:** fix the [pilot QA items](PRINCIPAL_DASHBOARD_DESIGN_QA.md), then P-01.
3. **Teacher day:** T-01, T-02, T-07, T-06. This is one complete workflow from overview to saved attendance.
4. **Teacher grading:** T-05, T-04.
5. **Principal follow-up:** P-03, P-04, then P-07 to P-09 as their access checks are finished.
6. **Sign in and registration**, then Parent and Student. These are mostly read-only pages.
7. **Administrator.**

## Screens

### Principal

| Screen | Today | Page in `portal/` | Frames | Preview | Needs from Codex |
|---|---|---|---|---|---|
| [P-01 Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-8197) | Design approved | `principal/index.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-8198), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-9065) | [png](previews/phase-7/P-01.png) | C-01 to C-03 for real figures; CD-04 |
| [P-02 Analytics](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30124) | Needs fixes | `principal/analytics.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30125), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30965) | [png](previews/phase-7/P-02.png) | G-1 grading scale; average filter; BL-04 |
| [P-03 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-11373) | Needs fixes | `principal/attendance.php`, `attendance_reporting.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-11374), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-12361) | [png](previews/phase-7/P-03.png) | Grade and class filters; lesson detail; C-07 |
| [P-04 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-3599) | Needs fixes | `principal/schedule.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-3600), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-4357) | [png](previews/phase-7/P-04.png) | UD-01; S-3 clash check; shared rooms (policy) |
| [P-05 Communications](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5052) | Needs fixes | `principal/communications.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5053), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5717) | [png](previews/phase-7/P-05.png) | UD-06 counts; M-3 history; M-5 sending |
| [P-06 Reports](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-13190) | Needs fixes | `principal/reports.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-13191), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-14009) | [png](previews/phase-7/P-06.png) | Report table; downloads stay hidden |
| [P-07 Students](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-31560) | Needs fixes | `principal/students.php` (closed), `student_directory.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-31561), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-32645), [Record 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-32859), [Record 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-33344) | [png](previews/phase-7/P-07.png) | B1-09; filters; UD-01 class change |
| [P-08 Teachers](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-11627) | Closed for now | `principal/teachers.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-11628), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-12484), [Record 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-12639), [Record 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13344) | [png](previews/phase-7/P-08.png) | B1-09; invite from this page; turn off account |
| [P-09 Parents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13935) | Closed for now | `principal/parents.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13936), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-14563), [Families 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-14836), [Families 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15467) | [png](previews/phase-7/P-09.png) | B1-12; approve, decline and remove a link |
| [P-10 Administration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15877) | Needs fixes | `principal/administration.php`, `staff_account.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15878), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-16758) | [png](previews/phase-7/P-10.png) | Role check on invitations; turn off account; rooms (policy) |
| [P-11 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-22953) | Needs fixes | `principal/profile.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-22954), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-23411) | [png](previews/phase-7/P-11.png) | CD-01: the page fails to load |

### Teacher

| Screen | Today | Page in `portal/` | Frames | Preview | Needs from Codex |
|---|---|---|---|---|---|
| [T-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-17305) | Works today | `teacher/index.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-17306), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-18238) | [png](previews/phase-7/T-01.png) | C-05 to open the right lesson |
| [T-02 Take attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-13104) | Design approved | `teacher/attendance.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-13105), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-15703) | [png](previews/phase-7/T-02.png) | C-05, C-06, UD-02; fill unmarked only (D-030); CD-03 |
| [T-03 Auto-absence](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-16797) | Needs fixes | `teacher/auto_absence.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-16798), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-17632) | [png](previews/phase-7/T-03.png) | Confirmation before writing and texting; CD-03 |
| [T-04 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-18157) | Needs fixes | `teacher/grades.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-18158), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-20185), [Results 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-20514), [Results 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-21488) | [png](previews/phase-7/T-04.png) | G-3 save a whole class; G-1 |
| [T-05 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-8566) | Needs fixes | `teacher/assignments.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-8567), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10125) | [png](previews/phase-7/T-05.png) | G-2: creating an assignment fails |
| [T-06 Roster](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10675) | Works today | `teacher/students.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10676), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-11773), [Record 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-11956), [Record 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12512) | [png](previews/phase-7/T-06.png) | Message form sends nothing; class filter |
| [T-07 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-8364) | Works today | `teacher/schedule.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-8365), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9022) | [png](previews/phase-7/T-07.png) | None for the basic page |
| [T-08 Messages](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9371) | Needs fixes | `teacher/messages.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9372), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9902), [Conversation 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10083) | [png](previews/phase-7/T-08.png) | M-3 history; first message to a family |
| [T-09 Reports](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10479) | Needs fixes | `teacher/reports.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10480), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-11375) | [png](previews/phase-7/T-09.png) | Fixed example classes; placeholder content |
| [T-10 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12073) | Needs fixes | `teacher/profile.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12074), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12626) | [png](previews/phase-7/T-10.png) | Placeholder content |

### Parent

| Screen | Today | Page in `portal/` | Frames | Preview | Needs from Codex |
|---|---|---|---|---|---|
| [F-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12988) | Needs fixes | `parent/index.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12989), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-13593), [First visit 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-13923), [First visit 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14371) | [png](previews/phase-7/F-01.png) | C-04 choose a child; request status |
| [F-02 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14844) | Works today | `parent/attendance.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14845), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-15773) | [png](previews/phase-7/F-02.png) | Choosing a week |
| [F-03 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-16479) | Works today | `parent/grades.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-16480), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17423) | [png](previews/phase-7/F-03.png) | G-1 |
| [F-04 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17944) | Works today | `parent/assignments.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17945), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-18690) | [png](previews/phase-7/F-04.png) | None for the basic page |
| [F-05 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-2699) | Works today | `parent/schedule.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-2700), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-3686) | [png](previews/phase-7/F-05.png) | None for the basic page |
| [F-06 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4019) | Closed for now | `parent/documents.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4020), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4254), [Proposed 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4309), [Proposed 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4808) | [png](previews/phase-7/F-06.png) | Replace the sample documents with the notice |
| [F-07 Messages](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4996) | Closed for now | `parent/messages.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4997), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-5231), [Proposed 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-5286), [Proposed 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-5764) | [png](previews/phase-7/F-07.png) | Replace the sample messages with the notice; message rules (policy) |
| [F-08 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6173) | Works today | `parent/profile.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6174), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6962) | [png](previews/phase-7/F-08.png) | Does sending follow the text message choices? |

### Student

| Screen | Today | Page in `portal/` | Frames | Preview | Needs from Codex |
|---|---|---|---|---|---|
| [S-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-22584) | Works today | `student/index.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-22585), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23182) | [png](previews/phase-7/S-01.png) | None for the basic page |
| [S-02 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23605) | Works today | `student/grades.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23606), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-24544) | [png](previews/phase-7/S-02.png) | G-1 |
| [S-03 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25065) | Works today | `student/attendance.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25066), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25969) | [png](previews/phase-7/S-03.png) | Choosing a week |
| [S-04 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-26638) | Works today | `student/assignments.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-26639), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27379) | [png](previews/phase-7/S-04.png) | None for the basic page |
| [S-05 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27685) | Needs fixes | `student/schedule.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27686), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28338) | [png](previews/phase-7/S-05.png) | S-1: sample lessons |
| [S-06 Courses](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28605) | Works today | `student/courses.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28606), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-29264), [Course 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-29382), [Course 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30147) | [png](previews/phase-7/S-06.png) | A course opens in a pop-up today |
| [S-07 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30587) | Works today | `student/profile.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30588), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-31137) | [png](previews/phase-7/S-07.png) | Names and email become read only |

### Administrator

| Screen | Today | Page in `portal/` | Frames | Preview | Needs from Codex |
|---|---|---|---|---|---|
| [A-01 Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-7710) | Needs fixes | `admin/index.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-7711), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8272) | [png](previews/phase-7/A-01.png) | BL-03: wrong figures |
| [A-02 Users](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8643) | Needs fixes | `admin/user.php`, `staff_account.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8644), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-9864), [User 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-10088), [User 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-10507) | [png](previews/phase-7/A-02.png) | Invite form; filters; turn off instead of delete |
| [A-03 Schools](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11062) | Works today | `admin/school.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11063), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11713), [Grading scale, proposed 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11842), [Grading scale, proposed 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-12690) | [png](previews/phase-7/A-03.png) | Principal authority check; grading scale (policy) |
| [A-04 Change password](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13247) | Proposed | No working page | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13248), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13617) | [png](previews/phase-7/A-04.png) | New page |

### Sign in and registration

| Screen | Today | Page in `portal/` | Frames | Preview | Needs from Codex |
|---|---|---|---|---|---|
| [U-01 Sign in](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13900) | Works today | `login.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13901), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13974), [Refused](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14047) | [png](previews/phase-7/U-01.png) | One message for every refusal (confirm B1-10) |
| [U-02 Create a parent account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14238) | Works today | `parent_register.php`, `register_handler.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14243), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14379) | [png](previews/phase-7/U-02.png) | Password length; same answer for unknown student IDs |
| [U-03 Create a student account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14605) | Needs fixes | `student_enroll.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14610), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14752) | [png](previews/phase-7/U-03.png) | Remove medical information and address; UD-01 |
| [U-04 Email confirmed](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14980) | Works today | `verify_email.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14981), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15021), [Link fails 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15061), [Link fails 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15110) | [png](previews/phase-7/U-04.png) | Opening the link twice |
| [U-05 Check your email](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15227) | Works today | `verify_otp.php`, `resend_otp.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15228), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15289), [Wrong code](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15350) | [png](previews/phase-7/U-05.png) | Waiting time before a new code |
| [U-06 Activate staff account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15482) | Works today | `staff_activate.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15483), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15550) | [png](previews/phase-7/U-06.png) | Styling; fill in the code from the link |
| [U-07 Staff account recovery](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15703) | Works today | `staff_recover.php` | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15704), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15756), [Step 2 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15808), [Step 2 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15875) | [png](previews/phase-7/U-07.png) | Split into two pages |

## Findings in the current code

Found by reading code on 2026-12-14. None of them was run. No application file was changed.

| ID | Finding | Why it matters for the design |
|---|---|---|
| D7-1 | Saving Teacher attendance and running Auto-absence both call the absence notification, so families of absent students get a text message. It is simulated in the test environment. | T-02 and T-03 say this before the teacher saves. An earlier library note said the opposite and is corrected. |
| D7-2 | The message form in `teacher/students.php` reports success but sends nothing | T-06 and T-08 must not show "sent" before the server confirms it |
| D7-3 | `admin/changepassword.php` is an upload form for questions and textbooks, not a password page | A-04 is a new page |
| D7-4 | Parent registration accepts 6-character passwords on the server (`register_handler.php`). Staff need 8 to 72. | The design uses 8 to 72 everywhere |
| D7-5 | Student enrolment asks for medical information and an address | Both are left out of U-03. Keeping them would need a privacy decision. |
| D7-6 | Parents can choose notifications. It is not clear whether sending follows the choice. | F-08 shows the choices. Please confirm. |
| D7-7 | `teacher/reports.php` lists fixed example classes | T-09 needs the teacher's own classes |

## Waiting for owner confirmation

These are drawn as proposals (D-035). They do not block the other screens.

| Policy | Where it is drawn |
|---|---|
| Grading scales are set by authorized school or district administration | A-03 Grading scale; read only in P-02 and P-10 |
| Principals change only what their verified authority allows | P-10 |
| Shared rooms need scheduling permission and a clash check | P-04, P-10 |
| How long messages are kept and who can read them | P-05, F-07 |
| No direct messages to students in the first release | Left out of every screen |

## Not done

- 1280 and 768 frames for each of the 45 new screens. The templates define them.
- Clickable prototypes.
- The six Administrator setup pages (on hold, D-005) and the public website (scope not decided).
- Online account recovery for parents and students. U-07 covers staff only.
- Keyboard, screen-reader and zoom tests. These need working code.
