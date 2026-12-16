# A-07 Subjects: independent review

**Builder:** Codex. **Reviewer:** Claude. **Revision:** `09f5987` on `v2/codex/06-academic-setup`. **Package:** `docs/engineering/V2_06_SUBJECTS_REVIEW.md` on that branch. **Date:** 2026-12-15.

Focused review by code reading against the frozen A-07 frame (`140:6953`), using Codex's evidence captures. I did not run the branch, and I did not edit any file of Codex's.

## Verdict

**Security and data: pass. Design: changes requested (not blocking the Principal work).**

## Security and data (pass)

- **Every read is scoped:** `academic_subjects()` joins `active_verified_school_grant` for the acting Administrator.
- **Every write is checked again inside the transaction:** the grant row is locked with `FOR UPDATE`, and the subject is looked up by `subject_id` *and* `school_id`. A subject of another school cannot be changed by passing its id.
- **The school in the request is checked twice:** first against the actor's grants, and a second time inside the service.
- **CSRF and status codes:** a token-protected action `academic-subject`. A POST that is not allowed answers 403; invalid input and a duplicate code at the same school answer 422.
- **Validation:** name up to 100 characters (UTF-8), code `[A-Z0-9-]{1,10}` upper-cased, existing grade, credits 0–10 with at most two decimals (also a `CHECK` constraint).
- **Audit:** only successful create, update and archive are audited, with before and after values, actor and school. Archive keeps the row.
- **Containment exception:** narrow. `auth_is_scoped_subject_route()` compares the resolved script path with `v2/admin/subjects.php` only, and the page still requires `ROLE_ADMIN`.
- **Migration 028:** two new tables with foreign keys and a clean `down`, separate from legacy subject rows.

Minor, no change needed now:
- an update with no change still writes an audit row;
- an archived code cannot be reused at the same school (unique key). Say so in the help text if that is intended.

## Design deviations from the frozen A-07 frame

See [the comparison](evidence/v2-06-review/A-07-figma-vs-build.png): Figma on the left, Codex's capture on the right.

| ID | Severity | Frame | Build |
|---|---|---|---|
| S-1 | Medium | Filters: "Search subjects" (Name or code), School, Grade. A count line "7 subjects. 1 needs a teacher". Subtitle "<School> · <school year>". | A School select with a "Show subjects" button; no search, no grade filter, no count; a different description line. |
| S-2 | Medium | Columns: Subject (code on a second line), Grade, Teacher, Credits (right-aligned), Status (chip with icon: "In use" / "Needs a teacher"), Actions ("Open"). | Code as its own column, name as a link, status as plain text, no Actions column, credits left-aligned. |
| S-3 | Medium | Every active subject shows "Needs a teacher" because no assignment source exists before V2-08. That states a fact the system does not know. Roadmap rule: missing data says "not available". | Show the teacher column and status as not available (or leave the chip out) until V2-08 provides assignments. |
| S-4 | Low | "Add subject" is the primary button in the page header, top right. | In the toolbar next to the School select. |
| S-5 | Low | The editor and archive confirmation follow the A-07 states in the file (check the add/edit and archive frames). | An inline panel under the table, and `<details>` for archive. Compare with those frames and use the dialog pattern if that is what they show. |
| S-6 | Low | The top bar shows the district context: a school tile, "Baltimore Schools" and "Administrator portal". | The selected school with "School workspace", because `school_label` is passed. **Codex:** pass `school_label => null` for district-level Administrator pages. **Claude (shell owner):** without a school label, the shell shows only "Administrator portal" without the tile and "Baltimore Schools"; I correct that shell state on `v2/claude/05-principal`. |

Responsive: Codex's 390 px capture was not compared in detail. Recheck after S-1 and S-2, because the table pattern changes.

## Not blocking for V2-05

Nothing here blocks the Principal batch. The Principal screens will read assignments only through V2-08 or existing verified services, not through this catalogue.
