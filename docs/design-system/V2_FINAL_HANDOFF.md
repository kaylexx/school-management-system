# Version 2.0: Final Engineering Handoff

**Date:** 2026-12-14. **From:** Claude (design). **For:** Claude, who builds, and Codex, who reviews (D-038). **Design status:** accepted and frozen (D-037).

This is the one document to start from. It replaces the status columns and build order in the [Phase 7 handoff](PHASE_7_HANDOFF.md).

## Where things stand

- **60 screens are designed, in 213 frames.**
- **56 of them (147 frames) are approved by the owner and frozen** (D-036, D-037): see the [acceptance record](V2_DESIGN_ACCEPTANCE.md).
- **4 new screens and updates of 18 approved screens (66 frames) wait for the owner’s review** (D-042): see the [additions](V2_ADDITIONS.md). Do not build them before they are approved.
- **None of the new screens is live.** Two exist as previews with made-up data: the Principal dashboard and Take attendance.
- **Claude builds, and Codex reviews independently (D-038). Building has not started and is on hold** until the points of the [readiness checklist](../engineering/READINESS_CHECKLIST.md) are met. After that, each batch of the [roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md) needs the owner's permission.
- **The product rules are decided (D-039).** Two functions were added to Version 2.0: online recovery for families and documents (D-040, D-041). Facts from the institution are still missing: see the [decision register](DECISION_REGISTER.md).
- Owner approval covers the look and behaviour of the designs. It does not say that a screen is built, tested or ready for production.

## Source of truth

