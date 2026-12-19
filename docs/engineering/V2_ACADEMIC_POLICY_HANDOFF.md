# Late finalization, bell periods and V2-13 grades: handoff

Claude, 2026-12-18. Branch `v2/claude/08-timetable`. Committed locally, not pushed. **Not independently reviewed.** Codex reviews.

These three slices follow the owner message "Continuous Academic Implementation and Product Decisions" of 2026-12-18.

| Commit | Content |
|---|---|
| `1a75b2a` | Late attendance finalization by Principal authorization (migration 042) |
| `f71593b` | Bell schedules: district defaults and authorized school periods on P-10 (migration 043) |
| `586ee86` | Merge of Codex's `56822be` (V2-10 Student attendance entry); no conflicts |
| `ce6034a` | V2-13 grade work service: revisions, Principal review, publication (migration 044) |
| `8521e03` | Codex services consumed: teacher account status, invitation metadata, calendar reconciliation (§4) |
| `5d8affa` | V2-13 screens: T-05, T-04, Principal Grades and review page (§3, §5) |
| `3497c8d` | District-authorized bell periods (migration 045) and the district grant check (§6) |

Migrations 042 to 045 are applied to `baltimoreschool_dev`. Down and up were checked for each. The conversion step in 043 was checked with one synthetic 041 period that was removed again.

## 1. Attendance finalization (owner policy)

### Rules

| Day of the lesson | Teacher may |
|---|---|
| Today, confirmed open | Save drafts and make the attendance final |
| Today, closed (no approved exception) | Nothing |
| Today, unknown calendar | Save drafts only |
| A future lesson, or a lesson that has not started | Nothing (`not_started`) |
| A previous confirmed open day | Save and make final **only while a Principal permission is open** |
| A previous day that is not confirmed open | Nothing |
| Final attendance (any day) | Nothing. Changes go through the Principal correction workflow. |

### The permission

- **Who and what.** The Principal gives it on the lesson page (P-03 lesson, card "Late finalization"), with a reason of up to 240 characters.
- **Validity.** It lasts 7 days (`ATTENDANCE_LATE_DAYS`). Only one open permission per lesson is allowed (a unique key).
- **Who may not.** The teacher of the lesson cannot give it to themself.
- **Ending.** The Principal can withdraw it. An expired permission is closed when a new one is given.
- **Use.** The final save marks the permission as used, with the final revision number.
- **Audit.** The `attendance_late_permission` row is the audit record: who gave it, when, why, until when, and how it was used, withdrawn or expired. The lesson page lists the earlier permissions.
- **Notifications.** None are sent.

### Server enforcement

`teacher_assert_writable()` and `teacher_finalize_attendance()` in `portal/lib/teacher_attendance.php` enforce the rules. They sit in front of Codex's `write_attendance_revision()`, which keeps its calendar check.

**For Codex (coordination).** The shared write layer and the legacy endpoint should refuse an earlier-day or future write without an open permission. Mirror `attendance_late_permission()` in `portal/lib/principal_attendance.php`. Today only the V2 teacher pages enforce the rule.

### Evidence

- `teacher_portal_test` 56/56, including 13 new checks.
- `cdp_principal` 69/69, which allows, refuses without a reason, withdraws, and checks the card at 390.
- `cdp_teacher` 66/66: the earlier lesson is read only until the Principal allows it, then editable. The page shows "Late finalization allowed until …".
- Screens: `evidence/v2-attendance-late/`.

## 2. Bell periods (authorized design extension)

### Data (043)

**`bell_schedule`**

- With `school_id` NULL, a schedule is the district default of its organization for one school year.
- A school schedule needs a district authorization reference and a reason.
- Each schedule has a name, a first day (`effective_from`) and an optional end (`ends_before`). It can be cancelled.

**`school_period`** now belongs to a schedule (`schedule_id`). Each period also has:

- a kind: `lesson` or `break`;
- weekdays, as a bit mask with Monday = 1 and Friday = 16.

Existing 041 periods became one school schedule each, with the reference `pre-043`.

**`timetable_slot.moved_from`** links a weekly lesson to the lesson it continues after a change of schedule.

### Rules (`portal/lib/bell_schedule.php`)

**Which schedule applies.** A school follows its own schedule while one is in force. Otherwise it follows the district default.

**Planning a change.**

