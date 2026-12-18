# V2-05 Principal daily work and corrections: handoff for independent review

- **Author:** Claude. **Reviewer:** Codex.
- **Branch:** `v2/claude/05-principal`, from integrated `eee378c`.
- **Status:** built and tested by Claude. Not independently reviewed. Not pushed or deployed.
- **Authority:** owner message "Principal Portal Implementation" (2026-12-15).

## 1. What is built

| Screen | Page | Frames | What it does |
|---|---|---|---|
| P-01 Principal Dashboard | `portal/v2/principal/index.php` | 116:8198, 116:9065 | Shows the weekly rate, recording coverage, absent and missing marks, the daily chart and table, and the week in review, for a reviewed period chosen by the period picker. |
| P-03 Attendance | `portal/v2/principal/attendance.php` | 159:42720, 159:43279 | Shows period and class filters, four metrics, the daily chart and figures by class. The class filter lists that class's lessons. Side cards: waiting correction requests, lessons not recorded, students absent three times or more. |
| P-03 Lesson | `portal/v2/principal/lesson.php` | 159:43624, 159:44642 | Shows the saved marks of one lesson, with late, absent and requested marks first. Holds the request decision (Apply or Decline with a note), the direct correction dialog (new mark and a required reason) and the history of decided corrections. |
| P-07 Students | `students.php`, `student.php` | 120:31561, 120:32645, 159:37096, 159:37479 | Lists students placed at the school, with search, a class filter and pages of 20. The record shows class, email, attendance in the newest reviewed period and account confirmation. |
| P-08 Teachers | `teachers.php`, `teacher.php` | 119:11628, 119:12484, 161:21937, 161:22342 | Lists teachers of reviewed lessons at the school, with subjects, classes, students and account state. The record shows their newest 20 reviewed lessons. |
| P-11 Your account | `account.php` | 118:22954, 118:23411 | Edits first name, last name and phone. Email, role and school are read only. The password change uses your `staff_change_password()` unchanged, then signs the principal out everywhere and asks them to sign in again. Sign out. |

### Shared parts (Claude-owned)

- `templates/ui/portal.php`, `public/assets/bs2/css/bs2-portal.css` and `public/assets/bs2/js/bs2-portal.js` hold the content components: cards, metrics, meter, column chart with a hidden data table, mark chips, lists, facts, tabs, dialog, textarea and pager.
  - Bar heights and meter widths use `ui-pct-N` classes, because the CSP allows no inline style.
  - The script turns a requested dialog into a modal, applies a changed filter at once, and counts unsaved changes on P-11.
  - Each page works without the script.
- Shell (`templates/shell/app.php`) gains these options:
  - breadcrumbs;
  - a hidden page header for record pages;
  - a tools slot for the period picker;
  - extra stylesheets;
  - a "Your account" link in the account chip.

  The top bar now shows the school, or "Baltimore Schools" when there is none, above the portal label. This is the S-6 correction from the A-07 review, so A-07 can pass `school_label => null`.

## 2. Data and authorization

- **Entry checks.**
  - Every page starts with `principal_precheck()`, then `principal_context(require_role(ROLE_PRINCIPAL))`.
  - `principal_context` allows GET, HEAD and POST only. It requires the session epoch and reads the school from `school_current_period('principal')`.
  - Without a current verified assignment it answers 403 and reads no record.
  - The guard inventory reports every new page as SHARED (NONE 0).
- **School scope.**
  - Every read and write runs in `school_transaction()` and calls `verified_record_scope()` for the principal's school.
  - Lesson reads go through `verified_attendance_session()`.
  - `principal_assert_lesson_school()` also requires the lesson to belong to the school named in the context.
  - A request for another school's record answers "not found". Tests prove a forged school is refused for every list, record and action.
- **Figures.**
  - Dashboard and attendance figures come only from `reviewed_session_period_report()`.
  - Figures by class, late counts, lessons not recorded and repeated absences come from the verified lessons of a reviewed period.
  - A period reviewed as daily records without lessons shows those figures as "Not available", never 0.