| Topic | Source |
|---|---|
| Index of every screen, with links | [Figma, page 12](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=147-2) |
| How a screen looks | Its Figma section |
| How a screen behaves: actions, states, dialogs, wording | [SCREEN_SPECIFICATIONS.md](SCREEN_SPECIFICATIONS.md), the same text as beside each screen |
| Public website: components, tokens, layout | [PUBLIC_WEBSITE_SPEC.md](PUBLIC_WEBSITE_SPEC.md), [bs2-public-tokens.css](tokens/bs2-public-tokens.css) |
| Library with all components | [Baltimore Schools — Design System](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2), published, 5.0.1 |
| Components: element, states, parameters | [COMPONENT_API.md](COMPONENT_API.md) |
| Colors, type, spacing | [bs2-tokens.css](tokens/bs2-tokens.css) (5.0.0), [json](tokens/bs2-tokens.json) |
| Layout at 1280, 768 and 320 | [Page templates](PHASE_5_REPORT.md#templates) |
| Approved pictures for comparison | [BASELINES.md](BASELINES.md) |
| Work left: corrections, tests, services, defects, content | [IMPLEMENTATION_BACKLOG.md](IMPLEMENTATION_BACKLOG.md) |
| Product rules, and what the institution must supply | [DECISION_REGISTER.md](DECISION_REGISTER.md) |
| New screens and changes of approved screens | [V2_ADDITIONS.md](V2_ADDITIONS.md), [Figma, page 13](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=156-106) |
| Who may do what with documents | [Access model](DECISION_REGISTER.md#documents-who-may-do-what) |
| Order of building, tests and review | [Roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md) |
| Postponed ideas | [V3_DESIGN_BACKLOG.md](V3_DESIGN_BACKLOG.md) |
| Data, permissions, endpoints | [Engineering handoff](../engineering/BATCH_01B_ENGINEERING_HANDOFF.md) (Codex) |

If a screen and the engineering handoff disagree about data or permissions, the engineering handoff is right. Tell the design owner, so that the screen can be corrected.

## Implementation matrix

| Column | Meaning |
|---|---|
| 1 Designed | The Figma section is complete |
| 2 Owner approved | The project owner approved the design |
| 3 Ready to build | **Yes**: the design, rules and service exist. **Part**: some of the screen has a tested service. **Layout**: the service is missing and is built in the batch, or the final text is missing. |
| 4 Built | The new design runs in the application. **Preview only** means an isolated page with made-up data. |
| 5 Tested in development | What Codex tested with made-up records. It names the service, not the screen. Nothing was tested in production. |
| 6 Waits for | What is missing. DR numbers are in the [decision register](DECISION_REGISTER.md), “Update” means a designed addition that waits for approval, see [below](#design-additions). |
| 7 Version 3.0 | The part that comes in the next version |
| Batch | Place in the [roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md#batches-in-order) |

Ready to build: Yes 11, Part 16, Layout 33. **No screen waits for a product rule any more.** The 4 new screens and the parts marked “update” wait for the approval of their design. F-08 was corrected from Yes to Layout on 2026-12-14: the old page saves nothing.

Column 5 is taken from the engineering handoff. Claude did not run those tests.

### Principal

| Screen | 1 Designed | 2 Owner approved | 3 Ready to build | 4 Built | 5 Tested in development | 6 Waits for | 7 Version 3.0 | Batch |
|---|---|---|---|---|---|---|---|---|
| [P-01 Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-8197) | Yes | Yes | Part | Preview only | Reporting service | School totals need reviewed reporting periods | — | V2-05 |
| [P-02 Analytics](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30124) | Yes | Yes | Layout | No | No | Grades of V2-13; official scale (DR-02) | More charts | V2-14 |
| [P-03 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-11373) | Yes | Yes | Part | No | Reporting and correction services | Reviewed lessons; filters; correction requests (DR-18, update) | — | V2-05 |
| [P-04 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-3599) | Yes | Yes | Part | No | Timetable service (read only) | Editing, rooms and clash check (DR-08, DR-10, update) | — | V2-08 |
| [P-05 Communications](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5052) | Yes | Yes | Layout | No | No | Queue, history, reviewer access (DR-03 to DR-05, DR-20, update) | — | V2-15 |
| [P-06 Reports](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-13190) | Yes | Yes | Part | No | Report publication service | Submission and publishing many (DR-06, update) | Downloads | V2-14 |
| [P-07 Students](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-31560) | Yes | Yes | Part | No | Student list service | A service for the student record page; help with sign-in (update) | — | V2-05 |
| [P-08 Teachers](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-11627) | Yes | Yes | Layout | No | No | Teacher list; assignments (DR-10, update) | — | V2-05 |
| [P-09 Parents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13935) | Yes | Yes | Part | No | Approve, decline and end a link | A service for the parent list and the family record (update) | — | V2-09 |
| [P-10 Administration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15877) | Yes | Yes | Part | No | Staff account services | Rooms; grading scale to show (DR-02) | — | V2-07 |
| [P-11 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-22953) | Yes | Yes | Layout | No | No | A profile service | — | V2-05 |
| [P-12 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-12706) | Yes | **Waits for review** | Layout | No | No | Document service; teacher assignments for review (DR-25) | — | V2-12 |

### Teacher

| Screen | 1 Designed | 2 Owner approved | 3 Ready to build | 4 Built | 5 Tested in development | 6 Waits for | 7 Version 3.0 | Batch |
|---|---|---|---|---|---|---|---|---|
| [T-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-17305) | Yes | Yes | Part | No | Timetable service | Counts for grades and assignments | — | V2-04 |
| [T-02 Take attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-13104) | Yes | Yes | Yes | Preview only | Attendance service | Reviewed lessons and class lists for real use; saved view with correction request (update) | — | V2-04 |
| [T-03 Auto-absence](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-16797) | Yes | Yes | Layout | No | No | Suggestion service (DR-07, update) | — | V2-15 |
| [T-04 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-18157) | Yes | Yes | Layout | No | No | Saving a whole class; official scale (DR-02) | — | V2-13 |
| [T-05 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-8566) | Yes | Yes | Layout | No | No | A service to create assignments | — | V2-13 |
| [T-06 Roster](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10675) | Yes | Yes | Layout | No | No | A service for the class list outside a lesson | — | V2-04 |
| [T-07 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-8364) | Yes | Yes | Yes | No | Timetable service | Reviewed lessons for real use | — | V2-01 |
| [T-08 Messages](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9371) | Yes | Yes | Layout | No | No | Conversations, retention (DR-03, DR-04) | — | V2-15 |
| [T-09 Reports](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10479) | Yes | Yes | Layout | No | No | Class reports; preparing and sending (DR-06, update) | — | V2-14 |
| [T-10 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12073) | Yes | Yes | Layout | No | No | A profile service | — | V2-04 |
| [T-11 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-10291) | Yes | **Waits for review** | Layout | No | No | Document service; assignments of V2-08 (DR-25) | — | V2-12 |

### Parent

| Screen | 1 Designed | 2 Owner approved | 3 Ready to build | 4 Built | 5 Tested in development | 6 Waits for | 7 Version 3.0 | Batch |
|---|---|---|---|---|---|---|---|---|
| [F-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12988) | Yes | Yes | Part | No | Linked children service | A summary for each child | — | V2-09 |
| [F-02 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14844) | Yes | Yes | Part | No | Released records service | Release of final attendance (DR-09) | — | V2-09 |
| [F-03 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-16479) | Yes | Yes | Part | No | Released grades service | Published reports (DR-06) | — | V2-14 |
| [F-04 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17944) | Yes | Yes | Layout | No | No | A service for families | — | V2-13 |
| [F-05 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-2699) | Yes | Yes | Layout | No | No | Published timetable (DR-09) | — | V2-09 |
| [F-06 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4019) | Yes | Yes | Layout | No | No | Storage, release and release (DR-24, DR-25, update) | Uploads by families | V2-12 |
| [F-07 Messages](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4996) | Yes | Yes | Layout | No | No | Conversations (DR-03, DR-04). Until then the approved notice. | — | V2-15 |
| [F-08 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6173) | Yes | Yes | Layout | No | No | A profile service. The old page saves nothing (IB-47). | — | V2-09 |

### Student

| Screen | 1 Designed | 2 Owner approved | 3 Ready to build | 4 Built | 5 Tested in development | 6 Waits for | 7 Version 3.0 | Batch |
|---|---|---|---|---|---|---|---|---|
| [S-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-22584) | Yes | Yes | Layout | No | No | A summary service; announcements (DR-20, update) | — | V2-10 |
| [S-02 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23605) | Yes | Yes | Part | No | Released grades service | Published reports (DR-06) | — | V2-14 |
| [S-03 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25065) | Yes | Yes | Part | No | Released records service | Release of final attendance (DR-09) | — | V2-10 |
| [S-04 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-26638) | Yes | Yes | Layout | No | No | A service for students | — | V2-13 |
| [S-05 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27685) | Yes | Yes | Layout | No | No | Published timetable (DR-09) | — | V2-10 |
| [S-06 Courses](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28605) | Yes | Yes | Layout | No | No | A service for courses | — | V2-10 |
| [S-07 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30587) | Yes | Yes | Layout | No | No | A profile service | — | V2-10 |
| [S-08 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-5990) | Yes | **Waits for review** | Layout | No | No | Document service; report page with V2-14 (DR-24, DR-25) | — | V2-12 |

### Administrator

| Screen | 1 Designed | 2 Owner approved | 3 Ready to build | 4 Built | 5 Tested in development | 6 Waits for | 7 Version 3.0 | Batch |
|---|---|---|---|---|---|---|---|---|
| [A-01 Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-7710) | Yes | Yes | Layout | No | No | Correct totals | — | V2-07 |
| [A-02 Users](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8643) | Yes | Yes | Part | No | Staff account services | A user list with filters; turn off an account; record of a parent or student (update) | — | V2-07 |
| [A-03 Schools](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11062) | Yes | Yes | Part | No | School grants service | Scale versions and contact details (DR-02, DR-14, update) | — | V2-06 |
| [A-04 Change password](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13247) | Yes | Yes | Layout | No | No | New page and service | — | V2-07 |
| [A-05 School years](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-2623) | Yes | Yes | Layout | No | No | New storage for years, terms and days (DR-11, update) | — | V2-06 |
| [A-06 Grades and classes](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-5047) | Yes | Yes | Layout | No | No | Class needs a school, grade and year | — | V2-06 |
| [A-07 Subjects](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6952) | Yes | Yes | Layout | No | No | School and status for a subject (DR-10, update) | — | V2-06 |
| [A-08 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-16039) | Yes | **Waits for review** | Layout | No | No | Document service and rules (DR-25) | — | V2-12 |

### Sign in and registration

| Screen | 1 Designed | 2 Owner approved | 3 Ready to build | 4 Built | 5 Tested in development | 6 Waits for | 7 Version 3.0 | Batch |
|---|---|---|---|---|---|---|---|---|
| [U-01 Sign in](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13900) | Yes | Yes | Yes | No | Sign-in service | — | — | V2-01 |
| [U-02 Create a parent account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14238) | Yes | Yes | Yes | No | Registration service | Terms and privacy text before production | — | V2-02 |
| [U-03 Create a student account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14605) | Yes | Yes | Part | No | Registration service | Less data on the form (DR-12) | — | V2-02 |
| [U-04 Email confirmed](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14980) | Yes | Yes | Yes | No | Registration service | — | — | V2-02 |
| [U-05 Check your email](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15227) | Yes | Yes | Yes | No | Registration service | Waiting time before a new code | — | V2-02 |
| [U-06 Activate staff account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15482) | Yes | Yes | Yes | No | Staff activation service | — | — | V2-02 |
| [U-07 Staff account recovery](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15703) | Yes | Yes | Yes | No | Staff recovery service | One page for all roles, parents and students too (DR-21, update), in V2-11 | — | V2-02 |

### Public website

| Screen | 1 Designed | 2 Owner approved | 3 Ready to build | 4 Built | 5 Tested in development | 6 Waits for | 7 Version 3.0 | Batch |
|---|---|---|---|---|---|---|---|---|
| [W-01 Homepage](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-973) | Yes | Yes | Yes | No | No | Own photos; contact details | News, languages | V2-03 |
| [W-02 Help and contact](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2781) | Yes | Yes | Yes | No | No | Contact details; text about recovery (update), in V2-11 | Contact form | V2-03 |
| [W-03 Privacy notice](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3243) | Yes | Yes | Layout | No | No | Legal text | — | V2-03 |
| [W-04 Terms of use](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3549) | Yes | Yes | Layout | No | No | Legal text | — | V2-03 |
| [W-05 Accessibility](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3853) | Yes | Yes | Layout | No | No | Test results | — | V2-03 |
| [W-06 Page not found](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-4139) | Yes | Yes | Yes | No | No | — | — | V2-01 |

## Build order

The order, the dependencies and the acceptance rules are in the [roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md#batches-in-order), batches V2-01 to V2-18. It replaces the eight steps that were here.

In each batch, finish one screen completely (data, states, phone, keyboard) before the next. Do not connect a new screen to an old page that only checks the role.

## Screens, frames and old pages

### Principal

| Screen | Frames | Preview | Old page in `portal/` | Old page today |
|---|---|---|---|---|
| [P-01 Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-8197) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-8198), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-9065) | [png](previews/phase-7/P-01.png) | `principal/index.php` | Open, old design |
| [P-02 Analytics](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30124) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30125), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30965) | [png](previews/phase-7/P-02.png) | `principal/analytics.php` | Open, old design |
| [P-03 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-11373) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-11374), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-12361) | [png](previews/phase-7/P-03.png) | `principal/attendance.php`, `attendance_reporting.php` | Closed |
| [P-04 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-3599) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-3600), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-4357) | [png](previews/phase-7/P-04.png) | `principal/schedule.php` | Closed |
| [P-05 Communications](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5052) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5053), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5717) | [png](previews/phase-7/P-05.png) | `principal/communications.php` | Open, old design |
| [P-06 Reports](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-13190) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-13191), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-14009) | [png](previews/phase-7/P-06.png) | `principal/reports.php` | Closed |
| [P-07 Students](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-31560) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-31561), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-32645), [Record 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-32859), [Record 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-33344) | [png](previews/phase-7/P-07.png) | `principal/students.php`, `student_directory.php` | Old page closed; the student list is open |
| [P-08 Teachers](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-11627) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-11628), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-12484), [Record 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-12639), [Record 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13344) | [png](previews/phase-7/P-08.png) | `principal/teachers.php` | Closed |
| [P-09 Parents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13935) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13936), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-14563), [Families 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-14836), [Families 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15467) | [png](previews/phase-7/P-09.png) | `principal/parents.php` | Closed |
| [P-10 Administration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15877) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15878), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-16758) | [png](previews/phase-7/P-10.png) | `principal/administration.php`, `staff_account.php` | Open, old design |
| [P-11 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-22953) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-22954), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-23411) | [png](previews/phase-7/P-11.png) | `principal/profile.php` | Open, old design |
| [P-12 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-12706) | [Documents to review · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-12707), [Documents to review · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-13328), [School documents · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-13531), [School documents · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-14444), [Review document · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-14660), [Review document · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-15098) | [1](previews/phase-9/P-12-1.jpg), [2](previews/phase-9/P-12-2.jpg), [3](previews/phase-9/P-12-3.jpg), [notes](previews/phase-9/P-12-notes.jpg) | None | — |

