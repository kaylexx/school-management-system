# V2-04 Teacher daily work: handoff for independent review

- **Author:** Claude. **Reviewer:** Codex.
- **Branch:** `v2/claude/05-principal`, on top of the V2-05 build (`ef43d69`) and the V2-06 review (`c1e7e95`).
- **Status:** built and tested by Claude. Not independently reviewed. Not pushed or deployed.
- **Authority:** owner message "Continuous Principal and Teacher Portal Implementation" (2026-12-17).
- **Blocker until integration:** on this branch, teachers activated through the staff credential authority cannot open these pages. Codex has already fixed the rule on `v2/codex/07-account-management` (`ff464c4`); see §5, T-R2.

## 1. What is built

| Screen | Page | Frames (1440, 390) | What it does |
|---|---|---|---|
| T-01 Overview | `portal/v2/teacher/index.php` | 119:17306, 119:18238 | Today's reviewed lessons with Now and a status chip (Saved, Not finished, Later, Not taken). A warning for the first started lesson that is not final. Metrics: lessons today with the next one, students this week. Grades and messages show "Not available". |
| T-02 Take attendance | `attendance.php` | 120:13105, 120:15703 | Class and period choice (own lessons only), live counts, search, Mark all present, Reset, the No SMS sign, a sticky save bar, conflict and offline messages, Reset and Leave dialogs. A final lesson is read only, with "Ask for a correction" per student, "Take back" and the request history. |
| T-06 Roster | `students.php`, `student.php` | 122:10676, 122:11773, 122:11956 | Students of the teacher's classes with a current placement: search, class filter, sort, pages of 20, attendance this week, family contact sign. The record shows class, attendance in the teacher's subject, and the family card. |
| T-07 Schedule | `schedule.php` | 120:8365, 120:9022 | This week as a period-by-day table; on phones, day tabs and a list. Today's lessons link to T-02. "No class" cells. |
| T-10 Your account | `account.php` | 120:12074 | First name, last name and phone (the V2-05 profile functions with `ROLE_TEACHER`). Password change, which ends every session and shows the signed-out state. |

### Files

- New libraries: `portal/lib/teacher_portal.php` (context, navigation, form tokens), `teacher_attendance.php` (lessons, save, roster, record, week), `teacher_account.php` (password, §5 T-R1).
- `public/assets/bs2/js/bs2-attendance.js` (new): counts, search, Mark all present, Reset, Leave guard, fetch save with conflict handling. Every page works without it: a plain POST saves the same way and shows the same messages.
- Changed, Claude-owned: `bs2-portal.css` (a "Teacher day" section appended; no existing rule changed), `bs2-portal.js` (autosubmit skips `data-bs2-guard` forms), `principal_account.php` (an optional role argument, default `ROLE_PRINCIPAL`).

## 2. Data and authorization

- **Entry.** `teacher_precheck()`, then `require_role(ROLE_TEACHER)` and `teacher_context()`. Signed out: 303 to the sign-in page. Another role: 403 in the shell.
- **School.** There is no verified teacher-to-school assignment yet. The only verified link is `verified_class_session.teacher_id`. `teacher_context()` takes the school of the teacher's reviewed lesson nearest to now. With no lesson it answers 403 "No lessons are assigned to you yet" and reads nothing else. This waits for a real assignment (V2-08).
- **Lessons.** `teacher_lesson_sql()` lists only reviewed, current lessons of this teacher whose scope is confirmed for the same school. Every lesson read and write goes through `teacher_lesson_facts()`, which answers "not found" for any other lesson, then `verified_attendance_session()` inside a transaction.
- **Roster and record.** Students of the newest lesson of each class, limited to current placements. A record outside that set answers 403 "You cannot open this student". Each list and record view is written to `student_directory_access` (`teacher-roster`, `teacher-student`).
- **No SMS.** `teacher_no_sms()` answers only "this student has no verified family phone". No number or family name reaches the teacher's pages; the roster shows "Phone on file" or "No phone number".
- **No messages.** Saving sends nothing. The success message says "No message was sent".

## 3. The save rule (owner policy of 2026-12-17)

The owner set the policy: incomplete attendance stays a draft; complete attendance becomes final only through an explicit, clearly labelled confirmation; final attendance is read only for teachers; corrections go through the Principal workflow; recording respects school closures and approved exceptions.

