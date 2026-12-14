# Development database (`baltimoreschool_dev`)

This folder builds the **development** database from version-controlled migrations and fills it with a **fully synthetic** dataset. The tools refuse to run against any database other than `baltimoreschool_dev`. The original `baltimoreschool` database is never read, written or copied (D-008).

All commands use the XAMPP PHP binary and run from the project root.

| Command | What it does |
|---|---|
| `C:\xampp\php\php.exe database\migrate.php status` | Lists migrations as applied or pending. Flags an applied file that has changed since. |
| `C:\xampp\php\php.exe database\migrate.php up` | Applies pending migrations in order. |
| `C:\xampp\php\php.exe database\migrate.php down [N]` | Rolls back the last N migrations (default 1). |
| `C:\xampp\php\php.exe database\migrate.php seed` | Loads the synthetic dataset into an empty, fully migrated database. |
| `C:\xampp\php\php.exe database\migrate.php fresh --yes` | **Deletes every table in `baltimoreschool_dev`**, then runs `up` and `seed`. This is the standard reset. |
| `C:\xampp\php\php.exe tests\cli\dev_dataset_test.php` | Checks the dataset and its safety rules (43 checks). |
| `C:\xampp\php\php.exe tools\sql_schema_check.php` | Asks the dev database to *prepare* (never execute) every SQL statement found in `portal/`. Reports tables or columns the code uses but the schema lacks. |

**Prerequisites:**
- The `bs_dev` account exists.
- `config/app.local.php` exists, with `app.env = 'local'`, `db.name = 'baltimoreschool_dev'` and `dev.seed_password` (at least 12 characters).

## 1. Migrations

Each file `migrations/NNN_name.sql` has a `-- migrate:up` section and a `-- migrate:down` section that reverses it exactly. Applied migrations are recorded in `schema_migrations` with a SHA-256 checksum. **Never edit a migration once it has been shared; add a new one.**

| # | Migration | Purpose |
|---|---|---|
| 001 | `base_schema_from_export` | The 25 tables exactly as defined in the legacy SQL export: `CREATE TABLE` and `ALTER TABLE` statements only. **No row data was taken from the export**, and the auto-increment start values were removed. |
| 002 | `reconcile_usertable` | Adds 8 columns the code already uses: date of birth, address, parent name, relationship, email-verified flag, verification token, verification expiry and created-at. Adds defaults to 3 required columns that some inserts omit. |
| 003 | `reconcile_student` | Adds 5 columns that student registration writes. |
| 004 | `reconcile_schedules` | Adds room, status and audit columns to `teacherschedule`, and enrolment date and status to `studentschedule`. |
| 005 | `sms_replies_status` | Allows the status `'responded'`, which the teacher Messages page writes. |
| 006 | `parent_link_requests` | New table for pending, approved, rejected and cancelled parent-child link requests (D-013). |
| 007 | `school_events` | Moves the table that `principal/schedule.php` created at runtime into a migration. |
| 008 | `sms_notifications` | The table `principal/communications.php` reads. No code writes to it (UD-06). |
| 009 | `integrity_constraints` | Adds 25 foreign keys, a unique email, link-pair uniqueness and lookup indexes. Only constraints every current write path already respects were added, so working flows are unchanged. |
| 010 | `school_authority` | Adds Principal review assignment history, Student placement history and reconciliation cases. No backfill or grants. See [verification](../docs/engineering/MIGRATION_010_VERIFICATION.md). |
| 011 | `scoped_school_relationships` | Explicit school grants and independently reviewed Parent relationship evidence. |
| 012 | `staff_activation` | Scoped invitation history and single-use activation. |
| 013 | `scoped_placement_transfer` | Dual-school transfer attestations and placement history references. |
| 014 | organizational_authority | Explicit organization school scope, issuer delegation, grant provenance and active grant view. |
| 015 | credential_recovery | Single-use recovery evidence, rate buckets and credential generation. |
| 016 | attendance_record_provenance | Verified original-school evidence, family release and audited historical reads. |
| 017 | staff_recovery_channels | Independently attested, revocable recovery channels for existing staff. |
| 018 | staff_credential_authority | Account-specific activation and assisted recovery with attested identity, assignment and handoff evidence. |
| 019 | verified_record_authority | Explicit Administrator and Teacher read scope, plus Student directory access audit. |
| 020 | verified_attendance_reporting | Reviewed school-local reporting periods and expected attendance opportunities. No automatic backfill. |
| 021 | verified_grade_provenance | Original-school grade evidence, publication and audited resource-specific reads. |
| 022 | verified_attendance_sessions | Reviewed school-local timetable slots and roster evidence, with append-only mark revisions. |
| 023 | verified_academic_reports | Reviewed report versions linked to grade publication evidence, with scoped publication and audited access. |
| 024 | reviewed_period_sessions | Explicit membership of independently reviewed sessions in a closed reporting period. |

**Verified:**
- `up` from empty, `down 9` back to empty, and `up` again all succeed.
- `tools/sql_schema_check.php`: 268 of 272 extracted statements prepare. The 4 that don't are code defects, listed in §4.