### Teacher

| Screen | Frames | Preview | Old page in `portal/` | Old page today |
|---|---|---|---|---|
| [T-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-17305) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-17306), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-18238) | [png](previews/phase-7/T-01.png) | `teacher/index.php` | Open, old design |
| [T-02 Take attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-13104) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-13105), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-15703) | [png](previews/phase-7/T-02.png) | `teacher/attendance.php` | Closed |
| [T-03 Auto-absence](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-16797) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-16798), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-17632) | [png](previews/phase-7/T-03.png) | `teacher/auto_absence.php` | Closed |
| [T-04 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-18157) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-18158), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-20185), [Results 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-20514), [Results 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-21488) | [png](previews/phase-7/T-04.png) | `teacher/grades.php` | Open, old design |
| [T-05 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-8566) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-8567), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10125) | [png](previews/phase-7/T-05.png) | `teacher/assignments.php` | Open, old design |
| [T-06 Roster](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10675) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10676), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-11773), [Record 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-11956), [Record 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12512) | [png](previews/phase-7/T-06.png) | `teacher/students.php` | Open, old design |
| [T-07 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-8364) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-8365), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9022) | [png](previews/phase-7/T-07.png) | `teacher/schedule.php` | Closed |
| [T-08 Messages](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9371) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9372), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9902), [Conversation 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10083) | [png](previews/phase-7/T-08.png) | `teacher/messages.php` | Open, old design |
| [T-09 Reports](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10479) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10480), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-11375) | [png](previews/phase-7/T-09.png) | `teacher/reports.php` | Open, old design |
| [T-10 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12073) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12074), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12626) | [png](previews/phase-7/T-10.png) | `teacher/profile.php` | Open, old design |
| [T-11 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-10291) | [Documents · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-10292), [Documents · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-11241), [Returned document · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-11395), [Returned document · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-11882) | [1](previews/phase-9/T-11-1.jpg), [2](previews/phase-9/T-11-2.jpg), [notes](previews/phase-9/T-11-notes.jpg) | None | — |

