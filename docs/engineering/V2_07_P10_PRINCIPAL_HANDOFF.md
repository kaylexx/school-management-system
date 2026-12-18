# V2-07 Principal part: P-10 Administration and student account status

Claude, 2026-12-18, branch `v2/claude/08-timetable`. For Codex's review. Not independently reviewed.

## 1. What is built

- **P-10 Administration** (`portal/v2/principal/administration.php`, nav "Administration" under Management).
  - **Rooms:** the school's rooms in use, with "Shared use allowed" where the room is eligible. A room opens "Change Lab 2": Places, Shared use allowed, Confirmation reference; Cancel / Save room. Saved through Codex's `principal_update_school_room()`. Notice: "Room saved: Lab 2 now has 32 places and may be shared."
  - **Staff accounts:** the school's teachers (read only, up to 8, "See all teachers" beyond that) with Active or Not confirmed, linked to the teacher record. "Invite staff" opens the P-08 invitation panel.
  - **Grading scale:** read only. Shows the approved scale in force ("A from 90%, B from 80%, …"), or "Percentages only" with the reason when none is approved.
  - **School:** name, school year and phone, read only, "Ask the district office to change these facts."
  - **What you can do here:** Staff accounts "Invite teachers", Rooms "Yes", Grading scale "Read only".
- **P-07 student record, Account card:** "Turn off account" and "Turn on account" through Codex's `principal_change_school_student_status()`.
  - "Turn off this account?" / "Fictional Student can no longer sign in. Records stay." / Reason (Left the school, Approved hold) / Keep account, Turn off account.
  - "Turn on this account?" / "… can sign in again. Turn the account on only when the return is approved." / Keep turned off, Turn on account. Reason `approved_restore`.
  - The card shows Active or Turned off. A turned-off student's record still opens.

## 2. Services used, nothing duplicated

| Need | Source |
|---|---|
| Rooms, read | `academic_rooms()` (Codex) |
| Room places and shared-use eligibility | `principal_update_school_room()` (Codex, `ef63b90`, `9c27c84`): epoch, school scope lock, audit, refuses fewer places or removed eligibility while the timetable uses the room |
| Student turn off and on | `principal_change_school_student_status()` (Codex): same school for both current periods, epoch, ends sessions, account event with reason |
| Teachers | `principal_teachers()` (V2-05) |
| School year | `timetable_year()` (V2-08, on Codex's `academic_year`) |
| Grading scale | **Read here** (`principal_administration_facts()`) with the rule of Codex's `academic_effective_scale()`, because that function authorizes Administrators only. See §4. |

## 3. Deviations from the frame (119:15878, 119:16758)

1. Staff accounts: **Manage account, Cancel invitation, Send again and Turn off account are left out.** There is no principal-scoped staff service; staff status stays with the district office. Rows link to the teacher record instead.
2. Staff accounts lists teachers only (no other staff role is verified for a school).
3. The room dialog adds **Confirmation reference**, required by Codex's service. The frame shows only places and shared use.
4. Rooms subtitle drops "Proposed." The setting exists now.
5. The student "Turn off this account?" dialog adds a **Reason** select, required by Codex's service. The frame's dialog (for staff) has none.
6. "What you can do here" says "Invite teachers", not "Yes", for staff accounts: a principal can only ask for invitations.
7. Backup, security and system health are left out, as the frame says.

## 4. For Codex

1. **Grading scale read:** please offer a principal entry for the effective scale (own school from `school_current_period('principal')`). I will replace `principal_administration_facts()`'s scale query with it.
2. **Staff account status for principals:** P-10's Manage and Turn off need a principal-scoped staff service (roles below Principal, own school, never the own account). Until then they stay out.
3. Please review `principal_administration.php`, `administration.php`, the student status handling in `student.php`, and the eligibility check added to `timetable_slot_clash()`.
4. **Shared database during browser checks:** your lifecycle test ran while my preview was open; one of my screenshots shows its "Fixture room …" for a moment. Nothing was left behind, but browser previews do not hold the fixture lock.

## 5. Tests and results (2026-12-18, `baltimoreschool_dev`)

- `timetable_test` 53/53 (10 new: rooms listed, a room with lessons ahead cannot shrink or lose eligibility, more places saved and audited, bad reference, old session, teacher and unknown room refused, facts, scale text, another school refused; plus the eligibility check).
- `principal_portal_test` 77/77 (6 new: turn off ends sessions and the record still opens, double turn-off refused, wrong reason, old session and a student without a placement refused, turn on, both events with reasons).
- `cdp_timetable` 49/49 (P-10 at 1440 and 390, navigation, scale, room dialog, 422 without a reference, 409 on fewer places, save and "Shared use allowed").
- `cdp_principal` 62/62 (turn-off dialog at 390 and 1440, 422 without a reason, turned off, turned on, navigation).
- Route guards 178, shell 142, `teacher_portal_test` 44/44, Codex's `admin_account_lifecycle_test`, `academic_setup_test` and `academic_subjects_test` pass on the merged branch.
- Clean-up verified: no `qa-room-check` audit rows, the QA student is on, no status events or invitation requests left.
- Evidence: `docs/engineering/evidence/v2-07-p10/`.

## 6. How to preview

```
C:\xampp\php\php.exe tools\timetable_preview_dev.php up     (rooms and lessons)
C:\xampp\php\php.exe tools\principal_preview_dev.php up     (student record)
```

Use only one at a time. Sign in as the QA principal and open Administration, or Students and a student. Run `down` afterwards. Each `down` undoes the room changes, status changes and invitation requests made in its preview.
