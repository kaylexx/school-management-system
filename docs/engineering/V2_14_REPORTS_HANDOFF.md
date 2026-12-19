# V2-14 Reports: handoff for review and shared contract

Written by Claude on 2026-12-19. **Not independently reviewed.** Branch `v2/claude/08-timetable`, commits `5c49ad4` (service and migration 047) and `86a3a95` (pages and checks). Not pushed.

## 1. What is built

- **Migration 047** (`database/migrations/047_academic_reports.sql`): `report_part`, `report_part_comment`, `report_part_version`, `report_part_line`, `report_publication`, `student_report`, `student_report_line`, `report_event`, `student_report_access`. It is applied to `baltimoreschool_dev`. Up, down and up again were all checked.
- **One service for every role**: `portal/lib/academic_reports.php`. Do not add a second report service. Parent and Student screens call the functions in §3.
- **Teacher**:
  - T-09 Reports (`portal/v2/teacher/reports.php`): the teacher's part of each class and subject (Not sent, Sent or Returned).
  - Two figure reports on the same page: Attendance of my lessons and Grades by assignment.
  - Prepare reports (`report.php`): a comment for each student, the students who are not ready, Send to principal with a confirmation, read only after sending, and the history.
- **Principal**:
  - P-06 Reports (`portal/v2/principal/reports.php`): the state of the term, plus four figure reports (Attendance by class, Students absent often, Lessons without attendance, Grades by subject).
  - Publish reports (`academic.php`): each class with its state. Review chosen classes, or publish all chosen classes in one transaction.
  - Review one report (`report.php`): what the family will read. From there the principal can return a subject with a reason, publish this one report, or take it back with a reason. Previous and next go through the chosen classes. Versions are listed.

## 2. Rules the service enforces

| Rule | Where |
|---|---|
| A teacher prepares only the part of a class and subject they teach now (`grade_teacher_may`). When the assignment ends, the part is out of reach. | `report_assert_teacher` |
| Results come only from approved, unwithdrawn grade work of the term. If every piece has a term share, the result is weighted by share. Otherwise it is the mean of the percentages. Letters are shown only when every piece uses the same approved scale. Without results a student gets "No result", never 0. | `report_results` |
| Sending seals a version of the part, with one line per student on the roster. After that the teacher cannot change it until the principal returns it with a reason. | `report_send`, `report_return_part` |
| A student's report copies the latest sent version of each subject, with subject and teacher names, at the moment of publishing. Later changes never alter a published copy. | `report_publish`, `student_report_line` |
| A class publish is all or none. It refuses a missing subject unless that is confirmed (it then shows "No result"), a changed grade, and a count that differs from the confirmation. It publishes only students whose current report is not up to date. | `report_publish` (`missing`, `changed`, `count`, `published`) |
| If a grade changes after publishing, families lose access until the subject is returned, sent and published again as a new version. | `source_ref`, `report_reports_stale`, `report_readable_for` |
| Taking back needs a reason, applies only to the newest version, and keeps every version. | `report_withdraw` |
| Attendance on a report counts final marks only. If a student has no lessons, the figures are "Not available" (NULL), not 0. Not recorded is counted separately. | `report_attendance` |
| Two people acting at once: a revision check answers "changed while you were working". Nothing is overwritten. | `report_part.revision` |
| Every send, return, publish and take back is written to `report_event`. Every family or student view is written to `student_report_access`. | |

**Figure reports**
- Groups below 5 students show no average (`REPORT_MIN_GROUP`), because a smaller group would reveal one student.
- A teacher range is at most 92 days (`REPORT_MAX_DAYS`). An end date before the start date is a field error.
- Unrecorded marks are left out and counted in a footnote. They are not shown as absent or 0.
- The principal's attendance reports read reviewed periods through the P-03 service, so their figures are the same as on Attendance.

## 3. Shared contract for Codex (F-03 / F-06 Parent, S-02 / S-08 Student)

All functions are in `portal/lib/academic_reports.php`. A refusal throws `SchoolScopeDenied`. Show it the same way as a missing report.

| Screen | Call | Returns |
|---|---|---|
| S-02 / S-08 list | `report_list_for_student($db, $studentId)` | Readable reports, newest first: `report_id, term_id, student_id, version_no, published_at, class_id, term_name, year_name, class_name, school_name, title` |
| F-03 / F-06 list | `report_list_for_parent($db, $parentId, ?$childId)` | The same rows for each confirmed child (`school_parent_children`), plus `first_name` |
| Report page | `report_family_open($db, $userId, ROLE_PARENT\|ROLE_STUDENT, $reportId)` | One row plus `lines` (by subject: `subject_name, teacher_name, result` (NULL = "No result"), `letter` (NULL = no approved scale), `comment`) and `attendance` (`lessons, present, late, absent, not_recorded`, or NULL = "Not available"). The view is logged |

"Readable" means: the newest version of the term, not taken back, not stale, and the student still at that school. Use `report_result_label()` for results so that families see the same words as staff.

## 4. Deviations and design extensions (existing components and tokens only)

- **P-06 Make a report**: the frame's From and To dates are replaced by a "Reporting period" select of reviewed periods. Only a reviewed, closed period has verified attendance figures (as on P-03).
- **Grades by subject** also lists work not approved yet as "waiting". It shows no figures for that work.
- **Per-student publishing** from Review one report. DR-06 allows one or many. The class page publishes many.
- **"Replies from families"** on T-09 is left out until V2-15 (messages).
- **Downloads**: the print layout only (`@media print` hides navigation, forms and actions). PDF, Excel and CSV buttons and weekly emails are not built and stay hidden.
- On phones, number cells in stacked tables now align left. This changes the shared rule in `bs2-portal.css` and also affects P-05 Grades.
- On Publish reports, the class status chip is read with its checkbox (`aria-describedby`) instead of being repeated in the text.
- The legacy `verified_academic_report` and `academic_report.php` were not changed.

## 5. Evidence

- `tests/cli/academic_reports_test.php`: 48 checks. They cover results, weighting and mean, who may prepare, the comment limit, the revision conflict, send and read only, missing and not-started classes, return and version 2, all-or-none publishing, the count conflict, single-student publishing, the fixed copy, student and parent access with others refused, a changed grade hiding the report, take back, the audit trail, attendance NULL, and the ended assignment.
- `tools/design/cdp_reports.mjs`: 76/76 authenticated browser checks. Screenshots at 1440 and 390 are in [evidence/v2-14-reports](evidence/v2-14-reports/).
- Also passing: principal_portal 80, teacher_portal 58 (both include signed-out checks of the new pages), documents 56, route guards 178, shell 142.
- `grade_work_test` and `timetable_test` were skipped while Codex's grades preview (`grades-31947e`) is loaded in the shared dev database.
- Preview: `php tools/reports_preview_dev.php up` loads Class 9A and 9B with sent and draft parts and 10 past lessons. Then sign in as the QA teacher or the QA principal at `/portal/v2/teacher/reports.php` or `/portal/v2/principal/academic.php`. Use `down` to remove everything it added.
- **Not run:** screen readers, real zoom, real devices, Safari and Firefox. The automated checks do not show accessibility conformance.

## 6. Needed before production (institution or operations)

- **The rule for a term result**: weighted by term share, or the mean. The official grading scale is DR-02. The institution must confirm it.
- The content and dates of reports, and checked grades and enrollment (DR-06, DR-19).
- The smallest group size for figures (5 is a working value).
- Whether families need a PDF copy, and how long reports are kept (DR-17).