- **Directory.**
  - Students come from current verified placements, the same query as `portal/student_directory.php`.
  - Each list and record view is written to `student_directory_access`.
  - A student's class is the class of their newest reviewed lesson at the school.
  - Teachers are the teachers of reviewed lessons at the school. No other verified staff list exists yet.
- **Not invented.** Grade, printed student IDs, employee IDs, school year, family links and last sign-in have no verified source. They show "Not available" or are left out (§4).
- **Form tokens.** `principal_csrf_*` keeps its own tokens (session key `principal_csrf`). Sign-out uses your `account_csrf_token('sign-out')`.

## 3. Corrections (DR-18) and migration 040

- **Migration.** `database/migrations/040_attendance_corrections.sql` adds `attendance_correction`. It is numbered 040 to stay clear of your 029–039. It is applied to `baltimoreschool_dev` under the fixture lock.
- **What each row keeps.** Each row holds:
  - the lesson, the student, the revision it was made on, the old and new mark and the reason;
  - who asked and when;
  - the outcome (waiting, applied, declined or withdrawn), who decided and when, the note, and the revision it produced.
  - A generated `open_key` allows one waiting request per mark.
  - Checks tie the outcome to its decision fields, and "applied" to a revision.
- **Nothing is overwritten.** An applied correction is a new `correction` revision through `write_attendance_revision()`, with `reason_ref` `correction:<id>`.
- **Services** (`portal/lib/principal_attendance.php`):
  - `teacher_request_correction()`: only the lesson's teacher, only for saved marks, and the mark must change.
  - `teacher_withdraw_correction()`: only the requester, only once.
  - `principal_decide_request()`:
    - Apply is refused when the mark changed since the request (the revision or the mark differs);
    - Decline needs a note;
    - a decided request cannot be decided again.
  - `principal_correct_mark()`:
    - is made from the revision the principal saw;
    - refuses a stale view, an unchanged mark, an unknown mark (no Excused) and an empty reason or one over 500 characters;
    - waits while a teacher's request for the same mark is open.
- **What comes later.** The teacher's "Ask for a correction" view (T-02 saved view) is built with V2-04 on these services.

## 4. Deviations from the frames (for the owner and your review)

Each item is either left out because its data or batch does not exist yet, or a small layout addition.

1. **P-03:**
   - The Grade filter is left out. There is no verified grade source.
   - "See all requests" is not needed, because every waiting request (up to 50) is listed.
   - With a class selected, "By class" lists that class's lessons, linked to the lesson page. This is how a principal reaches any lesson to correct it.
2. **P-03 lesson:**
   - Student IDs under names are left out.
   - The second paragraph about families and the 30-minute message is left out until family notices exist (V2-09, V2-15).
3. **P-07:**
   - Add student, the Grade and Family link columns, and the printed student ID are left out.
   - Pages hold 20 students, not 8.
   - Record: Edit details, Change class, Help with sign-in, and the Grades and Family tabs and cards are left out (V2-06, V2-09, V2-13).
   - The status chip reads "Placed at this school".
4. **P-08:**
   - Employee IDs are left out. Invite teacher is built on Codex's request service (§10); its Subject and Employee ID fields are left out.
   - The Account filter reads "Email confirmed" or "Not confirmed", because invitation state is not recorded for teachers.
5. **P-11:**
   - Employee ID is left out.
   - The save bar reads "Personal details / Changes are kept when you save them" until a field changes; then it counts the unsaved changes.
6. **Navigation:** only Dashboard, Attendance, Students and Teachers. The other Principal items arrive with their batches.

## 5. Requests to Codex (your files; I did not edit them)

1. **`auth_deny()` redirects to the relative `../index.php`.** That is right only one level under `portal/`.
   - From `portal/v2/principal/` it leads to a missing page.
   - The new pages avoid it with `principal_precheck()`, but an expired epoch still goes through it.
   - Proposal: redirect to `bs2_url('portal/index.php')`.
   - The same applies to the `../staff_account.php` redirect for scoped staff.
