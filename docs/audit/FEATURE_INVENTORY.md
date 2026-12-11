# Feature Inventory

Evidence tags: **[V]** verified in source · **[A]** assumption · **[R]** needs runtime verification · **[P]** proposed.
Status: **Implemented** (real database reads/writes, no mock data) · **Partial** (real data with simulated or missing parts) · **Placeholder** (hard-coded or simulated data, or a fake success response) · **Broken** (references files, tables or columns that do not exist) · **Legacy** (belongs to a different system).

"Implemented" means the source code performs real database operations. It does **not** mean the feature was exercised in a browser; every row needs runtime confirmation before it counts as working. [R]

Related: [PROJECT_AUDIT](PROJECT_AUDIT.md) · [INFORMATION_ARCHITECTURE](INFORMATION_ARCHITECTURE.md) · [DATABASE_ARCHITECTURE](DATABASE_ARCHITECTURE.md)

---

## 1. Roles

| categoryID | Role | Portal folder | Login redirect | Can self-register |
|---|---|---|---|---|
| 1 | Administrator | `portal/admin/` | `admin/index.php` | **Yes**, through the API (vulnerability, see Security §3.2) [V] |
| 2 | Principal | `portal/principal/` | `principal/index.php` | Yes, through the API (vulnerability) [V] |
| 3 | Teacher | `portal/teacher/` | `teacher/index.php` | Yes, through the API (vulnerability); the UI says staff cannot [V] |
| 4 | Parent | `portal/parent/` | `parent/index.php` | Yes, through `parent_register.php` (intended) [V] |
| 5 | Student | `portal/student/` | `student/index.php` | Yes, through `student_enroll.php` (intended) [V] |