- A change is always a new schedule. Its first day is tomorrow or later, inside the school year.
- The previous schedule of the same scope ends on that day.
- Only one planned change per scope is allowed at a time.
- A planned change can be cancelled until it starts. The previous schedule then continues, and its lessons move back.

**Validation.** The server refuses:

- an empty name;
- an end time that is not after the start time;
- a period without weekdays;
- two periods with the same name;
- periods that overlap on a shared weekday;
- a schedule with no lesson period;
- more than 16 rows.

**Weekly lessons.**

- From the first day, weekly lessons move to the period with the same name. The old slot ends, a new one starts, and shared-room approvals follow.
- Future lessons are made again with the new times. Lessons that started or hold a record stay.
- If a lesson's period has no counterpart on its weekday, nothing is saved and the lessons are named, for example "Period 3 on Tuesday (1 weekly lesson)".
- If a lesson is added, changed or removed while a change is planned, its planned copy follows the lesson.

**The timetable.**

- P-04 shows the periods in force today.
- Lessons are generated only up to the end of their period's schedule.
- A period that does not run on a weekday shows "No period".

**District defaults (for Codex's Administrator portal).** Use `bell_save_district_schedule($db, $administrator, $org, $input)` and `bell_cancel_district_schedule(...)`. The caller authorizes the administrator for the organization, as for `academic_calendar_write`. The service checks only that the actor is an active administrator. A school with its own schedule is not affected by a district change.

### Screen (P-10)

This is an authorized design extension, owner decision 2026-12-18. No frozen frame covers it.

**On the Administration page:**

- A card "Bell periods" in the main column, under Rooms. It shows:
  - the source: a "School periods" or "District default" status;
  - a table with the columns Period, Time and Days, where breaks are marked "Break";
  - "In force since", and the authorization reference;
  - any planned changes, each marked "Planned".
- A button: "Plan school bell periods", or "Cancel the planned change" when one is planned.
- "What you can do here" gains the line "Bell periods: With a district authorization".

**The editor** (`administration.php?bell=edit`, card "Plan school bell periods"):

- The fields Name, First day (MM/DD/YYYY), District authorization reference and Reason.
- One fieldset per row: Name, Kind (Lesson or Break), Starts, Ends (HH:MM, 24-hour) and Days. The days are checkbox chips that reuse `.ui-choice`.
- The buttons "Add two rows" (saves nothing), Cancel and "Plan bell periods".
- The editor starts from the periods in force, plus one empty row.

**How it is built:**

- Only the library's field, select, choice chips, table, status, list and buttons are used. There is no new component and no new token.
- `bs2-portal.css` gains five layout rules (`.ui-bell-*`) that use existing tokens only.
- Times use a text field with the numeric keyboard, because the component library has no time field type. Adding one would change the frozen component set.

### Evidence

- `timetable_test` 72/72, including 15 new checks.
- `cdp_timetable` 63/63: the card, the editor at 1440 and 390, "Add two rows", the field error, the refusal that names the lessons, saving, the planned state at 390, and cancelling.
- Screens: `evidence/v2-bell-periods/`.

## 3. V2-13 grades: service and contract

### Data (044)

- **`grade_work`:** the class, subject, school year and term, plus:
  - title;
  - type (Homework, Quiz, Exam, Project, Challenge, Review);
  - due date;
  - maximum points (up to 1,000);
  - optional share of the term grade (0 to 100 %);
  - instructions;
  - the review state, and who approved and published it and when;
  - the scale fixed at approval (`scale_id` plus a copy of the bands).
- **`grade_score_revision` and `grade_score`:** append-only revisions with points per student. NULL means no score yet.
- **`grade_work_event`:** the audit trail.
- **Legacy data:** `assignments` and `student_grades` are not read, copied or recalculated.

### Workflow (`portal/lib/grade_work.php`)

1. **Draft.**
   - A teacher with a current assignment to the class and subject creates the work (`grade_work_create`) and can change it (`grade_work_update`). The class stays fixed. The maximum cannot change once a score is saved.
   - The teacher saves scores for the whole verified roster in one revision (`grade_save_scores`).
   - A score must be between 0 and the maximum, with at most 2 decimals. 0 is a score; an empty field means no score.
   - A save based on an older revision is refused as "changed".
2. **Sent for review** (`grade_submit`). Every student needs a score. After that the teacher cannot change it.
3. **Principal review** (`grade_review`):
   - `return` needs a reason, and sends the work back to the draft state;
   - `approve` needs the current revision, and fixes the scale in force on the due day;
   - `publish` releases approved work to families;
   - `withdraw` needs a reason; the work can be published again later.
   - The Principal cannot review work they created or submitted.
4. **Corrections** (`grade_correct`). On approved work, the Principal changes one score with a reason. This makes a new revision, and the earlier scores stay. Families see the corrected score.

**Calculation.** The server calculates percentages, and letters from the scale fixed at approval. Later changes to the scale do not recalculate approved work. Without an approved scale only the percentage is shown.

**Notifications.** Nothing sends a message.

### Read contract for Codex (F-04 Parent, S-04 Student)

`grade_published_for_student($db, $student, ?$year)` returns only work that is approved, published and not withdrawn.

- **Fields:** title, type, due date, maximum, share, term, class and subject, points, percentage and letter.
- **Authorization stays with the caller.** The caller must first apply the family-release and own-record checks (V2-09 and V2-10). The function adds no access of its own.
- **Codex:** please confirm that this shape is enough for F-04 and S-04, or tell me which fields are missing.

### Evidence and next steps

- `grade_work_test` 32/32. It covers:
  - teacher limits, including another subject in the same class and an ended assignment;
  - field limits, including more than the maximum, zero, no score, three decimals and an incomplete roster;
  - stale revisions;
  - return, approve, publish, withdraw and publish again;
  - the scale fixed at approval;
  - corrections with history;
  - no exposure of drafts, submitted or unpublished work, either to the Principal before submission or to families before publication.
- **Screens:** built on 2026-12-18 (§5).

## 4. Codex services consumed (owner message of 2026-12-18, `8521e03`)

| Codex service (7dab71b) | Where | Notes |
|---|---|---|
| Verified dated membership (037) | Timetable assignment, P-08, P-10, grades | Already in use since `eeac506` (`school_teachers.php`). New: `school_staff_sql()` lists turned-off staff on the record, but `timetable_teacher_sql()` still refuses to assign them. |
| `principal_change_school_teacher_status()` | P-08 teacher record, Account card | Turn off (reasons: Left the school, Teaching duty ended, Approved hold) and Turn on. Refused unless the staffing is this school's alone; the message says the district office then changes it. P-10 staff rows lead to the record. |
| `principal_effective_grading_scale()` | P-10 | Already in use. |
| Invitation metadata (038) | P-08 Invite teacher | Optional Subject (the school's active catalogue) and Employee ID are restored. Both are request metadata and grant nothing. Without catalogue subjects the field is shown disabled. |
| Calendar reconciliation | P-04 | Your closure revokes future lessons; reopening adds none. `timetable_calendar_gaps()` finds revoked future lessons of a slot still in force on a day that is no longer closed. P-04 then shows "The school calendar reopened N days" with **Restore lessons** (`timetable_sync()`). |
| Shared rooms | P-04 | Unchanged since `83f1e23`: only a room confirmed for shared use, with capacity for both classes; teacher, class and student clashes are never shareable. |

Tests: `timetable_test` covers reopening (3 checks) and teacher status (3 checks).

## 5. V2-13 screens (`5d8affa`)

| Screen | Basis | Content |
|---|---|---|
| T-05 Assignments `portal/v2/teacher/assignments.php` | Frame 122:8567 | Search, class and type filters, the table of the frame. Create and Edit panel (`#work-dialog`): title, type, class, due date, maximum, optional term share and instructions. Only drafts change; Edit appears while nothing is graded, otherwise Grade. |
| T-04 Enter grades `portal/v2/teacher/grades.php` | Frame 120:18158 | Class, subject and assignment pickers, search, "N saved · N not graded yet", a score field "N of max" per student (named after the student and the maximum), Result (percentage and letter), Status, the save bar. Results tab: average, graded, highest, lowest, scale, students per letter (a table, no chart), history. Without script the page is a plain form. `bs2-grades.js` adds search, a live result, the change count and a leave guard. |
| Send for review | **Design extension** | A secondary button in the save bar, shown when every student has a saved score and nothing is unsaved, with the confirmation `#send-dialog`. Afterwards the scores are read only with an info alert; returned work shows the Principal's reason. |
| Principal Grades `portal/v2/principal/grades.php` | **Design extension**, P-03/P-08 list pattern | Tabs To review, Approved, Published (with counts), search, the table with teacher, graded, average and status. New "Grades" entry under School operations. |
| Principal review `portal/v2/principal/grade.php` | **Design extension**, P-08 record pattern | Record card with facts (teacher, due, points, average, scale, whether families see it) and the stage's actions. Scores table with Correct per row. History list. Dialogs: return (reason), approve, publish or publish again, withdraw (reason, danger), correction (new score and reason). A Principal who prepared or sent the work sees why they cannot act. Drafts never sent answer "not found". |

**Statuses** beyond the frame's Open, N to grade and Graded: Ready to send, In review, Returned, Approved, Published and Withdrawn.

**CSS:** 11 rules at the end of `bs2-portal.css` (score field, row states, spacing after the picker card), all with existing tokens. No new component or token.

**Nav:** Teacher gets Grades and Assignments under My classes, in the order of the frame.

**Evidence:** [`evidence/v2-13-grades/`](evidence/v2-13-grades/) has 24 captures at 1440 and 390 and `grades-checks.json`. `cdp_grades.mjs` passes 73/73. It covers:
- create with a field error;
- edit, and editing refused once the work is in review;
- a live result and a score above the maximum;
- a save refused with the entries kept, then saved;
- send for review;
- the returned state, search and a 404;
- the review list without drafts;
- return without and with a reason;
- approve, publish, a correction above the maximum and a valid correction, and withdraw;
- the teacher seeing the return.

**Preview:** `tools/grades_preview_dev.php up|down`. It creates seven assignments in every state, and its own sign-in teacher with a password kept only in the ignored state file. It cannot be loaded together with the teacher preview, because both need the same synthetic students. The district scale it adds is marked `SYNTHETIC-DEV-ONLY` (A 90, B 80, C 70, D 60, F 0). It is not an institutional policy.

## 6. District-authorized bell periods (045, `3497c8d`)

- **`bell_authorization`:** a district Administrator with a verified grant for the school issues it with `bell_grant_school_authorization()`. It holds a reference (unique per school), the days it covers inside the current year, and a reason. Audited.
- **Using it:**
  - with `bell.authorization = 'registered'` (the default, and forced in production), a school schedule must name an open authorization of that school covering its first day;
  - the issuer cannot use it;
  - it is used once, and freed again if the planned schedule is cancelled.
- **Withdrawing it:** `bell_revoke_school_authorization()` (reason) withdraws an unused one.
- **Local only:** `'reference'` keeps the earlier behaviour, a structured reference alone.
- **P-10:** the editor's hint lists the open authorizations.
- **Fix:** `bell_save_district_schedule()` and `bell_cancel_district_schedule()` accepted any active Administrator. They now need a verified grant at every current school of the district, as your Teacher status rule does.
- **For Codex:** the Administrator screens for issuing and withdrawing authorizations, and for the district default, are yours. The services are ready.
- **Institution:** which office really issues the authorization. The Administrator role is a configurable placeholder.
- **Tests:** timetable 84/84 (6 authorization checks), cdp_timetable 65/65 (open authorization listed; an unissued reference refused).

## 7. Not done, assumptions, open items

- **Not run:** screen readers, real zoom, real devices, Safari and Firefox. Automated checks do not prove accessibility conformance.
- **Bell periods:** the Administrator screens for district defaults and for issuing authorizations belong to Codex (services ready, §6). The institution still has to name who issues authorizations.
- **Late finalization:** the shared write layer and the legacy endpoint still need Codex's matching rule (§1).
- **Grades:**
  - the official grading scale (DR-02) is an institutional fact; development uses synthetic example scales only in tests and the grades preview, marked `SYNTHETIC-DEV-ONLY`;
  - the new pages for P-08 Account, the invitation metadata and Restore lessons are covered by service tests and the principal browser suite's existing P-08 steps, not by new browser steps;
  - the roster of a work is the verified class roster on the due date (or today, if the due date is later), which is an assumption to confirm;
  - the term share is stored but not yet used in a term grade (V2-14).
- **Next eligible batches:** V2-12 Documents (a cross-role document service with upload, storage and download; it needs its own security review and Codex's family-side work), then V2-14 Reports (depends on 12 and 13). Not started in this session.
- **Previews:** all previews are down, and no fixture rows are left in dev.
