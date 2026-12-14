# Batch 01B verified workflows and frontend checkpoint

Development runs on `baltimoreschool_dev`. Migrations 022 and 023 add reviewed timetable, roster, attendance revisions, and academic report versions. They provide no legacy backfill and make no production data changes.

| Acceptance area | Implemented | Remaining gate |
| --- | --- | --- |
| Authoritative roster and timetable | A reviewed school-scoped session identifies a dated class, subject, period, time zone, calendar and Teacher assignment. Each roster entry has independent enrollment evidence and a dated Student placement matching the school at the session. A Teacher sees only their assigned verified lessons. | Approve sources and reconcile legacy UD-01 timetable/enrollment conflicts before importing operational lessons. Conflicting and absent evidence keeps access unavailable. |
| Attendance finalization and correction | The assigned Teacher stages and finalizes a complete roster snapshot. A certified Principal in the school can correct a finalized snapshot using an audit reference. A session row lock and expected revision prevent stale overwrites. Previous revisions remain, and out-of-roster marks are rejected. | Release the approved product UI after functional and visual acceptance. Authorized correction operators and import procedures need operational handoff. |
| Reporting | The new session returns its reporting metrics only after it has elapsed and its latest revision is finalized. The separately reviewed-period endpoint continues to require authoritative opportunity and calendar evidence. | Connect reviewed operational calendars, finalize reconciliation and establish cross-session rollup intake before dashboard integration. |
| Academic reports | Scoped Principals can publish independently reviewed report versions backed by exact grade publication evidence. Wrong-scope roles and family access before publication are denied. Changed grade values invalidate a report read until the source is reviewed again. Access and publication are auditable. | Operational intake of reviewed versions, report-management UI and legacy reconciliation. |
| Legacy workflows | Scoped timetable, roster, attendance and report endpoints provide safe slices. Legacy Principal scheduling and Teacher scheduling, attendance and auto-absence routes are contained. Existing Parent and Principal-directory containment remains. | Approved replacement UI and navigation can be enabled in slices once their auth, data and visual tests pass. Remaining role-only legacy surfaces are not acceptance evidence. |

## Attendance contract

- Expected opportunities come from the independently reviewed roster, dated enrollment/placement, timetable and school calendar. Session start and end are stored in UTC and checked against the reviewed school-local day and IANA timezone. School-wide rollups still need verified school calendar and opportunity intake. Existing default school fields grant no authority.
- **Present and Late both count as attended** for the rate. Absent counts in the record denominator and does not count as attended. Coverage is finalized marks divided by expected opportunities. Unmarked is a missing opportunity and never contributes an absence. The attendance rate is undefined with zero finalized marks.
- Drafts never contribute finalized metrics. A Teacher can stage or finalize after the verified lesson starts. Aggregate calculations are available only after the approved lesson has elapsed. A correction creates an audited replacement revision and keeps previous marks. No notification is triggered.
- This scoped workflow resolves new-data duplicate writes with a unique session/revision and one mark per Student per revision. It rejects a repeated stale version rather than duplicating marks. The unsafe legacy insert and Auto-absence paths remain contained while UD-01/UD-02 reconciliation is pending.
- T-02 includes a message that a Teacher can still correct already finalized marks. The current scoped implementation reserves that action for a certified Principal. A Teacher correction or delegation policy needs explicit authorization before enabling the control.
- Phase 7 T-02 depicts partial save and an SMS result. The new workflow commits the roster atomically and sends no message. T-E-38 tracks actual message delivery. The fictional preview represents a complete save or a retry with local edits preserved.

## Local review

- [Principal Dashboard](http://localhost/pgcps/portal/development_preview.php?view=principal) · [1440 px](evidence/frontend/principal-qa-1440.png) · [390 px](evidence/frontend/principal-qa-390.png)
- [Teacher Attendance](http://localhost/pgcps/portal/development_preview.php?view=teacher-attendance) · [1440 px](evidence/frontend/teacher-qa-1440.png) · [390 px](evidence/frontend/teacher-qa-390.png). The Phase 7 T-02 slice uses 28 fictional records, a shared responsive shell, labeled radio groups, filtering, fill-unmarked-only, reset confirmation, and a save/retry simulation. Append `&state=loading`, `empty`, `unavailable`, or `error` to review the roster states. Append `&save=error` for a simulated save failure and retry. This implementation stays isolated from the verified backend workflow.
- [Verified QA attendance session](http://localhost/pgcps/portal/attendance_session.php?id=3). Sign in as the QA Teacher or Principal first. The legacy Teacher links are not substitutes for the scoped endpoint.
- [Verified QA timetable](http://localhost/pgcps/portal/verified_timetable.php?school=3&day=2026-12-14). The QA Teacher sees only the reviewed lesson assigned to that identity. A secure Principal or Administrator school grant can see the school's reviewed day.
- [Sign-in](http://localhost/pgcps/portal/) with the five existing `qa-*@example.test` identities. Retrieve passwords from the local Git-ignored `storage/dev/qa-accounts.json`. The public preview requires no session.

## Claude review requested

Please repeat Principal visual QA against the Phase 6 migrated frames and review the first Phase 7 T-02 implementation slice. The Principal chart measured zero vertical error between its labels and grid at five widths. It uses full-scale tracks and chart tokens. People and Schedule are hidden in the preview, and the menu and compact account targets measured 44 by 44 px. The full-axis Bricolage file rendered the 1440 px title at approximately 412 px versus the 411 px design reference. The gradient is limited to wide screens. Numeric cells, focus, type weights, layout details and drawer structure were addressed in the same pass. Formal visual signoff and production accessibility verification are pending.

## Remaining focused work

1. Reconcile operational timetable, class enrollment, calendar and source grades through independently verified intake. Establish the canonical school-wide reporting feed and preserve denial for ambiguous records.
2. Complete end-to-end workflow acceptance with the secure UI, handoff-specific states and authorized navigation. Keep production rollout and notification delivery separate.

The legacy Principal Attendance and Reports pages still have role-level aggregate queries. Review and replace those read paths in the approved P-03/P-06 slice before operational integration. The new timetable, attendance and academic-report endpoints do not consume those aggregates.

## Verification

Twenty new scoped HTTP checks and 76 existing scoped HTTP checks passed. Additional regression checks passed for the seed dataset (41), school authority (18), legacy containment (18), attendance calculation (5), and login (12). Two same-day seed checks were skipped. The first data check caught a malformed synthetic seed Administrator credential, which was restored from the configured development seed password using the shared hash helper and session generation. The first timetable test assumed the QA school had no previously reviewed lesson. Its final assertion checks that the assigned lesson appears and the other Teacher's lesson is excluded.

Playwright passed 20 pilot checks across five widths, the reporting and roster states, and Teacher search, reset, fill-unmarked and retry behavior. Three follow-up checks verified the exported drawer and state icons, focus restoration and scrim dismissal. Two authenticated browser checks verified the Principal and Teacher QA timetable and roster. The screenshots document the fictional screens for Claude's review.
