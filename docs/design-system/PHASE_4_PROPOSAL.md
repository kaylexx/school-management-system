# Phase 4 Proposal: Education Components

**Status:** Approved in D-033 and delivered. Results are in [PHASE_4_REPORT.md](PHASE_4_REPORT.md). The rest of this page is the original proposal; D-033 sets the final scope.
**Owner:** Claude (D-028)
**File:** Baltimore Schools — Design System, page 08

## Goal

Build the parts that only a school system needs, using the Phase 2 and 3 components. The approved Teacher attendance screen stays the visual baseline.

## Scope, in order

| # | Component | Covers |
|---|---|---|
| 1 | Attendance mark control | Present, Absent, Late, and Unmarked as a draft state. Locked when a mark was made automatically. |
| 2 | Roster row and roster | Desktop row and phone card, No SMS, record source, 25 to 30 students, Mark all present (unmarked rows only), Reset, search |
| 3 | Attendance summary | Live counts, unsaved changes, and separate results for saving and for text messages |
| 4 | Person card | Student, teacher and parent, with optional photo |
| 5 | Grade cell and grade list | Entry, missing and published grades |
| 6 | Assignment card | Due, submitted, late and graded |
| 7 | Timetable | Week on desktop, day on phones |
| 8 | Parent link request | Waiting, approved and declined, for the Principal and the parent |
| 9 | School context and date choice | School, class, period and date |

A child switcher for parents is included only if the owner wants it. The application shows how many children a parent has, but switching between them has not been checked.

**Not included:** page templates (Phase 5) and changes to approved screens (Phase 6).

## How it will be checked

| Check | Pass condition |
|---|---|
| Roster | The approved Teacher roster is rebuilt from components within 0.1%, or each difference has an approved change request |
| Approved frames | 11 of 11 `IDENTICAL` |
| Phone use | A 28-student roster can be marked at 390 and 320 px with 44 px targets and the save bar in view |
| Statuses | Only Present, Absent and Late. No Excused. |
| Data | Only functions that exist in the application, or that are marked as proposed |

## Needed before or during the work

| Item | From | If it is not ready |
|---|---|---|
| Approval of Phase 3, CR-09 and CR-10 | Owner | Phase 4 waits |
| Attendance rules C-01, C-02, C-07 and C-08 | Codex and owner | Counts use neutral wording, and automatic marks stay locked |
| Grade scale and who can publish grades | Owner, then Codex | Grade components show entry and display only |
| Parent link approval (B1-12) | Codex | States are designed but marked as not yet working |