1. Posted marks must match the class roster exactly. Each is Present, Late, Absent or none. Anything else, including Excused, is refused and nothing is written.
2. **"Save attendance" always writes a draft**, complete or not. A draft never records Absent for an unmarked student.
3. **"Make attendance final"** (`teacher_finalize_attendance()`) turns the saved draft into the final revision with exactly the same marks. It is refused while a student has no mark, or when someone saved in between (`changed`).
   - After a save that leaves every student marked, the page opens the dialog "Make attendance final?" with the counts and the buttons **Make attendance final** and **Keep as draft**. It is the approved dialog component, opened by `?final=1`, so it works without JavaScript.
   - The save bar also offers "Make attendance final" while the saved draft is complete and nothing is unsaved. An unsaved change hides it: only saved marks can be confirmed.
4. Checks before every write, in order: already final (`finalized`); someone saved since the page loaded (`changed`); not the lesson's day (`not_today`); **the calendar closes the day (`closed`)**; not started (`not_started`).
5. **Closures.** `teacher_day_status()` asks Codex's `academic_day_status()` (V2-06, `bcad3e8`): a school's approved exception takes precedence over a district closure. A closed day is read only, with "The school is closed on this day".
   - **Owner calendar policy (2026-12-17, implemented in `ae50765` on `v2/claude/08-timetable`):** a confirmed school day allows recording and making final; a closed day refuses both unless an approved school exception opens it; a day with no confirmed calendar (`unknown`) allows a draft but refuses "Make attendance final" with `calendar_unconfirmed`. The page then says: "The school calendar for today is not confirmed, so attendance can be saved as a draft but not made final. Ask the school office if this lasts."
   - The temporary stub is gone: the branch now uses Codex's `academic_day_status()` directly, and Codex's `write_attendance_revision()` applies the same rule to every route (`attendance_check_day_status()`, `610aa07`). The tests and both preview tools create a synthetic current year so that a confirmed day exists.
   - **For the owner:** attendance is taken only on the lesson's day (item 7). A draft saved on an unconfirmed day can therefore be made final only if the calendar is confirmed the same day; otherwise it stays a draft and needs the Principal correction workflow. Say if drafts from unconfirmed days should be finalizable later.
6. After the lesson is final, the teacher asks the principal for a correction (IB-36), using the V2-05 correction service. One waiting request per student and lesson; the teacher may take it back.
7. Attendance is taken only for today (T-07 note). Earlier days are shown, not edited.
8. **Deviation (owner-directed):** the "Make attendance final?" dialog and the save-bar button are not in the frozen T-02 frames. They reuse the approved dialog and button components without new tokens.

## 4. Deviations from the frames (for the owner and your review)

1. **No free periods, rooms or school year** on T-01 and T-07: there is no verified source. Rows show only reviewed lessons.
2. **Record source** shows "Manual", "Not marked yet" or "Unsaved change". There are no auto-marked records, so no "Auto-marked" row appears.
3. **Family contact** is only a sign (phone on file or not), not a name or number.
4. **Average, grades, messages, employee ID and department** show "Not available" or are left out. No source exists.
5. **Search, Mark all present and Reset** need JavaScript; without it they stay hidden and the form still saves.
6. **Leave guard** covers links, the class and period selects and closing the tab. It cannot cover the browser's back button in every browser.
7. **Pixel regression** (`png_diff.mjs`) compares Figma exports, not live pages, so it does not apply. Screens were compared with the frames by eye.

## 5. Requests to Codex (your files; I did not edit them)

