# Design–Engineering Contracts

**Owner:** Claude Code (engineering). **Primary reader:** Codex (design). **Status:** living document; first edition 2026-12-11, written after B1-07.

This document says what the application **actually does today**, what has been **decided**, and what is only **proposed**. Design against it, and raise anything that conflicts with an approved design in [§7](#7-conflicts-for-owner-review) rather than assuming either side wins.

| Tag | Meaning |
|---|---|
| **[V]** | Verified in source code (file and line given). |
| **[R]** | Implemented, but not yet exercised at runtime. Authenticated testing waits on the B1-08/B1-09 access checks. |
| **[Approved]** | Owner decision, with its DECISIONS.md ID. |
| **[P]** | Proposed by engineering. Not approved; do not design it as settled. |
| **[Blocked]** | Waiting on an owner decision; the ID is given. |

Routes are relative to `portal/`. Request and response examples use fictional values. Data definitions: [database/README.md](../../database/README.md). Decisions: [DECISIONS.md](DECISIONS.md).

---

## 1. Authentication and account access

### 1.1 Sign-in [V] `index.php`, `login.php`
| Aspect | Current behaviour |
|---|---|
| Request | `POST login.php`, form fields `username` (the email) and `password`, sent by jQuery AJAX from `index.php`. |
| Success response | `{"action":"teacher/index.php","response":"Login Successful","userID":42}`. The browser navigates to `action`. |
| Failure response | `{"action":"index.php","response":"Login Fail due to Invalid Credentials"}`. **The client treats any `action` as success and navigates to it, so a failed sign-in just reloads the sign-in page with no message.** The field-specific error paths in `index.php` (`response.field`) are never triggered by the server. |
| Database unavailable | HTTP 503 with a generic JSON body (Batch 01A). The client's error branch shows a generic alert. |
| Password check | MD5 only (`login.php:26`). Accounts created by the principal pages are stored with bcrypt, so **they cannot sign in** until B1-10. |
| Email verification | **Not checked at sign-in.** An unverified account can sign in. [V] |
| Account lockout / rate limit | None. [V] |
| "Remember me" | The checkbox exists in the form; nothing reads it. [V] |
| Approved changes | B1-10 (Batch 01B) adds bcrypt with an automatic upgrade from MD5 on sign-in, and generic failure messages. [Approved D-018 scope] |
| Proposed | Show the failure inline (a generic "email or password is incorrect" message, with no hint about which part was wrong), and stop navigating on failure. [P] The existing `{action, response}` shape stays (D-003). |

### 1.2 Role-based redirects [V] `login.php:49-71`
| categoryID | Role | Destination after sign-in |
|---|---|---|
| 1 | Administrator | `admin/index.php` |
| 2 | Principal | `principal/index.php` |
| 3 | Teacher | `teacher/index.php` |
| 4 | Parent | `parent/index.php` |
| 5 | Student | `student/index.php` |

There is one sign-in page for all roles. A person holds exactly one role, so a teacher who is also a parent needs two accounts with two different emails.

### 1.3 Registration eligibility
| Aspect | Current [V] `register_handler.php` | Approved / planned |
|---|---|---|
| Roles accepted | **All five**, including admin, principal and teacher, if the `role` field is changed (`register_handler.php:29`). | B1-11: self-registration limited to **parent and student**; staff accounts are created by staff. [Approved D-018 scope] |
| Email uniqueness | Checked. Duplicate: "This email is already registered. Please login or use a different email." The message confirms that the address exists. | The database now also enforces unique email (migration 009). |
| Student registration | May **reuse** the ID of an existing incomplete student record (`isReusedID`). | B1-11 removes ID reuse. |
| Parent registration | The parent enters child student IDs, and the links are created **immediately and approved**. | D-004/D-013: links become **pending requests** that a principal approves (B1-12). Parents see no child data until approval. [Approved] |
| Medical information field | Collected by `student_enroll.php` and **discarded**. | Open: no storage or consent policy. Do not design around it. |
| Response | `{"status":"success","message":"…","userID":…,"email":…,"role":…,"delivery":"simulated","redirectUrl":"verify_otp.php?email=…&role=…"}`, or `{"status":"error","message":"…"}`. | Shape kept. |

### 1.4 Email verification [V]
| Step | Behaviour |
|---|---|
| Code | 6 digits, valid for **15 minutes**, stored on the account. |
| Delivery | Through the notification gateway. **In local mode no email is sent**: responses carry `delivery: "simulated"`, and the message says email delivery is simulated (D-016). |
| Verify | `POST verify_otp_handler.php` with `email`, `otp` and `role` returns `{"status":"success"\|"error","message":…}`. |
| Error messages | "Invalid email format." · "OTP must be 6 digits." · "No registration found for this email and role." (discloses whether an account exists) · "This account is already verified. Please login." · "Invalid verification code. Please check and try again." · "Verification code has expired. Please request a new code." |
| Resend | `POST resend_otp.php` issues a new code and expiry. The response no longer contains the code (Batch 01A). |
| Link-based verification | `verify_email.php?token=…` exists for parents only. It is a second, older path. |
| Attempt limits | None. [V] Rate limiting and hashed code storage are planned for Batch 02 (T-E-15). [P] |

### 1.5 Session behaviour [V]
| Aspect | Current |
|---|---|
| Session contents | `userID`, `categoryID`, `firstName`, `surName`, `schoolID`, `login` (the email). |
| Idle timeout | None configured. The PHP default (`session.gc_maxlifetime` = 24 min) cleans up expired sessions only occasionally, so expiry time is unpredictable. The cookie lasts until the browser closes. |
| What happens on expiry | **Pages:** silent redirect to `index.php` (the sign-in page), with no message and no return to the original page. **AJAX endpoints:** they receive the same redirect, which delivers the HTML sign-in page instead of JSON, so the calling script fails with a generic error. |
| Sign out | `<role>/logout.php` destroys the session and redirects to the sign-in page. |
| Approved (B1-08) | 30-minute idle timeout. Pages redirect to sign-in; JSON requests get **401** `{"success":false,"error":"session_expired"}` and **403** `{"success":false,"error":"forbidden"}`. [Approved D-018 scope] |
| Proposed | Show a "signed out after inactivity" notice on sign-in, and return to the original page after signing in again. Unsaved attendance drafts are not preserved by the server. [P] |

### 1.6 Recovery workflows
| Workflow | Status |
|---|---|
| Forgot password | **Stub**: `href="#"` (`index.php:152`). No flow exists. [V] **Not approved; design only as a held state.** |
| Change password (signed in) | Principal profile writes MD5 (`principal/profile.php:176`). Admin has `changepassword.php`. Both are covered by B1-13, which moves password writes to the shared helper. |
| Resend verification code | Implemented (§1.4). |
| Account locked / needs help | Not implemented. Not approved. |

---

## 2. Role permissions

### 2.1 Enforcement today [V]
| Area | Guard | Effect |
|---|---|---|
| Teacher, parent and student pages; 7 principal pages | Inline check `$_SESSION['categoryID'] != N` → redirect to sign-in | The right role gets in; any other role or an anonymous visitor is sent to sign-in. |
| **Admin pages; principal `administration`, `analytics`, `attendance`, `communications` and `reports`** | **None** | **Reachable without signing in.** Verified 2026-12-11: they return HTTP 200 to an anonymous request. Only the local-only `.htaccess` rule limits this to this computer. Fixed by B1-08/B1-09 (next). |
| Data-level checks | Mostly none | Teacher attendance save accepts **any student ID** (no roster ownership check). Horizontal authorization is planned for Batch 02 (T-E-15). |

### 2.2 Authority by role
| Role | What the code lets them do today [V/R] | Status and notes |
|---|---|---|
| **Administrator** | Legacy admin modules: users, schools, change password, plus legacy course modules. | Scope undefined (district or school). Legacy modules held (D-005). Do not design admin authority as settled. |
| **Principal** | School-wide: add, edit and delete students, parents and teachers; manage the timetable; dashboards and analytics. Accounts the principal creates get **hard-coded default passwords** and cannot sign in (§1.1). | The D-004 approval queue for parent-child links is approved; the interim screen is D-012 and uses existing classes only. Communications, Reports and Administration contain simulated or broken behaviour (CD-01/02) and are held. |
| **Teacher** | Mark attendance for **all students on their roster** (`teacherstudenttable`), run auto-absence, enter grades, view roster and schedule, and reply to parent SMS replies. | The roster is **not** scoped by class or period (§4.2). |
| **Parent** | View **linked children** (`studentparenttable`): attendance, grades, assignments, schedule. | After B1-12, only **approved** links appear. A pending or declined request shows no child data. |
| **Student** | View their own grades, attendance, assignments, courses and schedule. | Scoped by session `userID`. |

### 2.3 School-level data isolation

**C-04 target approved (2026-12-12).** The owner approved explicit district assignments for Administrators, authorized school assignments for Principals, authorized class/subject/period/roster assignments for Teachers, verified child links for Parents, and own records or authorized resources for Students. The implementation remains separately gated. The current-state description below still applies. [Resource authorization proposal](C04_RESOURCE_AUTHORIZATION_PROPOSAL.md)
**Not implemented.** [V] `schoolID` is stored on every user and copied into the session, but **no page filters by it**. A principal sees every school's students, and dashboard totals include all schools.
- The synthetic dataset has a second school ("Northgate Demo School") so this can be tested.
- Whether to add school scoping, and what the administrator's scope is, are **owner decisions**. They are not part of Batch 01B.

**Do not show a school selector or a school name as a data scope** until scoping exists. A school name used as a label is fine if it's marked as fictional.

### 2.4 Parent–child relationship approval [Approved D-004, D-013, D-018]
| State | Stored in | What the parent sees | What the principal sees |
|---|---|---|---|
| Pending | `parent_link_requests.status = 'pending'` | Child name and relationship as submitted; no child records. | The request in the approval queue. |
| Approved | Request `approved` + row in `studentparenttable` | Full child-scoped views. Absence SMS go only to approved parents. | History. |
| Rejected | Request `rejected` (with an optional note) | Generic "could not be confirmed, contact the school". No detail. | History. |
| Cancelled | Request `cancelled` | Nothing. | History. |

- The table exists (migration 006) and is seeded.
- The workflow code and the interim principal screen are **B1-12**, not yet built.
- Duplicate decisions must be safe. Errors must not reveal whether a student exists. [Approved D-018 scope]

---

## 3. Principal Dashboard (`principal/index.php`) [V]

### 3.1 Metrics as currently calculated
None of these metrics is filtered by school (§2.3). The reporting windows are fixed: there is no period selector.

| Displayed label | Calculation | Window | Notes |
|---|---|---|---|
| Total Students | Count of users with categoryID 5 | All time | Includes unverified registrations. |
| School Attendance (%) | `present ÷ all attendance records × 100`, 1 decimal | **Last 30 calendar days** (rolling, including today) | **Late counts as not attended.** The denominator is **recorded marks**, not expected marks; unmarked students are invisible. |
| School GPA (%) | Average of `student_grades.percentage` across all grades | All time | It is a percentage, not a GPA. |
| Faculty Members | Count of users with categoryID 3 **or 4** | All time | **Wrong (CD-04):** includes parents. |
| Subjects | Count of `subjects` | All time | |
| Classes | Distinct `student.classID` | All time | |
| Parents | Count of users with categoryID **3** | All time | **Wrong (CD-04):** counts teachers. |
| At Risk | Distinct students whose average grade is below 70% | All time | Shown only for students who have grades. |
| Chronic Absent | Students with more than 20% absent records | Last 30 days | Percentage of records, not days. |
| Total Grades | Count of `student_grades` | All time | |
| Today's Attendance | Present / absent / late / total records | `CURDATE()` (school timezone, D-019) | Records only. Before any marking, all show 0. |
| Grade distribution | A ≥90, B 80–89, C 70–79, D/F <70 | All time | |
| Recent School Activities | Grades graded in the last 7 days (5 shown) | 7 days | |
| Top Performing Classes | Teacher × subject average of grade percentage (5 shown) | All time | Labelled "classes" but grouped by teacher and subject. |

### 3.2 Missing and incomplete data
- Every query failure is caught. The page then shows **0** in every card, so **a failure looks the same as "no data"**.
- Empty lists show the page's existing empty markup.
- There is no freshness or coverage indicator.

### 3.3 Actions and destinations
- **Quick Actions:** Students (`students.php`), Teachers (`teachers.php`), Reports (`reports.php`, held) and Communications (`communications.php`, held).
- **Sidebar:** Overview, Students, Teachers, Parents, Schedule, Analytics, Attendance, Communications, Reports, Administration, Profile, Logout.
- **"Current period"** comes from the server clock using the 08:00–14:30 timetable (§4.1).

### 3.4 What the approved benchmark (Refined V2) needs that does not exist yet
The Refined V2 fixture uses **new reporting definitions**:
- a **weekly** Mon–Fri period;
- **late counted as attended**;
- **missing marks** measured against **expected marks**;
- a daily trend and lowest-day insight;
- school scope.

None of these is calculated by the application today, and the brief forbids introducing reporting definitions without owner approval. They are listed as conflicts C-01 to C-04 in §7. Engineering will expose them through an endpoint only after the owner approves the definitions.

---

## 4. Teacher Attendance (`teacher/attendance.php`, `teacher/auto_absence.php`)

### 4.1 Current behaviour [V]
| Aspect | Behaviour |
|---|---|
| Date | **Always today** on the server (school timezone). The teacher cannot choose a date. |
| Class | **Not selectable.** The form always sends `class_id = 1` (`attendance.php:735`). |
| Period | A dropdown with `1st`–`5th`. It is pre-selected from the clock: 08:00–09:00, 09:15–10:15, 10:30–11:30, 12:15–13:15, 13:30–14:30. Outside those times it shows "No Class". |
| Roster | **Every student on the teacher's roster** (`teacherstudenttable`), sorted by first name, **regardless of class or period**. Existing marks for the selected period are **not** loaded into the roster. |
| Statuses | `present`, `absent`, `late` (database enum). "Unmarked" is not stored: it means no record exists. |
| Recording | The client collects marks; "Mark all present" and "Reset" are client-side only. Saving with zero marks is blocked client-side ("Please mark attendance for at least one student."). |
| Save request | `POST attendance.php` with `action=submit_attendance`, `period`, `class_id`, and `attendance_data` = JSON `{"<studentID>":{"status":"absent","period":"2nd","notes":"…","time":"…"}}` |
| Save response | `{"success":true,"message":"Attendance saved for N students. SMS notifications simulated (not sent, local mode) for M parents","sms_results":[…],"errors":["Error for student 12: <database message>"]}`. On a top-level failure: `{"success":false,"message":"Error saving attendance: <database message>"}`. |
| Persistence | **A plain INSERT per student**; each student is saved independently. Partial success returns `success: true`, with failures listed in `errors`. |
| Duplicate prevention | **None.** Saving the same period again creates a second set of records, and **sends a second absence SMS**. No database rule prevents this yet (UD-02). |
| Correction and override | No correction in the roster UI. The `manual_override` endpoint (update-or-insert) exists but **always fails** (CD-03). |
| After save | The browser shows an `alert()` listing the SMS results, then reloads the page, **losing the `errors` list**. |
| Network failure | Alert "Error submitting attendance. Please try again." The marks remain in memory until the reload. |
| Leaks | Error responses include raw database messages, and SMS results include the parent's name and phone number. Privacy hardening is planned for Batch 02 (T-E-15). |

### 4.2 Automatic absence [V] `teacher/auto_absence.php`
- **Not automatic.** A teacher presses "Run auto-absence". A status refresh runs every 2 minutes, but nothing is marked without the button.
- It picks the latest period of **today's** schedule whose start time **plus 10 minutes** has passed.
- It marks **every student on the teacher's roster who has no record for that period** as `absent`, with the note "Auto-marked absent - not present 10 minutes after class start". Each such student triggers an absence SMS.
- **Provenance:** only the notes text identifies an auto mark. There is no flag column.
- It does not overwrite existing marks, but a later manual save inserts a **second** record (no precedence rule exists).
- Response: `{"success":true,"message":"Auto-absence completed for 2nd period. Marked N students absent. …","period":"2nd","marked_count":N,"total_students":T,"sms_results":[…]}`. If no period is ready: `{"success":false,"message":"No period ready for auto-absence marking. Current time: HH:MM"}`.

### 4.3 Notification triggers and feedback [V]
| Trigger | Recipient | Content |
|---|---|---|
| A record saved as `absent` (manual or auto) | The **first** approved parent with a phone number | "{student} was marked absent from {subject} class today during {period} period…". From the 5th absence of the calendar year it adds the running total (CD-05: off by one). |
| No parent, or parent without a phone | None | `sms_results[]` entry with `sms_sent: false` and a message such as "No parent contact found…" |

**Delivery states the UI can rely on (Batch 01A, D-016):**

| `sms_results[]` fields | Meaning | Required wording direction |
|---|---|---|
| `sms_sent: true, simulated: true` | Local mode. **Nothing was sent.** | Must say it was simulated ("Notification simulated. No SMS or email was sent." matches the Codex frame). |
| `sms_sent: true, simulated: false` | Handed to the SMS provider (production only). | "Sent" is acceptable; delivery to the handset is **not** confirmed. |
| `sms_sent: false` | Not sent: no contact, or the provider failed. | Neutral; the attendance record is unaffected. |

**Attendance persistence and notification delivery are independent.** A saved mark with a failed or simulated notification is still saved. Show the two outcomes separately; the Codex states frame already does this.

### 4.4 Pilot contract (proposed, needs decisions) [P]
The approved design frames (class, period and date selection; per-period roster; unsaved changes; retry) need these engineering changes. They are **not** approved yet:

| # | Proposed contract | Blocked on |
|---|---|---|
| P-1 | `GET` roster for (date, class/subject slot, period) from the teacher's timetable. Returns students with their **existing mark** and provenance (`manual` or `auto`). The teacher may only request their own slots. | C-05, C-06 |
| P-2 | Save is **idempotent**: one record per (student, date, period), and a re-save **updates** the record. A database unique key enforces it. | **UD-02** |
| P-3 | The save response separates outcomes: `{saved:[ids], failed:[{studentID, code}], notifications:[{studentID, outcome: simulated\|sent\|not_sent\|skipped}]}`. Error codes are generic, with no database text. | D-003 shape change → owner |
| P-4 | An absence SMS is sent **at most once** per (student, date, period), so changing a mark back to present does not trigger a second message. | Attendance and notification policy (owner) |
| P-5 | A manual mark overrides an auto mark; the auto mark keeps its provenance in history. | C-07 |
| P-6 | Past dates are editable only for the current school day, or within an approved window. | Owner policy |

---

## 5. Shared interaction contracts

| State | Current server behaviour [V] | Contract for new and migrated screens [P unless marked] |
|---|---|---|
| Loading | Pages render on the server in one pass; AJAX actions use button spinners. | Use the design-system loading pattern; no server change needed. |
| Empty | Each page has its own empty markup. Some show 0 where "no data" is meant (dashboard). | A successful response with zero items is **empty**. A failed request is **unavailable/error**. Engineering will make these distinguishable as screens migrate. |
| Validation | Server returns `{"status":"error","message":"<human text>"}` (registration, OTP) or `alert()` text. There are no field-level error codes. | Keep messages; add `field` where a single field is at fault. |
| Permission | Pages: silent redirect to sign-in. Unguarded pages: no check. | **[Approved, B1-08]** Pages redirect to sign-in. JSON returns **403** `{"success":false,"error":"forbidden"}`. A dedicated "access denied" page is a design decision (T-D). |
| Session expired | Silent redirect (§1.5). | **[Approved, B1-08]** JSON **401** `{"success":false,"error":"session_expired"}`. |
| Unavailable | **503** with a generic message when the database is unreachable (Batch 01A). | Shown as "temporarily unavailable"; keep the user's context. |
| Success | `alert()` text; some pages reload. | Inline status message. Persistence and notification outcome are reported separately (§4.3). |
| Retry | No idempotency anywhere: a retry can duplicate writes (§4.1). | **Offer retry only where the operation is idempotent** (after P-2), or after confirming nothing was saved. |
| Notifications (local) | Always simulated, and marked as such (D-016). | Never show "sent" in local mode. |

---

## 6. Design dependencies

| Workflow | Status | Notes |
|---|---|---|
| Sign-in, role redirect, sign out | Implemented and verified in code; **runtime unverified** | Authenticated tests wait on B1-08/B1-09. |
| Registration + OTP (simulated email) | Implemented; runtime unverified | Eligibility and linking change in B1-11/B1-12. |
| Parent-child approval queue | **Proposed design, approved policy**; table exists; code is B1-12 | Interim screen D-012 (existing classes only). |
| Principal Dashboard (current metrics) | Implemented; runtime unverified; 2 metrics wrong (CD-04) | Refined V2 metrics **blocked** on C-01 to C-04. |
| Teacher Attendance (current) | Implemented; runtime unverified | Pilot behaviour **blocked** on UD-02 and C-05 to C-07. |
| Auto-absence | Partially implemented (manual trigger; override broken) | |
| School scoping | Not implemented | Owner decision. |
| Session expiry / access denied | Approved (B1-08), not built | |
| Password recovery | Not implemented; not approved | |
| Communications, Reports, Administration (principal) | Partial or simulated; Administration and Profile have query defects (CD-01/02) | Held. |
| Principal "assign students to schedule" | Broken by the schedule model conflict (UD-01) | Owner decision. |

### Codex must not assume
1. That school scope exists, or that a principal sees only their school.
2. That attendance % counts late as present, uses expected marks, or covers a week. Today it is present ÷ recorded marks over 30 days.
3. That the teacher roster is per class or period, or that the teacher can pick a date or class.
4. That re-saving attendance updates records, or that retry is safe.
5. That auto-absence runs automatically, or that auto marks carry a provenance flag.
6. That any SMS or email is delivered in local or test environments.
7. That unverified accounts are blocked from signing in (they are not, today).
8. That password recovery, account lockout or "remember me" exist.
9. That principal-created accounts can sign in (they can't until B1-10).
10. That a parent sees anything for a pending or declined link (after B1-12 they will not).

---

## 7. Conflicts for owner review

| ID | Approved design (Codex) | Engineering contract today | Options for the owner |
|---|---|---|---|
| C-01 | Refined V2: "96% attendance (480/500 recorded marks **present or late**)" | Dashboard counts **present only** ÷ recorded marks | (a) Keep present-only. (b) Adopt present + late as "attended" (a new reporting definition). |
| C-02 | "5 missing marks (505 expected marks)" | No expected-marks concept. Unmarked students are invisible. | Approve a definition (e.g. timetable slots × roster per school day) or drop the metric. |
| C-03 | Weekly Mon–Fri reporting period, daily trend, lowest day | Rolling 30 days + today; no daily series on the dashboard | Approve the reporting period(s) and whether a selector is needed. |
| C-04 | School shown as the scope | No school scoping (§2.3) | Decide on school scoping (and admin scope) before the dashboard ships. |
| C-05 | Keyboard order "date, class, period"; teacher selects them | Date fixed to today; class fixed to 1; period selectable | Approve a date policy (today only, or an edit window) and class selection from the teacher's timetable (P-1). |
| C-06 | Roster for the selected class and period | Roster = all students the teacher teaches, in any class | Approve the class/period-scoped roster (P-1). |
| C-07 | "Casey remains auto-marked"; override rules | Auto marks are only identifiable by note text; manual override is broken (CD-03); no precedence | Approve precedence (P-5) and a provenance column. |
| C-08 | "Attendance wasn't saved. Your change is still here. Try again." | Saves can partly succeed; retry duplicates records and SMS | Decide UD-02 (one record per student, date and period; re-save updates). |

## 8. Database dependencies by workflow

| Workflow | Tables read | Tables written |
|---|---|---|
| Sign-in | `usertable` | — |
| Registration / verification | `usertable`, `student`, `studentparenttable` | `usertable`, `student`, `studentparenttable` (B1-12: `parent_link_requests`) |
| Principal dashboard | `usertable`, `attendance`, `student_grades`, `assignments`, `subjects`, `student`, `teacherstudenttable` | — |
| Teacher attendance | `teacherstudenttable`, `usertable`, `studentparenttable`, `attendance`, `teacherschedule`, `subjects` | `attendance` (+ notification log, not a table) |
| Auto-absence | `teacherschedule`, `subjects`, `classtable`, `teacherstudenttable`, `attendance` | `attendance` |
| Parent views | `studentparenttable`, `usertable`, `attendance`, `student_grades`, `assignments`, `studentschedule`, `subjects` | — |
| Link approval (B1-12) | `parent_link_requests`, `usertable` | `parent_link_requests`, `studentparenttable` |

Synthetic fixtures for every state above are in the dev dataset ([database/README.md §3](../../database/README.md#3-synthetic-dataset)). The account list is in the git-ignored `storage/dev/seed_accounts.md`; ask the owner for access rather than copying it into design files.
