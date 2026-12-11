# Information Architecture

Evidence tags: **[V]** verified in source · **[A]** assumption · **[R]** runtime verification · **[P]** proposed.
Base URL (local): `http://localhost/pgcps/`. There is no router: every route below is a physical file. [V]

Related: [FEATURE_INVENTORY](FEATURE_INVENTORY.md) · [UI_UX_AUDIT](UI_UX_AUDIT.md)

---

## 1. Sitemap

```mermaid
flowchart TD
    L["/index.html<br/>Landing"] --> SI["portal/index.php<br/>Sign in (?role=)"]
    L --> PR["portal/parent_register.php"]
    L --> SE["portal/student_enroll.php"]
    PR --> RH[["register_handler.php (JSON)"]]
    SE --> RH
    RH --> OTPM["components/otp_modal.php"]
    RH --> OTPP["verify_otp.php"]
    OTPM --> VOH[["verify_otp_handler.php"]]
    OTPP --> VOH
    OTPP --> RS[["resend_otp.php"]]
    EM["verify_email.php (email link)"] -.-> SI
    SI --> LG[["login.php (JSON)"]]
    LG -->|cat 1| A["admin/index.php"]
    LG -->|cat 2| P["principal/index.php"]
    LG -->|cat 3| T["teacher/index.php"]
    LG -->|cat 4| PA["parent/index.php"]
    LG -->|cat 5| S["student/index.php"]
    TW(("Twilio")) -->|webhook| HSR[["teacher/handle_sms_replies.php"]]
    PUB["public/*.html (orphaned)"]:::orphan
    classDef orphan stroke-dasharray: 5 5
```

## 2. Route inventory

### 2.1 Public and authentication

| Route | Type | Auth | Notes |
|---|---|---|---|
| `/index.html` | Page | Public | Landing [V] |
| `/public/{about,courses,team,testimonial,contact,404}.html` | Page | Public | Orphaned template [V] |
| `/portal/index.php?role=parent\|student\|teacher\|staff` | Page | Public | Sign-in; the role changes only the title and the sign-up link [V] |
| `/portal/login.php` | JSON (POST) | Public | [V] |
| `/portal/parent_register.php` | Page | Public | [V] |
| `/portal/student_enroll.php` | Page | Public | [V] |
| `/portal/register_handler.php` | JSON (POST) | Public | Accepts any `role` [V] |
| `/portal/verify_otp.php?email=&role=` | Page | Public | Redirects to `parent_register.php` without parameters [V] |
| `/portal/verify_otp_handler.php`, `/portal/resend_otp.php` | JSON (POST) | Public | [V] |
| `/portal/verify_email.php?token=` | Page | Public | Parents only [V] |

### 2.2 Teacher (`categoryID 3`)

| Route | Sidebar | Type |
|---|---|---|
| `teacher/index.php` | Dashboard | Page |
| `teacher/attendance.php` | Attendance | Page + POST actions |
| `teacher/auto_absence.php` | Auto absence | Page + JSON actions |
| `teacher/grades.php` | Grades | Page + JSON `save_grade` |
| `teacher/students.php` | Students | Page |
| `teacher/schedule.php` | Schedule | Page |
| `teacher/assignments.php` | Assignments | Page |
| `teacher/messages.php` | Messages | Page + JSON actions |
| `teacher/reports.php` | Reports | Page (static) |
| `teacher/profile.php` | Profile | Page (static) |
| `teacher/logout.php` | Logout | Action |
| `teacher/test_sms.php` | — (linked only from one page) | Dev tool, **no guard** |
| `teacher/handle_sms_replies.php` | — | Webhook (public) |
| `teacher/sms_functions.php` | — | Library (directly reachable, defines functions only) |

### 2.3 Student (`categoryID 5`)

`index.php` (Dashboard) · `grades.php` · `attendance.php` · `schedule.php` · `assignments.php` · `courses.php` · `profile.php` · `logout.php` [V]

### 2.4 Parent (`categoryID 4`)

`index.php` (Dashboard) · `attendance.php` · `grades.php` · `schedule.php` · `assignments.php` · `documents.php` · `messages.php` · `profile.php` · `logout.php` [V]
Not in the sidebar: `registration.php` (broken legacy). [V]

### 2.5 Principal (`categoryID 2`)

`index.php` · `students.php` · `teachers.php` · `parents.php` · `schedule.php` · `analytics.php`* · `attendance.php`* · `communications.php`* · `reports.php`* · `administration.php`* · `profile.php` · `logout.php`
\* no access guard [V]

### 2.6 Administrator (`categoryID 1`)

| In sidebar ([LeftMenu.php](../../portal/admin/LeftMenu.php)) | Not in sidebar (reachable by URL) |
|---|---|
| `index.php` (Dashboard), `user.php`, `school.php`, "User Profile" (`#`), `logout.php` | `course.php`, `courseofstudy.php`, `department.php`, `level.php`, `programmetype.php`, `session.php`, `upload.php`, `textbook.php`, `changepassword.php`, `dashboard.php` (included by index) |
| Data endpoints (JSON, all public): `userdata.php`, `schooldata.php`, `dashboarddata.php`, `coursedata.php`, `courseofstudydata.php`, `departmentdata.php`, `leveldata.php`, `programmetypedata.php`, `sessiondata.php`, `uploaddata.php`, `download.php`, `functions.php` | |

## 3. Navigation structures

