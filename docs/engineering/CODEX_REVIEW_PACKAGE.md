# Review Package for Codex: Preparation of Version 2.0

**Date:** 2026-12-14. **From:** Claude (builder and designer). **For:** Codex, as independent reviewer (D-038, D-042, D-043). **Status: final and ready for the review.**

You can do this review from the repository and Figma alone. Nothing here depends on an earlier conversation.

**What the owner asks:** check independently that the preparation is complete, correct and safe to build from. **What this is not:** permission to build. No code, database or configuration was changed for this preparation.

## What to review

| # | Part | Where | Question for you |
|---|---|---|---|
| 1 | Product decisions | [Decision register](../design-system/DECISION_REGISTER.md), D-038 to D-044 in [DECISIONS.md](DECISIONS.md) | Do the rules fit the authority model of Batch 01B? |
| 2 | Design inventory | [Final handoff](../design-system/V2_FINAL_HANDOFF.md), [additions](../design-system/V2_ADDITIONS.md) | Is every screen buildable with the data that exists or is planned? |
| 3 | Behaviour and permissions of each screen | [Screen specifications](../design-system/SCREEN_SPECIFICATIONS.md) | Is a check, state or error missing? |
| 4 | Roadmap | [Roadmap](ENGINEERING_DELIVERY_ROADMAP.md) | Are order, dependencies, migrations and estimates right? |
| 5 | Readiness | [Checklist](READINESS_CHECKLIST.md) | Is something marked as done that is not? |
| 6 | Working rules | [AGENTS.md](../../AGENTS.md) | Can you continue from a checkpoint without Claude? |

**Commits** on `redesign-v2`, local only:

| Commit | Content |
|---|---|
| `2b2ec91` | Your Batch 01B development and handoff |
| `c4e474f` | Design: website, Administrator setup, handoff |
| `b913ecb` | First acceptance: 56 screens |
| `f964609` | Product decisions, ownership, roadmap, design additions, readiness checklist |
| `75c855e` | First version of this review package, and the checkpoint |
| “Design: final acceptance and permanent Version 2.0 freeze”, directly after `75c855e` | Acceptance of all 60 screens (D-043), policy confirmations (D-044), final version of this package. **Review this state.** |

Compare with `git diff b913ecb..HEAD -- docs AGENTS.md CLAUDE.md`.

## Design inventory

| | Screens | Frames | State |
|---|---|---|---|
| Original | 56 | 147 | Approved and frozen (D-037, D-043) |
| New: S-08, T-11, P-12, A-08 | 4 | 20 | Approved and frozen (D-043) |
| Updates of P-03 to P-09, T-02, T-03, T-09, S-01, F-06, A-02, A-03, A-05, A-07, U-07, W-02 | 18 of the 56 | 46 | Approved and frozen (D-043) |
| **Together** | **60** | **213** | **All approved** |

By area: Principal 12, Teacher 11, Student 8, Parent 8, Administrator 8, sign-in and accounts 7, public website 6. All links are in the [handoff index in Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=147-2). Pictures are in `docs/design-system/previews/`.

**Final Figma baseline:** product file `jyGwpHE6PT3YMphxNM8x0o`, version “Version 2.0 FINAL design baseline…”, ID `2433006820938802442`. Library `ztCormP5f8byyaVkJV1GZ2`, 5.0.1. The design is not open for new ideas. If a screen cannot be built safely as drawn, that is a finding, and the owner decides.

## Decisions in short

| ID | Rule |
|---|---|
| DR-01 | Claude builds, Codex reviews. Nobody reviews the own work. |
| DR-02, DR-11 | One scale and one calendar for the district by school year, approved exceptions for a school |
| DR-03, DR-04 | Messages: people in the conversation, and named reviewers with a recorded reason. Retention is a setting. |
| DR-05, DR-07 | Families are told 30 minutes after the final save, after new checks, never twice. Absence is only suggested until the teacher confirms. |
| DR-06 | Teachers prepare and send reports, the principal publishes one or many. Versions are kept. |
| DR-08, DR-10 | The principal approves a shared room with reason, period and places, and assigns teachers. |
| DR-09 | Families see final and released attendance, published records and the published timetable. |
| DR-12, DR-13 | Little data at registration. No public registration without approved legal texts. |
| DR-16, DR-21 | Recovery online and with help from the school, for parents and students too |
| DR-17 | Access ends when the right ends. Records stay. |
| DR-18 | Teachers ask for a correction, the principal corrects with a reason. |
| DR-20, DR-22, DR-23 | No student messaging, contact form or other languages in Version 2.0 |
| DR-24, DR-25 | Documents: district by administrators, school by principals, drafts by teachers. Students and parents open only what was released to them. |