### Parent

| Screen | Frames | Preview | Old page in `portal/` | Old page today |
|---|---|---|---|---|
| [F-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12988) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12989), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-13593), [First visit 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-13923), [First visit 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14371) | [png](previews/phase-7/F-01.png) | `parent/index.php` | Closed; the address opens the profile page |
| [F-02 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14844) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14845), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-15773) | [png](previews/phase-7/F-02.png) | `parent/attendance.php` | Closed |
| [F-03 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-16479) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-16480), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17423) | [png](previews/phase-7/F-03.png) | `parent/grades.php` | Closed |
| [F-04 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17944) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17945), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-18690) | [png](previews/phase-7/F-04.png) | `parent/assignments.php` | Closed |
| [F-05 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-2699) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-2700), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-3686) | [png](previews/phase-7/F-05.png) | `parent/schedule.php` | Closed |
| [F-06 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4019) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4020), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4254), [Proposed 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4309), [Proposed 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4808) | [png](previews/phase-7/F-06.png) | `parent/documents.php` | Closed |
| [F-07 Messages](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4996) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4997), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-5231), [Proposed 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-5286), [Proposed 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-5764) | [png](previews/phase-7/F-07.png) | `parent/messages.php` | Closed |
| [F-08 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6173) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6174), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6962) | [png](previews/phase-7/F-08.png) | `parent/profile.php` | Open, old design |

