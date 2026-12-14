# Navigation Matrix

Every destination in the five portals, whether it works today, and where it belongs in the new navigation. This is the consolidated matrix requested with the Phase 3 approval (D-033). The same list is on [Figma board 4.8](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=108-10654).

**Basis (2026-12-12).** "Opened in a browser" and "Tested" refer to Codex's recorded checks. "Code read" means the page was read, not run, so treat it as likely and unconfirmed. Paths are relative to `portal/`.

| Status | Meaning |
|---|---|
| **Functional** | Exists and does its main job, as far as has been checked |
| **Defective** | Exists, but has a known fault, missing action or sample content |
| **Proposed** | Decided or suggested; nothing is built |
| **Unavailable** | A file or menu entry exists but is blocked, on hold or obsolete |

**Update (2026-12-14).** All 47 screens now have a design. The link and preview for each are in [PHASE_7_HANDOFF.md](PHASE_7_HANDOFF.md). One entry was wrong and is corrected: the Administrator "Change password" file is an upload form, not a password page. The Principal Students and Teachers pages have since been closed by Codex until access checks are finished (B1-09); a read-only student list is open. The table below shows the state on 2026-12-12 otherwise.

**Final update (2026-12-14).** The table below is the state of 2026-12-12 and is kept as history. What is open, closed, built or tested now is in the [final handoff](V2_FINAL_HANDOFF.md). Changes since then:

| Portal | Change |
|---|---|
| Principal | Attendance, Schedule and Reports are closed too, until their access checks are finished |
| Teacher | Attendance, Auto-absence and Schedule are closed. New services for attendance and the timetable exist in development. |
| Parent | Only the profile page is open |
| Administrator | Sessions, Levels and Courses have new designs: School years, Grades and classes, Subjects (A-05 to A-07, approved, not built). Departments, Program types and Textbooks move to Version 3.0. Course of study is not needed (N-3). |
| Public website | Designed as W-01 to W-06, approved, not built |

**Additions (2026-12-14, waiting for the owner’s review).** One new menu entry, **Documents**. It is shown only when its page is built (V2-12).

| Portal | Group | Place | Page | Screen |
|---|---|---|---|---|
| Principal | School operations | After Reports | `principal/documents.php` | P-12 |
| Teacher | My classes | After Schedule | `teacher/documents.php` | T-11 |
| Student | Learning | After Courses | `student/documents.php` | S-08 |
| Parent | School | Unchanged | `parent/documents.php` | F-06 |
| Administrator | Workspace | After Schools | `admin/documents.php` | A-08 |

Pages that are opened from another page and have no menu entry: lesson (P-03), family record (P-09), publishing and reviewing reports (P-06), preparing reports (T-09), read-only conversation (P-05), rules for documents (A-08).

## Summary

| Portal | Functional | Defective | Proposed | Unavailable |
|---|---|---|---|---|
| Principal | 1 | 8 | 1 | 4 |
| Teacher | 5 | 6 | 0 | 0 |
| Parent | 7 | 2 | 1 | 1 |
| Student | 7 | 1 | 0 | 0 |
| Administrator | 3 | 2 | 1 | 7 |

## Principal

Groups approved in D-032 and D-033.

