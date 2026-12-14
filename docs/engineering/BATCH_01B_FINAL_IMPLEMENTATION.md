# Batch 01B implementation checkpoint

Batch 01B acceptance remains open. Development tests use fictional records, the isolated database and simulated notifications. This checkpoint adds no migration or production deployment.

| Acceptance criterion | Result | Remaining implementation |
| --- | --- | --- |
| Shared authentication and recovery-driven revocation | The remaining reachable legacy page guards now use shared role and generation validation. All five logout routes use the same session cleanup. A recovered Principal's stale session is denied on the former inline-guard landing page. The static inventory reports zero reachable unguarded routes and zero inline guards. | Verify rollout and forced turnover on the intended hosting environment. Existing dual-format sign-in and temporary compatibility remain available. |
| Password writers and staff activation | Principal change and activation remain available within verified scope. Existing attested staff retain self-service recovery. Removed the fixed Student and Teacher password creation branches. The existing Parent writer remains unreachable, and the Administrator default-password writer remains disabled. | Specify the authorized lifecycle officer or operator, source of independent employment and assignment evidence, and independently verified redemptions for accounts without a viable channel. Then implement and verify Administrator and Teacher activation and audited assisted recovery. Grant issuance alone supplies no credential recovery or record-read authority. |
| Historical provenance and releases | Attendance release and revocation remain verified with original-school ownership and transfer coverage. The isolated reporting route checks the current certified Principal assignment and denies other schools and roles. | Add explicit Administrator record-read authority distinct from grant issuance, and a verified Teacher class/subject/period/roster assignment. Establish dated origin, immutable source version and release/publication evidence for grades, reports and schedules. |
| Contained legacy workflows | Principal Student and Teacher directories queried global accounts or records, and allowed operations by unscoped ID. Apache now denies direct access to both directories, including their actions. Existing Parent containment remains in place. | Replace directories from verified placement and staff-assignment sources. Verify correct and incorrect scope, writes, transfer and revocation before routing navigation to replacements. |
| Dashboard pilot and reporting | Refined V2 renders in isolation with local approved fonts and editable application HTML, a desktop gradient, mobile solid treatment and Figma icons. Scoped request authorization and calculation tests passed. | Approve and verify the eligible-opportunity source and school-local calendar/clock boundaries. Complete design QA with Claude and obtain separate portal integration approval. |

### Contained entry points

- `portal/principal/{parents,students,teachers}.php` and their legacy writes. The previously contained Student deletion stays denied.
- `portal/parent/{attendance,grades,assignments,schedule,messages,documents,registration}.php`. The Parent index redirects to the guarded profile. Independently verified child summaries and released attendance remain available through their scoped routes.
- The legacy Administrator default-password operation remains disabled. The OTP modal now rejects direct HTTP access and continues to be an included template.

### Attendance reporting contract

The isolated preview still uses the same fictional school and fixed week. The separate `portal/principal/attendance_reporting.php?school=<id>` endpoint authorizes the Principal's certified school before responding. An authorized request returns HTTP 503 and `state: unavailable` until a verified data source is available. A denied scope returns 403. The endpoint does not query the legacy attendance table or return Student records.

The tested calculator distinguishes a verified empty period from unavailable sources. Expected opportunities come from authorized, elapsed roster and timetable requirements. Each opportunity has a unique key and a local school-day value. Only eligible finalized Present, Late and Absent marks enter the recorded denominator. Present plus Late is the attendance numerator. Coverage is recorded over expected, and an unmarked opportunity reduces coverage without generating an absence. If an expected opportunity exists with no finalized mark, its attendance rate is undefined. Duplicate opportunity keys fail closed.

UD-01 leaves the source timetable and canonical roster unresolved. UD-02 leaves duplicate marks and idempotent finalization unresolved. The reporting definition does not resolve either storage contract. The future source adapter must validate historical school ownership, the local calendar and timezone, closure days and elapsed sessions before constructing opportunities. The selected dates, source completeness, tie handling and release controls still need producer and endpoint acceptance tests.

### Preview and visual QA

- [Local preview](http://localhost/pgcps/portal/development_preview.php?view=principal) · [1440 px screenshot](evidence/frontend/principal-refined-1440.png) · [390 px screenshot](evidence/frontend/principal-refined-390.png)
- Approved references are [1440 px Refined V2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52) and [390 px compact](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-311). The pilot now uses the exported menu icon and approved token gradient for wide layouts. Compact layout uses the reference's solid feature treatment, inline coverage label, narrower plot bars and 36 px heading. The fictional-data label and 320 px layout are preview adaptations.
- Inter uses upstream v4.1. The Bricolage Grotesque variable weight asset uses the Fontsource 5.2.5 distribution. Both are served by the loopback preview with bundled SIL OFL 1.1 notices. [Inter upstream](https://rsms.me/inter/download/) · [Bricolage Grotesque upstream](https://github.com/ateliertriay/bricolage) · [Bricolage Grotesque license](https://github.com/google/fonts/blob/main/ofl/bricolagegrotesque/OFL.txt)
- Manual comparison confirmed the same composition. Subtle differences remain in chart axes, text wrapping, table spacing, the sidebar and gradient geometry. Claude's visual acceptance and production accessibility verification remain pending.

### Verification and remaining sessions

Scoped HTTP 56 passed. Authentication, login, route guards, legacy containment and notification gateway regressions total 246 passed. Five calculator checks passed. Playwright passed nine checks across 1440, 1280, 768, 390 and 320 px and the four loading, empty, unavailable and error states. These suites reported zero failures or blocks. The runtime reporting route supplies the unavailable state only. Empty and incomplete data were tested with the calculator and preview fixtures.

1. One or two sessions after the authorized staffing and identity-evidence process is agreed. Implement staff provisioning and assisted recovery, then verify legacy turnover.
2. Two or three sessions after canonical assignments, provenance and release rules are agreed. Implement Administrator and Teacher authorization and secured replacement workflows. Prioritize checks at the school and organization boundaries.
3. One session for the reporting adapter and design QA once the authoritative roster, finalization, calendar and timezone sources are available. Integration remains a separate approval.

Production prerequisites include hosting-level session turnover, audited credential handoff procedures, retention and privacy signoff, and deployment validation. Notification delivery is a separate workflow with its own [defect disposition](ENGINEERING_DEFECTS.md).
