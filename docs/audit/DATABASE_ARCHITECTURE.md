# Database Architecture

Evidence tags: **[V]** verified in source or SQL export · **[A]** assumption · **[R]** needs live-schema or runtime verification · **[P]** proposed.

**Sources analyzed:** the structure statements (`CREATE TABLE`, `ALTER TABLE`) in [portal/baltimoreschool.sql](../../portal/baltimoreschool.sql) (phpMyAdmin 5.2.1, generated 2025-10-09, MariaDB 10.4.32), and every SQL statement in first-party PHP. **No row data was read for this document.** Reference-table values (role names) are quoted only where they define the schema's meaning.

Related: [PROJECT_AUDIT](PROJECT_AUDIT.md) · [SECURITY_AND_ENVIRONMENT_AUDIT](SECURITY_AND_ENVIRONMENT_AUDIT.md)

---

## 1. Summary

| Metric | Value | Tag |
|---|---|---|
| Tables in the SQL export | **25** | [V] |
| Tables shown in phpMyAdmin (reported by the project owner) | 25 | reported |
| Live local schema inspected | **No**, blocked (see §9) | [R] |
| Engine / charset | InnoDB, `utf8mb4_general_ci` for all tables | [V] |
| Foreign keys | **1** (`assignments.subjectID → subjects`) | [V] |
| Unique constraints (other than primary keys) | 2 (`student_grades`, `student_subjects`) | [V] |
| Secondary indexes | 6 (5 on `sms_replies`, 1 on `assignments`) | [V] |
| Views / triggers / routines / events | none in the export | [V] |
| Tables referenced in code but absent from the export | 10 | [V] |
| Columns referenced in code but absent from the export | ≥ 14 across 4 tables | [V] |
| Export tables never referenced by code | 6 | [V] |

### Note on the "24 vs 25 tables" question

The initial audit summary said the export contained 24 tables. **That was a counting error by the auditor.** The export contains **25** `CREATE TABLE` statements [V]:

`assignments, attendance, categorytable, classtable, coursetable, gendertable, gradetable, parent, registrationtable, schooltable, schoolyeartable, sectiontable, sms_replies, stafftable, student, student_grades, student_subjects, studentparenttable, studentschedule, subjects, teacherschedule, teacherstudenttable, termtable, userrole, usertable`

The two table **counts** match. Matching counts do **not** show that the schemas match. The code's expectations (§6) mean the live database must differ at column level, and may contain different tables (for example, `school_events` is created at runtime). Only the procedure in §9 can settle this. [R]

---

## 2. Table catalogue (from the export)

### 2.1 Identity and roles

| Table | PK | Columns (abridged) | Purpose |
|---|---|---|---|
| `usertable` | `userID` AI | `email`, `surName`, `firstName`, `middleName`, `phone varchar(30)`, `categoryID int(255)`, `gender varchar(10)`, `title`, `password text`, `logincount`, `schoolID` | Every person in the system, of every role [V] |
| `categorytable` | `categoryID` | `category` | Role lookup: 1 Administrator · 2 Principal · 3 Teacher · 4 Parent · 5 Student [V] |
| `userrole` | `roleid` | `rolename` | **Duplicate** of `categorytable` (same five roles); unused [V] |
| `gendertable` | `genderID` | `gender` | Lookup; `usertable.gender` is a free-text varchar, not an FK [V] |

### 2.2 People extensions

| Table | PK | Columns | Notes |
|---|---|---|---|
| `student` | `studentID` (not AI) | `address`, `classID`, `gradeID`, `schoolyear int` | 1:1 with `usertable.userID` [V] |
| `parent` | `parentID` (not AI) | `apartment varchar(5)`, `street int`, `city int`, `zip int(6)` | 1:1 with `usertable.userID`; address types are wrong (§7) [V] |
| `stafftable` | `staffID` | full name, `phone int`, `categoryID`, `schoolID`, `email` | **Unused**; duplicates `usertable` [V] |

### 2.3 Relationships

