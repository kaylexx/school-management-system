# Batch 01B engineering handoff

Scope is development acceptance and secure backend handoff. The approved Principal and Teacher previews are preserved. Product implementation, Phase 7/8 integration, production deployment and actual notification delivery remain on hold.

The owner accepted Batch 01B as development-complete for the verified scoped workflows on December 14, 2026. Engineering handoff is complete. Operational acceptance is pending, implementation ownership awaits the owner's decision, and production deployment is unauthorized. Preserve the existing implementation during the freeze.

## Architecture and repository map

The application is XAMPP Apache, PHP 8.2 and MariaDB with server-rendered PHP, Bootstrap, AdminLTE on legacy Administrator pages, and browser JavaScript. Apache exposes `/pgcps/` locally and denies internal directories and contained legacy routes in `.htaccess`. Public entry points live under `portal/`; each role has its legacy directory. `portal/lib/` contains shared config, PDO, authentication, verified authority, credential lifecycle, reporting and notification code. `database/migrations/` contains ordered up/down SQL. `tests/cli/` contains synthetic fixtures and regression suites. `tools/` contains local operator utilities. `docs/design-system/` and `docs/design/` remain the approved visual handoff. The isolated preview renders from `docs/engineering/evidence/frontend/`. Local secrets and logs belong in Git-ignored, Apache-denied `config/` and `storage/`.

`portal/lib/db.php` provides the shared PDO connection and `portal/lib/config.php` loads the ignored local override. Legacy pages still use `essentials/config.php` via the shared connection. New services use prepared PDO statements and immutable evidence identifiers. They never use the default `usertable.schoolID`, a role column alone, or legacy timetable membership as authority.

## Schema and migrations

| Migrations | Scope |
| --- | --- |
| 001–009 | Base structural schema, reconciled user and Student columns, schedules, notifications, Parent request intake, events and integrity constraints |
| 010–014 | Effective-dated school authority, family link decisions, staff activation, transfers, organizations and verified school grants |
| 015–019 | Credential generations, recovery and offline identity evidence, attendance provenance, separate school and resource read grants, directory audits |
| 020–021 | Independently reviewed school reporting periods and opportunities, historical grade provenance and family publication |
| 022–024 | Reviewed scheduled lessons and roster placement evidence, append-only attendance revisions, academic report versions, and explicit membership of sessions in reviewed reporting periods |

The runner applies ordered migrations to `baltimoreschool_dev` only, checks applied checksums and refuses rollback of evidence-bearing additions when history exists. A migration status check does not authorize a reset. Deploying elsewhere requires a separate reviewed procedure and approval.

## Source reconciliation and required evidence

| Domain | Existing structure worth retaining | Authoritative mapping and operational evidence required |
| --- | --- | --- |
| School | `schooltable.schoolID` is the directory identifier | `organization_school_scope` supplies a separately confirmed school-to-organization mapping. Obtain the institutional directory and independently attested administrator and Principal assignments. |
| Year and term | `schoolyeartable.yearName`, `termtable.term`, and legacy enrollment year/semester are display or reconciliation inputs | Use school-owned stable year/term IDs and approved dated boundaries. Supply an institutional year/term crosswalk. `period_ref` is the reviewed term/version reference, never inferred from a label. |
| Calendar | `school_events` and recurring day-of-week fields are leads | Use an approved versioned calendar with school ID, IANA timezone, instructional days, holidays, closures and makeups. Record its reference on each session and reviewed period. Supply the authoritative calendar version and owner. |
| Enrollment and placement | `student.studentID` and subject/registration rows provide candidate identifiers | Independently verified enrollment evidence plus the exact `student_school_placement.period_id` effective at lesson start is required. Supply the dated enrollment and transfer records. Open placement conflicts deny use. |
| Class and subject | `classtable`, `subjects` and legacy class/subject IDs are possible crosswalk inputs | Use scoped stable class and subject references for a particular school and academic period. Supply class sections and an institutional crosswalk that resolves code reuse and conflicting identifiers. |
| Teacher assignments and timetable | `teacherschedule`, `studentschedule`, `subjects.teacherID` and `teacherstudenttable` may inform reconciliation | `verified_class_session` needs the independently reviewed Teacher assignment, school-local day, calendar version, class, subject, slot and UTC start/end. Supply effective-dated Teacher and substitute assignments and resolve conflicting `studentschedule` interpretations. Legacy associations award zero privileges on their own. |
| Attendance opportunity | Legacy `attendance` rows can be reviewed individually when original-school evidence exists | `verified_class_roster` plus a complete reviewed session manifest gives one expected opportunity per Student per lesson. For legacy reporting, `verified_attendance_opportunity` binds only independently attested historical marks. Supply complete calendar coverage and reconcile old duplicates rather than selecting a winner automatically. |
| Academic report | `student_grades` and `assignments` identify grade sources | `verified_grade_record` carries original-school, Student and publication evidence. A reviewed report version binds exact grade publication references and a certified Principal publishes it. Supply reviewed grade releases, approved report content, institutional term/version evidence and authorized reviewers. |

