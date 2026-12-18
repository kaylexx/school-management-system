# V2-08 Timetable and teacher assignments: handoff [Claude]

Branch `v2/claude/08-timetable` (local only, not pushed). Built by Claude on 2026-12-17. **Not independently reviewed.** Codex reviews; Claude does not approve its own work.

## 1. What is built

| Part | Where | Frame or rule |
|---|---|---|
| P-04 Schedule: Teacher, Class and Room views, the week as a table, the day list on phones, Add lesson, Change, Remove, states | `portal/v2/principal/schedule.php` | P-04 `118:3600`, `118:4357` |
| P-08 update: card "Subjects and classes", panel "Change subjects and classes", dialog "End Science in Class 7A?" | `portal/v2/principal/teacher.php` | P-08 update `161:21937`, `161:22342` |
| Timetable service: assignments, weekly lessons, clash checks, lesson generation, calendar sync, shared rooms, audit | `portal/lib/principal_timetable.php` | P-04 and P-08 specifications |
| Migration 041: `school_period`, `teacher_assignment`, `timetable_slot`, `timetable_room_share`, `timetable_audit`; active-lesson key | `database/migrations/041_school_timetable.sql` | Codex's guidance in `V2_07_ACCOUNT_MANAGEMENT_REVIEW.md` |
| Class and subject names on every page (lessons now carry canonical keys) | `portal/lib/class_labels.php` and 12 pages | — |
| Teacher access ends after the assignment's last day | `teacher_lesson_sql()`, `teacher_assignment_sql()` | P-08 update "From and until" |
| Segmented control (library board 3.5), first use in code | `ui_segmented()` in `templates/ui/portal.php`, CSS, `bs2-portal.js` | `COMPONENT_API.md` 3.5 |

## 2. Shared services used, nothing duplicated

- **Year, term, calendar:** Codex's `academic_year`, `academic_term` and `academic_day_status()`.
- **Classes and grades:** `academic_class` and `academic_grade`. **Subjects:** `academic_subject_catalogue` with a canonical `catalogue_grade_id`, checked with `academic_timetable_grade_matches()`.
- **Rosters:** only `academic_class_roster_on()` (verified class enrollment, migration 034). A lesson day without a roster stops the change ("Class 7C has no students with a verified class place…").
- **Rooms:** Codex's `school_room` (035), read with `academic_rooms()`. The slot's room key is `(school_id, room_id)`, so a room of another school cannot be used.
- **Lessons:** rows of `verified_class_session` and `verified_class_roster` (022), so attendance, corrections, T-07 and the Principal pages work on them unchanged.
  - The keys are `class_ref = academic-class:<id>`, `subject_ref = academic-subject:<id>`, `timetable_ref = timetable-slot:<id>`, `assignment_ref = teacher-assignment:<id>` and `calendar_ref = academic-year:<id>`.
  - `reviewed_by` is the principal who made the change.

## 3. Rules

1. **One editor at a time per school.** Every change locks the school's scope row and compares the version the editor saw (`MAX(timetable_audit.audit_id)`). A stale editor gets "The timetable changed while you were editing."
2. **Assignment first.** A lesson needs an assignment of that teacher, subject and class in force today. Only one main teacher holds a class and subject at a time ("Class 8D already has a Science teacher: … End that assignment first.").
3. **Clashes**, in this order:
   - teacher: "… already teaches Class 7A in Period 2 on Monday. Choose another period.";
   - class;
   - room too small for the class;
   - room in use ("Lab 2 is already in use in Period 2 on Thursday by Class 7A. Choose another room.");
   - students in two classes, checked on every generated lesson.
4. **Generation.** A weekly lesson creates lessons from today to the end of the current term.
   - It skips closed days, lessons that have already started, and days where a kept lesson of the old version exists.
5. **Change and Remove.** A change ends the old weekly lesson today (`ends_before`) and starts a new one. Lessons that started, or that hold attendance or a correction, are never revoked. History stays.
6. **Ending an assignment** ends its weekly lessons after the last day. Lessons after that day that hold no record are revoked. Saved marks stay. The teacher's access to those lessons ends after the last day.
7. **Calendar changes.** `timetable_sync()` revokes planned lessons on days that became closed and adds missing ones. Today it runs only when called; see §6.5.
8. **Audit.** Every change is recorded with actor, time and detail in `timetable_audit`.

## 4. Deviations from the frozen frames, and why

1. **"Allow shared use" is not on the page.** The P-04 specification marks it "Proposed. Policy to confirm".
   - The service, the table and the tests are ready (`timetable_room_share`, `share` input, "Needs a decision" after an approval ends).
   - The page refuses a room clash and says "Choose another room". **Owner decision needed** (§6.1).