## 2. Resulting structure

There are 62 base tables and a derived school grant view. The relationships the code relies on are now enforced:

```mermaid
erDiagram
    categorytable ||--o{ usertable : categoryID
    schooltable ||--o{ usertable : schoolID
    usertable ||--o| student : "studentID (cascade)"
    usertable ||--o| parent : "parentID (cascade)"
    usertable ||--o{ studentparenttable : "studentID / parentid (cascade): APPROVED links only"
    usertable ||--o{ parent_link_requests : "parentID / studentID / decided_by"
    usertable ||--o{ teacherstudenttable : "teacher roster (cascade)"
    usertable ||--o{ attendance : "studentID (cascade), teacherID"
    usertable ||--o{ teacherschedule : teacherID
    subjects ||--o{ teacherschedule : subjectID
    classtable ||--o{ teacherschedule : classID
    usertable ||--o{ studentschedule : studentID
    usertable ||--o{ subjects : "teacherID (set null)"
    subjects ||--o{ assignments : subjectID
    assignments ||--o{ student_grades : assignmentID
    usertable ||--o{ student_grades : studentID
    subjects ||--o{ student_subjects : subjectID
    usertable ||--o{ student_subjects : studentID
    usertable ||--o{ sms_replies : "studentID / parentID (set null)"
```

**Unique keys:**
- `usertable.email`
- `studentparenttable (studentID, parentid)`
- `teacherstudenttable (teacherID, studentID)`
- `parent_link_requests (parentID, studentID)`
- the two from the export: `student_grades (studentID, assignmentID)` and `student_subjects (studentID, subjectID, academicYear, semester)`

## 3. Synthetic dataset

The data comes from `seeds/seed_dev.php`. A fixed random seed makes it reproducible. Dates are relative to the day the seed runs, so dashboards always show recent data. **Reset before a test session on a new day** (`fresh --yes`).

| Entity | Count | Notes |
|---|---|---|
| Schools | 2 | "Harbor Point Demo School" (main) and "Northgate Demo School" (small; used to test school-scope isolation). |
| Administrators / principals | 1 / 2 | One principal per school. |
| Teachers | 9 | 7 at school 1, 2 at school 2. `teacher1` (Math, grades 6–7) and `teacher5` (Math and ELA, grade 8) have **disjoint rosters**. `teacher7` has **no classes or students** (empty states). |
| Students | 67 | 60 at school 1 (grades 6–8, 20 each), 6 at school 2, and 1 unverified registration with no class. |
| Parents | 68 | Most students have 1 approved parent. 8 have two guardians, and 4 parents have two children. 2 parents have no phone number. 2 parents have only a pending request. 1 has a rejected request. 1 has an approved child plus a pending request. 1 is unverified. 1 has a bcrypt password, so it cannot sign in until B1-10. |
| Students without an approved parent | 5 | Covers the "no parent contact" SMS case and the principal approval queue. |
| Subjects / weekly timetable slots | 20 / 100 | 5 subjects per class, 5 periods × 5 days. No teacher is double-booked. Periods use the labels the attendance form sends (`1st`–`5th`, starting 08:00, 09:15, 10:30, 12:15 and 13:30). |
| Attendance | about 10,000 | 6 weeks of school days. Today has periods 1st–2nd only, and none for teacher1, so that teacher's workflow is open. About 93% present, 5% absent, 2% late. 4 students are chronically absent (more than 20%) and 3 are frequently late. |
| Assignments / grades | 120 / about 1,560 | 6 per subject: 5 already due and graded, 1 upcoming. 3 or more students average below 70%. |
| Link requests | 71 | 67 approved (one per approved link), 3 pending, 1 rejected. |
| SMS replies / school events | 5 / 5 | All text is marked as synthetic. Phone numbers are fictional. |
| SMS notifications | 0 | Empty on purpose (UD-06). |

**Privacy and credential rules (checked by `dev_dataset_test.php`):**
- Emails use only `@example.test`.
- Phones use only `410/443/667-555-01xx`.
- Names are generated from generic name lists.
- Addresses and dates of birth are invented.
- All seed accounts share the password `dev.seed_password` from the git-ignored `config/app.local.php`. It is never written to the repository or to logs.
- The account list (roles, emails and notes, **no passwords**) is written to `storage/dev/seed_accounts.md`. That file is git-ignored and blocked over the web.

### Persistent local QA accounts

With Apache and MariaDB running locally, run `C:\xampp\php\php.exe tools/provision_qa_accounts.php`. The command uses the shared fixture lock and requires the synthetic database and simulated notifications. It adds a separate Fictional QA Campus and five fixed `qa-*@example.test` identities. It uses the approved activation and OTP checks, and adds independently reviewed synthetic placement, relationship, roster, and reporting evidence. Rerunning preserves the credentials and prints the directory school, attendance record, and reporting period IDs.