No institution-supplied records were available or used in development. None of these crosswalks certifies legacy records automatically. Missing or contradictory data stays unavailable. The original `baltimoreschool` database is outside this workflow.

## Local reviewed intake

`tools/intake_reviewed_dev.php` reads one JSON manifest from standard input. It is CLI-only, checks the connected schema, loopback configuration, synthetic identities and simulated notifications, and takes the shared fixture lock. It is an operator interface for data already reviewed independently. The manifest is neither authentication nor evidence of review by itself. Keep working manifests in `storage/dev/`. Do not use this operator for institutional data.

Common fields are `kind`, `reviewer_id` and `record`. The designated reviewer must have a current verified Principal assignment for `record.school_id`. Successful intake returns the kind and new record ID. Failure rolls back the entire record. Duplicate slots or report versions are conflicts rather than overwrite instructions.

Run from the repository root with `Get-Content -Raw -LiteralPath 'storage/dev/reviewed.json' | C:\xampp\php\php.exe tools/intake_reviewed_dev.php`. Supply exactly one manifest. This command runs with the trusted local operator's access to the isolated database. Web sessions never reach this CLI entry point.

- `session` takes `school_id`, `teacher_id`, `class_ref`, `subject_ref`, `lesson_label`, `period_label`, `starts_at` and `ends_at` as ISO UTC seconds, `timezone`, `calendar_ref`, `timetable_ref`, `assignment_ref`, and a nonempty `roster` of `student_id`, `placement_period_id` and `enrollment_ref`. The approved Teacher must have a verified identity. The roster must match the verified school placement at lesson start. A conflicting reviewed class, Teacher or Student slot is rejected.
- `report` takes `school_id`, `student_id`, `period_ref`, positive `version`, `title`, `evidence_ref`, and nonempty `grades` of `grade_id` and `publication_ref`. Intake checks source grade values and publication identity and creates an unpublished reviewed version.
- `period` takes `school_id`, `timezone`, `start_day`, `end_day`, `calendar_ref`, `opportunity_source_ref`, and a complete reviewed list of `session_ids`. The period must be closed and every session must match the reviewed school calendar, timezone and date bounds. An explicit session manifest and legacy opportunities may not be mixed in one period.

## Authentication, authorization and failures

`portal/login.php` accepts the existing form fields `username` and `password`; its successful JSON gives the next relative `action`. Shared login validates a modern hash or existing approved legacy format and upgrades eligible legacy hashes. Session IDs rotate on sign-in. `session_bootstrap()` uses cookie-only strict sessions, HttpOnly, SameSite and HTTPS-aware Secure settings. Idle timeout, role and credential generation are enforced by `require_role()` or `require_role_json()`. Logout clears the shared session. Password recovery replaces the hash and advances the generation. Offline-only authentication rechecks its evidence. Pending staff activation and role-wide legacy access are separate. Scoped-only staff sign in to `staff_account.php`.

Role checks are always paired with verified record scope. An Administrator needs a distinct school record-read grant. A Principal uses their current certified school. A Teacher needs a verified lesson assignment and dated roster, or an individually reviewed historical record grant. A Parent needs the active independently verified pair and explicit family release. Students read only their own released records. Historical ownership is the original school, even after a verified transfer. Verified links, grants and releases are rechecked on each request.

The staff timetable is not a family schedule release. Family schedule access remains unavailable pending a reviewed family-facing release definition and data source. Likewise, a newly finalized staff attendance session is not automatically a family release. Use the separately verified historical attendance release contract until explicit publication for new sessions is approved.