Source: [portal/login.php:51-71](../../portal/login.php#L51-L71), [portal/register_handler.php:27-41](../../portal/register_handler.php#L27-L41).

---

## 2. Public website

| Feature | Purpose | Files | Status | Notes |
|---|---|---|---|---|
| Landing page | Marketing, entry to sign-in and registration | [index.html](../../index.html), [css/landing.css](../../css/landing.css) | **Partial** [V] | Hero, info sections, stats, events, newsletter and footer exist. 32 links are `href="#"`. The English/Spanish switch does nothing. The newsletter form has no back end. `js/landing.js` is empty. |
| Template pages | About, Courses, Team, Testimonials, Contact, 404 | [public/*.html](../../public/) | **Legacy/Orphaned** [V] | Unmodified eLEARNING template. Nothing links here, and the pages link to a `public/index.html` that does not exist. The contact form has no back end. |
| Design references | Figma exports | [assets/design-reference/](../../assets/design-reference/) | Reference only | Landing, sign-in states, OTP, parent and student registration |

## 3. Authentication and registration

| Feature | Purpose | Files | Dependencies | Status | Notes |
|---|---|---|---|---|---|
| Sign-in page | Email + password form with show/hide password and error states | [portal/index.php](../../portal/index.php), [css/signin.css](../../css/signin.css) | jQuery, `login.php` | **Implemented** [V] | `?role=student` links Sign Up to `student_register.php`, which does not exist (**Broken** link). "Forgot password" is `href="#"` (**Placeholder**). The testimonial arrows do nothing. |
| Login endpoint | Credential check, session, role redirect | [portal/login.php](../../portal/login.php) | `usertable` | **Implemented** [V] | MD5 only. Does not check `email_verified`. Logins fail for accounts created by the principal portal (bcrypt). |
| Parent registration | Parent account + links to student IDs | [portal/parent_register.php](../../portal/parent_register.php), [portal/register_handler.php](../../portal/register_handler.php) | `usertable`, `studentparenttable`, `mail()` | **Implemented** [V] | Links to any existing student ID without proof (Critical, see Security §3.7). |
| Student enrollment | Student self-registration | [portal/student_enroll.php](../../portal/student_enroll.php), [portal/register_handler.php](../../portal/register_handler.php) | `usertable`, `student`, `mail()` | **Implemented** [V] | "Student ID reuse" overwrites an existing incomplete student record instead of inserting ([register_handler.php:160-260](../../portal/register_handler.php#L160-L260)). Uses columns that are not in the export (`dateOfBirth`, `address`, `parentName`, `relationship`, …) [R]. |
| Email OTP | 6-digit code, 15-minute expiry | [portal/components/otp_modal.php](../../portal/components/otp_modal.php), [portal/verify_otp.php](../../portal/verify_otp.php), [portal/verify_otp_handler.php](../../portal/verify_otp_handler.php), [portal/resend_otp.php](../../portal/resend_otp.php) | `usertable.verification_*`, `mail()` | **Implemented** [V] | Two OTP user interfaces (modal and page). Resend returns the code in its JSON response. With local mail unavailable, the code is written to the PHP error log. |
| Email link verification | Token link for parents | [portal/verify_email.php](../../portal/verify_email.php) | `usertable` | **Partial** [V] | Uses the same token as the OTP; parent role only. |
| Forgot / reset password | — | — | — | **Missing** [V] | No implementation anywhere (principal "reset password" is a fake success, see §7). |
| Session timeout | — | [essentials/checklogin.php](../../essentials/checklogin.php) | — | **Not wired** [V] | The helper exists but nothing includes it. |
| Logout | Clear session | `portal/*/logout.php` (5 copies) | — | **Implemented** [V] | — |

## 4. Teacher portal (`portal/teacher/`)

Guard: `categoryID == 3` on every user-facing page except `test_sms.php`. [V]

| Feature | Purpose | Files | Tables | Status | Notes |
|---|---|---|---|---|---|
| Dashboard | Today's classes, student counts, quick actions | [index.php](../../portal/teacher/index.php) | `teacherschedule`, `teacherstudenttable`, `attendance`, `subjects` | **Implemented** [V] | — |
| Manual attendance | Mark present/absent/late per class and period | [attendance.php](../../portal/teacher/attendance.php) | `attendance`, `teacherstudenttable`, `classtable` | **Implemented** [V] | Marking a student absent **sends an SMS to the parent** ([attendance.php:56](../../portal/teacher/attendance.php#L56)). No unique key, so duplicates are possible. |
| Auto-absence | Marks unmarked students absent 10 minutes after class start | [auto_absence.php](../../portal/teacher/auto_absence.php) | `teacherschedule`, `attendance` | **Implemented** [V] | Runs when the teacher clicks a button, not on a schedule. Sends SMS for each absence. Manual override queries `attendance.id`, but the export's primary key is `attendanceID` (**likely Broken**, [R]). |
| Grades | Enter points; percentage and letter calculated | [grades.php](../../portal/teacher/grades.php) | `student_grades`, `assignments`, `subjects` | **Implemented** [V] | No check that the student or assignment belongs to the teacher. |
| Assignments | List of assignments with statistics | [assignments.php](../../portal/teacher/assignments.php) | `assignments`, `student_grades`, `subjects` | **Partial** [V] | Read-only. "Create Assignment" links to `create_assignment.php`, which does not exist (**Broken**). Also links to a missing `test_db.php`. |
| Students | Roster, details, contact | [students.php](../../portal/teacher/students.php) | `teacherstudenttable`, `usertable`, `attendance`, `student_grades` | **Partial** [V] | The SMS button is simulated with a timeout ([students.php:1079](../../portal/teacher/students.php#L1079)). |
| Schedule | Weekly timetable | [schedule.php](../../portal/teacher/schedule.php) | `teacherschedule`, `subjects`, `classtable` | **Implemented** [V] | — |
| Messages (SMS replies) | Read and answer parent SMS replies | [messages.php](../../portal/teacher/messages.php) | `sms_replies` | **Partial** [V] | Reply sends a real SMS. Templates and message history are hard-coded sample arrays ([messages.php:160-179](../../portal/teacher/messages.php#L160)). Not scoped to the teacher's own students. |
| Inbound SMS webhook | Store parent replies, auto-respond | [handle_sms_replies.php](../../portal/teacher/handle_sms_replies.php) | `sms_replies`, `studentparenttable` | **Implemented** [V] | Creates `sms_replies` at runtime with a **different column set** from the export (see Database §6). No Twilio signature check. |
| Reports | Attendance, grade, communication and behavior reports | [reports.php](../../portal/teacher/reports.php) | none | **Placeholder** [V] | Every figure is a hard-coded PHP array; zero queries. |
| Profile | Teacher profile, stats, preferences | [profile.php](../../portal/teacher/profile.php) | none | **Placeholder** [V] | Hard-coded arrays; zero queries; save actions are client-side only. |
| SMS test page | Developer tool | [test_sms.php](../../portal/teacher/test_sms.php) | Twilio | **Dev tool / Critical risk** [V] | No role check; sends SMS to any number. |
| SMS helpers | Send, look up parent phone, compose absence message | [sms_functions.php](../../portal/teacher/sms_functions.php) | Twilio, `studentparenttable`, `usertable` | **Implemented** [V] | Placeholder credentials in the working tree. |

## 5. Student portal (`portal/student/`)

Guard: `categoryID == 5`; all data is scoped to `$_SESSION['userID']`. [V]

| Feature | Files | Tables | Status | Notes |
|---|---|---|---|---|
| Dashboard | [index.php](../../portal/student/index.php) | `student_subjects`, `student_grades`, `attendance`, `assignments` | **Implemented** [V] | Chart.js |
| Grades | [grades.php](../../portal/student/grades.php) | `student_grades`, `assignments`, `subjects` | **Implemented** [V] | `?subject=` filter |
| Assignments | [assignments.php](../../portal/student/assignments.php) | `assignments`, `student_grades`, `student_subjects` | **Implemented** [V] | Status/subject/type filters |
| Attendance | [attendance.php](../../portal/student/attendance.php) | `attendance` | **Implemented** [V] | Month/subject filters |
| Courses | [courses.php](../../portal/student/courses.php) | `student_subjects`, `subjects`, `usertable` | **Implemented** [V] | — |
| Schedule | [schedule.php](../../portal/student/schedule.php) | `student_subjects`, `subjects` | **Partial** [V] | Enrolled subjects are real, but the weekly timetable is **generated in code** ("sample weekly schedule", [schedule.php:54](../../portal/student/schedule.php#L54)) instead of read from `studentschedule`. |
| Profile | [profile.php](../../portal/student/profile.php) | `usertable`, `student`, `classtable`, `gradetable` | **Implemented** [V] | Updates name, email and phone. |

## 6. Parent portal (`portal/parent/`)

Guard: `categoryID == 4`; child data is scoped by `studentparenttable.parentid = session userID`. [V]

| Feature | Files | Status | Notes |
|---|---|---|---|
| Dashboard | [index.php](../../portal/parent/index.php) | **Implemented** [V] | Children summary, recent grades, attendance, assignments |
| Attendance | [attendance.php](../../portal/parent/attendance.php) | **Implemented** [V] | — |
| Grades | [grades.php](../../portal/parent/grades.php) | **Implemented** [V] | — |
| Assignments | [assignments.php](../../portal/parent/assignments.php) | **Implemented** [V] | — |
| Schedule | [schedule.php](../../portal/parent/schedule.php) | **Implemented** [V] | [R] whether it reads `studentschedule` correctly |
| Messages | [messages.php](../../portal/parent/messages.php) | **Placeholder** [V] | Sample message array ([messages.php:35](../../portal/parent/messages.php#L35)) and a "phone simulation" UI. Parents communicate by real SMS outside the app. |
| Documents | [documents.php](../../portal/parent/documents.php) | **Placeholder** [V] | Report cards and transcripts are hard-coded (`$documentsData`). Upload is client-side only. |
| Profile | [profile.php](../../portal/parent/profile.php) | **Placeholder/Partial** [V] | "Sample profile data" ([profile.php:55](../../portal/parent/profile.php#L55)); photo upload simulated |
| Registration (old) | [registration.php](../../portal/parent/registration.php) | **Broken / Legacy** [V] | Includes `LeftMenu.php`, `head.php`, `header.php` and `footer.php`, which do not exist in `parent/`. Calls `registrationdata.php` and `../principal/subjectdata.php`, which do not exist. |

## 7. Principal portal (`portal/principal/`)

| Feature | Files | Guard | Status | Notes |
|---|---|---|---|---|
| Dashboard | [index.php](../../portal/principal/index.php) | Yes | **Implemented** [V] | School-wide counts and charts |
| Students | [students.php](../../portal/principal/students.php) | Yes + CSRF | **Implemented** [V] | Add/edit/delete, details, grades, attendance, intervention flag. Add uses `password_hash` (login incompatible). "Send parent message" is logged only ("parent system not implemented yet", [students.php:643](../../portal/principal/students.php#L643)). |
| Teachers | [teachers.php](../../portal/principal/teachers.php) | Yes + CSRF | **Implemented / Broken insert** [V] | Add, edit, details, schedule slots, class performance. Add inserts `dateOfBirth` and `address` into `usertable` ([teachers.php:53](../../portal/principal/teachers.php#L53)); [R] whether the live schema has them. |
| Parents | [parents.php](../../portal/principal/parents.php) | Yes + CSRF | **Implemented** [V] | Add/edit/delete, assign/remove student, search. Bulk message function [R]. |
| Schedule | [schedule.php](../../portal/principal/schedule.php) | Yes + CSRF | **Implemented / Partial** [V] | Teacher schedule create/read/update/delete, conflict check, events (creates the `school_events` table at runtime), bulk actions. Inserts `studentschedule(enrolledDate, status)`, which the export does not have ([schedule.php:777](../../portal/principal/schedule.php#L777)). "Conflicts management" is coming soon. |
| Analytics | [analytics.php](../../portal/principal/analytics.php) | **None** | **Implemented** [V] | 18 real queries. Readable without logging in (Critical). |
| Attendance | [attendance.php](../../portal/principal/attendance.php) | **None** | **Partial** [V] | Real queries; daily report and detail views are "coming soon". |
| Communications | [communications.php](../../portal/principal/communications.php) | **None** | **Placeholder** [V] | Queries a missing `sms_notifications` table. Bulk send and absence notifications return a fake success ([communications.php:163](../../portal/principal/communications.php#L163)). |
| Reports | [reports.php](../../portal/principal/reports.php) | **None** | **Placeholder** [V] | Real summary counts, but report generation is `sleep(1)` with a simulated download. Reads a missing `reports_generated` table. |
| Administration | [administration.php](../../portal/principal/administration.php) | **None** | **Placeholder** [V] | Real user counts, but `create_user`, `update_settings`, `backup_database` and `reset_password` all return **fake success** without doing anything. It shows invented numbers when the DB is empty. |
| Profile | [profile.php](../../portal/principal/profile.php) | Yes | **Partial** [V] | Updates the profile; password change uses MD5 and does not verify the current password; activity is simulated. |

## 8. Administrator portal (`portal/admin/`)

No page or endpoint checks authentication. [V] The UI is AdminLTE 3.2 (Bootstrap 4).

| Feature | View / endpoint | Tables | Status | Notes |
|---|---|---|---|---|
| Dashboard | [dashboard.php](../../portal/admin/dashboard.php) / [dashboarddata.php](../../portal/admin/dashboarddata.php) | `usertable`, `schooltable` | **Implemented** [V] | — |
| Users | [user.php](../../portal/admin/user.php) / [userdata.php](../../portal/admin/userdata.php) | `usertable`, `categorytable`, `gendertable` | **Implemented** (insecure) [V] | Sets every new user's password to the same fixed default (MD5). The `update` action is empty. |
| Schools | [school.php](../../portal/admin/school.php) / [schooldata.php](../../portal/admin/schooldata.php) | `schooltable`, `usertable`, `categorytable` | **Implemented** [V] | `phone`/`fax` are `int(11)` columns |
| Change password | [changepassword.php](../../portal/admin/changepassword.php) | [R] | **Unclear** [R] | No PHP queries in the view; endpoint not identified |
| Courses | [course.php](../../portal/admin/course.php) / [coursedata.php](../../portal/admin/coursedata.php) | `coursetable` + **missing** `courseofstudytable`, `leveltable` | **Legacy / Broken** [V] | Not in the sidebar |
| Course of study, Department, Level, Programme type, Session | `courseofstudy.php`, `department.php`, `level.php`, `programmetype.php`, `session.php` + `*data.php` | **missing tables** | **Legacy / Broken** [V] | University-style modules; not in the sidebar |
| Exam question upload / download | [upload.php](../../portal/admin/upload.php) / [uploaddata.php](../../portal/admin/uploaddata.php), [download.php](../../portal/admin/download.php) | **missing** `questiontable` | **Legacy / Broken** (and Critical risk) [V] | Writes to a top-level `upload/` folder that does not exist |
| Textbook | [textbook.php](../../portal/admin/textbook.php) | — | **Legacy** [V] | Static |
| Shared layout | `head.php`, `header.php`, `LeftMenu.php`, `footer.php`, `buttom.php` | — | **Implemented** [V] | Several asset paths are broken (`plugins/…` relative to `admin/`, `../https://code.ionicframework…`). |

## 9. Cross-portal modules

| Module | Where it lives | Status | Notes |
|---|---|---|---|
| **Student enrollment** | `student_enroll.php` (self-service), principal `students.php` (admin entry) | Implemented, two paths [V] | They use different password hashing and different column sets. |
| **Attendance** | Teacher (write), auto-absence (write), student/parent/principal (read) | Implemented [V] | Single `attendance` table; principal views are partly "coming soon". |
| **Assignments and grades** | Teacher grades (write), teacher assignments (read), student/parent (read), principal students (read) | Partial [V] | **No UI creates assignments, subjects, subject enrollments (`student_subjects`) or teacher rosters (`teacherstudenttable`)** [V]. These rows come only from seed data or direct DB edits [A]. |
| **Academic scheduling** | Principal schedule (write `teacherschedule`, `studentschedule`, `school_events`), teacher schedule (read), student schedule (simulated), parent schedule (read) | Partial [V] | `studentschedule` usage conflicts with its exported structure. |
| **Messaging and notifications** | Absence SMS (teacher), SMS replies (webhook + teacher), principal communications (fake), parent messages (sample), email OTP | Partial [V] | Only absence SMS and SMS replies are real. No in-app notification centre exists. |
| **Reports and analytics** | Principal analytics (real), principal reports (simulated), teacher reports (hard-coded), dashboards (real counts) | Partial [V] | No export to PDF/CSV in the non-admin portals. |
| **User management** | Admin users (MD5, no auth), principal students/teachers/parents (bcrypt), registration (MD5) | Implemented, inconsistent [V] | Three creation paths with different hashing rules. |

## 10. Known broken references

| From | Missing target | Tag |
|---|---|---|
| [portal/index.php](../../portal/index.php) (`?role=student`) | `student_register.php` | [V] |
| [portal/teacher/assignments.php](../../portal/teacher/assignments.php) | `create_assignment.php`, `test_db.php` | [V] |
| [portal/parent/registration.php](../../portal/parent/registration.php) | `LeftMenu.php`, `head.php`, `header.php`, `footer.php`, `registrationdata.php`, `../principal/subjectdata.php` | [V] |
| [portal/admin/header.php](../../portal/admin/header.php) | `../../index.php` (the root has `index.html`) | [V] |
| `public/*.html` | `public/index.html` | [V] |
| Admin `*data.php` | 7 tables not in the schema | [V] |
| Principal communications / reports | `sms_notifications`, `reports_generated` tables | [V] |

## 11. Runtime verification checklist

These items must be exercised in a browser against an isolated local database before any feature is called "working". [R]

1. Login for each role with a test account (MD5 and bcrypt-created accounts).
2. Parent and student registration, OTP and verification, with SMS/email disabled.
3. Teacher manual attendance → confirm the SMS path is intercepted or disabled.
4. Auto-absence run and manual override (the `attendance.id` question).
5. Teacher grade entry → student and parent grade views.
6. Principal add teacher / add student / schedule with student assignment (the column-drift questions).
7. Principal events (creates `school_events`).
8. Admin dashboard, users and schools.
