# Engineering delivery roadmap

**2026-12-12 | Proposed for owner review**

## Current status · 2026-12-14

The owner accepted Batch 01B as development-complete for the verified scoped workflows. [Engineering handoff](BATCH_01B_ENGINEERING_HANDOFF.md) is complete. Operational acceptance is pending institutional evidence and release decisions. Broader product implementation is on hold, implementation ownership awaits the project owner's decision, and production deployment is unauthorized.

The milestones and estimates below describe the historical proposal. They do not activate work, set a schedule, or supersede the freeze.

Keep the PHP/MariaDB application and migrate it in usable, tested slices. Finish the scoped authority and Parent workflow first. Prepare shared frontend foundations alongside backend work once Claude delivers an approved versioned handoff. No milestone is authorized by this document.

## Milestones

| Milestone | Dependencies | Deliverables and acceptance | Active engineering |
| --- | --- | --- | ---: |
| 1. Finish Batch 01B | Owner approves the bounded scope and resolves authoritative grant issuance, enrollment evidence, legacy relationship treatment and provisioned credentials. Migration 010 already applied locally. | Implement scoped certification, current placement, independently verified Parent links and password writers. Reopen only verified paths. One synthetic integration and rollback report. [Detailed exit criteria](BATCH_01B_COMPLETION_PLAN.md) | 3–5 weeks |
| 2. Release-scope backend and data integrity | Scope and privacy decisions, T-O-11 grouped contract review for dashboard/attendance, metadata-only schema evidence or agreed clean migration path. | Extend C-04 to every enabled portal action, scope Admin/district, Teacher roster and Student/Parent reads, migrate remaining guards, CSRF and logout, close activation/rate-limit/OTP/webhook risks, reconcile scheduling and attendance, fix dashboard metrics and notification retry behavior. Acceptance includes two-school and two-district negative tests, consistent records under retry, scoped exports and simulated/disabled notifications. | 4–7 weeks |
| 3. Shared code design system | Claude's approved handoff for the components used, T-DS-08 or an approved equivalent for the slice, runtime dependencies and baseline references. Can overlap milestone 2. | Token mapping, reusable PHP partials, same-origin assets, application shell, forms/tables/feedback and responsive navigation. Verify representative content on phone/tablet/desktop, keyboard/focus, contrast and semantic structures. Isolated shell can use fixtures before live route wiring. | 1–2 weeks |
| 4. Two working pilot journeys | Milestones 2–3 for the affected routes, approved Principal Dashboard and Teacher Attendance frames, contract and handoff for each. | Scoped Principal Dashboard and Teacher Attendance. D-030 statuses and actions, accessible long-list saving, no duplicate marks or notifications, real loading/empty/error states. Responsive and visual comparison to approved frames plus positive and negative end-to-end checks. | 2–4 weeks |
| 5. Remaining five-portal delivery and entry flows | Per-slice security and data contracts, approved screens/navigation per role, shared components from 3, lessons from the pilots. | Parent verified child views, Student own-record views, Teacher remainder, Principal operational screens, Administrator scoped configuration, and release-scope public/authentication flows. Each wave has responsive coverage, keyboard and screen-reader checks, role/record tests and Claude design QA. Defer unsupported placeholders unless approved as requirements. | 5–9 weeks |
| 6. Integrated acceptance and release rehearsal | Enabled scope agreed, all relevant P0s closed or affected routes inaccessible, approved staging and operational access, owner rotation and repository decisions. | Full role journey and misuse regression, deployment and DB rehearsal with synthetic data, backups and restore evidence, secrets and environment checks, dependency and asset review, accessibility/visual QA, monitoring/audit runbook and controlled release plan. Authorize production separately. | 2–4 weeks |

Proposed rollout within milestones 4–5: pilots first, then shared authentication and Parent/Student reads when their record checks are ready, then Teacher and Principal operational workflows and Administrator tools. Public marketing content is sized only as an agreed release-scope refresh. Launch can omit unsupported or unsafe surfaces if they are inaccessible and clearly excluded from the owner-approved release scope.

## Effort and elapsed time

| Workstream | Net active implementation |
| --- | ---: |
| Remaining Batch 01B | 3–5 engineer-weeks |
| Additional backend engineering after Batch 01B | 4–7 engineer-weeks |
| Design system integration into PHP/CSS/JS | 1–2 engineer-weeks |
| Frontend screen implementation, pilots and portal waves | 7–13 engineer-weeks |
| Integrated testing and release rehearsal | 2–4 engineer-weeks |
| **Total from current state to production-ready release candidate** | **17–31 engineer-weeks** |

One effective full-time engineering lane, synthetic testing, no platform rewrite, supported core workflows, routine turnaround on decisions and a design lane running in parallel. Feature work includes its local tests. Integrated testing is the final cross-workflow phase. Design effort and owner operations are excluded from engineering totals. Under these assumptions, budget **21–38 elapsed weeks after approval**, allowing for integration, review and handoff waits. More scope or extended waits move the window. Production go-live requires a separate operational decision.

No calendar commitment yet. Missing inputs include the release screen count and public-site scope, verified environment and metadata path, district provisioner and historical-access policies, actual team capacity, design handoff dates, and whether staging and operations are staffed. Reforecast after Batch 01B and the two pilots using observed cycle times. Do not sum design-export work or count proposals as completed screens.

## Parallel work with Claude

After authorization, engineering can advance the school grant model, scoped SQL and guards, enrollment and password writers, fixture reliability, notification simulation, attendance data integrity and contracts while Claude continues design. Engineering can also inventory compatible assets and prepare test harnesses independently. Claude owns all visual decisions, Figma changes, design QA and handoff artifacts.

For frontend implementation of each slice require approved Figma frames and navigation, source component/variable mapping and checked token export, assets and fonts, breakpoints and density rules, keyboard/focus expectations, states and copy, interaction notes and authorized data contracts. Shell components can be built with fixtures as soon as their handoff is approved. Wire real workflows only after their backend and auth gates pass. Use smaller approved handoffs where ready. Keep provisional or blocked pages behind development isolation.

## One approval per delivery milestone

Approve one scope brief containing allowed changes and environments, explicit product decisions, dependencies, acceptance checks, rollback boundaries and the completion gate. The engineer then makes routine schema/index choices within the approved model, implementation details, regression fixes, safe retries and docs updates without stopping for routine approval. Keep a shared decision record with evidence. Report substantial findings while continuing authorized independent work.

Stop on a significant business policy decision, irreversible change, major architecture change, production impact, unresolved security/privacy blocker for the affected work, or completion of the approved milestone. Batch authorization does not authorize production writes, history rewrites, new external services or access outside its approved boundaries. Preserve control and review gates. Request related product decisions together at the start rather than serially per change.

[Engineering status](ENGINEERING_STATUS.md) · [Batch 01B completion plan](BATCH_01B_COMPLETION_PLAN.md) · [Design handoff](../design-system/CODEX_HANDOFF.md)

The owner accepted this roadmap. The [AI-assisted execution supplement](BATCH_01B_SCOPED_EXECUTION.md#ai-assisted-execution-roadmap) records the revised sequence and current implementation evidence.
