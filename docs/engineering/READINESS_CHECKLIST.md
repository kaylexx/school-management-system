# Readiness Checklist: Version 2.0

**Date:** 2026-12-14. **Kept by:** Claude. **For:** the project owner, Claude and Codex. This is the one list that says what must be true before building, before real use and before production. Other documents link here.

**2026-12-15 checkpoint:** The owner conditionally authorized V2-01. Codex confirmed the starting checkpoint. Claude's independent confirmation is pending. Operational acceptance and production gates remain open.

| Mark | Meaning |
|---|---|
| **Done** | Finished, with a source |
| **Waiting** | Prepared, waits for a review or a decision |
| **Open** | Not supplied or not started |

Only the person in the column “Who” can close a point. An approved rule never closes a fact that the institution must supply.

## 1. Before building starts

| # | Requirement | State | Who | Source |
|---|---|---|---|---|
| 1.1 | Approved product requirements | **Done** | Owner | D-038 to D-044, [decision register](../design-system/DECISION_REGISTER.md) |
| 1.2 | Approved designs: all 60 screens in 213 frames, including 4 new screens and 18 updates | **Done** (2026-12-14) | Owner | D-043, [acceptance record](../design-system/V2_DESIGN_ACCEPTANCE.md) |
| 1.3 | Design phases closed, and final baseline saved in Figma | **Done** (2026-12-14) | Owner, Claude | D-043, version `2433006820938802442` |
| 1.4 | Interaction specifications for all 60 screens | **Done** (2026-12-14) | Owner | D-043, [screen specifications](../design-system/SCREEN_SPECIFICATIONS.md) |
| 1.5 | Resolved policy directions | **Done** | Owner | DR-01 to DR-25 |
| 1.6 | Implementation roadmap | **Done** as a plan. Codex may ask for changes in 1.9. | Claude | [Roadmap](ENGINEERING_DELIVERY_ROADMAP.md) |
| 1.7 | Engineering dependency mapping | **Done** as a plan | Claude | [Dependency table](CODEX_REVIEW_PACKAGE.md#dependencies) |
| 1.8 | Cross-agent ownership and handover protocol | **Done** | Owner | D-038, [AGENTS.md](../../AGENTS.md#checkpoint-and-handover) |
| 1.9 | Independent engineering review of the preparation | **Done** | Codex | [Review](INDEPENDENT_PRE_IMPLEMENTATION_REVIEW.md) |
| 1.10 | First-batch planning findings resolved, later findings assigned to their owning gates | **Waiting** for Claude to confirm the resolution and separation of later gates | Claude, then Codex confirms | [Readiness resolution](V2_READINESS_RESOLUTION.md) |
| 1.11 | Final readiness checkpoint and verification of the starting point | **Waiting** for joint confirmation and owner acknowledgement | Codex and Claude, owner confirms | [V2-01 assignment](V2_01_PUBLIC_FOUNDATION_ASSIGNMENT.md) |
| 1.12 | Explicit permission for a batch by its ID | **Conditional** for V2-01 only, pending Claude's starting checkpoint confirmation | Owner | Owner instruction, 2026-12-15, recorded in [TASKS.md](TASKS.md#current-checkpoint) |

Points 1.9 to 1.12 are conditions of the owner for all building, also for V2-01 (D-042, D-043).

## 2. Before real use in a school (operational acceptance)

| # | Requirement | State | Who | Stops |
|---|---|---|---|---|
| 2.1 | Verified institutional records: schools, authorized administrators and principals, staff | **Open** | Institution | All real use |
| 2.2 | Official grading scale (DR-02) | **Open** | Institution | Letters and real grades. Until then percentages only. |
| 2.3 | Official school calendar, terms and closed days (DR-11) | **Open** | Institution | Real lessons, reports and attendance figures |
| 2.4 | Reviewed operational data: classes, enrollment, teacher assignments, rooms, lessons (DR-19) | **Open** | Each school | Every record |
| 2.5 | Content and dates of academic reports (DR-06, DR-19) | **Open** | Institution | Publishing real reports |
| 2.6 | Official document types, and who may prepare them (DR-24, DR-25) | **Open** | Institution | Real documents. Example settings until then. |
| 2.7 | How a school checks identity and family relationships (DR-16, DR-19) | **Open** | Institution | Family links and help with sign-in for real people |
| 2.8 | Named reviewers for messages (DR-03) | **Open** | Institution | The review function only. Until somebody is named, nobody has it. |
| 2.9 | Complete authorized workflow check: one school day for each role, all permission checks | **Open** (V2-17) | Claude and Codex, then owner | Acceptance |

## 3. Before production

| # | Requirement | State | Who | Stops |
|---|---|---|---|---|
| 3.1 | Approved privacy notice and terms of use (DR-13) | **Open** | Lawyer or district | Opening registration, W-03, W-04 |
| 3.2 | Confirmed retention periods, legal hold, closing of accounts (DR-04, DR-17, DR-24) | **Open** | Institution, lawyer | Messages, documents, accounts |
| 3.3 | Verified contact details and office hours (DR-14) | **Open** | School office | W-01, W-02, every footer |
| 3.4 | Authorized photos with written permission (DR-15) | **Open** | Owner | W-01 |
| 3.5 | Server, HTTPS, backup and tested restore, monitoring, operations staff | **Open** | Owner | Everything |
| 3.6 | File storage and virus check for documents | **Open** | Owner | Documents |
| 3.7 | Secure production credentials, and change of the old ones (T-O-01, T-O-04) | **Open** | Owner | Everything |
| 3.8 | Decision about old secrets and personal data in the repository history (T-O-09) | **Open** | Owner | Production. The repository is public. |
| 3.9 | Email and message provider, set up and tested with test numbers | **Open** | Owner | Codes by email, absence messages |
| 3.10 | Security check in production conditions. A test by an outside person is recommended. | **Open** | Codex, owner | Everything |
| 3.11 | Accessibility check with screen readers and people (V2-17), and real results on W-05 | **Open** | Claude, owner | Release |
| 3.12 | Written permission to deploy | **Open** | Owner | Everything |

## What really blocks development

**No missing fact or decision of the institution blocks development.** Each one is a setting, and the batches are built and tested with example values and made-up records.

| Missing | Why it does not block | What to take care of |
|---|---|---|
| Official scale (2.2) | Scale versions are data. An example scale is marked as an example. | Without an approved scale every screen shows percentages only. |
| Calendar (2.3) | Years, terms and closed days are data. | No fixed year in the code. |
| Report content (2.5) | The design has result, comment and attendance for each subject. | **Highest risk of later changes.** If the district requires other contents, V2-14 and the report page change. Ask before V2-14 starts. |
| Retention (3.2) | A setting with the state “not set”. Nothing is deleted automatically while it is not set. | Do not invent a period. |
| Identity check (2.7), reviewers (2.8), document types (2.6) | Settings with an empty or example state. The safe state is “nobody” or “not possible”. | An empty list must never mean “everybody”. |

What blocks development today is inside the project: points 1.9 to 1.12.
