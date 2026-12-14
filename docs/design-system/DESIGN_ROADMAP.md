# Design Roadmap

**Date:** 2026-12-12. **Owner:** Claude (D-028). Requested in D-033.

**Closed 2026-12-14 (D-037).** All phases are approved and the design is frozen. Later the same day the owner authorized the missing parts for Version 2.0 (D-042). They are approved, and the Version 2.0 design is permanently frozen (D-043): [additions](V2_ADDITIONS.md). Claude builds and Codex reviews (D-038), in the batches of the [implementation roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md). Building has not started. For building, use the [final handoff](V2_FINAL_HANDOFF.md): its order replaces the tables below, which are kept as history. New ideas go to the [Version 3.0 backlog](V3_DESIGN_BACKLOG.md).

## Where things stand

| Phase | Deliverable | Status | Effort left (sessions) |
|---|---|---|---|
| 0 to 3 | Foundations, 45 icons, 69 components, tokens, navigation for five portals | Approved | 0 |
| 4 | 14 school-specific components | Approved (D-034) | 0 |
| 5 | 11 page templates and 2 page components | Approved (D-035, [report](PHASE_5_REPORT.md)) | 0 |
| 6 | Approved screens rebuilt from the library | Approved (D-036, [report](PHASE_6_REPORT.md)) | 0 |
| 7 | Product screens | Approved (D-036) | 0 |
| 8 | Public website, Administrator setup, final handoff | Approved (D-037, [report](PHASE_8_REPORT.md)) | 0 |

A session is one focused working pass that ends in something to review. This is the same unit Codex uses. The numbers are estimates from the pace of Phases 1 to 5. They leave out waiting for decisions, and they grow if review changes are large.

**Components still to build:** none are planned. Phase 7 may show a gap. It is then added through a [component request](README.md#component-requests), not in advance.

## Phase 5: patterns and page templates

| Template | Used by |
|---|---|
| Dashboard | All five portals |
| List with filters and a detail page | Students, teachers, parents, users, schools |
| Roster with a save bar | Attendance, grade entry |
| Form page | Profiles, registration, setup |
| Report with charts | Analytics, reports |
| Week and day schedule | Four portals |
| Conversation | Messages |
| Signed-out page | Sign in, registration, verification, activation |

Patterns: page header, list to detail, save and leave, partial failure, and how loading, empty, error, no access and not-available-yet pages look.

**Accepted when** (the result is in the [Phase 5 report](PHASE_5_REPORT.md); not every example is drawn at all five widths)

- each template exists at 1440, 1280, 768, 390 and 320 px, made only from library components;
- each shows its normal, loading, empty, error and no-access states;
- all five portals' navigation fits without changes;
- headings, landmarks and focus order are written down for code;
- no approved value changed, and the 11 approved screens are still `IDENTICAL`.

## Phase 6: moving the approved screens

**Needed first:** Phase 5 approved, and the library published and turned on in the product file. These are owner steps ([PUBLISHING.md](PUBLISHING.md)). The baseline version is saved.

| Step | Work | Check |
|---|---|---|
| 1 | Copy the approved frames to a migration page. The originals stay untouched. | Originals `IDENTICAL` |
| 2 | Connect the copies to the library variables | `IDENTICAL` or within 0.1% |
| 3 | Replace drawn parts with library components | Within 0.1%, or an approved exception (CR-07, CR-09, CR-10, and CR-11) |
| 4 | Make refined versions: the new navigation groups, horizontal grade bars and the current attendance rules | Owner review of each screen |
| 5 | Mark the old variables as deprecated. Remove them only after a check shows that nothing uses them. | Owner approval |

If a step fails, the copy is discarded. The originals and the baseline version remain.

## Phase 7: product screens

From the [navigation matrix](NAVIGATION_INVENTORY.md). Two of the 47 screens already have an approved design. The count is for planning; details, dialogs and states belong to their screen.

| Wave | Screens | Count |
|---|---|---|
| Already designed | Principal dashboard, Teacher attendance | 2 |
| 1. Entry | Sign in, parent registration, student enrolment, email verification, code verification, staff activation, staff recovery | 7 |
| 2. Teacher | Overview, Auto-absence, Grades, Assignments, Roster, Schedule, Messages, Reports, Profile | 9 |
| 3. Parent and student | Parent: Overview, Attendance, Grades, Assignments, Schedule, Documents, Messages, Profile. Student: Overview, Grades, Attendance, Assignments, Schedule, Courses, Profile | 15 |
| 4. Principal | Analytics, Attendance, Schedule, Communications, Reports, Students, Teachers, Parents with link requests, Administration, Profile | 10 |
| 5. Administrator | Dashboard, Users, Schools, Change password | 4 |

- The six Administrator setup pages are on hold (D-005). One shared layout covers them if they return.
- Parent Documents and Messages get a "not available yet" page unless the owner wants the features (M-4).
- Public website pages are not counted. Their scope has not been decided.

## What Codex can build, and when

| When | What | Condition |
|---|---|---|
| **Now** | Tokens, buttons, fields, tables, metric cards, alerts, dialogs, forms, the page frame and navigation | Approved in D-031 to D-033. Use made-up data. |
| **After Phase 4 approval** | Attendance control, roster, grade entry, timetable, messages | Made-up data until the contracts below are settled |
| **After Phase 4 approval** | Teacher attendance pilot: the approved screen plus boards 8.1 and 8.2 | C-05 to C-08 and UD-02 settled before real saving |
| **Now, with care** | Principal dashboard pilot: the approved screen | C-01 to C-04 settled before real figures |
| **After Phase 5** | Page layouts for every portal | Templates approved |
| **Per wave in Phase 7** | Each group of screens as it is approved | No need to wait for the other waves |

**Earliest start:** today for the shared parts. Codex has already tested some of them in an isolated preview. The earliest complete screen is one of the two pilots, because their designs are approved and do not depend on Phases 5 to 7. A pilot built early receives small visual updates after Phase 6.

## Outstanding Codex dependencies

| Area | Items | Blocks |
|---|---|---|
| Attendance | C-05, C-06 (date, class and roster), C-08 and UD-02 (double saving), CR-08 (fill unmarked only), C-07 and CD-03 (override) | Live Teacher attendance |
| Figures | C-01 to C-03 | Live Principal dashboard |
| Grades | G-1 to G-4 | Live grade entry |
| Timetable | UD-01, S-1 to S-3 | Live student timetable, class assignment and clash list |
| Families | B1-12, C-04, R-1, R-2 | Link requests and parent pages |
| Messages | M-1 to M-5, UD-06 | Any live sending or history |

Details are in the [Phase 4 report](PHASE_4_REPORT.md#depends-on-codex). None of them blocks design in Phases 5 and 6. In Phase 7, unresolved items are drawn as concepts or as not available.

## Owner actions

| Action | Needed by |
|---|---|
| ~~Review Phase 5~~ Done (D-035) | Phase 6 |
| ~~Publish the library and turn it on in the product file~~ Done | Phase 6 |
| Answer the questions on [board 9.2](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=149-928): who approves grading scales and shared rooms, message rules, and student messaging | Before those functions are built. Screens can be designed first as proposals. |
