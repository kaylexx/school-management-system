# Batch 01B checkpoint and Principal Dashboard pilot

## Batch acceptance

| Area | Verified local delivery | Remaining gate |
| --- | --- | --- |
| Historical attendance | Migration 016 and `portal/attendance_record.php` require verified original-school provenance and an unchanged source mark. Access is audited. Certified original-school Principals retain access after transfer. Verified family release permits the Student and an active independently verified Parent to read the permitted fields. | Establish an authorized provenance and release workflow. Prove historical ownership from authoritative records before importing any legacy marks. |
| Resource authorization | Requests lacking provenance, explicit release, or the required relationship are denied. Transfer and revocation preserve the original school boundary and reevaluate the Parent relationship per request. | Administrator organizational assignments and Teacher class, subject, period and roster assignments still need record-level authorization. Grades, schedules and reports need record-specific ownership and publication/release evidence. |
| Staff activation and recovery | Principal activation is independently scoped. Migration 017 adds a verified email attestation for existing staff, bound to role, account, organization, evidence, expiry and revocation. The existing recovery flow uses single-use codes, generic responses, rate limiting, auditing and guarded-session invalidation. Synthetic HTTP coverage includes existing Teacher recovery eligibility and revocation of an issued code. | Implement authorized Administrator and Teacher provisioning and an audited organizational recovery workflow for absent verified channels. Validate Administrator recovery and full role rollout in the synthetic environment. |
| Legacy containment | Apache now uses a new application session cookie name. Previously contained legacy routes remain gated and the default Administrator password writer remains disabled. | Migrate remaining legacy password writers and inline authentication to shared credential-generation validation. The cookie transition alone cannot revoke newly issued sessions on routes with legacy inline auth. Replace contained routes as the scoped workflows become available. |
| Release | Migrations 016 and 017 applied to the synthetic database. Regression and pilot results are recorded below. | Batch 01B remains open. Production requires approved evidence and access policies, deployment rehearsal with rollback safeguards, session turnover validation, and a privacy review of retention, release and audit access. |

## Principal Dashboard pilot

- Local preview: `http://localhost/pgcps/portal/development_preview.php?view=principal`. Append `&state=loading`, `&state=empty`, `&state=unavailable`, or `&state=error` for the reporting states.
- [Refined V2 in Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o/?node-id=22-52). [Desktop screenshot](evidence/frontend/principal-pilot-1440.png) and [mobile screenshot](evidence/frontend/principal-pilot-390.png).
- The preview uses the approved token CSS, exported Figma icons, semantic HTML and a fictional, fixed weekly fixture. The chart has visible labels and corresponding daily table values. The reporting period is fixed. Attendance and Analytics navigate within the preview. People and Schedule are disabled. Sign out exits the preview.
- Desktop and mobile screenshots were compared visually against the approved reference. System font fallback changes typography and line breaks. The coverage tile uses a solid token color. The compact menu uses a local drawing, the school header identifies fictional data, and 320 px extends the compact layout beyond the approved reference widths. Visual QA was a manual comparison and responsive browser check.

## Verification evidence

- Playwright in Edge passed nine checks. Five responsive checks covered 1440, 1280, 768, 390 and 320 px, visible keyboard focus, navigation layout, compact drawer dismissal and focus return, chart and table rendering, local icon loading and no horizontal overflow. Four checks exercised loading, empty, unavailable and error with retry.
- The scoped HTTP fixture exercises release denial, original-school access, transfer continuity, reconciliation conflict, revocation and audited reads. It also checks staff recovery eligibility and channel revocation. Authenticated fixture traffic was confined to the synthetic environment.
- Final results: 53 scoped HTTP checks and 335 regression checks passed, with zero failures or blocks. Two weekday-only dataset assertions were skipped on Saturday. The regression total includes school authority (18), login (12), authentication (23), registration (32), notification simulation (30), route guards (163), legacy containment (16) and dataset integrity (41).
- Browser screenshots verify the isolated pilot. Authenticated visual regression, screen-reader verification and pixel-diff acceptance remain pending for portal integration.

## Dashboard metric contract

The fixture uses North Harbor Middle School and the week of December 7–11, 2026. All dashboard values come from fictional data. A production query must authorize the requested school and reporting period before calculating or releasing any aggregates.

| Metric | Fixture definition and calculation | Required production records and missing-data behavior |
| --- | --- | --- |
| Weekly attendance rate | Present or late divided by recorded marks for the reporting week. 480 / 500 = 96%. Missing marks are excluded. | Verified school-of-origin marks with a unique attendance opportunity and normalized status. No recorded marks yields an empty state. Unavailable source or scope yields unavailable. Approve how late, excused and partial marks count (C-01). |
| Absent marks | Explicit absent marks among recorded marks. 20 of 500. | Verified and deduplicated recorded marks and approved status mapping. Missing records remain missing. |
| Expected and missing marks | 505 expected, 500 recorded, 5 missing. | Approved expected attendance opportunities from dated roster, timetable, calendar, and approved exclusions. Unavailable denominator yields unavailable coverage and missing count (C-02). |
| Recording coverage | Recorded eligible marks divided by expected eligible marks. 500 / 505. | Use the same opportunity keys for both counts. An undefined denominator yields unavailable coverage. |
| Daily trend and lowest day | Daily present-or-late rates of 97%, 96%, 98%, 94%, 95%. Thursday is lowest at 94%. | Same school and reporting scope as the weekly rate. Exclude undefined days from the lowest-day comparison. Approve time zone, calendar, reporting period selection and ties (C-03). |
| School scope | Fixed fictional school across the chart, table and summary. | Apply C-04 resource authorization to dated school-owned records before aggregation, including transfer history. Approve who can view aggregate cross-school comparisons and the handling of small cohorts. |

## Remaining implementation sessions

1. Finish shared legacy session checks and password writers. Exercise revoked sessions and role-specific recovery in the synthetic browser environment.
2. Add scoped authorization and evidence for remaining record types and roles. Replace contained pages only as their underlying access and audit rules pass denial tests.
3. Resolve metric definitions and local approved fonts, complete Claude's visual QA, then integrate the dashboard after approval with a separately verified reporting endpoint.

The isolated pilot and its eventual integration are tracked under T-E-30/31. Wider portal redesign and unrelated frontend dependency remediation remain separate engineering work.
