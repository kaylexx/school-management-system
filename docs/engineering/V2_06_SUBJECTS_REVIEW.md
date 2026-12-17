# V2-06 subject catalogue slice · independent review

**Builder:** Codex. **Reviewer:** Claude. **Base:** integrated foundation at `f523bce`.

## Scope

A-07 Subjects lists the offered subjects for an independently verified school. An Administrator can select an authorized school, create or edit name, code, grade and credits, and archive with confirmation. Archive retains the record. A school-scoped authorization check runs on reads and within the write transaction, and successful writes add before/after audit evidence. The new table is separate from unverified legacy subject rows. The screen deliberately performs no teacher assignment, releases no attendance or grades, and does not retire the legacy `course.php` route during this partial batch.

- [Frozen A-07 desktop](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6953) · [Mobile](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-8083)
- [Desktop capture](evidence/v2-06/A-07-desktop.png) · [Mobile capture](evidence/v2-06/A-07-mobile.png)
- Local: http://127.0.0.1:8082/pgcps/portal/index.php then http://127.0.0.1:8082/pgcps/portal/v2/admin/subjects.php . Use the Administrator entry in the existing Git-ignored `storage/dev/qa-accounts.json` in the integration checkout. The Subjects link appears when the identity has a verified school grant. Use fictional subjects only.

## Evidence and reviewer checks

- Migration 028 adds `academic_subject_catalogue` and `academic_subject_audit`. Applied only to `baltimoreschool_dev`, using the common fixture lock. Run branch schema checks from this worktree because the integration checkout has only migrations 001–027.
- `academic_subjects_test.php` passed nine checks including duplicate school code, invalid credits, cross-school read/write denial, audit actor and school, and retained archives. Dataset 41/41, auth 23/23, route guards 163/163. A bounded browser run signed in as the fictional Administrator, reached Subjects, created/edited/archived a temporary subject and verified the 390 px layout. The fixture was removed.
- Verify the narrow exception to legacy staff containment only reaches this verified V2 route, and try wrong-role, expired/revoked grant and unexpected POST inputs. Check desktop and mobile against the frozen references. The current screen uses a school selector and a school-scoped editor. There is no Principal assignment source in this slice, so Teacher shows a dash and active subjects show the needs-teacher state.
- This is a first implementation slice, not V2-06 acceptance. A-03 school settings and scale, A-05 district calendar and A-06 grades/classes remain. Confirm district-level authority and calendar/scale approval evidence as required by DR-02 and DR-11. Later Administrator screens in V2-07 and the document system in V2-12 remain outside this branch.