2. **Bell periods have no screen.** Without confirmed periods the page shows "The school's periods are not confirmed yet" and offers nothing. **Dependency** (§6.2).
3. **P-08 panel.** The subject select reloads the panel (a GET form, applied at once with script). Classes taught by another teacher are shown disabled ("Taught by …"). Several cleared classes share one "End … in N classes?" dialog.
4. **Segmented control** submits on change, as the existing selects of filter forms do. With a keyboard, the arrow keys therefore move to another view at once. Please assess this against WCAG 3.2.2. The Show button stays when script is off.
5. **Room view** lists confirmed rooms only. "Needs a decision" can currently arise only from an archived room or an ended shared-use approval.

## 5. Tests and results (2026-12-17, `baltimoreschool_dev`, fixture lock, preview server of this branch)

| Check | Result |
|---|---|
| `tests/cli/timetable_test.php` (new): every clash, places, no roster, shared use and its end, closed day, kept lesson on change, ended assignment and access, stale editor, other school, teacher as editor, audit | 43/43 |
| `teacher_portal_test` (with HTTP) | 44/44 |
| `principal_portal_test` (with HTTP; fixture now has a calendar year, because Codex's rule refuses final attendance on unconfirmed days) | 64/64 |
| `route_guards`, `shell`, `auth`, `account_flow`, `school_authority_integrity`, `legacy_relationship_containment`, academic setup, subjects, admin lifecycle, attendance reporting, registration rules, `check_guards` | pass |
| `tools/design/cdp_timetable.mjs` (new): views at 1440 and 390, table headers, add, teacher and room clash with status 409, change, remove, P-08 panel and end dialog, missing token | 39/39 |
| `cdp_principal` | 47/47 |
| `cdp_teacher` | 63/63 |
| Activated `qa-teacher` signs in and sees the generated lessons in T-07 Schedule (T-R2) | verified |
| Fixtures removed after every run (rows left in the timetable, class, enrollment, period, room and year tables) | 0 |

Not passing, and not caused by this branch:

- **`dev_dataset_test`**: it expects 79 tables and a fixed migration list. The shared database now has 84 tables (041 adds 5). This is Codex's test, so I left it unchanged.
- **`verified_workflows_http_test`**: it calls `http://localhost/pgcps/`, which is the integration checkout on Apache, not this branch.

Evidence: `docs/engineering/evidence/v2-08/` (17 screens and `cdp-timetable.json`).

Accessibility:

- The automated checks are: one h1, labelled controls, no overflow, no console or CSP errors, a modal with focus inside, and a table with headers and a caption.
- They do not establish conformance. Keyboard-only and screen-reader passes are still to be done by a person.

## 6. Open items

1. **Owner: shared use of a room.** Enable "Allow shared use" (reason, first and last day, places check, recorded) for principals? Everything is built; it is not offered until you confirm the policy.
   - Update 2026-12-18: Codex's `9c27c84` (merged in `b255263`) adds room eligibility (`school_room.shared_use_allowed`, migration 036), set by the principal on P-10. The timetable service now also refuses a shared use unless the room is marked eligible (test: "a room not confirmed for shared use cannot be shared, even with an approval"). P-04 still does not offer shared use; the owner decision stands.
2. **Owner and institution: bell periods.** No frozen screen sets periods and times. `school_period` needs a confirming person and an evidence reference.
   - Which screen should set periods (for example Administration P-10 or the Administrator's academic setup)? Who confirms them?
   - The preview uses six fictional periods.
3. **Codex: teacher-to-school membership.** There is no verified link between a teacher and a school. Until there is one, a teacher can be assigned when they meet one of these:
   - holds a reviewed lesson at the school;
   - holds an assignment there;
   - has an issued teacher invitation from the school whose credential authority was used with `target_id` set to their account.
   Please confirm, or offer the membership service.
4. **Codex: please review** migration 041 (the active-lesson key replaces `uq_verified_timetable_slot` and keeps 022 intact), `principal_timetable.php`, and the change to `teacher_lesson_sql()`.
5. **Codex: a sync trigger.** Your calendar writes (`academic_calendar_write`) and term changes could call `timetable_sync()` for the affected schools, or a scheduled job could run it. Until then, lessons of a newly closed day stay planned. Attendance on them is still refused, by your rule.
6. **Codex: `dev_dataset_test`** expectations, and `account_landing()` for teachers: sign-in still lands on `staff_account.php`.
7. **Down migration:** `041` down restores the old unique key. It fails if revoked and active lessons share a slot. That is acceptable for development only.

## 7. How to preview

```
C:\xampp\php\php.exe tools\timetable_preview_dev.php up
C:\xampp\php\php.exe -S 127.0.0.1:8091 -t .          (from the worktree)
```

Sign in as the QA principal at `http://localhost:8091/portal/index.php` and open Schedule. Run `tools\timetable_preview_dev.php down` before tests or shared-database verification.
