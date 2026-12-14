# Batch 01B organizational authority and frontend foundation

**2026-12-12 | Isolated synthetic development | Continuation checkpoint**

The owner accepted migrations 011–013, the scoped certification/review/transfer and invitation workflows, the current Student summary and containment, and the initial controls preview. This checkpoint added organizational grant provenance, verified recovery, a minimal Parent HTML view of approved current Student summaries, and an isolated frontend foundation. Batch 01B remains open.

## Delivered and bounded

| Area | Working behavior | Remaining boundary |
| --- | --- | --- |
| Organization and school grants | Migration 014 adds organization-to-school history, named issuer delegations, and grant provenance. Only a verified Administrator with an active delegation covering the school can issue or revoke a grant for another verified Administrator. Issuance is bounded by the smaller of 30 days and delegation expiry. Expired, revoked and provenance-free grants cannot authorize certification or invitations. Revocation preserves grant and actor evidence. | Real issuer enrollment is an owner-controlled operation. No application route creates organizations, changes school membership or delegates issuer privileges. No real authority or legacy backfill was applied. |
| Principal and Student authority | The certified Principal assignment must match its verified organization School provenance and the reviewed Student placement where applicable. The scoped relationship API, denial, revocation and two-school transfer fixtures continue to exercise current authority. | Broader staff scopes, reassignment and reconciled legacy authority still need authorized evidence. A legacy/default school ID cannot authorize an action. |
| Parent and historical records | The new Parent HTML view uses the existing verified pair and current placement check before rendering a child name and school. The legacy historical routes remain blocked. Transfers preserve the verified relationship. | Enrollment source records, grades, attendance, schedule, reports and cross-school historical release remain gated on record of origin, approved release categories and role-specific scope. No historical rows were exposed or reassigned. |
| Verified recovery and sessions | Migration 015 adds single-use digest records, attempt windows and credential generations. Principal accounts activated through the scoped invitation may recover on their proven email. Requests are generic, reset tokens expire after 15 minutes, reissue supersedes previous tokens and consumption advances the credential generation. Authenticated shared routes check the generation for sessions created by the new login. Principal password change and activation also advance it. | Old inline-guard routes and pre-generation cookies require migration or deliberate session turnover before release. Other legacy or staff cohorts lack a reliable channel and scope link. New activation issuance remains Principal-only. Recovery endpoints let users request a code without confirming account existence. Local notification simulation remains in effect. |
| Frontend | Read approved D-031 through D-033, Phase 3 report, component API, token exports, navigation inventory and responsive guidance. Built isolated shell, sidebar/top bar, native modal drawer, buttons and icon buttons, text field with validation, role badge, metric cards and loading/empty/error states. No existing portal design was replaced. | This verifies engineering behavior, not pixel parity or final design QA. Phase 4 is a separate Claude workstream. |

## Controlled authority bootstrap for a future rollout

1. The owner designates the authorized provisioning operator through the deployment change process. Independently verify each organization, school boundary, intended Administrator identity, issuer jurisdiction, evidence reference and expiry before any write. Verify the Administrator's email and role separately.
2. A separately authorized, audited operator creates the organization, school scope and bounded issuer delegation. The application provides no self-service bootstrap. Do not infer authority from legacy IDs or accept an issuer's own request as sole evidence. Reconcile contradictory evidence before granting scope.
3. Verify the issued delegation in staging, including missing authority, second-organization denial and revocation. Grant payloads are scoped to the documented school, expire and are attributable. Seal audit history, confirm least privilege for production DB roles including the derived view, and review exact rollback and retention before any production operation.
4. On expiry or revocation the grant view fails closed. Established Principal periods have their own lifecycle. A lapsed grant does not retroactively erase independently recorded certifications. Revoking or changing the school-to-organization scope invalidates its derived Principal review path and requires explicit reconciliation.

## Verification