| Portal | Sidebar source | Items | Topbar | Mobile behavior |
|---|---|---|---|---|
| Admin | Shared include `LeftMenu.php` (AdminLTE `main-sidebar`) | 5 | `header.php` (AdminLTE navbar) | AdminLTE push-menu [V] |
| Teacher | **Copied into each of the 11 pages** | 11 | Per page | Custom CSS per page [V] [R] |
| Student | Copied into each of the 7 pages | 8 | Per page | [R] |
| Parent | Copied into each of the 8 pages | 9 | Per page | [R] |
| Principal | Copied into each of the 11 pages | 12 | Per page | [R] |

About **40 copies of sidebar markup** exist. Any navigation change today has to be repeated in every copy, and the active state is hard-coded per file. [V]

Dashboard quick actions also duplicate sidebar destinations (for example, the teacher dashboard links again to attendance, grades, messages and assignments with "Create Assignment" wording, although no create page exists). [V]

## 4. Module relationships

```mermaid
flowchart LR
    subgraph Principal
      PS[Students] --- PT[Teachers] --- PP[Parents] --- PSch[Schedule]
    end
    PSch -->|teacherschedule| TSch[Teacher schedule]
    PSch -->|teacherschedule| AA[Auto-absence]
    PT -->|teacherstudenttable?| TStu[Teacher students]
    PP -->|studentparenttable| PaDash[Parent portal]
    TA[Teacher attendance] -->|attendance| SAtt[Student attendance]
    TA -->|attendance| PaAtt[Parent attendance]
    AA -->|attendance| SAtt
    TA -->|SMS| TW((Twilio))
    AA -->|SMS| TW
    TW -->|webhook| SR[sms_replies] --> TM[Teacher messages]
    TG[Teacher grades] -->|student_grades| SG[Student grades]
    TG -->|student_grades| PaG[Parent grades]
    REG[Registration] -->|usertable, studentparenttable| PaDash
```

**No page in the application writes to `teacherstudenttable`, `assignments`, `subjects` or `student_subjects`.** [V] (A search for `INSERT/UPDATE/DELETE` on these tables in all first-party PHP finds nothing.) The teacher roster, assignments, the subject catalogue and student subject enrollment therefore exist only as seed data from the SQL export, or are maintained directly in phpMyAdmin. [A] This is a significant functional gap for a school year rollover.

## 5. Primary user journeys

### 5.1 Parent onboarding
Landing → "Parent Registration" → form (parent details + one or more student IDs) → `register_handler.php` (creates the user and links the students) → OTP modal → `verify_otp_handler.php` → sign-in → parent dashboard. [V]
Gap: the parent must already know the numeric student IDs, and nothing confirms the relationship. [V]

### 5.2 Student enrollment
Landing → "Enroll Your Child" / "Get Started" → `student_enroll.php` → handler (may reuse an existing incomplete student ID) → OTP → sign-in. [V]
Gap: the landing CTA wording ("Enroll Your Child") addresses parents, but the form creates a **student** login. [V]

### 5.3 Daily attendance (teacher)
Sign-in → dashboard → Attendance (select class and period → mark) → absent students trigger an SMS to the parent → parent replies by SMS → webhook stores the reply → teacher Messages → respond (sends SMS). [V]
Alternative: Auto-absence page → "Run" → unmarked students are marked absent and SMS is sent. [V]

### 5.4 Grading
Teacher Grades → choose assignment → enter points → grade saved → visible in student Grades and parent Grades. [V] Assignments cannot be created in the UI. [V]

### 5.5 Principal administration
Dashboard → Students / Teachers / Parents (create, edit, delete) → Schedule (build the timetable) → Analytics. Communications, Reports and Administration look functional but are simulated. [V]

## 6. Duplicate, redundant and orphaned pages

| Item | Kind | Recommendation [P] |
|---|---|---|
| `verify_otp.php` vs `components/otp_modal.php` | Duplicate OTP UI | Keep one OTP component |
| `essentials/config.php` vs `essentials/config1.php` | Duplicate connection | Single bootstrap |
| `essentials/checklogin.php` | Unused helper | Replace with a shared guard |
| 5 × `logout.php` | Duplicate logic | Single `portal/logout.php` |
| 40 × sidebar markup | Duplicate navigation | Config-driven sidebar partial |
| `dist/` vs `portal/dist/` | Duplicate AdminLTE build | Remove one |
| `public/*.html` | Orphaned template | Retire or rebuild under the new landing |
| `parent/registration.php` | Broken legacy | Remove |
| Admin course/level/department/programme/session/upload/textbook | Legacy system | Remove or redesign (product decision) |
| `teacher/test_sms.php` | Dev tool in production paths | Remove from the web root |
| `css/login.css`, `js/landing.js` | Empty files | Remove |
| `portal/css/login.css` | Old login style [A] | Verify usage, then remove |

## 7. Information architecture issues

1. **There is one sign-in page, but the role selector does nothing functional.** `?role=` changes only labels; any role can log in from any variant. [V] The landing page offers "Parent Login" and "Student Login" but no visible staff login. [V]
2. **Principal and administrator boundaries overlap.** Both manage users and both have "administration" functions. The principal portal is far more complete than the admin portal. [V] Product decision needed. [P]
3. **Messaging is split across four places**: teacher Messages (SMS replies), principal Communications (simulated), parent Messages (sample) and student (none). [V] A unified "Messages" information architecture is recommended. [P]
4. **No breadcrumbs or page hierarchy.** All portals are flat (depth 1). [V]
5. **No global search.** The principal portal has per-page search only. [V]
6. **The sidebar order differs by role** (for example, attendance sits in second place for teachers but fourth for students). [V] Consistent ordering across roles is recommended. [P]