### Student

| Screen | Frames | Preview | Old page in `portal/` | Old page today |
|---|---|---|---|---|
| [S-01 Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-22584) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-22585), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23182) | [png](previews/phase-7/S-01.png) | `student/index.php` | Open, old design |
| [S-02 Grades](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23605) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23606), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-24544) | [png](previews/phase-7/S-02.png) | `student/grades.php` | Open, old design |
| [S-03 Attendance](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25065) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25066), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25969) | [png](previews/phase-7/S-03.png) | `student/attendance.php` | Open, old design |
| [S-04 Assignments](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-26638) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-26639), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27379) | [png](previews/phase-7/S-04.png) | `student/assignments.php` | Open, old design |
| [S-05 Schedule](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27685) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27686), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28338) | [png](previews/phase-7/S-05.png) | `student/schedule.php` | Open, old design |
| [S-06 Courses](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28605) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28606), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-29264), [Course 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-29382), [Course 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30147) | [png](previews/phase-7/S-06.png) | `student/courses.php` | Open, old design |
| [S-07 Your account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30587) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30588), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-31137) | [png](previews/phase-7/S-07.png) | `student/profile.php` | Open, old design |
| [S-08 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-5990) | [Documents · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-5991), [Documents · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-6936), [Document details · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-7094), [Document details · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-7426), [Academic report · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-7570), [Academic report · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-8351) | [1](previews/phase-9/S-08-1.jpg), [2](previews/phase-9/S-08-2.jpg), [3](previews/phase-9/S-08-3.jpg), [notes](previews/phase-9/S-08-notes.jpg) | None | — |

### Administrator

