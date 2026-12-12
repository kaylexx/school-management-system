# Attendance Scope Findings (D-E)

**Status:** Findings and recommendation for owner decision. Nothing here is implemented or shown as confirmed functionality.
**Date:** 2026-12-12. **Author:** Claude.

The owner asked for a review of product requirements, legacy behaviour and engineering contracts before any attendance status or bulk operation is added to the design system.

## 1. Verified findings

| # | Finding | Evidence |
|---|---|---|
| F1 | Attendance has exactly three statuses: present, absent, late. | `attendance.status enum('present','absent','late')` in `database/migrations/001_*` (line 25); three buttons in `portal/teacher/attendance.php` |
| F2 | **"Excused" does not exist** as an attendance status anywhere: not in the schema, the UI, the reports or the contracts. | Repository search |
| F3 | "Excuse" exists only as a **parent SMS-reply classification**: a reply to an absence text can be tagged `excuse`. It does not change the attendance record. | `portal/teacher/handle_sms_replies.php:184-221`; `portal/parent/messages.php:849` quick reply "Please excuse the absence"; `.type-excuse` CSS in `portal/teacher/messages.php` |
| F4 | A **bulk "Mark All Present" already exists** in legacy. It works client-side on the unsaved draft, sets every row to present (**overwriting marks already made in the draft**), and still needs Submit. | `portal/teacher/attendance.php:495` button; `markAllPresent()` at line 674 |
| F5 | **"Reset"** exists and clears the draft. | `resetAttendance()` in the same file |
| F6 | **Student search** exists on the attendance page. | `#searchStudent` |
| F7 | A **per-student SMS-availability indicator** ("No SMS" badge) exists. It tells the teacher whether a parent will be notified of an absence. | Same file |
| F8 | Submission with zero marks is blocked client-side. Absence marking shows an `alert`. | Same file |
| F9 | The contracts already record that Mark all present and Reset are client-side only. They also record: date fixed to today and class fixed to 1 (C-05), class or period roster (C-06), auto-mark precedence with manual overriding auto (C-07, P-5), and retry duplicates (C-08). | `docs/engineering/DESIGN_ENGINEERING_CONTRACTS.md:180` and C-05 to C-08 |
| F10 | Claude's earlier UI audit proposed an "excused" colour in a status palette. That was a proposal [P], not a requirement. | `docs/audit/UI_UX_AUDIT.md:124`, annotated 2026-12-12 |

**Consequence for the approved pilot.** The Teacher attendance pilot omits search, Mark all present, Reset and the SMS indicator. Removing them would be a **regression** against legacy, not a simplification. These are existing functions, not new features.

## 2. Recommended behaviour (for owner decision)

| Topic | Recommendation | Depends on |
|---|---|---|
| Statuses | Keep **Present, Absent, Late** only. The status component supports exactly these three. | — |
| Excused | **Do not add** to the design system now. Adding it needs four things: a product decision on who can excuse and when; a schema migration; a rule for how it counts in the attendance rate (C-01); and a decision on whether a parent "excuse" reply (F3) should propose a change to the record. If approved later, it is added as a fourth status in one change. | Owner, C-01, migration |
| Mark all present | **Retain** as a draft-only action. Recommended refinement: fill **only unmarked rows**, never overriding draft marks the teacher already made, nor saved or auto marks. Announce the result ("26 students marked present; 2 kept as marked") through a live region. It can be undone with Reset. | C-07 / P-5 for auto marks; owner to accept the change from legacy overwrite behaviour |
| Reset | **Retain.** Confirm before clearing if more than 0 marks exist. | — |
| Search | **Retain** as a roster filter, which is important at 28 to 30 students. | — |
| SMS indicator | **Retain** as a per-row status hint ("Parent not reachable by SMS"), not a colour alone. | C-08 for retry states |
| Bulk "mark selected" (checkbox selection) | **Do not add.** Legacy has no such function and no requirement exists. | — |
| Absence alert | Replace the blocking `alert` with an inline note on the row. This is an interaction change and is reviewed in Phase 7 by Codex. | — |

## 3. What the design system will build

- **Phase 4 (Education components).**
  - The attendance status control has exactly three options.
  - The roster row has an optional SMS indicator slot.
  - Roster toolbar actions are search, Mark all present and Reset. Mark all present is labelled as a draft action, and its tooltip describes the fill-unmarked behaviour **only if the owner approves the refinement**; otherwise it describes the legacy behaviour.
- **Not built:** Excused, bulk selection, or any status beyond the three.

## 4. Decisions needed

1. Approve keeping Present, Absent and Late only.
2. Approve the "fill unmarked only" refinement of Mark all present, or keep the legacy overwrite.
3. Confirm that search, Reset and the SMS indicator return in the refined pilot (Phase 6 step 2).