| Verification | Outcome |
| --- | --- |
| Organization, relationship, recovery and current Parent HTML fixture | 45 passed, 0 failed, 0 blocked. Verified cross-organization and self-grant denial, grant revocation, Parent HTML scope, replay denial, generic recovery, session invalidation and rate-budget enforcement. |
| Existing isolated regression suites | **335 passed, 0 failed.** Includes SQL integrity, login, shared auth, registration, simulation gateway, route guards, containment and dataset checks. Two weekday-only dataset assertions were skipped. |
| Local frontend browser | **6 passed.** Five responsive widths and original controls URL. Loading, error, validation, no horizontal overflow, mobile drawer focus return and desktop navigation checked. No deployment or approved-frame pixel comparison. |
| Migrations | 014 and 015 applied to the isolated synthetic database. No authority backfill. Organization, scope, issuer, grant provenance and recovery fixture rows were removed. Down guards protect populated authority and credential history. Fresh runner accounts for the newly introduced view. |

## Review locally

1. Start Apache in XAMPP if it is stopped. The preview serves only loopback requests in the local environment and does not query the database.
2. Open **Original controls** at http://localhost/pgcps/portal/development_preview.php?view=controls .
3. Open **Principal foundation** at http://localhost/pgcps/portal/development_preview.php . Resize below and above 1280 px, open the drawer with Enter, dismiss with Escape, and try the empty form and the feedback states.

A signed-in verified synthetic Parent can open `/pgcps/portal/parent/verified_children.php` for the separately guarded current summary. This is a narrow data view, with the existing portal profile and historical containment preserved.

## Principal dashboard pilot

The isolated visual prototype can proceed now with approved components and fictional content. Shared shell, navigation groups, typography, controls, metric cards, status panels and responsive rules already have approved component references. The foundation demonstrates the top bar and desktop navigation plus keyboard-controlled mobile drawer. Keep blocked Parents management out of live navigation until reviewed. Use separate semantic labels and textual states.

For live wiring, first reuse certified Principal school scope and return locally verified assignments and Student placement scope through an approved contract. Counts can be shown only with precise definitions and reviewed queries. C-01 (late versus present), C-02 (expected marks/denominator), C-03 (weekly versus rolling days), and C-04 (school and record provenance) still gate attendance metrics. Decide coverage for staff enrollment, alerts and communication counts before enabling those widgets. Until then use fictional samples or explicit unavailable states.

Sequence: lock approved frame version, token/component mapping and responsive states with Claude; implement isolated shell and signed-off layouts; review data/permissions per widget; integrate only authorized widgets; run synthetic HTTP and keyboard/zoom/browser checks; request Claude's design QA. Remaining assets include the approved product frame IDs and version, per-widget state and data mappings, and the migrated pilot handoff confirming parity or approved differences. [Component API](../design-system/COMPONENT_API.md) · [Phase 3 / Figma](../design-system/PHASE_3_REPORT.md) · [Navigation](../design-system/NAVIGATION_INVENTORY.md) · [Engineering contracts](DESIGN_ENGINEERING_CONTRACTS.md)

## Batch 01B exit and next sessions

Satisfied for this slice: explicit scoped grants, verified school/relationship journey through the current Student summary, authorized review/revocation, scoped two-school transfer, Principal activation and verified recovery, and fail-closed historical boundaries. Still open: wider child-record release, audited handling of other staff cohorts and legacy channels, older session turnover, safe replacement of blocked legacy workflows, browser workflow coverage across the roles and production authority setup. Request/response controls do not replace launch hardening such as timing/notification-queue parity review, retention and monitoring of attempt buckets, and abuse tests for enabled public invitation/sign-in paths.

Plan **2–4 focused implementation/verification sessions** for further Batch 01B scoped slices after the record and cohort decisions, plus **1–2 independent frontend component/shell sessions** and **2–3 pilot sessions** once its handoff and authorized metrics are ready. Session bands are workload estimates. Historical policy, role evidence and owner review can dominate elapsed time. The next material decisions are historical record-origin/release rules and authoritative channel evidence for other staff cohorts. No production work was initiated.