Retrieve the passwords locally from `storage/dev/qa-accounts.json`. That file is Git-ignored and Apache denies access to it. The QA Administrator and Teacher land on the restricted Staff account page. Their verified workflows use the scoped directory and attendance endpoints individually. The Principal, Parent, and Student use their respective approved landing pages. These accounts are separate from the seed accounts and temporary regression fixtures. If the synthetic database is deliberately recreated, rerun the provisioner with the retained QA credential file.

**Password format:** seed accounts use the legacy MD5 format, because the current sign-in (`portal/login.php`) only accepts MD5. B1-10 will re-hash each account to bcrypt on its first successful sign-in.

## 4. Assumptions, open decisions and known code defects

### Assumptions
| ID | Assumption |
|---|---|
| A-01 | The export's table definitions are the best available base schema. The live `baltimoreschool` schema was not inspected (metadata access was never set up), so it may differ. |
| A-02 | The deployment serves a single school, so `usertable.schoolID` defaults to 1. No page filters by school (see contracts §2). |
| A-03 | `classtable` and `gradetable` describe the same grade levels. The seed gives them matching IDs; the legacy data used different IDs. |
| A-04 | Dates follow the school's timezone, America/New_York (D-019, proposed). PHP and the SQL session use the same clock. |

### Unresolved schema decisions (need an owner or product decision)
| ID | Decision needed | Current state |
|---|---|---|
| UD-01 | **Which `studentschedule` model is authoritative?** The parent, student and teacher pages read it as an independent timetable. `principal/schedule.php` writes it as enrolment rows pointing at `teacherschedule.scheduleID`. | The schema supports the timetable reading. The principal "assign students to schedule" action cannot work correctly: a second student in the same slot collides on the primary key, and the error is only logged. |
| UD-02 | **Attendance duplicates.** Should there be one record per (student, date, period)? If so, does a re-save update the record or get rejected? | No unique key yet, because the teacher form inserts blindly; a unique key would turn re-saves into per-student database errors. Only a lookup index was added. This needs an owner decision before the Teacher Attendance pilot; see contracts §4. |
| UD-03 | Foreign keys for `attendance.classID`, `student.classID/gradeID` and `studentschedule.scheduleID`. | Not added: the code writes hard-coded or form-supplied values (the attendance form always sends class 1). |
| UD-04 | Student personal fields are stored twice, in `usertable` and in `student`. | Both kept; the legacy code writes both. |
| UD-05 | Phone and postal-code column types: `schooltable.phone/fax` are `int`, and `parent.street/city/zip` are `int`. | Unchanged; the seed stores placeholder values. Retyping them is a separate migration once someone owns the data. |
| UD-06 | `sms_notifications` has no writer, so the Communications metrics are always 0. | Table created empty. A writer would be the notification gateway, which needs approval. |

### Code defects found by the schema check (not fixed; outside B1-07)
| ID | Location | Defect | Effect |
|---|---|---|---|
| CD-01 | `principal/profile.php:25`, `principal/administration.php:123` | Selects `categorytable.categoryName`; the column is called `category`. | The principal Profile and Administration pages fail their user query. |
| CD-02 | `principal/administration.php:141` | Selects a non-existent `usertable.login` column. | The fallback query fails. |
| CD-03 | `teacher/auto_absence.php:334` | `SELECT id FROM attendance`; the primary key is `attendanceID`. | The **manual override** endpoint always fails. |
| CD-04 | `principal/index.php` | "Faculty Members" counts teachers **plus parents** (category 3 and 4); "Parents" counts **teachers** (category 3). | Two dashboard numbers are wrong. |
| CD-05 | `teacher/sms_functions.php` `countStudentAbsences()` + 1 | The new absence is already saved before counting, so the message's total is one too high. | The wording switches to the "frequent absence" message one absence early. |

## 5. Reset and recovery

| Situation | Procedure |
|---|---|
| Routine reset (new day, dirty test data) | `php database\migrate.php fresh --yes`, then `php tests\cli\dev_dataset_test.php` |
| A migration failed half-way. MariaDB commits table changes immediately, so a failed migration can't be rolled back automatically. | The runner names the failing statement. Fix the migration file, then run `fresh --yes`. Never patch the dev database by hand. |
| `status` reports "FILE CHANGED SINCE" | A shared migration was edited. Revert the edit and add a new migration instead. Before anything is committed, `fresh --yes` is acceptable. |
| Wrong credentials, or "Database unavailable" | Run `php tools\db_check.php`. It prints the cause (missing settings, refused name, connection failure) and never the password. |
| Start over completely | In phpMyAdmin, as the owner: `DROP DATABASE baltimoreschool_dev; CREATE DATABASE baltimoreschool_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;`. Then run `fresh --yes`. The `bs_dev` grants survive because they are set on the database name. |
| Remove everything (rollback of B1-07) | Delete `database/`, `tools/sql_schema_check.php`, `tests/cli/dev_dataset_test.php` and `storage/dev/`, then drop `baltimoreschool_dev`. Nothing else depends on them. |

There is no backup procedure because there is nothing to protect: the data is synthetic and the dataset is fully reproducible from this folder.