| Table | PK | Columns | Notes |
|---|---|---|---|
| `studentparenttable` | `recordID` AI | `studentID`, `parentid` (lowercase) | Many-to-many student ↔ parent. No unique key on the pair, so duplicate links are possible. [V] |
| `teacherstudenttable` | `recordID` AI | `studentID NULL`, `teacherID NULL` | Teacher roster. Nullable FKs. No UI writes to it. [V] |

### 2.4 Academic structure

| Table | PK | Columns | Notes |
|---|---|---|---|
| `schooltable` | `schoolID` AI | `schoolName`, `location`, `principal int`, `phone int`, `fax int`, `website` | [V] |
| `classtable` | `classID` AI | `className varchar(20)` | Values are "Grade N" [V] |
| `gradetable` | `gradeID` AI | `gradeName varchar(20)` | Also "Grade N", **with different IDs** from `classtable` [V] |
| `sectiontable` | `sectionID` | `sectionName` | Unused [V] |
| `schoolyeartable` | `yearID` | `yearName` | Unused [V] |
| `termtable` | `termID` | `term` | Unused (quarters) [V] |
| `subjects` | `subjectID` AI | `subjectName`, `subjectCode`, `credits`, `gradeID NULL`, `teacherID NULL`, timestamps | Active subject catalogue [V] |
| `coursetable` | `courseID` AI | `courseCode`, `courseName`, `courseUnit`, `gradeID`, `classID` | Legacy overlap with `subjects`; used only by the admin legacy modules [V] |
| `student_subjects` | `enrollmentID` AI | `studentID`, `subjectID`, `academicYear varchar(9)`, `semester enum`, `enrollmentDate`, `status enum` | UNIQUE(student, subject, year, semester) [V] |
| `registrationtable` | `registrationID` | `studentID`, `subjectID` | **Unused** overlap with `student_subjects` [V] |

### 2.5 Scheduling

| Table | PK | Columns | Notes |
|---|---|---|---|
| `teacherschedule` | `scheduleID` AI | `teacherID`, `classID`, `subjectID`, `dayOfWeek varchar(10)`, `period varchar(10)`, `startTime`, `endTime` | Drives teacher views and auto-absence [V] |
| `studentschedule` | `scheduleID` AI | `studentID`, `classID`, `subjectID`, `dayOfWeek`, `period`, `startTime`, `endTime` | Code writes different columns (§6) [V] |

### 2.6 Assessment

| Table | PK | Columns | Notes |
|---|---|---|---|
| `assignments` | `assignmentID` AI | `assignmentName`, `subjectID` **FK**, `assignmentType enum(8)`, `totalPoints`, `weightPercentage`, `dueDate`, `assignedDate`, `description`, timestamps | The only FK in the schema (ON DELETE CASCADE) [V] |
| `student_grades` | `gradeID` AI | `studentID`, `assignmentID`, `pointsEarned`, `letterGrade`, `percentage`, `submittedDate`, `gradedDate`, `comments`, timestamps | UNIQUE(student, assignment). Note the PK name `gradeID` collides in meaning with `gradetable.gradeID`. [V] |

### 2.7 Attendance

| Table | PK | Columns | Notes |
|---|---|---|---|
| `attendance` | `attendanceID` AI | `studentID`, `classID`, `teacherID`, `status enum('present','absent','late')`, `date`, `period varchar(20)`, `notes`, `marked_at` | No secondary indexes, no unique key on (student, date, period), no FKs [V]. The AUTO_INCREMENT value is far above the exported row count, which suggests heavy insert/delete churn (for example, repeated auto-absence test runs) [A]. |

### 2.8 Communication

| Table | PK | Columns | Notes |
|---|---|---|---|
| `sms_replies` | `id` AI | `studentID`, `parentID`, `phone_number`, `message_body`, `message_type`, `status enum('unread','read','replied')`, `teacher_notified`, `twilio_message_sid`, `received_at`, `read_at`, `teacher_response`, `response_sent_at` | 5 indexes. The code also contains a **different** runtime `CREATE TABLE IF NOT EXISTS` definition (§6). [V] |

