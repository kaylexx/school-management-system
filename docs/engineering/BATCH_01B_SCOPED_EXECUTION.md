# Batch 01B scoped implementation and accelerated execution

**2026-12-12 | Engineering checkpoint | Isolated synthetic development**

The owner accepted the engineering roadmap and authorized Batch 01B implementation as a batch. This checkpoint delivers a demonstrable scoped backend path. It does not complete release acceptance for Batch 01B.

## Implemented

| Slice | Working behavior and limits |
| --- | --- |
| Scoped certification | Migration 011 stores explicit Administrator-to-school grants and decision evidence. Admin with a current verified grant can certify an initial Principal assignment. A verified Principal certifies an initial Student placement only in their certified school. The service fails closed on an inherited school, missing scope, unresolved case or existing period requiring a different transition. No existing accounts were certified or backfilled. No application grant-issuance route exists. Controlled synthetic tests designate their grants explicitly. |
| Parent relationship review | A scoped queue shows request IDs without child details. An authorized reviewer records independent evidence category and reference for approval or rejection. An existing projection can enter reconciliation and has no access until a verified decision. Exact-pair reads require the approved request, independently verified decision, live projection, verified Parent email and current non-conflicting Student placement. Revocation updates audit evidence and removes the projection atomically. Public registration and generic unmatched-claim guidance stay unchanged. |
| Parent record access and containment | Authenticated JSON exposes only the approved child's current directory summary (name and school). Parent sign-in still returns to the existing portal target and sends users to the contained self-profile. Legacy child screens remain denied pending record provenance and scoped replacements. The legacy Principal Parents route and unsafe Student deletion remain blocked. Other portals and historic records are not covered by the new read contract. |
| Invitation and password writing | Migration 012 supports scoped newest-code-only Principal invitations and recovery by an authorized reissue. An independently scoped Admin creates or reissues a pending Principal invitation, a modern unshared credential protects a new pending account, and a one-time 24-hour code establishes the verified email and user's password. The database stores the digest only. The response and simulated log do not disclose the code. The Principal profile password branch checks current password, CSRF and an atomic hash comparison. Unverified legacy sign-in remains available and cannot silently modernize into a lockout. The same profile no longer edits the verified email outside re-verification. Legacy default-password Admin insertion is blocked. Other staff provisioning/recovery paths need a verified scope source before using this model. |
| Transfers | Migration 013 records sending confirmation, receiving confirmation and both placement periods. Two different current scoped Principals act for their own schools. Acceptance rechecks both original scope and current placement, then closes and inserts periods atomically. Pending requests resolve to the new school. The approved Parent relationship and existing academic rows are untouched. The pending handoff expires after one day. Receiving staff use the transfer reference through an authorized coordination channel. No cross-district administrative override, historical release, or complete transfer UI was enabled. |

The prototype endpoints are `portal/school_authority.php` and `portal/staff_activate.php`. Protected writes require a session and CSRF. Activation uses the independently delivered single-use secret and rechecks issuer scope, target identity, email and expiry. All migration DDL applied on the isolated synthetic database. The runner refuses ordinary rollback while these new audit tables contain rows. No production writes or real delivery were performed. Seed and existing record migrations would need separately reviewed provenance and release operations.

## Verification

| Verification | Result |
| --- | --- |
| Scoped local HTTP and password-writer fixture | 34 passed. Covers default/no grant, scoped certification, cross-school denial in both directions, legacy reconciliation intake, pending/rejected/other child denial, two-school transfer, approved relationship persistence, prior-school denial, revocation, scoped invitation, reissue, activation and replay. |
| School authority SQL fixture | 18 passed. Covers uniqueness, concurrent contention, missing school, expiry, rollback, and existing academic checksum preservation. |
| Login, shared auth, registration, notification, route guards, legacy containment, and dataset | 317 applicable checks passed across the seven suites. |
| Isolated Playwright control preview | 3/3 at 320, 768 and 1440 px. Verified token loading, no horizontal overflow, keyboard focus and local status feedback. No external traffic, application route, accessibility audit or Figma parity claim. |

There was one initial PHP parse failure in the invitation query. It was corrected and the expanded fixture reran from a clean state. Two weekday-only dataset assertions remain skipped when the suite runs on Saturday. No real service was contacted.

The acceptance tests exercise real local HTTP using synthetic sessions. SQL integrity and the password-writer regression supplement the HTTP suite. Template or API checks do not cover all portal routes. Historical release and full portal-level resource authorization are not established.

## Remaining scope and genuine gates

