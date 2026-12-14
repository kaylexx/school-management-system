# Batch 01B completion plan

**2026-12-12 | Proposed next batch | Owner approval required**

Goal: finish safe, usable account access and the Parent relationship workflow in isolated development. Migration 010 supplies storage. The exit gate is application behavior verified from scoped authority through Parent access. Batch completion authorizes neither global rollout nor reopening unrelated legacy paths.

## Mandatory implementation under one approval

| Work | Depends on | Acceptance |
| --- | --- | --- |
| 1. Establish the minimum verified authority slice | Owner identifies issuing authority and evidence. Verified organization/district source or explicit bounded setup with verified provenance, never unrestricted Admin or legacy/default school scope. | Authorized Administrator can certify or revoke a Principal only within that verified scope. Reassignment is audited and atomic. Missing, expired, conflicting and revoked records fail closed. Two-school and out-of-org denial fixtures. |
| 2. Authorize Student placement | Owner confirms authorized enrollment actors/evidence and scope resolution. Current Principal authority from step 1. | Authorized staff can confirm a placement within verified scope. Public signup grants no placement. No silent backfill. Races preserve one current verified placement, with history. Conflicts deny. Full transfer UI deferred. |
| 3. Implement verified relationship decisions (B1-12) | Steps 1–2, independent school evidence policy, retention and audit rules, approved interim handoff and scoped Parent consumer plan. | Pending intake stays generic. A Principal lists only current scoped requests and can approve/reject with CSRF and evidence. Atomic decision and approved projection, audit attribution, no duplicate approval, sensible concurrent outcomes, no writes on denial. Legacy unsafe mutations remain contained. |
| 4. Enforce child and staff resource access for that slice | Approved relationships and reconciliation evidence. Any route still trusting unverified legacy links remains inaccessible in this batch. | Verified Parent can reach only permitted records for the exact approved child. Pending, rejected, unmatched, unrelated or revoked pairs grant no access even with existing sessions. Cross-school family pairs are evaluated independently. Review each activated read, write, report and notification recipient. Keep unscoped legacy siblings outside the release. |
| 5. Finish B1-13 password writers | Owner confirms safe provisioning disposition. Existing B1-10 dual-format login and session contract. Can proceed in parallel once decided. | Principal change validates current password, safely updates using the shared helper and verifies next sign-in. Approved Admin writer avoids an unsafe fixed shared credential becoming live or bypassing verification. If a safe new provisioning path cannot be supported within this batch, keep it unavailable and obtain explicit owner acceptance of the deferral. |
| 6. Integration, route readiness and rollback | All enabled paths reviewed first, approved synthetic fixtures and fixture lock. | Re-run all applicable PHP, HTTP and browser checks. Verify rotation, logout, expiry or documented safe containment for exposed routes, role and per-object denials, signup and verification, queue and approval-to-child view, rejection/revocation, multi-child/multi-guardian and contested updates. Confirm the data state rolls back on failure and no delivery escapes simulation. Exercise absence, auto-absence and grade cases in the original Batch 01B plan only if their handlers can be safely scoped and relevant contracts are settled. Otherwise retain containment and record owner-approved deferral with replacement test milestone. |

Before migrating or exposing any additional legacy endpoint, identify its direct handlers and linked record operations. Use scoped database predicates, audited transitions and the minimum current authoritative access surface. Do not accept a role-only pass as evidence of child, school or district scope. For this batch, revocation must deny reads in the tested authorization slice. A full revocation management UI can wait if the owner approves a controlled way to revoke that preserves audit history.

## Safely deferrable from the Batch 01B checkpoint

- Broad district administration, cross-district transfer UI and historical-record sharing. Mandatory verified scope for the workflow that ships cannot be deferred. Unsupported scope denies.
- Full staff invitation/recovery, portal-wide visual redesign, optional CDN cleanup, chart upgrades, parallel worker databases and expanded visual automation. Activation, abuse protections and unsafe credential retirement remain required before production exposure.
- Legacy portal-wide migration and attendance/grade work beyond the batch surface only while those unverified paths remain contained and explicitly deferred. Full C-04 still applies before those features go live.

## Definition of done

The owner can demonstrate a synthetic Student at an explicitly confirmed school, a verified authorized Principal reviewing an independently verified Parent request, and a Parent opening only the approved child's enabled records. An unauthorized Principal, a wrong role, unrelated Parent and stale or revoked authority all fail closed. Password changes pass accepted B1-13 criteria. Tests distinguish route-level from resource-level enforcement. All failures, skips and blocked cases have a release disposition. No affected unsafe legacy route is reopened. The checkpoint report records migrations, preserved data, rollback, regression results and outstanding release gates. Any deliberately deferred mandatory feature changes the accepted batch scope and requires the owner to agree.

## Consolidated decisions for batch authorization

1. **Who certifies scope and enrollment.** Approve the verified organizational source and who may confirm Student placement. Choose how a scoped synthetic implementation becomes a real authorized workflow. Role or legacy account school alone is insufficient.
2. **Who verifies guardianship and handles legacy evidence.** The owner already approved school-led independent verification and generic unmatched claims. Confirm the operational reviewer, retained decision evidence, reconciliation treatment for disputed/legacy links and controlled revocation. Choose the first protected Parent record slice and explicitly keep other routes contained.
3. **How approved password provisioning works.** Confirm safe B1-13 scope for Admin-created accounts, including credential issuance, existing temporary compatibility and what stays disabled until activation.
4. **What must be tested before closure.** Accept the checklist and identify any original integration journeys to defer while contained. Approve the batch as a single scope. Stop again only at a genuine scope/policy, security, destructive, production or completion gate.

Estimate **3–5 active engineer-weeks**, or **4–7 elapsed weeks** from approved policies and available fixture environment at one effective full-time engineering lane. Scope uncertainty primarily concerns organizational authority, unresolved legacy relationships and how much guarded portal code must be migrated to show the approved journey.

[Migration 010 verification](MIGRATION_010_VERIFICATION.md) · [Current Batch 01 plan](IMPLEMENTATION_BATCH_01.md) · [C-04 proposal](C04_RESOURCE_AUTHORIZATION_PROPOSAL.md) · [Historical access proposal](C04_HISTORICAL_RECORD_ACCESS_PROPOSAL.md)

The owner approved execution of this batch. See the [scoped implementation checkpoint](BATCH_01B_SCOPED_EXECUTION.md) for delivered behavior and remaining acceptance gates.