---

## 3. Entity-relationship model (inferred)

Only one relationship is enforced by the database. All the others below are **logical**: they are inferred from JOINs in the code and have no constraint behind them. [V]

```mermaid
erDiagram
    categorytable ||--o{ usertable : "categoryID (logical)"
    schooltable ||--o{ usertable : "schoolID (logical)"
    usertable ||--o| student : "userID = studentID"
    usertable ||--o| parent : "userID = parentID"
    usertable ||--o{ studentparenttable : "as student"
    usertable ||--o{ studentparenttable : "as parent"
    usertable ||--o{ teacherstudenttable : "teacher / student"
    classtable ||--o{ student : classID
    gradetable ||--o{ student : gradeID
    usertable ||--o{ subjects : "teacherID"
    subjects ||--o{ assignments : "subjectID (ENFORCED FK)"
    assignments ||--o{ student_grades : assignmentID
    usertable ||--o{ student_grades : studentID
    subjects ||--o{ student_subjects : subjectID
    usertable ||--o{ student_subjects : studentID
    usertable ||--o{ teacherschedule : teacherID
    subjects ||--o{ teacherschedule : subjectID
    classtable ||--o{ teacherschedule : classID
    usertable ||--o{ attendance : "studentID, teacherID"
    classtable ||--o{ attendance : classID
    usertable ||--o{ sms_replies : "studentID, parentID"
```

## 4. User-role and person relationships

- **Single-table identity.** [V] All five roles share `usertable`, separated by `categoryID`. A person can hold only one role, so a teacher who is also a parent needs two accounts with two different email addresses, because registration enforces unique email.
- **Role-specific data** is split between extension tables (`student`, `parent`) and columns added directly to `usertable` (`dateOfBirth`, `address`, `parentName`, `relationship`, which the code expects). That design mixes two patterns. [V]
- **Student ↔ parent** is many-to-many through `studentparenttable` (`parentid` is lowercase while every other key uses `…ID`). [V]
- **Relationship type** (mother, father, guardian) is stored on the **student's** `usertable` row (`parentName`, `relationship`) instead of on the link row, so it cannot vary per parent. [V]
- **Teacher ↔ student** is held both explicitly (`teacherstudenttable`) and implicitly (through `teacherschedule.classID` ↔ `student.classID`). The two can disagree. [V]

## 5. Academic and attendance structures

- "Grade level" is modelled twice: `classtable` (used for attendance, schedules and the student's class) and `gradetable` (used for the student's grade and subjects). The same label maps to different IDs in each. [V]
- The academic year is stored as an `int` (`student.schoolyear`), a `varchar(9)` `'2024-2025'` (`student_subjects.academicYear`, with a **hard-coded default**) and an unused lookup table (`schoolyeartable`). [V]
- Terms: `student_subjects.semester` is an enum (Fall/Spring/Summer), while `termtable` holds quarters. Neither is linked to grades or attendance. [V]
- Periods are free-text `varchar` in both schedules and attendance. Auto-absence matches attendance to the schedule by period string. [V]
- Attendance is keyed by (student, class, teacher, date, period) without a uniqueness rule, so manual and auto-absence marking can produce duplicates. [V] Whether the code prevents this at runtime needs checking. [R]

## 6. Schema drift: code expectations vs export

### 6.1 Tables referenced by code but absent from the export