The full text and what the institution must still supply: [decision register](../design-system/DECISION_REGISTER.md). Details that the rules left open are in its section [Read before building](../design-system/DECISION_REGISTER.md#read-before-building).

**Confirmed by the owner one by one (D-044):**
- An authorized administrator releases district documents without a second approver. Publication and withdrawal are audited.
- Authorized principals and administrators issue recovery codes within their scope, after identity verification. Codes work once, expire and are audited.
- When a source grade changes, the published report is withheld from families until an authorized principal has reviewed and published it again. Earlier versions stay in the internal audit history.

## Dependencies

| Batch | Screens | Needs batches | Uses your services | New service | Migration |
|---|---|---|---|---|---|
| V2-01 Frame, sign-in | U-01, W-06, T-07 | — | Sign-in, guards, timetable | Shared partials, CSRF helper | None |
| V2-02 Accounts | U-02 to U-07 | 01 | Registration, activation, staff recovery | Code digests, one password rule | Small |
| V2-03 Website | W-01 to W-05 | 01, 02 | — | Contact settings | None |
| V2-04 Teacher day | T-01, T-02, T-06, T-10 | 01 | Attendance sessions, timetable | Roster, account page | None expected |
| V2-05 Principal | P-01, P-03, P-07, P-08, P-11, saved view of T-02 | 04 | Reporting, directory, corrections | Correction requests, lists | Yes |
| V2-06 Setup | A-03, A-05, A-06, A-07 | 01 | School grants | Years, terms, scale versions, subjects, contacts | Yes |
| V2-07 Users | A-01, A-02, A-04, P-10 | 06 | Staff accounts, `auth_epoch` | Account status, event log, rooms | Yes |
| V2-08 Timetable | P-04, panel of P-08 | 05, 06, 07 | Verified lessons, overlap check | Weekly plan, assignments, shared rooms | Yes |
| V2-09 Parents | P-09, F-01, F-02, F-05, F-08 | 02, 05, 08 | Family links, released records | Release for new lessons, contacts, **parent account (IB-47)** | Yes |
| V2-10 Students | S-01, S-03, S-05, S-06, S-07 | 09 | Released records | Own-record services | None expected |
| V2-11 Recovery | Parts of U-07, W-02, P-07, P-09, A-02 | 02, 07, 09 | Code table, limits, session end | Family eligibility, help by the school | Yes |
| V2-12 Documents | F-06, S-08, T-11, P-12, A-08 | 08, 09, 10 | School authority, family links, release pattern | **Complete document service** | Yes |
| V2-13 Grades | T-04, T-05, F-04, S-04 | 06, 08, 10 | Grade provenance | Assignments, score entry, scale use | Yes |
| V2-14 Reports | P-02, P-06, T-09, F-03, S-02, report page | 12, 13 | Publication of one report | Preparing, sending, publishing many | Yes |
| V2-15 Messages | P-05, T-03, T-08, F-07, announcements on S-01 | 04, 07, 09 | Simulated notifications | Queue, conversations, reviewer access, announcements | Yes |
| V2-16 Data | — | 08, 13 | Reviewed intake | Repeatable import | Possibly |
| V2-17 Acceptance | All 60 | 01 to 16 | Test suites | — | None |
| V2-18 Production | — | 17 | — | — | — |

Estimate: building 46–66 sessions, review 18–23, production preparation 4–6, together 68–95.

## Reuse

The list of services that are used as they are, extended, or not used is in the [roadmap](ENGINEERING_DELIVERY_ROADMAP.md#what-already-exists). Claude read the code for it and did not run the tests. Three points near your tested services need your view:

| Point | Plan | Please check |
|---|---|---|
| Corrections (V2-05) | A request is a separate table. The correction itself stays in `attendance_session.php` and gets an optional link to the request. | The final revision stays the only source, and a request cannot change a mark. |
| Report publication (V2-14) | A submission for a class and subject comes before your reviewed version. Publishing many repeats the checks for each report in one transaction. The rule that a changed grade withholds the report stays. | Is the opaque evidence reference of your service enough, or must the submission be linked by a key? |
| Recovery for families (V2-11) | `credential_recovery`, the limits and `auth_epoch` are used. Eligibility for families is new and does not touch `recoverable_staff()`. | Staff rules do not become weaker, and the answers stay the same for every address. |

**Do not use again:** the old upload and download code, role-only pages, the old timetable and reply handlers.

## Authorization

The base is yours: role, current verified school authority, relationship and release are checked on every request. Additions:

| Action | Who | Extra checks |
|---|---|---|
| Ask for a correction | Assigned teacher of the lesson | Final save exists, no open request for this mark |
| Decide a correction | Certified principal of the school | Request still open, current revision, reason |
| Assign a teacher | Principal of the school | Active teacher of the school, subject in use, no second main teacher |
| Allow a shared room | Principal of the school | Places, dates inside the school year, reason |
| Help with sign-in | Principal for students and linked parents of the school; administrator for granted schools | Never the own account, identity method and reference, limit for each day |
| Documents | See the [access model](../design-system/DECISION_REGISTER.md#documents-who-may-do-what) | Audience, visibility and state, for lists and for each file |
| Prepare a report | Assigned teacher of class and subject | Not sent yet, or returned |
| Publish reports | Certified principal of the school | All chosen reports valid, or none is published |
| Open a conversation as reviewer | Person named by the institution | Reason each time, recorded, read only |
| Announcement for students | Principal of the school | Class, grade or school, end date, never one student |

Cases where leaks are most likely: a title of a parents-only document in the list, count or search of a student; different answers for “not allowed” and “does not exist”; a file address that works after withdrawal; access that stays after a class change or an ended link; administrators who see school documents through a district function.

## Database

24 migrations are applied in `baltimoreschool_dev`, as you reported. Nothing is added now. Planned, each with a down part and applied only in an authorized batch:

| Batch | New data | Change of existing data |
|---|---|---|
| V2-02 | Digests and tries for email codes | Home address may stay empty |
| V2-05 | Correction request | Optional link from a revision |
| V2-06 | School year, term, closed day, exception, scale version, contact details | Class gets school, grade and year; subject gets school and status. Missing links are not guessed. |
| V2-07 | Account status, event log, room with places | — |
| V2-08 | Teacher assignment with dates, weekly plan with version, shared-room approval | `verified_class_session` stays the source for attendance |
| V2-09 | Release of a final revision, confirmed contact, message choices | — |
| V2-11 | Authorization for family recovery | `credential_recovery` stays as it is |
| V2-12 | Document, version, audience, visibility, review decision, release, access log, rules | None |
| V2-13 | Score revision, scale version used | Assignment gets class, term and status |
| V2-14 | Submission with comments and version, report parts | Reviewed reports stay as they are |
| V2-15 | Message event, queue, delivery result, conversation, participant, reviewer access, retention rule, hold, announcement | — |
| V2-16 | Possibly a staging area | Evidence tables do not change |

## Acceptance criteria

- For each batch: the 13 fields in the [roadmap](ENGINEERING_DELIVERY_ROADMAP.md#batch-details), including permission tests with a second school.
- For every batch: the [standard set](ENGINEERING_DELIVERY_ROADMAP.md#standard-set-for-every-batch) of tests, review and handover.
- For every screen: the [11 accessibility criteria](../design-system/V2_FINAL_HANDOFF.md#accessibility-acceptance-criteria) and a comparison with the approved picture.
- “Reviewed” is set only by the reviewer, and “Accepted” only by the owner.

## Handover between agents

One builder for each batch. At the end of every session the builder writes the 11 fields of the [checkpoint](TASKS.md#current-checkpoint). Whoever takes over compares the checkpoint with `git status` and the migrations, repeats the tests, and notes differences before changing anything. The full rules are in [AGENTS.md](../../AGENTS.md#checkpoint-and-handover).

## Outstanding

| Kind | Where |
|---|---|
| Facts from the institution: scale, calendar, school data, identity check, reviewers, document types | [Checklist, part 2](READINESS_CHECKLIST.md#2-before-real-use-in-a-school-operational-acceptance) |
| Production: legal texts, retention, contacts, photos, server, credentials, provider | [Checklist, part 3](READINESS_CHECKLIST.md#3-before-production) |
| Work for building: services, defects, tests | [Implementation backlog](../design-system/IMPLEMENTATION_BACKLOG.md) |

No fact from the institution blocks development. If you see one that does, that is an important finding.

## What was checked, and what was not

| | Result |
|---|---|
| Approved baselines against Figma | 11 of 11 `IDENTICAL` (Claude, 2026-12-14) |
| Every screen in exactly one batch | Checked by script: 60 of 60 |
| Links in the documents | Checked by script |
| Engineering suites | **Not repeated by Claude.** The last result is yours: 450 passed, 0 failed, 2 skipped |
| Code statements in the roadmap | Read in the code, not run |
| Keyboard, screen readers, real data, speed | Not tested. Nothing is built. |

## Not part of this review

Uncommitted files that do not belong to this work and were left alone: `docs/audit/UI_UX_AUDIT.md` (a note of 2026-12-12), `docs/design/CLAUDE_DESIGN_AUDIT.md`, `docs/design/DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md`, `docs/design/claude-exploration/`, one picture in `docs/design/references/`, and your screenshots in `docs/engineering/evidence/authenticated-baseline/`.

## How to record the result

Write one entry in [TASKS.md, Review records](TASKS.md#review-records):

1. commit, date, what you checked and how, and what you did not check;
2. each finding with a number (PR-01, PR-02, …), severity, the place and what should change;
3. the result: **ready**, **ready after corrections**, or **not ready**.

## After the review

Still open after your result, in this order: findings resolved, final readiness check, and authorization by the owner ([checklist](READINESS_CHECKLIST.md#1-before-building-starts)). Critical and high findings are corrected by Claude, and you confirm the correction. Medium and low findings are corrected or planned into a batch. If a finding changes a product rule or an approved screen, the owner decides. The design acceptance is closed. It is not part of the open points.