Use positive IDs, bounded allowlisted references and typed payloads. For writes, validate the session-bound CSRF token before opening the transaction, then recheck scope, expected revision and source state inside the transaction. Use `school_transaction()` for related atomic writes and stable row locks. JSON APIs send `Cache-Control: no-store`. Typical responses are 400 invalid input, 401 inactive session, 403 denied scope, 405 wrong method, 409 conflict or unavailable source snapshot, and 503 service/source unavailable. Error envelopes vary by route; use status and the documented route contract. Never include DB errors, internal notes, credentials or token material in logs or frontend errors.

## Endpoints available to the approved designs

Paths are relative to `/pgcps/portal/`. These services are ready for sandbox integration against verified development evidence. They do not authorize a product rollout.

| Endpoint | Contract and consumer |
| --- | --- |
| `login.php`, role `logout.php`, `staff_activate.php`, `staff_recover.php` | Existing forms and JSON responses. Activation POST accepts code/password; recovery POST requests by email or redeems code/password. Logs and API responses outside private assisted handoff omit secrets. |
| `school_authority.php` | GET yields scope context and a session CSRF token. POST actions cover delegated school grants, scoped credential issuance, Principal/placement certification, Parent approval/decline/revocation and dual-school transfers. Submit exact IDs and opaque evidence references. Parent GET exposes approved child summaries. |
| `student_directory.php?school=<id>&after=<id>` | GET for scoped Principal or separately granted Administrator. Returns `students` and nullable `next` cursor. Use for read-only P-07 listing. |
| `verified_timetable.php?school=<id>&day=YYYY-MM-DD` | GET returns `day` and reviewed `lessons`, each with session ID, labels, school day, timezone and UTC times. Teachers only see their own assignments. Principal or explicitly granted Administrator can read the school day. |
| `attendance_session.php?id=<id>` | GET returns lesson metadata, ordered `roster`, `state`, `revision`, `reporting` and `csrf`. POST JSON with `X-CSRF-Token` takes `kind`, integer `revision`, and full `marks` keyed by roster Student ID. Values are `present`, `absent`, `late`, or null. A correction requires `reason`. Success returns the new snapshot. Use for the approved T-02 workflow after integration authorization. |
| `principal/attendance_reporting.php?school=<id>&period=<id>` | GET returns state `ready`, `empty` or `unavailable`, school-local period dates and timezone, totals and daily rates when defined. No Student identifiers. Use the unavailable variant if provenance is absent or mixed. |
| `attendance_record.php?id=<id>`, `grade_record.php?id=<id>` | Audited GET of independently reviewed historical records. Family responses require release/publication and exclude internal notes. Teacher access requires exact record attestation. |
| `academic_report.php?id=<id>` | Audited GET returns reviewed version metadata and published grade lines. Family GET requires report publication and relationship/self scope. Certified Principal POST uses form `csrf` from GET and `reference` to publish once. If a source grade changes, the old report is withheld until reconciled. |
| `parent/verified_children.php` | Guarded HTML summary of verified child relationships. Use as the scoped family landing reference. |

### Attendance and report behavior

The assigned Teacher can create, edit and finalize a draft. A Certified Principal can correct a finalized record in their verified school with an opaque reason reference. Prior revisions and marks are retained. Concurrent/stale writes conflict. Reviewed school-local elapsed sessions supply expected opportunities. Present and Late count as attended; Absent contributes to the recorded denominator only. Null is Unmarked, reducing coverage without creating an absence. No draft mark enters a finalized numerator or denominator. Report rate is undefined with zero recorded marks; coverage uses expected opportunities. Draft session rows still contribute expected opportunities in a reviewed period. Review membership is explicit and excludes mismatching school, calendar, date or revoked evidence.

Academic report intake produces a reviewed unpublished version. Publication is a separate certified Principal operation. Grade corrections require new grade publication evidence and a reviewed report version. No automatic family notification is triggered. A future Teacher correction-request interface is outside Batch 01B.

## Containment and integration rules

Legacy Principal Student, Teacher, Parent, attendance, reports and schedule pages, legacy Teacher attendance, auto-absence and schedule writers/readers, and legacy Parent protected record routes stay contained. Parent sign-in opens the guarded profile. The opaque legacy Dashboard surfaces that still use role-only data are compatibility pages; use the scoped APIs for replacement, and close out remaining legacy read exposure before production. The isolated Principal and Teacher previews keep their existing fictional data and have no application session or write integration.

