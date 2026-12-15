# V2 readiness resolution · 2026-12-15

Review baseline `redesign-v2` at `50b089f`. **The owner conditionally authorized synthetic V2-01 on 2026-12-15.** Codex confirmed the starting checkpoint. Claude independently verifies it before implementing. Operational acceptance remains open.

## Safe landing and failure contract

The paths below are proposed protected V2 entry points. Register a destination only after its route and guard pass review. The V2-01 website uses a link to the existing login entry for local QA; the V2 landing resolver is implemented in V2-02. Keep existing clients and JSON response shapes intact.

| Verified role | V2 destination once accepted | Before that destination is accepted |
| --- | --- | --- |
| Administrator | A-01 at `portal/v2/admin/` | Scoped staff account when eligible, otherwise authenticated unavailable state |
| Principal | P-01 at `portal/v2/principal/` | Scoped staff account when eligible, otherwise authenticated unavailable state |
| Teacher | T-01 at `portal/v2/teacher/` | Scoped staff account when eligible, otherwise authenticated unavailable state |
| Parent | F-01 at `portal/v2/parent/` | Authenticated unavailable state or accepted Parent landing |
| Student | S-01 at `portal/v2/student/` | Authenticated unavailable state or accepted Student landing |

The authenticated unavailable state is a generic role-guarded shell state with sign-out and no record counts. It grants no school access. Pending verification, disabled identities and expired sessions follow existing account and session checks. Approved Admin workflows recheck the necessary district or school grant, Principal and Teacher work rechecks current school and applicable assignment, and family routes recheck verified relationships or self-access and record-release scope. Never infer authority from a role or default school.

- For an unauthenticated addressable page, redirect to sign-in using an approved local route key. After sign-in, honor that key only for an allowlisted same-application GET view once its role and scope are rechecked. Otherwise use the safe landing. Discard external URLs, arbitrary paths and state-changing return targets. Failed login stays on sign-in with generic feedback. Logout returns to sign-in.
- A known route refused for role returns HTTP 403 with a neutral state, while missing records and records whose existence is private use the same generic response under the endpoint's existing concealment contract. Nonexistent public pages use W-06 with a genuine HTTP 404. Unexpected failures use a generic HTTP 500 with an internal correlation reference and no personal data or secrets. JSON endpoints preserve existing status and payload contracts, including HTTP 401 when signed out. Denied requests cannot fall through to a permissive handler.
- Never link, include, fetch, proxy or redirect to `portal/principal/index.php` from the V2 shell. P-01 uses approved scoped reporting inputs and explicit unavailable states, with a scoped query and cross-school negative test. The legacy dashboard and existing isolated preview stay separate. Contained Teacher routes remain contained. T-07 gets a new protected route using the verified timetable service.
- After separate V2-02 authorization, add a server-side destination resolver and a guarded fallback view, then have the V2 login path use the resolver while preserving current login response contracts and existing routes. Register accepted destinations in their owning batches. Add tests for missing/disabled route, unknown role, staff with and without scope, stale session, denied deep link and external/unsafe return target. No such code changes are required to start the public batch.

## Finding disposition

| Finding | Resolution and remaining checkpoint |
| --- | --- |
| PR-01 | Local-only boundary recorded below. Repository exposure remains an owner/security action before any remote publication or release. |
| PR-02 | Landing, errors and Principal exclusion specified above. Claude implements only under the named authorized batch. Codex verifies V2-01 public error behavior, V2-02 resolver and later P-01/T-07 wiring. |
| PR-03 | V2-02 gate retained. Claude documents OTP digest, rate limits, expiry, resend and enumeration handling, password boundary and field minimization before enabling registration. |
| PR-04 | Sequence reconciled. Local website uses truthful enabled actions, school-office recovery only when approved contact content exists, and no links to unavailable enrollment, recovery or unfurnished legal pages. Claude documents state against W-02 and obtains approval for any approved-copy change. |
| PR-05 | Authority setup and timetable precede the full Teacher portal. Reviewed lesson scope first. Calendar, cross-lesson rosters and contact preferences require their own authoritative evidence before corresponding actions become live. |
| PR-06 | Owner must settle final/corrected revision release, withdrawal and timer reset before family attendance visibility and absence suggestions. Withhold those capabilities meanwhile. |
| PR-07 | Family recovery contract prepared with shared accounts. Enable only after Administrator deactivation and verified family relationships are available. Claude and Codex verify eligibility and revocation under V2-11. |
| PR-08 | Document release and download policy carried forward, with separate district and school grants. V2-12 requires a shared predicate for every surface and independent policy review before enablement. |
| PR-09 | V2-14 retains immutable submission/source version binding, atomic bulk publication and stale-source checks. Deferred to that batch. |
| PR-10 | V2-15 retains audited reviewer access, simulated delivery, idempotency and send-time eligibility. Real delivery and retention decisions stay with owner/institution. |
| PR-11 | Before assignment record baseline, owner, scope and changed paths. Use a local isolated checkout or a verified non-overlapping checkout. Use one synthetic migration writer or isolated schemas, and attach independent evidence to the reviewed revision. Preserve the existing dirty tree. |
| PR-12 | V2-17/18 use an empty synthetic schema for down/up, a separate evidence-preserving restore rehearsal, and the approved browser/AT and accessibility matrix. |
| PR-13 | Pin DR-01–25 including DR-25, D-043/D-044, library 5.0.1 and frozen Figma version `2433006820938802442`. The recorded freeze remains authoritative. |
| PR-14 | Institution inputs and operational evidence remain pending at the existing V2-16/17/18 gates. |
| PR-15 | Preserve all 60 approved screens and Version 2.0 scope. No public contact form, additional languages or direct individual Student messaging. |

## Local-only boundary and repository incident

The independent review verified localhost against `baltimoreschool_dev` with 24 matching migrations. Before each authorized batch verify loopback-only access, selected local environment and synthetic schema, ignored local configuration, and simulated email/SMS. Use fictional data, keep QA credentials private, and stop on a mismatch. The original `baltimoreschool` database stays untouched. No push, release, deployment, history change or real provider access is authorized.

PR-01 is a separate repository security matter. Public repository visibility and reachable historical export data statements were verified in the independent review. The exposure classification and whether any credentials or personal data were involved remain open. The owner and the institution's security/privacy custodians should restrict further exposure as appropriate, privately investigate access and affected material, rotate any affected secrets, determine any required notifications, and approve a sanitized private development/publication path before remote publication. Coordinate any history or visibility operation separately with the owner. Local Apache denial does not change GitHub exposure. Track through R-00/R-08 and T-O-01/04/09.

## Owner actions

1. Conditional **V2-01** authorization is recorded. Claude verifies the checkpoint, then holds exclusive implementation ownership. Codex independently reviews. If Codex takes over an explicitly authorized assignment after a recorded handoff, Claude reviews before owner acceptance.
2. Handle PR-01 separately with security/privacy custodians before remote publication. Provide approved website contact, imagery/licensing, legal copy and accessibility statement facts before public release.
3. Before the affected later gates, confirm family attendance release and correction policy, and supply institutional, reviewer and retention decisions through the operational checklist.

See the [active roadmap](ENGINEERING_DELIVERY_ROADMAP.md#batches-in-order), [first assignment](V2_01_PUBLIC_FOUNDATION_ASSIGNMENT.md), and [original findings](INDEPENDENT_PRE_IMPLEMENTATION_REVIEW.md#10-findings-and-corrective-actions).
