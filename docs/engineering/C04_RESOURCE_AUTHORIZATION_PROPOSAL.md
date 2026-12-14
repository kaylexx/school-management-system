# C-04 resource-level authorization proposal

**Policy approved by the owner for future implementation.** B1-09 applies role checks to routes. The resource-level model, migrations and query changes below require separate approval.

| Role | Authoritative relationship proposed | Enforcement |
|---|---|---|
| Administrator | Add districts, school-to-district ownership and an administrator-to-district assignment table that supports multiple districts. Do not infer a district from an Admin role or a legacy school ID. | Require a current assignment covering the target school's district. Filter list, search, lookup, aggregates and exports before returning any data. |
| Principal | Confirm whether the legacy user school or the school principal reference is authoritative. Prefer one explicit principal-to-school assignment relation if more than one authorized school is allowed. | Require an active assignment for every requested school and every record reached through it. |
| Teacher | Resolve UD-01 and C-05/C-06. Establish the authoritative scheduled slot and its authorized class, subject, period and roster. | Authorize the teacher and each target student against the same slot. Validate both on reads and writes, including bulk and automated operations. |
| Parent | Use the approved relationship projection established by B1-12. Define how revocation removes that projection and takes effect for existing sessions. | Recheck the link on each child-scoped read or action. Pending, rejected, revoked or unknown links grant no access. |
| Student | Use server-side identity plus verified enrollment or permission relations for educational resources. | Require ownership for personal records and active eligibility for shared resources. |

## Migration and implementation

1. Inventory direct reads, aggregate queries, mutations, related-record joins and response shapes. Decide the sources of truth for school and slot assignments. Define how soft revocation and historical ownership affect reports.
2. Add reviewed district and membership relations with foreign keys and lookup indexes. Backfill only from verified assignments. Report ambiguous, missing and duplicate mappings for review. Such rows do not grant access. Keep rollback and data-backfill plans separate from guard deployment.
3. Use the authenticated ID to resolve current grants on the server. Scope both query predicates and mutation targets. Validate multi-record actions against the scoped set. Maintain a transaction boundary when membership or record ownership could change during a write.
4. Add synthetic fixtures for two districts, at least two schools in one district and one in the other, single- and multi-district admins, principals with different assignments, overlapping schedules with disjoint rosters, pending and revoked relationships, and two students. Cover cross-district, cross-school, cross-period, unrelated child, other student, and ambiguous assignment denials across list, detail, action and aggregate views.
5. Integrate only after the relevant B1-10/B1-12 access and relationship work and the T-E-15 security foundation are ready. Schedule as a separately approved migration and scoped-query rollout. C-01–C-03 reporting definitions and UD-02 attendance persistence remain independent decisions.

[Engineering contracts](DESIGN_ENGINEERING_CONTRACTS.md) · [Schema and known conflicts](../../database/README.md)