Implementation pattern for future UI is to consume backend-selected authorized IDs, preserve scope across loading and error states, reload after a revision conflict, and turn unavailable data into an explicit unavailable presentation. Avoid connecting a new interface to a role-only legacy handler to make an empty screen work. Treat P-01 reporting, P-07 directory, T-02 attendance and T-07 timetable as initial backend integration points only after a new assignment is approved.

## Local setup and verification

1. Start XAMPP Apache and MariaDB with the ignored local override configured for `baltimoreschool_dev`, loopback access and simulated notifications. Confirm with `C:\xampp\php\php.exe database/migrate.php status`; use `up` for pending reviewed migrations. Use the existing seed instructions in [database README](../../database/README.md) for a new empty development schema.
2. Run `C:\xampp\php\php.exe tools/provision_qa_accounts.php`. Run again if a synthetic database was deliberately rebuilt. Credentials stay in `storage/dev/qa-accounts.json`. Sign in via localhost with the five `qa-*@example.test` accounts. The script prints the synthetic fixture IDs and never prints passwords. Do not run destructive reset commands against a populated development database as a routine verification step.
3. Run each `tests/cli/*test.php` using the XAMPP PHP executable, sequentially. Tests with mutable data coordinate through `tests/cli/fixtures/dev_database_lock.php`. The scoped HTTP suites require Apache running. The new workflow suite uses the retained QA identities and cleans up only its own reviewed test records. Run `tools/check_guards.php --only=NONE`. After a date rollover, the dataset suite explicitly skips two same-day-only assertions unless the manifest was generated that day.
4. Browser check sign-in for all five roles in separate contexts. Verify scoped read endpoints and denial with the wrong role. Inspect both preserved fictional previews anonymously. Confirm Apache denies the ignored credential path. Keep credentials, tokens and authenticated payloads out of captures.

### Final development evidence

All 24 migrations are applied in the synthetic schema. The CLI suites passed 450 checks in their final results: reporting calculator (5), authentication (23), dataset (41), legacy containment (18), login (12), notification gateway (30), registration (32), route guards (163), school authority (18), scoped relationships and revocation (76), offline identity (4), and verified workflows (28). Two weekday-only assertions were skipped because the seed was generated on an earlier date. Final results had zero failures and zero blocked checks. Two stale registration assertions were updated to verify the stronger Apache 403 and absence of writes. An overlapping timetable fixture was corrected and the overlap rejection retained as an explicit test.

Eight browser checks passed: normal sign-in plus scoped access for each of the five QA roles, both anonymous fictional previews, and Apache denial of the ignored credential file.

## Acceptance, ownership and next steps

**Development-complete for the scoped Batch 01B workflows.** Development acceptance covers the exercised audited workflows and fail-closed paths. Institutional onboarding still needs the listed crosswalks, signed scope evidence, complete lesson and roster sources, grade releases, approved calendar and reconciliation of duplicate or missing records. Correction roles are settled for development. Institutional evidence custodians, grading/publication and retention rules, authorized staff handoff, production hosting and migration/rollback rehearsal remain separate. Do not enable real notifications or deploy during this checkpoint.

For the next agent, start from the acceptance results, scoped service contracts and approved designs. Reconcile one complete school and term under independent review before enabling its live reporting. Bring the approved interface onto the relevant endpoint in isolated slices once the owner assigns product implementation. Reuse the session and record guards and write negative scope tests before linking retired portal routes.

## Local commit boundary

The local engineering checkpoint includes migrations 022–024 and the migration runner, the scoped services and Apache containment, QA provisioning and fixtures, the preserved fictional previews and approved local assets, and engineering status and handoff records. Migrations 001–021 and the earlier Batch 01B foundation are already in the branch history. The tracked design-system token file is the dependency used by both previews.

The shared progress append and engineering task rows are included. The pending design decision entry, shared role guidance and Claude-owned design work are excluded. The authenticated baseline screenshots remain local. Local configuration, QA credentials, data manifests, runtime data and database exports stay outside the checkpoint. A public push requires a separate owner decision.
