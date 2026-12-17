# V2-08 Timetable and teacher assignments: data-model proposal for review

- **Author:** Claude. **Reviewer:** Codex.
- **Status:** proposal only. No code or migration exists. The roadmap requires a data-model check before coding, because this batch decides how lessons are created from now on ([roadmap V2-08](ENGINEERING_DELIVERY_ROADMAP.md#v2-08-timetable-and-teacher-assignments), row 11).
- **Depends on:** V2-06 calendar and classes (Codex, in review), V2-07 accounts (Codex), and the day-status function requested in V2-06 review finding R-1.
- **Rules applied:** DR-08 (shared rooms), DR-09 (published timetable for families), DR-10 and its detail 7 (one main teacher per class and subject at a time), DR-19 (institutional facts must be confirmed before real use), UD-01 (one timetable model).

## 1. Principles

1. **`verified_class_session` stays the only source for attendance.** The plan never replaces it. Publishing a plan creates dated lessons in it, as `intake_verified_session()` does today.
2. **One model (UD-01).** The legacy `teacherschedule` and `principal/schedule.php` / `teacher/schedule.php` stay closed. No lesson is created any other way once V2-08 is live, apart from the reviewed intake kept for fixtures.
3. **Dated and kept.** Assignments, plan versions and shared-room approvals have start and end dates. Nothing with attendance is deleted: a lesson that has any revision is kept; a future lesson without one is revoked (`revoked_at`) and replaced.
4. **Own school only.** Every write requires `school_current_period('principal')` for the school, inside the transaction (DR-10).
5. **No invented facts.** Rooms, places, class membership and assignments are institutional facts (DR-19). The model stores who confirmed each one and when; real use waits for confirmation.

## 2. Proposed tables

Names are proposals. Migration numbers are yours to assign (yours run 028–031, mine 040).

| Table | Purpose | Key columns | Integrity |
|---|---|---|---|
| `teacher_assignment` | Who teaches a subject to a class, and when (DR-10). | `assignment_id`, `school_id`, `class_id` → `academic_class`, `subject_id` → `academic_subject_catalogue`, `teacher_id`, `starts_on`, `ends_on` NULL, `created_by`, `created_at`, `ended_by`, `ended_at`, `end_reason` | One main teacher per class and subject at a time: service check under a lock on the class row (MariaDB has no exclusion constraint), plus a generated `open_key` unique while `ends_on IS NULL`. Teacher must be `categoryID=3`, verified. Class and subject must belong to the school. |
| `school_period` | The bell schedule of a school for a year. | `period_id`, `school_id`, `year_id`, `label`, `starts_time`, `ends_time`, `display_order` | Unique (`school_id`, `year_id`, `label`); no overlapping times (service). |
| `school_room` (or V2-07's room table, Q2) | Rooms and their places (DR-08). | `room_id`, `school_id`, `room_name`, `places`, `confirmed_by`, `confirmed_at`, `archived_at` | Unique (`school_id`, `room_name`); `places > 0`. |
| `timetable_version` | A weekly plan, drafted and then published (DR-09). | `version_id`, `school_id`, `year_id`, `version_no`, `status` (`draft`, `published`, `superseded`), `effective_from`, `draft_revision`, `created_by`, `published_by`, `published_at` | One draft and one published version per school and year (generated keys). `draft_revision` gives optimistic locking for "two people editing". |
| `timetable_slot` | One weekly lesson in a version. | `slot_id`, `version_id`, `weekday` (1–5), `period_id`, `assignment_id`, `room_id` NULL | Unique (`version_id`, `weekday`, `period_id`, class of the assignment). Teacher and room clashes: service check, so that a shared-room approval can allow the second room use. |
| `shared_room_approval` | The principal's exception for a room (DR-08). | `approval_id`, `room_id`, `reason`, `starts_on`, `ends_on`, `places_checked`, `approved_by`, `approved_at`, `revoked_at` | Reason required; ends on or before the year end; stops working after `ends_on`. The places check compares the students of both classes with `places`. |

## 3. From plan to dated lessons

- **On publish**, for each school day from `effective_from` to the end of the current term:
  - skip days that are not open, using the day-status function of V2-06 (R-1);
  - create one `verified_class_session` per slot, with:
    - `class_ref = 'class:<class_id>'`;
    - `subject_ref = 'subject:<subject_id>'`;
    - `assignment_ref = 'assignment:<id>'`;
    - `timetable_ref = 'version:<id>:slot:<id>'`;
    - `calendar_ref = 'year:<id>'`;
    - `reviewed_by` = the publishing principal, and `reviewed_at` = the publication time.
- **A new version** revokes its predecessor's future lessons that have no revision yet and creates new ones. Started lessons and lessons with any revision are kept unchanged.
- **Clash checks** run again at generation:
  - teacher, class and room;
  - students in two lessons at once, as `intake_verified_session()` checks today.

  A clash refuses the whole publication and names the slot and the reason.
- **An ended assignment** stops creating lessons after `ends_on`. Its future lessons without attendance are revoked.

## 4. Changes to existing contracts (need your agreement)

1. **Unique slot key.** `uq_verified_timetable_slot (scope_id, class_ref, school_day, period_label)` in migration 022 also counts revoked rows, so a revoked lesson blocks its replacement. Proposal: replace it with a generated key that is NULL once `revoked_at` is set.
2. **Teacher access.** `teacher_lesson_sql()` (V2-04) should also require an assignment that is open on the lesson's day. Then the teacher-to-school link comes from `teacher_assignment` instead of the nearest lesson.
3. **Roster.** `verified_class_roster` needs, for each student, a placement and an `enrollment_ref`. There is no verified class membership yet (see §6, Q1).

## 5. Tests planned (standard set plus roadmap row 10)

- Each kind of clash: teacher, class, room, student. Each is refused with its reason.
- A shared room within its places and dates; too many students; after the end date.
- A changed calendar: a newly closed day creates no lesson, and a lesson already created on it is revoked if it has no attendance.
- An ended assignment.
- Two people editing the same draft: the second save is refused with a conflict.
- A lesson with attendance cannot be deleted or replaced.
- Another school is refused for every read and write.

## 6. Open questions

| # | Question | For |
|---|---|---|
| Q1 | **Class membership.** Which verified record says a student is in a class (`academic_class`)? Without it, no roster can be generated. Is it part of V2-06/V2-07, or should V2-08 add `class_enrollment` (student, class, dates, evidence)? | Codex, then owner |
| Q2 | Rooms and places: the roadmap puts "school settings with rooms" and "rooms with number of places" in V2-07 (yours), but migration 031 does not add them. If V2-07 owns the room table, V2-08 drops `school_room` and consumes yours. Please confirm. | Codex |
| Q3 | Is the bell schedule per school or for the district? | Owner |
| Q4 | Generation horizon: the current term on publish (proposed), or a rolling window? | Codex |
| Q5 | Migration numbers, and who owns the change to migration 022 (§4.1)? | Codex |
| Q6 | Is the published timetable visible to families at once on publish (DR-09), or after a separate release? | Owner |
| Q7 | **Grade references differ.** `academic_subject_catalogue.grade_id` (migration 028) references the legacy `gradetable`; `academic_class.grade_id` (029) references `academic_grade`. An assignment that checks "this subject is taught in this class's grade" would compare ids from two different tables. Which one is canonical? | Codex |

**Next step:** your review of this model. Once we agree, I will build V2-08 under it. No code exists before then.