| Group | Item | Page | Status | What was found | In the new navigation |
|---|---|---|---|---|---|
| Overview | Dashboard | `principal/index.php` | **Defective** | Code read. Two totals are wrong: Faculty Members and Parents (CD-04) | Show |
| Overview | Analytics | `principal/analytics.php` | **Defective** | Opened in a browser. Charts need an external script and a diagnostics strip is visible (BL-04) | Show |
| School operations | Attendance | `principal/attendance.php` | **Defective** | Opened in a browser. Daily report and detail view say “coming soon” | Show |
| School operations | Schedule | `principal/schedule.php` | **Defective** | Assigning students to a class does not work (UD-01). Conflict list says “coming soon” | Show |
| School operations | Communications | `principal/communications.php` | **Defective** | Opened in a browser. Totals are always 0 (UD-06). Direct message and reports say “coming soon” | Show |
| School operations | Reports | `principal/reports.php` | **Defective** | Opened in a browser. “View all reports” says “coming soon” | Show |
| Management | Students | `principal/students.php` | **Unavailable** | Closed until access checks are finished (B1-09). `student_directory.php` shows names and IDs only | Show. Open the read-only list for now |
| Management | Teachers | `principal/teachers.php` | **Unavailable** | Closed until access checks are finished (B1-09) | Keep in the design. Hide in code until Codex reopens it |
| Management | Parents | `principal/parents.php` | **Unavailable** | Blocked on purpose until parent links can be verified (B1-12) | Keep in the design. Hide in code until Codex reopens it |
| Management | Administration | `principal/administration.php` | **Defective** | Opened in a browser. Account totals use the wrong roles (BL-05) and sample data can appear | Show |
| Management | Parent link requests | No page | **Proposed** | Approval by the principal is decided (D-004); the screen is not built | Place it inside Parents, not in the sidebar |
| Account menu | Profile | `principal/profile.php` | **Defective** | The account query fails (CD-01) | Show in the account menu |
| Account menu | Sign out | `principal/logout.php` | **Functional** | Code read, not run in a browser | Show |
| Removed | People | No page | **Unavailable** | In the approved V2 picture only. Replaced by Students, Teachers and Parents | Obsolete |

## Teacher

Groups set in D-033: every page in the current menu is kept.

| Group | Item | Page | Status | What was found | In the new navigation |
|---|---|---|---|---|---|
| No label | Overview | `teacher/index.php` | **Functional** | Code read | Show |
| Attendance | Take attendance | `teacher/attendance.php` | **Defective** | Saves, but always today, always class 1, and saving twice creates duplicates (C-05, C-06, UD-02) | Show |
| Attendance | Auto-absence | `teacher/auto_absence.php` | **Defective** | Run by hand works in code. Manual override always fails (CD-03) | Show in the Attendance group |
| My classes | Grades | `teacher/grades.php` | **Functional** | Code read. Grade scale differs between pages (G-1) | Show |
| My classes | Assignments | `teacher/assignments.php` | **Defective** | Lists work. Teachers cannot create an assignment | Show |
| My classes | Roster | `teacher/students.php` | **Functional** | Code read | Show |
| My classes | Schedule | `teacher/schedule.php` | **Functional** | Code read | Show |
| Follow-up | Messages | `teacher/messages.php` | **Defective** | Parent replies are real. The sent-message history is sample data | Show |
| Follow-up | Reports | `teacher/reports.php` | **Defective** | Contains placeholder content | Show |
| Account menu | Profile | `teacher/profile.php` | **Defective** | Contains placeholder content | Show in the account menu |
| Account menu | Sign out | `teacher/logout.php` | **Functional** | Code read | Show |

## Parent

No change to the groups. Until a child link is approved, these pages show no child data.

| Group | Item | Page | Status | What was found | In the new navigation |
|---|---|---|---|---|---|
| Family | Overview | `parent/index.php` | **Functional** | Code read. Per-child access check still to be verified | Show |
| Family | Attendance | `parent/attendance.php` | **Functional** | Code read. Same access check | Show |
| Family | Grades | `parent/grades.php` | **Functional** | Code read. Same access check | Show |
| Family | Assignments | `parent/assignments.php` | **Functional** | Code read. Same access check | Show |
| School | Schedule | `parent/schedule.php` | **Functional** | Code read. Same access check | Show |
| School | Documents | `parent/documents.php` | **Defective** | Shows sample documents only | Keep. Show as unavailable until real documents exist |
| School | Messages | `parent/messages.php` | **Defective** | Shows sample messages only | Keep. Show as unavailable until real messages exist |
| Account menu | Profile | `parent/profile.php` | **Functional** | Tested by Codex | Show in the account menu |
| Account menu | Sign out | `parent/logout.php` | **Functional** | Code read | Show |
| Not linked | Course registration | `parent/registration.php` | **Unavailable** | Obsolete: the file it needs does not exist | Leave out. Owner to confirm it can be retired |
| Family | Child link status | No page | **Proposed** | Requests are stored (D-013); there is no page for them | Place it on Overview, not in the sidebar |

