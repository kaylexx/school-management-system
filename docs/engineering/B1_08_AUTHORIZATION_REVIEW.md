# B1-08 authentication and C-04 authorization review

## Implemented contract

`session_bootstrap()` starts the legacy session with strict mode, cookie-only session IDs, HttpOnly, SameSite=Lax and Secure when Apache/PHP reports HTTPS. Call the guard before output or legacy session initialization so those settings apply. Session identity validates the user ID, role and legacy login field. Existing valid sessions adopt an inactivity clock on their first authorized guarded request. After 30 minutes the guard clears the session and cookie and denies access. Malformed identities are invalidated. Anonymous or expired JSON requests return 401, wrong-role requests return 403, and HTML routes one level under `portal/` redirect to its sign-in page. Denial ends execution.

`current_user()` provides the validated identity without extending the clock. `require_login($mode)` accepts HTML or JSON response mode. `require_role(...$roles)` and `require_role_json(...$roles)` explicitly choose HTML or JSON while enforcing the allow-list server-side. Mixed routes should choose the mode from the server's own dispatch branch before running queries, writes or rendering.

`hash_password()` uses `PASSWORD_DEFAULT`. `verify_password_and_upgrade()` returns the verification decision and optional replacement hash. B1-10 owns conditional persistence, session-ID rotation and live sign-in integration. The existing login handler returns JSON `action` and `response`; the client navigates to `action`. Its apparent Admin Location header is commented out. Preserve that response contract. The library does not write credentials or query account state.

The idle clock is refreshed by authorized routes using this library. Legacy routes have their existing behavior until migration. Strict cookie behavior is verified for the helper's own startup. Existing active sessions cannot have their start settings retroactively changed. Apache-wide timeout, legacy session cleanup and cookie parity across routes need integration verification.

## C-04 feasibility and recommendation

| Proposed boundary | Existing model | Required before enforcement |
|---|---|---|
| Administrator by authorized district | `schooltable` has no district relation. An account's `usertable.schoolID` identifies a school, not district permission. | Decide whether administrators may serve multiple districts. Add a district entity, school-to-district ownership, and explicit administrator-to-district authorization with foreign keys and indexes. Backfill reviewed assignments. Scope Admin reads, writes and aggregates through authorized school IDs. |
| Principal by assigned school | `usertable.schoolID` exists and migration 009 adds its foreign key. `schooltable.principal` also exists. Current dashboard aggregates and other queries lack consistent school filters. | Confirm which relation is authoritative, including changes of assignment. Scope all records, lookups, assignments and dashboard aggregates through their school ownership. Resolve records with ambiguous or null attribution. |
| Teacher by assigned classes, subjects and students | `teacherstudenttable`, `teacherschedule`, `subjects.teacherID` and student subject enrolment are useful inputs. An authoritative class-period roster and correction rules remain open. | Resolve UD-01, C-05 and C-06. Establish the timetable slot and roster relationship, then authorize every target student, subject and slot through that relationship. Include teachers with disjoint and overlapping schedules in negative tests. |
| Parent by verified linked children | `studentparenttable` supplies links. Migration 006 adds pending approval requests, and B1-12 is still required for the approved workflow. | Ensure only approved relationships become accessible and validate the requested child on every read and action. Add pending, rejected, unrelated and revoked-link fixture checks. |
| Student by own records | The session user ID and student relationships are present. | Scope requested records to the authenticated student in every read/write endpoint. Verify denied access using a second student account. |

Recommend approving these principles as the target policy, with a separate implementation gate for district membership and authoritative roster relationships. Start the resource authorization work with a permission matrix and synthetic fixtures for two districts, schools across those districts, a school transfer or revoked membership, and denied targets in each role. Scope on the server, apply rules to aggregates and writes as well as detail pages, and fail closed for ambiguous memberships. A role can pass a route guard and still lack authority over a particular record. B1-08 exposes the session school ID as identity context and does not use it as permission.

## B1-09 gate

After owner approval, inventory Admin pages and action entry points, plus Principal administration, analytics, attendance, communications and reports. Put the appropriate role guard before output, database operations and mixed-route dispatch. Retain web-denied paths. Update guard classification to recognize the explicit JSON helper without counting occurrences in comments as coverage. Run the local anonymous/correct-role/wrong-role route matrix before requesting separate authenticated browser approval. Keep B1-10 and resource-level C-04 changes outside this batch.
