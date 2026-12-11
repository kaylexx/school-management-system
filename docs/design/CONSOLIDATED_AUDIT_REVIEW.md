# Consolidated audit review

**Status — proposed for owner review.** Static discovery only. “Source-backed” means code or an audit describes a path. Delivery, rendering and persistence remain unverified. Design examples will use fictional data.

## Evidence reviewed

| Claude document | Design implications |
|---|---|
| [Project audit](../audit/PROJECT_AUDIT.md) | Physical PHP routes, mixed asset stacks, shared admin includes and inline page logic favour incremental migration. |
| [Feature inventory](../audit/FEATURE_INVENTORY.md) | Distinguishes handler-backed actions, simulated success, broken routes and incomplete workflows. |
| [Information architecture](../audit/INFORMATION_ARCHITECTURE.md) | Flat role menus, duplicated sidebar markup, competing onboarding routes and unclear administrator boundaries. |
| [Database architecture](../audit/DATABASE_ARCHITECTURE.md) | Schema drift affects onboarding, timetables, attendance and messaging. Metric definitions and state names need engineering confirmation. |
| [UI/UX audit](../audit/UI_UX_AUDIT.md) | Per-surface styling, uneven accessibility and sparse coverage in the existing design references. |
| [Security and environment audit](../audit/SECURITY_AND_ENVIRONMENT_AUDIT.md) | Role and school boundaries, environment isolation and outbound notification controls affect what can safely be demonstrated or tested. |
| [Modernization recommendations](../audit/MODERNIZATION_RECOMMENDATIONS.md) | Stable URLs, server-rendered components, shared tokens and a pre-migration regression baseline. |
| [Security remediation plan](../engineering/SECURITY_REMEDIATION_PLAN.md) | Engineering owns controls and acceptance evidence. Design specifies the user-facing states those controls introduce. |

## Agreements and reconciliations

- Both reviews found five role portals, a common sign-in entry, separate onboarding pages, duplicated portal navigation, and an AdminLTE island. The admin includes and shared OTP modal show that PHP partials are viable. Existing variables and auth exports are useful inputs to a semantic token system.
- The independent review listed navigation as discoverable scope. Claude’s inventory adds a necessary capability distinction: teacher Reports and Profile, parent Messages and Documents, and several principal actions use static data or simulate behavior. Exclude them from pilot navigation promises and capture retirement or completion decisions separately.
- The IA diagram routes Admin sign-in through `admin/index.php`. The [handler](../../portal/login.php#L52) emits a Location for `admin/dashboard.php` and returns an index destination in its JSON branch. The [index](../../portal/admin/index.php#L37) includes the dashboard. Confirm the canonical post-login destination and actual client behavior in synthetic QA.
- Both reviews flagged the missing student sign-up destination. The sign-in recovery link also targets an anchor stub, while the public enrollment route exists. The CTA should make clear who is applying and whose account is created. [Sign-in](../../portal/index.php#L15) · [Public enrollment CTA](../../index.html#L975)
- Claude corrected the SQL-export count from 24 to 25. The live layout still needs reconciliation, even with matching reported counts. Student timetable generation is synthetic in current source. Parent timetable reads are reported but correctness remains open. Design one timetable pattern and reserve any “official schedule” wording for verified feeds. [Database audit](../audit/DATABASE_ARCHITECTURE.md#6-schema-drift-code-expectations-vs-export)
- Claude’s “implemented” dashboard labels describe source-backed queries. The independent review found an admin teacher count seeded with a hard-coded value before AJAX. Principal metrics also require school scope, denominators and time windows before they can be treated as school reporting. [Admin dashboard](../../portal/admin/dashboard.php#L51) · [Principal queries](../../portal/principal/index.php#L29)
- The design pilots can proceed as fictional explorations after owner approval while Claude secures the environment. Claude’s auth-first migration suggestion is an engineering rollout option. Pilot design order and production rollout order serve different purposes.

## Capability and journey decisions

| Journey | Current evidence | Proposed treatment |
|---|---|---|
| Public to sign-in | Static news, events and role-labelled entry points. Recovery and newsletter behavior remain unverified. | Offer a clear sign-in entry for all roles, and use separate, explicit registration and enrollment actions. Confirm public publishers and destinations. |
| Parent linking and student enrollment | Forms and OTP handlers exist. Link verification, account creation consistency and schema drift affect readiness. Enrollment collects medical fields the handler does not persist according to the database audit. | Decide pending school approval versus a school-issued code. Specify pending, verified, expired and support states. Remove medical fields from the redesign scope unless collection is approved and supported. |
| Teacher attendance | Class/period roster, marking and notification integration exist in code. Manual/automated overlap, eligibility and duplicate prevention need validation. | Put date, class and period before the roster. Expose saved, unsaved and failed states and track notification outcome independently. |
| Grades and assignments | Grade write and reader views exist. Assignment creation is advertised but its route is missing. No first-party writes were found for assignments, subjects, subject enrollments or teacher rosters. | Preserve grade entry as its own workflow. Defer authoring and roster provisioning to a separately approved backlog. |
| Schedules and school management | Principal directories and timetable operations have source implementations. Inserts and relationships depend on schema reconciliation. | Share list/detail patterns, establish responsibility and confirm the authoritative timetable for each role. |
| Messaging, documents and reports | Teacher SMS is partial, parent Messages and Documents are samples, teacher Reports is static, and principal Communications, Reports and Administration simulate actions. Principal Analytics has query code but requires access and scoping remediation. | Show links and action labels only when capability is approved. Keep communication, report delivery and document upload out of scope until ownership, data and service behavior are defined. |
| Administrator operations | User and school screens have handlers with gaps. Legacy upload and academic modules have missing dependencies. | Start with schools and account administration after scoping. Inventory legacy consumers before deciding what to retire or restore. |

## Engineering gates and outstanding decisions

| Gate | Design consequence |
|---|---|
| Owner approval and engineering evidence for synthetic isolation and outbound suppression (R-01, R-02) | Required before authenticated browser QA. No real data or outbound delivery in design fixtures or captures. |
| Central auth, write protections, teacher roster scope, safe errors and school scope (R-03, R-11, R-14, R-15, R-18) | Specify session expiry, denied access, stale save, safe errors and school context. Claude owns access enforcement and regression evidence. |
| Public registration rules, verified account/linking and OTP controls (R-04, R-05, R-07, R-13, R-16) | Owner chooses linking model. Claude supplies a redacted state contract. Design covers safe copy, resend, expiry, pending and support. |
| Schema of record and data contracts | Claude confirms roster source, academic year/term, timetable labels, attendance uniqueness, manual/automatic precedence, and principal metric definitions. Use fictional contract examples until confirmed. |

Owner decisions for direction approval are the official name and assets, principal versus administrator powers, first-release journeys, and whether to approve both pilots. Before implementation, decide the onboarding/linking policy, attendance save and notification policy, official timetable and reporting definitions, and which placeholder or legacy features should be hidden, retired or completed. [Proposed roadmap and screen inventory](DESIGN_MODERNIZATION_PLAN.md)
