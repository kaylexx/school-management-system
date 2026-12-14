# C-04 historical record authorization proposal

**2026-12-12 | Proposal for separate approval**

A transfer changes current placement. Historical attendance and academic records remain tied to their original school and academic period. Neither a current placement nor a former assignment automatically grants access to those records.

## Identify the school of record

Inventory the provenance of each attendance, grade, assignment, transcript and related export. Legacy attendance and grade schemas do not provide an independently verified school-of-record field for every row. Establish authoritative provenance from school and academic-period evidence. Do not reconstruct it from current placement, a default legacy school ID or the current school of the teacher. Keep unresolved records preserved and block new cross-school release until they are reconciled through a reviewed process. Any new school-of-record metadata, constraints and backfill require separate approval.

## Proposed decisions and enforcement

| Viewer | Proposed rule |
| --- | --- |
| Staff at the original school | Verify current organizational scope and a specific educational or administrative purpose for the historical record category and period. Former school access is not automatic. |
| Staff at the receiving school | Require an explicit, approved transfer-related release or other authorized purpose, limited to the needed categories and dates. Current placement alone does not convey earlier history. |
| District or organizational Administrator | Require verified organizational membership, purpose and applicable school/record scope. Deny when such scope cannot be established. |
| Student | Require authenticated identity and the approved access rules for their own permitted records. |
| Parent | Require an active, independently verified relationship, any applicable restrictions, and the record-specific access policy. Recheck grants at each request and revoke access when the relationship ends. |

Enforce scope on detail, lists, search, reports, aggregate queries, notifications and exports. Use generic denials. Record the actor, authorized scope, purpose, record category and period, outcome, and applicable release or policy reference. Avoid logging record contents. Establish retention, redaction, dispute handling, disclosure safeguards and privacy/compliance review before enabling releases. Verify synthetic cases across original and receiving schools, independent district scopes, unavailable school-of-record provenance, expired releases, revocation and export parity.

## Transfer coordination proposal

Sending staff may attest to departure within their verified school. Receiving staff may attest to placement within theirs. Both attestations must attach to the same case and be revalidated at execution. Cross-district coordination requires appropriately scoped authorities from each organization and an approved transfer workflow. A Principal cannot authorize the other school's side. Pending paperwork confers no access.

A future scoped service locks the Student identity and current placement, verifies both attestations and current authority, then closes the prior placement and opens its replacement at the same UTC effective time in one transaction. Use a shared transfer reference and reject conflicting, stale or repeated decisions. Preserve attendance, grades, academic records and existing verified Parent pairs. Reassess pending Parent-link requests against the new placement before any decision. Reject a partial transition if the new placement cannot be created.

School-of-record provenance, historical release decisions, dual-school authorization and the transfer workflow itself remain unimplemented. Migration 010 stores placement history and supports fixture tests of the database constraints. No new read, export or transfer permissions follow from the migration.