1. **T-R1: teacher password change. Done.** Codex widened `staff_change_password()` (`cad474b`); T-10 now calls it with `ROLE_TEACHER` and the session epoch, and `teacher_account.php` is deleted.
2. **T-R2: scoped teachers are shut out (fixed by Codex in `ff464c4`, not yet integrated).** On this branch, `auth_require()` (`portal/lib/auth.php`, lines 159–165) redirects scoped staff from any folder named `teacher` to `../staff_account.php`, which does not exist under `portal/v2/`. So every teacher activated through the staff credential authority, including `qa-teacher`, is sent to a missing page. I did not change `auth.php` or rename folders. The preview uses a separate non-scoped synthetic teacher. Your `ff464c4` now matches the first folder under `portal/` only, which leaves `portal/v2/teacher/` open to the page's own role checks. **Verified on the combined branch (2026-12-17):** the activated `qa-teacher` signs in and opens `portal/v2/teacher/index.php` and `schedule.php`.
3. **Closed days. Done.** Integrated; `teacher_portal_test` runs on a synthetic calendar (44 checks with HTTP).
4. **Landing.** After review, please send teachers to `portal/v2/teacher/index.php` from `account_landing()`.
5. **Dataset test.** Unchanged from V2-05 §5.6: the shared database now holds 76 tables from both branches.

## 6. Tests and results (2026-12-17, on `baltimoreschool_dev` under the fixture lock)

| Check | Result |
|---|---|
| `tests/cli/teacher_portal_test.php` (new), with `BS2_TEACHER_BASE=http://127.0.0.1:8091` | 41/41 (after the 2026-12-17 policy change: draft, explicit final, closed day). Run without preview data; fixtures removed, none left. |
| `tools/design/cdp_teacher.mjs` (new, Chromium over CDP) | 63/63, including the "Make attendance final?" confirmation, Keep as draft, and the button hidden while marks are unsaved: every screen at 1440 and 390 (status 200, one h1, no overflow, labelled controls, no console or CSP error); denied states; counts; Mark all present fills unmarked rows only; the focused row never sits under the save bar; Reset and Leave dialogs; offline save keeps the marks; "Someone saved this class first" loads their marks and keeps the chosen ones; final save makes the lesson read only; correction request (browser and server refuse an empty reason), take back; a principal's correction is shown to the teacher; later lesson locked; T-10 field errors. |
| `principal_portal_test` / `cdp_principal` | 64/64, 47/47 (after the V2-05 review fixes, which also changed the T-10 profile save: see the [V2-05 handoff](V2_05_PRINCIPAL_HANDOFF.md) §9) |
| `shell_test` / `public_site_test` | 142/142, 345/345 |
| `route_guards_test` / guard inventory | 163/163; NONE 0, the six new pages SHARED |
| `auth`, `account_flow`, `account_views`, `school_authority_integrity`, `attendance_reporting`, `login_hardening`, `staff_offline_identity`, `notify_gateway` | All pass |
| `dev_dataset_test`, `registration_rules_test`, `legacy_relationship_containment_test` | 37/41, 18/26, 13/18. **The same checks fail on a clean export of the base commit**, so they come from the shared database (later migrations), not from this batch. |

- **Screenshots and check results:** [evidence/v2-04](evidence/v2-04/).
- **Compared with the frames by eye:** T-01, T-02 and T-07 at 1440; T-06 at 390. The rest is checked by automated means only.
- **Accessibility:** automated and code checks only. Not a conformance claim.

## 7. How to preview

1. Add the synthetic data under the lock: `C:\xampp\php\php.exe tools\teacher_preview_dev.php up` (between 04:00 and 19:00 New York time).
   - It creates the fictional teacher `qa-preview-teacher@example.test`. Its random password is kept only in the ignored `storage/dev/teacher-preview.json`.
   - It places 60 synthetic students in classes 7A, 7B and 8A and adds 14 lessons this week, with Period 2 running now, drafts, a waiting request and a principal correction.
   - Remove everything with `down`. The tests refuse to run while it is loaded.
2. Serve this checkout: `C:\xampp\php\php.exe -S 127.0.0.1:8091 -t .` from the worktree.
3. Sign in as the preview teacher and open:

   | Page | URL |
   |---|---|
   | Overview | `http://localhost:8091/portal/v2/teacher/index.php` |
   | Take attendance | `…/attendance.php` |
   | Roster | `…/students.php` |
   | Schedule | `…/schedule.php` |
   | Account | `…/account.php` |

## 8. Please look first at

1. `teacher_save_attendance()`: the roster match, the order of the conflict checks, and the draft or final choice.
2. `teacher_lesson_sql()` and `teacher_lesson_facts()`: the teacher and school boundary.
3. `teacher_no_sms()`: only the yes-or-no answer leaves the query.
4. `teacher_change_password()` (T-R1).