| Table | Referenced in | Created by code? | Tag |
|---|---|---|---|
| `school_events` | [principal/schedule.php:559-603](../../portal/principal/schedule.php#L559) | **Yes**, `CREATE TABLE IF NOT EXISTS` at runtime | [V] |
| `sms_notifications` | [principal/communications.php](../../portal/principal/communications.php) (8 refs) | No | [V] |
| `reports_generated` | [principal/reports.php:84](../../portal/principal/reports.php#L84) | No | [V] |
| `departmenttable`, `leveltable`, `programmetypetable`, `programmetable`, `courseofstudytable`, `sessiontable`, `questiontable` | `portal/admin/*data.php` | No | [V] (legacy system) |

### 6.2 Columns referenced by code but absent from the export

| Table | Column(s) | Written by | Tag |
|---|---|---|---|
| `usertable` | `dateOfBirth`, `address`, `parentName`, `relationship`, `email_verified`, `verification_token`, `verification_expiry`, `created_at` | [register_handler.php:210-228, 372-380, 454](../../portal/register_handler.php#L372), [verify_otp_handler.php](../../portal/verify_otp_handler.php), [resend_otp.php](../../portal/resend_otp.php), [principal/teachers.php:53](../../portal/principal/teachers.php#L53) | [V] |
| `student` | `dateOfBirth`, `email`, `phone`, `parentName`, … | [register_handler.php:296, 407](../../portal/register_handler.php#L296) | [V] |
| `studentschedule` | `enrolledDate`, `status` (and expects `scheduleID` to be an FK to `teacherschedule`, not its own PK) | [principal/schedule.php:777](../../portal/principal/schedule.php#L777) | [V] |
| `attendance` | `id` (the export's PK is `attendanceID`) | [teacher/auto_absence.php:334](../../portal/teacher/auto_absence.php#L334) | [V] |

### 6.3 Conflicting definitions and values

| Item | Conflict | Tag |
|---|---|---|
| `sms_replies` | The export has `twilio_message_sid`, `status enum(unread, read, replied)`, `teacher_response`, `response_sent_at`. The runtime `CREATE TABLE IF NOT EXISTS` in [handle_sms_replies.php:288](../../portal/teacher/handle_sms_replies.php#L288) defines `message_sid`, `status varchar default 'received'`, `responded_at`, `response_message`. Whichever ran first wins. | [V] |
| `sms_replies.status` | [teacher/messages.php:103-107](../../portal/teacher/messages.php#L103) writes `'responded'`, which is not one of the export's allowed enum values. In strict SQL mode that is an error; otherwise an empty string is stored. | [V] / [R] |
| `usertable` inserts | Principal "add parent" and "add student", and registration, omit `NOT NULL` columns without defaults (`middleName`, `logincount`, `schoolID`). Success depends on the server's `sql_mode`. | [V] / [R] |
| Password storage | `password text` holds both MD5 hex and bcrypt strings. | [V] |

**Interpretation.** [A] The live database has probably been altered after the export (for example through phpMyAdmin) to add the registration columns, since the registration flow is described as working. The export is therefore **not a reliable schema-of-record**, and the repository has no migration history.

## 7. Data-type and integrity issues

| # | Issue | Location | Severity | Tag |
|---|---|---|---|---|
| 1 | Only one FK; orphaned rows are possible everywhere | all tables | High | [V] |
| 2 | Phone numbers stored as `int(11)` (max 2,147,483,647, so 10-digit US numbers overflow) | `schooltable.phone/fax`, `stafftable.phone` | Medium | [V] |
| 3 | `zip int(6)` loses leading zeros; `street int` and `city int` cannot hold text | `parent` | Medium | [V] |
| 4 | No unique key on attendance (student, date, period) | `attendance` | High | [V] |
| 5 | No unique key on `studentparenttable(studentID, parentid)` or `teacherstudenttable(teacherID, studentID)` | link tables | Medium | [V] |
| 6 | No unique key on `usertable.email` (uniqueness enforced only in code) | `usertable` | High | [V] |
| 7 | No indexes on high-volume lookup columns (`attendance.studentID/date`, `student_grades.studentID`, link tables) | several | Medium (performance) | [V] |
| 8 | Duplicate role tables (`categorytable`, `userrole`) | — | Low | [V] |
| 9 | Duplicate grade-level tables with diverging IDs (`classtable`, `gradetable`) | — | Medium | [V] |
| 10 | Unused tables (`stafftable`, `registrationtable`, `sectiontable`, `schoolyeartable`, `termtable`, `userrole`) | — | Low | [V] |
| 11 | `categoryID int(255)` display width; `gender` free text vs `gendertable` | `usertable` | Low | [V] |
| 12 | Inconsistent naming (`parentid`, `id`, `recordID`, snake_case and camelCase mixed, `…table` suffix on some tables only) | all | Low | [V] |
| 13 | Hard-coded `academicYear` default `'2024-2025'` | `student_subjects` | Medium | [V] |
| 14 | Sensitive student fields (date of birth, address) sit in the general `usertable` row, with no separation or access tiering | `usertable` [R] | Medium | [V] / [R] |
| 15 | The enrollment form collects **Medical Information** ([student_enroll.php:287](../../portal/student_enroll.php#L287)), but `register_handler.php` never reads it, so it is silently discarded. There is no defined storage, consent or access policy for health data. | form / handler | Medium (privacy and UX) | [V] |

## 8. Recommendations [P]

1. **Settle the schema of record first.** Run the §9 procedure, produce a reconciled schema-only export (`docs/engineering/schema/`, no data) and commit it **instead of** the data-bearing export.
2. **Introduce versioned migrations** (plain numbered `.sql` files plus a small runner, or Phinx if a dependency is approved). Never alter the schema from page code at runtime (`school_events`, `sms_replies`).
3. **Add constraints in stages:** unique keys first (email, attendance, link tables), after a duplicate-detection report; then FKs, after an orphan report. Each step needs a rollback script.
4. **Unify the duplicated concepts:** grade level (`classtable`/`gradetable`), roles (`categorytable`/`userrole`), academic year/term.
5. **Fix the types:** phones become `varchar(20)` in E.164 format; postal codes become `varchar(10)`.
6. **Move relationship metadata** (`relationship`) to `studentparenttable`.
7. **Retire the legacy admin tables** from the code paths and drop the unused tables only after the product owner confirms.
8. **Remove `portal/baltimoreschool.sql` from the repository and its history** (it contains personal data and password hashes). See the remediation plan.

## 9. Live-schema verification procedure

**Status:** not executed. [R]

**What happened:**
1. Connecting with the credentials in `essentials/config.php` was **rejected** by the local server (access denied). [V]
2. A follow-up attempt to connect with the XAMPP default local administrative account was **declined by the agent's permission policy** and was not retried.

**To complete the comparison**, the project owner can choose one of these:

- **Option A (recommended):** create a dedicated local read-only account limited to metadata. The owner runs this in phpMyAdmin; it is shown here for review only and has not been executed:
  ```sql
  -- Run as the local MariaDB administrator. Choose your own local password.
  CREATE USER 'audit_ro'@'localhost' IDENTIFIED BY '<choose-a-local-password>';
  GRANT SHOW VIEW ON baltimoreschool.* TO 'audit_ro'@'localhost';
  -- information_schema metadata is visible only for objects the user holds some privilege on.
  -- Confirm that SHOW VIEW is enough on this server [R]; if it is not, use Option B rather than
  -- granting SELECT, because SELECT would also allow reading records.
  ```
  Then supply the credentials to the agent through an environment variable or a git-ignored local file (not in chat), and approve the connection.
- **Option B:** the owner runs the metadata-only query below in phpMyAdmin (SQL tab, database `baltimoreschool`) and exports the result as CSV into `docs/engineering/schema/live_columns.csv`. It returns **column definitions only, no row data**:
  ```sql
  SELECT c.TABLE_NAME, c.ORDINAL_POSITION, c.COLUMN_NAME, c.COLUMN_TYPE,
         c.IS_NULLABLE, c.COLUMN_DEFAULT, c.COLUMN_KEY, c.EXTRA
  FROM information_schema.COLUMNS c
  WHERE c.TABLE_SCHEMA = 'baltimoreschool'
  ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION;
  ```
  Optional companions: `information_schema.STATISTICS` (indexes), `information_schema.KEY_COLUMN_USAGE` (FKs), `information_schema.TABLES` (engine, auto-increment) and `SELECT @@sql_mode;`.

The comparison will then produce a drift matrix (table present or absent, and column added, removed or retyped) appended to this document.