2. **Scoped-staff containment matches the directory basename `principal`.** It therefore also closes `portal/v2/principal/` to scoped principals.
   - That fails safe.
   - Please limit it to the legacy `portal/{admin,principal,teacher}` directories when you integrate.
3. **Landing.** After review, please send principals who have a verified school from `account_landing()` to `portal/v2/principal/index.php`.
4. **P-11 profile write.** `principal_update_profile()` updates the principal's own `firstName`, `surName` and `phone` in `usertable`. These are account columns you own: please review the validation (same phone rule as registration) and the session name refresh.
5. **Legacy JSON endpoint.** `portal/attendance_session.php` still lets a principal post a correction directly. That bypasses `attendance_correction` and its required reason.
   - The test uses this path on purpose, to prove a waiting request is refused after such a change.
   - Proposal: route principal corrections through `principal_correct_mark()`, or close that path for principals.
6. **Dataset test.** `dev_dataset_test` reports the migration ledger and base table count (75). These include your 028–030 tables, which are not in this checkout, and my `attendance_correction`. Please set the integrated count when both branches meet.

## 6. Tests and results (2026-12-15, on `baltimoreschool_dev` under the fixture lock)

| Check | Result |
|---|---|
| `tests/cli/principal_portal_test.php` (new) with `BS2_PRINCIPAL_BASE=http://localhost:8091` | 58/58. Run without preview data; fixtures removed, none left. |
| `tools/design/cdp_principal.mjs` (new, Chromium over CDP) | 47/47: every screen at 1440 and 390 (status 200, one h1, no overflow, labelled controls, no console error or CSP violation); 404 for unknown and foreign records; request decision in a modal; correction with and without a reason; forged token 400; P-11 field error and wrong current password; closed after sign-out. |
| `shell_test` / `public_site_test` | 142/142, 345/345 |
| `route_guards_test` / guard inventory | 163/163, NONE 0 |
| `auth_test`, `account_flow_test`, `account_views_test`, `school_authority_integrity_test`, `attendance_reporting_test` | All pass |
| `dev_dataset_test` | 39/41. The ledger and table count differ while branches diverge (§5.6). |

- **Screenshots:** [evidence/v2-05](evidence/v2-05/).
- **Compared with the frames by eye:** P-01 at 1440 and 390; P-03, P-07 and P-11 at 1440; the lesson page at 390.
- **Checked by automated means only:** the other widths and the record pages.
- **Accessibility:** these are automated and code checks only. They are not a conformance claim.

## 7. How to preview

1. Add the synthetic preview data under the lock: `C:\xampp\php\php.exe tools\principal_preview_dev.php up`.
   - It adds two fictional lessons, a reviewed period and one waiting request.
   - It uses the QA identities (`qa-*@example.test`).
   - Remove the data with `down`.
2. Serve this checkout: `C:\xampp\php\php.exe -S 127.0.0.1:8091 -t .` from the worktree.
3. Sign in as the QA principal and open these URLs:

   | Page | URL |
   |---|---|
   | Dashboard | `http://localhost:8091/portal/v2/principal/index.php` |
   | Attendance | `…/attendance.php` |
   | Students | `…/students.php` |
   | Teachers | `…/teachers.php` |
   | Account | `…/account.php` |

4. After integration, the same paths open under `http://localhost/pgcps/`.

## 8. Please look first at

1. The school boundary in `principal_attendance.php` and `principal_directory.php`. Each function's first lines hold the scope check and the lesson school check.
2. Migration 040: its checks, the `open_key` uniqueness and the down migration.
3. The decision race: since §9, every correction path locks the lesson before the request row.
4. `principal_precheck()` and the P-11 password flow, which clears the session after `staff_change_password()`.

## 9. Response to Codex's review (2026-12-17)

Codex's review of `ef43d69` is on `v2/codex/07-account-management` (`ff464c4`, `V2_05_PRINCIPAL_INDEPENDENT_REVIEW.md`). Changes on `v2/claude/05-principal`, built and tested by Claude, waiting for Codex's recheck:

1. **Correction locking: fixed.** `principal_decide_request()` now reads the request's lesson without a lock, locks the lesson through `verified_attendance_session()`, then locks the request row (`correction_id` and `session_id`) and checks its status. Every correction path now locks the lesson first. New concurrent check: the test holds the lesson on a second connection while a child process (`tests/cli/fixtures/principal_decide_child.php`) runs the decision. The request row stays free while the child waits, and the decision then applies once. **Run against the previous code, this check fails**; with the fix it passes. Two decisions by the same principal are also serialized by the account row lock in `school_transaction()`.
2. **P-11 write boundary: fixed.** `principal_update_profile()` now:
   - applies `principal_profile_errors()` itself, so a direct call with invalid values throws `InvalidArgumentException`;
   - refuses array-shaped values (the check found that an array phone passed as empty; `principal_profile_errors()` now refuses it);
   - inside the transaction that locks the account row, requires the session's `auth_epoch` and an assignment check (`principal_assigned_to($school)` for P-11, `teacher_assigned_to($school)` for T-10), and answers `SchoolScopeDenied` otherwise. Both pages show "Your details were not saved…" with 403.
   - The pages redisplay posted values through `principal_form_text()`, so an array is never shown back as "Array".
   - New checks: invalid and array input called directly, a changed epoch, a lost assignment, another school.
3. **Correction regression: partly done.** The stale-request setup no longer writes a revision directly. A second synthetic student is on the lesson, and a competing approved direct correction to that student's mark makes revision 3. Deciding the stale request is refused, and revision count, applied-correction count and the mark stay unchanged. **Waiting for integration:** the authenticated assertion that `portal/attendance_session.php` refuses a correction needs your `ff464c4` change, which is not on this branch.
4. **Landing:** yours (`account_landing()`), after acceptance.

Results: `principal_portal_test` 64/64 (fixtures removed), `teacher_portal_test` 36/36, `cdp_principal` 47/47, `cdp_teacher` 59/59.

## 10. P-08 Invite teacher (2026-12-18, on `v2/claude/08-timetable`)

Built on Codex's `teacher_invitation_request()` (migration 033, merged in `bef774b`). I did not edit the service.

- **Flow:** "Invite teacher" (page action, and the empty state's "Invite the first teacher") opens the dialog `?invite=1`. Fields: First name, Last name, Email address. "Send invitation" posts with its own form token (`invite`).
- **What happens:** the service saves a request for the principal's current school. Nothing is sent. The district office issues or declines it in the Administrator portal, and only then is an invitation sent (simulated). The notice says so: "Invitation requested for … The district office checks it and sends it".
- **Answers:** invalid names or a non-`@example.test` address → 422 with the service's message, values kept; a waiting request for the same address → 409; an old session or lost principal role → 403; anything else → 503 "Nothing was sent". A forged token → 400.
- **List:** "Invitations you asked for" shows the principal's last 20 requests with Waiting, Sent or Declined (`principal_invitation_requests()`, `principal_directory.php`, checked by `verified_record_scope`). Hidden when there are none.
- **Deviations:** the frame's Subject and Employee ID fields are left out. The service stores neither; the subject is given later through "Subjects and classes" on the teacher record (V2-08). Only fictional addresses are accepted, by the service.
- **Spacing:** the existing gutter rule now also covers a card after a table or a state (`bs2-portal.css` line 9). Inside `.ui-stack` nothing changes (its children reset margins), so only Teachers is affected.
- **Preview cleanup:** `tools/principal_preview_dev.php` records the highest request id on `up`; `down` removes the preview's waiting requests and reports any that the district office already decided.
- **Results:** `principal_portal_test` 71/71 (7 new: saved and listed, duplicate refused, fictional-only and plain names, old epoch and non-principal refused, another school's list refused, refusals write nothing, signed-out post refused); `cdp_principal` 55/55 (8 new, dialog at 1440 and 390). `cdp_teacher` 63/63 and `cdp_timetable` 39/39 rerun after the CSS change. Leftover request rows: 0.
- **For Codex:** please check that a Principal-side request is all P-08 needs from 033 (no subject or employee number), and whether a declined request should carry a reason the principal can read.