| Screen | Frames | Preview | Old page in `portal/` | Old page today |
|---|---|---|---|---|
| [A-01 Dashboard](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-7710) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-7711), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8272) | [png](previews/phase-7/A-01.png) | `admin/index.php` | Open, old design |
| [A-02 Users](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8643) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8644), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-9864), [User 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-10088), [User 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-10507) | [png](previews/phase-7/A-02.png) | `admin/user.php`, `staff_account.php` | Open, old design |
| [A-03 Schools](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11062) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11063), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11713), [Grading scale, proposed 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11842), [Grading scale, proposed 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-12690) | [png](previews/phase-7/A-03.png) | `admin/school.php` | Open, old design |
| [A-04 Change password](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13247) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13248), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13617) | [png](previews/phase-7/A-04.png) | None | — |
| [A-05 School years](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-2623) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-2624), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-3552), [Year 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-3691), [Year 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-4249) | [png](previews/phase-8/A-05.png) | `admin/session.php` | On hold, not in the menu |
| [A-06 Grades and classes](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-5047) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-5048), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6299) | [png](previews/phase-8/A-06.png) | `admin/level.php` | On hold, not in the menu |
| [A-07 Subjects](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6952) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6953), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-8083) | [png](previews/phase-8/A-07.png) | `admin/course.php` | On hold, not in the menu |
| [A-08 Documents](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-16039) | [District documents · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-16040), [District documents · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-16942), [Rules · 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-17109), [Rules · 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-17903) | [1](previews/phase-9/A-08-1.jpg), [2](previews/phase-9/A-08-2.jpg), [notes](previews/phase-9/A-08-notes.jpg) | None | — |

### Sign in and registration

| Screen | Frames | Preview | Old page in `portal/` | Old page today |
|---|---|---|---|---|
| [U-01 Sign in](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13900) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13901), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13974), [Refused](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14047) | [png](previews/phase-7/U-01.png) | `login.php` | Open, old design |
| [U-02 Create a parent account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14238) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14243), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14379) | [png](previews/phase-7/U-02.png) | `parent_register.php`, `register_handler.php` | Open, old design |
| [U-03 Create a student account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14605) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14610), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14752) | [png](previews/phase-7/U-03.png) | `student_enroll.php` | Open, old design |
| [U-04 Email confirmed](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14980) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14981), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15021), [Link fails 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15061), [Link fails 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15110) | [png](previews/phase-7/U-04.png) | `verify_email.php` | Open, old design |
| [U-05 Check your email](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15227) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15228), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15289), [Wrong code](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15350) | [png](previews/phase-7/U-05.png) | `verify_otp.php`, `resend_otp.php` | Open, old design |
| [U-06 Activate staff account](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15482) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15483), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15550) | [png](previews/phase-7/U-06.png) | `staff_activate.php` | Open, old design |
| [U-07 Staff account recovery](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15703) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15704), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15756), [Step 2 1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15808), [Step 2 390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15875) | [png](previews/phase-7/U-07.png) | `staff_recover.php` | Open, old design |

### Public website

| Screen | Frames | Preview | Old page in `portal/` | Old page today |
|---|---|---|---|---|
| [W-01 Homepage](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-973) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-974), [1280](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-1595), [768](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-1906), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-1293), [320](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2209), [Menu](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2511) | [1440](previews/phase-8/W-01-1440.jpg), [768](previews/phase-8/W-01-768.jpg), [390](previews/phase-8/W-01-390.jpg) | `index.html` in the site root | Open, old design |
| [W-02 Help and contact](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2781) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2782), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2981) | [png](previews/phase-8/W-02.png) | None | — |
| [W-03 Privacy notice](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3243) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3244), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3369) | [png](previews/phase-8/W-03.png) | None | — |
| [W-04 Terms of use](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3549) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3550), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3674) | [png](previews/phase-8/W-04.png) | None | — |
| [W-05 Accessibility](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3853) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3854), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3969) | [png](previews/phase-8/W-05.png) | None | — |
| [W-06 Page not found](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-4139) | [1440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-4140), [390](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-4221) | [png](previews/phase-8/W-06.png) | None | — |

"Open, old design" means that the old page can be opened today. It does not mean that it was fully tested. "Closed" means that the server refuses the page until its access checks are finished.