## Student

No change to the groups.

| Group | Item | Page | Status | What was found | In the new navigation |
|---|---|---|---|---|---|
| My school | Overview | `student/index.php` | **Functional** | Code read | Show |
| My school | Grades | `student/grades.php` | **Functional** | Code read | Show |
| My school | Attendance | `student/attendance.php` | **Functional** | Code read | Show |
| My school | Assignments | `student/assignments.php` | **Functional** | Code read | Show |
| Learning | Schedule | `student/schedule.php` | **Defective** | Includes sample timetable logic | Show |
| Learning | Courses | `student/courses.php` | **Functional** | Code read | Show |
| Account menu | Profile | `student/profile.php` | **Functional** | Code read | Show in the account menu |
| Account menu | Sign out | `student/logout.php` | **Functional** | Code read | Show |

## Administrator

The current menu links Dashboard, User and School. The setup pages are on hold (D-005).

| Group | Item | Page | Status | What was found | In the new navigation |
|---|---|---|---|---|---|
| Workspace | Dashboard | `admin/index.php` | **Defective** | Opened in a browser. One figure is fixed at 53% and others are empty (BL-03) | Show |
| Workspace | Users | `admin/user.php` | **Functional** | Code read. Adding accounts safely still needs work | Show |
| Workspace | Schools | `admin/school.php` | **Functional** | Opened and refreshed in a browser | Show |
| Academic setup | Sessions | `admin/session.php` | **Unavailable** | On hold, not linked today | Design kept. Hide in code until released |
| Academic setup | Departments | `admin/department.php` | **Unavailable** | On hold, not linked today | Same |
| Academic setup | Levels | `admin/level.php` | **Unavailable** | On hold, not linked today | Same |
| Academic setup | Programme types | `admin/programmetype.php` | **Unavailable** | On hold, not linked today | Same |
| Academic setup | Courses | `admin/course.php` | **Unavailable** | On hold, not linked today | Same |
| Academic setup | Textbooks | `admin/textbook.php` | **Unavailable** | On hold. File upload and download are blocked | Same |
| Not linked | Course of study | `admin/courseofstudy.php` | **Unavailable** | On hold, not linked today | Leave out of the menu |
| Account menu | Change password | No page | **Proposed** | `admin/changepassword.php` is an unrelated upload form, which nothing links to | New page, A-04. Add the link when it is built |
| Account menu | Profile | No page | **Defective** | The current menu entry goes nowhere (BL-07) | Leave out until a page exists |
| Account menu | Sign out | `admin/logout.php` | **Functional** | Tested in a browser | Show |

## Teacher groups

| Group | Items | Reason |
|---|---|---|
| No label | Overview | The landing page stands alone |
| Attendance | Take attendance, Auto-absence | Auto-absence changes attendance records, so it belongs beside them |
| My classes | Grades, Assignments, Roster, Schedule | Day-to-day class work |
| Follow-up | Messages, Reports | Teachers review a report, then contact a family. Both happen after class |

The order of the approved screen is kept: Overview, Attendance, Grades, Assignments. "Workspace" is no longer used as a label here.

## Rules

- A page that is Defective stays in the menu, because removing it would remove a feature people have today.
- An Unavailable or Proposed page is never rendered as a working link. The design keeps its place so that it can be switched on later.
- The menu is not the permission check. Codex enforces access on the server.

## Open points

| ID | Question | Recommendation | Blocks design? |
|---|---|---|---|
| N-3 | Is Course of study needed? | Leave it out until the Administrator screens are designed | No |
| N-4 | Can the old parent course registration page be retired? | Yes. The file it depends on does not exist | No |
