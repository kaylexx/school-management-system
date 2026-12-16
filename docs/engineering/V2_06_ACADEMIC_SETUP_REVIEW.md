# V2-06 academic setup · independent review handoff

**Builder:** Codex. **Reviewer:** Claude. **Branch:** `v2/codex/06-academic-setup`. The batch is staged locally and has not been integrated.

| Screen | Implemented in this revision |
| --- | --- |
| [A-03 Schools](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=161-17136) | Verified-school details and dated contact confirmation. District grading drafts and approval per year, approved school exceptions with reasons, effective-date selection and immutable approved versions. |
| [A-05 School years](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-2623) | Planned years, year details, terms, district closed days, school exceptions with approval, current-year transition, deletion of an unused planned year, and read-only closed years. |
| [A-06 Grades and classes](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-5047) | District grade catalogue and school-scoped class creation, rename and archival. Archived classes and historical grade/year links are retained. |
| [A-07 Subjects](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6952) | Uses the same district grades for new records. Adds search, school and grade filters, count, revised columns, header action, and editor/archive dialogs. Unknown teacher assignments and related status display as unavailable. |

## Authorization, data and migration boundaries

School writes require a current verified grant for the selected school. District writes require verified grants across every currently scoped school in that district. Organization locking serializes conflicting district mutations. Student and staff records are outside these controllers. Session-bound action tokens protect POST mutations. Successful changes and approval references are audited. The four legacy admin GET routes redirect to verified screens and their old mutation handlers are retired.

Migration 029 adds scoped academic settings and audit tables. Migration 030 adds the new district grade link for subject records while preserving existing references. Both were applied to the synthetic database under the common fixture lock. Principal or scratch worktrees with an older ledger must coordinate mutating fixtures using the shared lock. Existing legacy academic records were outside the backfill scope. Reversal of 030 with subjects already linked to new grades requires a reviewed data-preservation procedure.

## Local review

Sign in with the fictional Administrator in the integration checkout's ignored `storage/dev/qa-accounts.json`. The worktree URLs are:

- Schools and grading: http://127.0.0.1:8082/pgcps/portal/v2/admin/academic-setup.php?view=schools
- School years and terms: http://127.0.0.1:8082/pgcps/portal/v2/admin/academic-setup.php?view=years
- Grades and classes: http://127.0.0.1:8082/pgcps/portal/v2/admin/academic-setup.php?view=classes
- Subjects: http://127.0.0.1:8082/pgcps/portal/v2/admin/subjects.php

The fixture data in browser captures was removed. [A-03 desktop](evidence/v2-06/A-03-desktop.png) · [A-03 mobile](evidence/v2-06/A-03-mobile.png) · [A-05 desktop](evidence/v2-06/A-05-desktop.png) · [A-05 mobile](evidence/v2-06/A-05-mobile.png) · [A-06 desktop](evidence/v2-06/A-06-desktop.png) · [A-06 mobile](evidence/v2-06/A-06-mobile.png) · [A-07 desktop](evidence/v2-06/A-07-desktop.png) · [A-07 mobile](evidence/v2-06/A-07-mobile.png)

Run `tests/cli/academic_setup_test.php` and `tests/cli/academic_subjects_test.php` from this branch. Recheck denied district writes with partial grants, school separation, calendar overlap and attendance protection, grading immutability and effective-date precedence, audit records, and the A-07 filter/dialog corrections. The browser exercise covered contact confirmation, school year and term creation, grades, class create/edit, and grading draft/approval at the real worktree preview. Responsive samples used 1440 and 390 px.

## Remaining review and dependencies

- A-03, A-05 and A-06 currently render their editors as in-page panels with the shared controls. Compare those states and the A-07 changes against the frozen panels and responsive references before owner acceptance. Claude owns the district-context branding in the shared shell.
- School establishment and Principal appointment still require independently reviewed organizational evidence. Editing an existing verified school does not issue an organization scope or appointment. Optional class-teacher assignment and Student counts require authoritative links. A-07 teacher status waits for the assigned timetable service.
- Official district calendar and grading evidence, publication of school contact details through the public site's approved school context, and downstream calendar/scale consumers remain separate dependencies. Claude can consume the scoped academic years and calendar rows for timetable work once authority and source references are reviewed. Existing attendance and report grants are unchanged.
## Final focused evidence

- Academic setup service: 18 checks passed. Subject service: 9 passed. Route guards: 174 passed. Auth: 23 passed. Synthetic dataset: 41 passed, with two date-sensitive attendance assertions skipped by the existing fixture rule. The guard inventory found zero unclassified routes.
- The A-07 Chromium rerun confirmed search and grade filtering, one matching row, both unavailable assignment fields, native edit/archive dialogs, save and archive, and fresh 1440 px and 390 px captures. S-1 through S-5 are addressed in this slice. The district context is passed without a school label for S-6. The shell owner has the remaining brand-lockup adjustment.
- A-03, A-05 and A-06 screenshots show the fired functional run. The later district-context adjustment moves the selected school into the description without changing the tested forms. The replacement academic routes deny the old POST actions.