- Bind production grant issuance and revocation to approved organizational records and responsible administrators. School-level grants are explicit capability records. No real organization scope mapping or grant provisioning screen exists.
- Confirm approved receiving/sending operational channels, retained evidence and expiry/recovery expectations for transfer and invitation. Historical records remain denied until record-of-origin, permitted record categories and release rules are resolved. See the [separate C-04 proposal](C04_HISTORICAL_RECORD_ACCESS_PROPOSAL.md).
- Extend invitation/activation to other provisioned staff cohorts only when their independent scope is defined. Handle verified-account recovery, invitation abuse controls, session invalidation policy, and legacy compatibility migration before launch. Do not reactivate the default-password writer.
- Add approved workflow UI for Principal/school admins and Parent record views, secure the remaining role/record handlers and run authenticated browser journeys. This implementation preserves honest placeholders and containment rather than treating the API as the full redesigned product.
- Review the current narrow workflow and its evidence, then continue authorized corrections and vertical slices. Production, historical disclosure policy, and material cross-district decisions still need owner approval.

## AI-assisted execution roadmap

A session means one focused implementation and verification pass with a stable brief and inspectable completion evidence. Sessions can span several operator interactions and do not map to guaranteed days. The conventional estimates remain a capacity baseline, and the ranges below reflect likely review/verification chunks given the current repository. Reforecast after the first two UI slices. Parallel sessions below refer to independent work lanes, not simultaneous writes to shared files or a shared fixture database.

| Working milestone | AI-assisted sessions | Conventional effort reference | Dependencies and verification |
| --- | ---: | --- | --- |
| 1. Finish Batch 01B foundation | 2–4 remaining | Prior baseline 3–5 engineer-weeks for entire remaining scope before this tranche | Current API journey delivered. Close scope provenance, other staff/recovery, contained route integration and acceptance. Owner reviews any material historical or recovery policy. |
| 2. Shared frontend architecture | 2–4 | 1–2 engineer-weeks | Start with independently ready token and control work now. Implement shared shell with fixtures, responsive navigation, feedback and accessible components; Claude reviews parity. |
| 3. Principal pilot | 2–3 | Included in prior 2–4 engineer-weeks for both pilots | Needs approved screen/handoff and scoped defined dashboard data. Build shell/layout with fictional data while backend contracts are verified. |
| 4. Teacher Attendance pilot | 2–4 | Included in both-pilot range above | Conditional on Phase 4 component handoff, timetable/roster scope, atomic saves/retry and notification rules. Verify mouse, keyboard, long rosters, concurrent submissions and elapsed date boundary. |
| 5. Remaining portal waves | 8–15 | 5–9 engineer-weeks frontend, with backend remediation running alongside | Deliver role slices behind reviewed access checks. Additional backend remediation retains its separate 4-7 engineer-week planning range and can overlap portal delivery. Review with Claude per wave. |
| 6. Integrated readiness and rehearsal | 4–7 | 2–4 engineer-weeks | Staging, approved production operations plan, credentials/history decisions and external service owners. Exercise backup/restore, accessibility, security and release rollback. |

Estimated **20–37 focused implementation and verification sessions** for the listed slices, plus human sign-off and elapsed dependency time. These counts are planning ranges, not staffing commitments. Key external waits include approved Figma handoffs, owner evidence/authorization decisions, staging access and provider readiness. Bundle routine changes and regressions. Stop for material product/security policy, destructive operations, significant architectural changes, production impact or the agreed batch review. Keep engineering notes in the shared report and task board rather than requesting approval for implementation details.

## Earliest frontend opportunity

The [Phase 2 control preview](evidence/frontend/phase-2-controls.html) consumes Claude's CSS export read-only and uses fictional data. It has no portal integration or backend calls. The engineering sequence is approved token references and type/spacing, button/field components and keyboard tests, then shell/sidebar/top bar with synthetic navigation. Implement navigation from signed-off role specs. Phase 3 previews include metric cards, status panels and form/error patterns. Use already approved tokens for the isolated work, and wait for the closeout and any component-specific change decisions before relying on proposed tokens. Phase 4 education patterns and the piloted attendance contract gate production wiring.

Use the component API and CSS/JSON tokens, Figma links and screenshots, navigation rules and responsive handoff. Validate long labels and 320/390/768/1280/1440 px, 200% zoom, focus movement, status announcements, loading/empty/error states, contrast and responsive navigation in code. No Figma file or design-system source document changed. [Component API](../design-system/COMPONENT_API.md) · [Phase 3 report and Figma references](../design-system/PHASE_3_REPORT.md) · [Navigation](../design-system/NAVIGATION_INVENTORY.md) · [Token JSON](../design-system/tokens/bs2-tokens.json)