The frames of the 18 updates are in [V2_ADDITIONS.md](V2_ADDITIONS.md#links-and-previews-of-the-updates).

The menu of A-01 to A-04 was approved before A-05 to A-08 existed, so it has no **Academic setup** group and no **Documents**. When those screens are released, the entries appear on all Administrator pages. In the same way, **Documents** appears in every portal with V2-12.

## Components and templates

| Template | Screens | Main components |
|---|---|---|
| [10.1 Dashboard](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=139-57) | P-01, T-01, F-01, S-01, A-01 | Metric card, charts, list, coverage |
| [10.2 Record list](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=143-3811) | P-07, P-08, P-09, P-12, T-06, T-11, S-08, A-02, A-03, A-05 to A-08 | Data table, filter bar, status badge, pagination |
| [10.3 Record detail](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=143-5340) | Records of P-07, P-08, P-09, P-12, T-06, T-11, S-08, A-02, A-05; S-06 course | Key and value, tabs, breadcrumb |
| [10.4 Attendance](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=142-3639) | T-02, T-03 | Attendance mark, roster, class picker, save bar |
| [10.5 Timetable](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=142-6039) | P-04, T-07, F-05, S-05 | Timetable, lesson |
| [10.6 Grade entry](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=142-7001) | T-04, T-05 | Score field, grade, save bar |
| [10.7 Academic report](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-12930) | P-02, P-03, P-06, T-09, F-02, F-03, S-02, S-03; report page of S-08 and F-06 | Charts with a table, grade |
| [10.8 Communication](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-16427) | P-05, T-08, F-07 | Message list, conversation |
| [10.9 Settings and account](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-18306) | P-10, P-11, T-10, F-08, S-07, A-04 | Form section, fields, switch |
| [10.10 Authentication](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=147-16483) | U-01 to U-07 | Fields, code field, alert |
| [10.11 Page states](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-20533) | F-06, F-07 and every screen | State panel |
| [Public website](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-894) | W-01 to W-06 | Ten components of its own, see below |

The public website has ten components of its own: header, mobile menu, footer, section label, button on dark, solid card, feature card, role card, account route and question. Their build rules, the five variables and the hero text style are in the [public website specification](PUBLIC_WEBSITE_SPEC.md). They are kept in the product file, not in the published library (V3-32).

## Responsive rules

| Width | Portals | Public website |
|---|---|---|
| 1440 | Sidebar 224, margins 28, gaps 16 | Margins 80, photo header 720 high |
| 1280 | Same structure, margins 24 | Margins 64, header 680 |
| 768 | Menu drawer, top bar 64, one or two columns | Margins 32, menu button, cards in two columns or stacked |
| 390 | One column, margins 16, tables become lists | One column, margins 16 |
| 320 | Same as 390, nothing scrolls sideways | Same as 390 |

Only the two approved dashboards, the templates and the homepage are drawn at 1280 and 768. For the other screens, use the template.

## Navigation and interaction

- The menu groups for each portal are in the [navigation matrix](NAVIGATION_INVENTORY.md). Leave out a page that cannot be opened. Do not show it as a disabled link.
- Hiding a menu item is not a permission check. The server decides.
- Below 1280 the menu is a drawer. Focus moves to Close when it opens. Escape or a tap outside closes it, and focus returns to the Menu button.
- A list opens a record as a new page with its own address. Back returns to the same filters.
- Leaving a page with unsaved changes asks first.
- Animations are optional and short. With reduced motion there are none.

**Public website to accounts**

| Link | Goes to | Page |
|---|---|---|
| Sign in | U-01 | `portal/index.php` |
| Parent or guardian | U-02, then U-05 and U-04 | `portal/parent_register.php` |
| Student | U-03, then U-05 and U-04 | `portal/student_enroll.php` |
| School staff | U-06 | `portal/staff_activate.php` |
| Reset staff password; from V2-11 “Reset password” for everybody | U-07 | `portal/staff_recover.php`, later one page for all roles |
| A parent or student forgot the password | Until V2-11: W-02, with the school office. From V2-11: U-07, and the office as the second way (DR-21). | — |

## Forms and validation

- Every field has a visible label. Optional fields say "optional". Help text is under the label or field, not inside it.
- Check a field when the person leaves it, and everything again on the server.
- On an error: a message at the field in words, the field marked `aria-invalid`, and focus on the first wrong field. Longer forms also get a summary at the top.
- Keep what the person typed. Never clear a form after an error. Passwords are the exception.
- Passwords: 8 to 72 characters, the same rule on every page. Allow paste and password managers.
- Sign-in, registration and recovery never say whether an account or student ID exists.
- Ask before an action that cannot be undone. The button names the action, for example "Archive subject".
- **Take attendance:** one save for the whole class. Either all marks are saved or none. Students may stay without a mark in a draft. Saving sends no message at once. After the final save only the principal can correct a mark; the teacher can ask for it (DR-18). Families are told 30 minutes after the final save (DR-05, batch V2-15).

Field rules for A-05 to A-07 are in the **Specification** table of each screen in the [screen specifications](SCREEN_SPECIFICATIONS.md#a-05-school-years).

## States

| State | Show |
|---|---|
| Loading | The page frame and a panel that says what is loading. Not a blank page. |
| Empty | What is missing and what to do next |
| Not available | That the information cannot be shown, and that nothing was changed. Never show 0 instead of a missing figure. |
| Error | What failed, whether the work is kept, and Try again |
| No access | A plain explanation and one way back. No details about the record. |
| Someone else saved first | Say who can help, load the new version, and keep the person's marks visible |
| Saved | Only after the server confirms. Say what was saved. |

The exact wording for each screen is in the [screen specifications](SCREEN_SPECIFICATIONS.md).

## Accessibility acceptance criteria

The goal is WCAG 2.2 level AA. Contrast and sizes were checked in the design. Everything else needs working code. A screen is accepted when:

1. Everything works with the keyboard, in reading order, and the focus ring (white 2 px, blue 4 px; a white 3 px outline on dark green) is never hidden, also not behind the save bar.
2. There is one h1, headings do not skip levels, and header, navigation, main and footer are landmarks. A skip link is first.
3. Text has at least 4.5:1 contrast, and large text, controls and icons 3:1. This includes text on photos.
4. Touch targets are at least 44 × 44 px below 1280.
5. Nothing is lost at 200% text size or at 320 px wide.
6. Every status has a word, not only a color.
7. Charts have a table with the same numbers.
8. Each student in attendance is a radio group with the student's name. Search results, saving and errors are announced, without announcing every click.
9. Dialogs trap focus, have a name, close with Escape and return focus.
10. It works with reduced motion and forced colors.
11. Test with NVDA on Firefox or Chrome, and VoiceOver on Safari, on the screens T-02, U-01 to U-03 and F-01 at least.

## Exists, or proposed

| Exists today | Proposed, not built |
|---|---|
| Sign-in, registration, email codes, staff activation and recovery (old design, tested in development) | Online recovery for families, and help by the school |
| Attendance with drafts, final save and corrections by the principal (development service) | Teacher request for a correction; suggested absences |
| A day timetable and the student list for authorized staff (development services) | Editing the timetable, shared rooms, clash list |
| Publishing a reviewed report (development service) | Preparing and sending by teachers, a list of reports, publishing many |
| — | Documents for five roles: storage, review, release, withdrawal (S-08, T-11, P-12, A-08, F-06) |
| Approving, declining and ending a family link (development service) | The screens for it (P-09, F-01) |
| Old pages for grades and assignments | One grading scale, saving a whole class, creating assignments |
| Reading replies to text messages (old page) | Message history, rules for who reads messages, real absence messages |
| — | School years, terms, classes and subjects as data (A-05 to A-07) |
| The old site home page | The public website (W-01 to W-06) |

## Known defects

The previews need five corrections, and the old pages have recorded faults. Both lists are in the [implementation backlog](IMPLEMENTATION_BACKLOG.md), with the tests and services that are still missing.

## Not in Version 2.0

Leave these out, also where an old page has them: student messages, a contact form, more languages, downloads of academic reports as files (the report is a page that can be printed), uploads by families and students, departments, program types, textbooks, course of study, choosing dashboard cards, dark mode, and labels that rank or judge students or teachers. The full list is in the [Version 3.0 backlog](V3_DESIGN_BACKLOG.md).

## Known limitations

- Nothing was tested with a screen reader, 200% zoom, forced colors or a browser other than Chromium.
- There are no clickable prototypes. Interactions are written down.
- 1280 and 768 are not drawn for most portal screens.
- The 9 photos on the website are made by AI and are temporary.
- Legal text, contact details and office hours are drafts or examples.
- Some approved texts are older than the product rules. The updates correct them. See [where newer rules replace a note](SCREEN_SPECIFICATIONS.md#where-newer-rules-replace-a-note).

<a id="design-still-needed"></a>

## Design additions

**No design is missing for Version 2.0.** All items that were listed here as DN-01 to DN-04 and DN-10 to DN-15, and the new Student Documents screen, are designed (D-042). They **wait for the owner’s review** and are not approved yet.

- Full list, every change of an approved screen, links and previews: [V2_ADDITIONS.md](V2_ADDITIONS.md).
- Behaviour, validation, states, dialogs and permissions: [specifications of the additions](SCREEN_SPECIFICATIONS.md#additions-of-2026-12-14-new-screens).
- If an update is not approved in time, the approved screen is built without that part, and the part stays open.
- A gap that is found while building gets the next free number, DN-16, in this section. The owner decides about it.

## Asking for a change

The 56 approved screens are frozen. Report a fault with the screen ID, the width and a screenshot. The project owner decides whether an approved screen changes. A wish goes to the [Version 3.0 backlog](V3_DESIGN_BACKLOG.md).
