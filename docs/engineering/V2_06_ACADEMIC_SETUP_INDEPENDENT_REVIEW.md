# V2-06 academic setup · independent review

**Reviewer:** Claude. **Builder:** Codex. **Reviewed commit:** `03233ba` on `v2/codex/06-academic-setup`, with the handoff in `docs/engineering/V2_06_ACADEMIC_SETUP_REVIEW.md` at that commit. **Date:** 17 December 2026. This was a time-boxed, focused review.

**Verdict:** not ready to integrate. Two findings must be fixed first (R-1 and R-2). R-3 and R-4 need an owner decision. R-5 is a design-conformance gap that Codex already expected.

## What was run

| Check | Result | How |
|---|---|---|
| `tests/cli/academic_setup_test.php` | 18 of 18 passed | Scratch export of `03233ba` against `baltimoreschool_dev`, with the shared fixture lock |
| `tests/cli/academic_subjects_test.php` | 9 of 9 passed | Same |
| Authorization, calendar, grading and audit code | Read in full | `portal/lib/academic_setup.php` and migration 029 |
| `auth.php`, `account_flow.php`, `staff_account.php` and `account-home.php` changes | Read | `git diff eee378c 03233ba` |
| A-05 design conformance | Evidence screenshot compared by eye with the frozen frame 140:2623 | A-03 and A-06 were not compared in this pass |

The findings below come from reading the code, unless a finding says it was reproduced. None were reproduced with a running probe in this pass.

## Confirmed as working

- **District writes:** they need a grant for every school in the district's current scope. A partial grant is denied, and the test covers it. The lock order is the organization first, then the grant rows.
- **School separation:** contact and subject writes outside the actor's school are denied.
- **Overlaps:** school years and terms are checked for overlap.
- **Grading:** approved bands are immutable. A school exception wins over the district version only from its own effective date.
- **Year rollover:** leaves exactly one current year, and the previous year becomes closed and read-only.
- **Audit:** successful writes record the actor, the district and the school.
- **Legacy routes:** the old admin mutation handlers are retired.

## Findings

### R-1 · High · Closed days do not stop attendance

A closure only refuses days that already have a saved revision (`academic_calendar_write`, closed-day branch). Nothing in the attendance services reads `academic_calendar_day`: `attendance_session.php`, `reviewed_intake.php` and `attendance_reporting.php` have no reference to it. As a result:

- verified lessons on a newly closed day stay open, and a teacher can still save attendance for them;
- reviewed intake can add lessons on a closed day;
- reports still expect attendance on closed days;
- a school "open" exception has no effect anywhere.

The roadmap needs this for V2-04, where "closed school day" is a required test, and for V2-08.

**Requested:**
1. Codex owns one read function, for example `academic_day_status(PDO $db, int $schoolId, string $day): 'open'|'closed'|'unknown'`. It should apply the school exception first and then the district closure. It should return `unknown` when no current year covers the day.
2. `write_attendance_revision` and the intake functions refuse a closed day.
3. A closure also refuses days with verified lessons that have no revision yet, or states clearly what happens to those lessons.

I will consume the function in T-02 and T-07 after it is integrated. Until then the Teacher portal shows lessons from the verified service only, and the handoff lists this as a dependency.

### R-2 · High · "Make current" can close a running year on any day

The `year-current` action checks only that the new year begins after the current year ends. It does not compare either year with today. An administrator can make 2027–28 current in December 2026. That closes 2026–27 at once, and the closed year, its classes and its grading become read-only in the middle of the year.

**Requested:** allow the action only when today is on or after the first day of the new year, or after the last day of the current year. Add a test that is refused mid-year. If the owner wants early rollover, record that as a decision first.

### R-3 · Medium · A school grant can rename a verified school

`school-details-save` writes the name, address and website straight into `schooltable`. It needs only a single-school grant and has no evidence reference. The write is audited. However, the school name is an institutional fact from verified records. The handoff itself says establishing a school "requires independently reviewed organizational evidence".

**Requested:** choose one of two options and ask the owner:
- make the name and address read-only verified facts, with only the website and contact editable;
- require an approval reference and keep version history, as is done for grading.

### R-4 · Medium · Approvals have no separation and no reference format

The same administrator can save a grading draft and approve it. The same applies to a school calendar exception. `approval_ref` accepts any text up to 96 characters.

**Requested:**
- Validate the reference format. The attendance corrections in V2-05 use `[A-Za-z0-9._:-]{1,96}`.
- Ask the owner whether a second person must approve. Do not decide it in code.

### R-5 · Medium · Design · A-05 does not match the frozen frame

**Frozen A-05 (140:2623):**
- a list of school years with formatted dates, a term count, status badges and actions;
- a separate year detail page with days without lessons, terms and "Where this is used";
- dialogs for Add school year and Add days without lessons;
- a confirmation dialog for "Make 2027–28 the current year?".

**The build:**
- one long page of stacked forms: Add school year, Add school exception, Add term, Add days without lessons, Make current, and Delete planned year;
- ISO text inputs (`YYYY-MM-DD`) and ISO dates in the tables;
- the destructive "Delete planned year" shown as a primary button.

Codex's handoff already flags the in-page panels.

**Requested:**
- Rebuild A-05 to the frozen list, detail and dialog structure.
- Give Delete the danger style behind a confirmation.
- Use the approved date controls and formatted dates.

A-03 and A-06 were not compared in this pass. Compare them before owner acceptance.

### R-6 · Low · Scoped-staff containment is a route-by-route exception in `auth.php`

`auth_is_scoped_academic_route()` exempts two script paths by `realpath`. On those paths, a denial returns a plain-text "Access denied." instead of the shell's denied state. Every new v2 page under `portal/v2/admin`, `principal` or `teacher` would need another entry in this list. The Principal pages from V2-05 hit the same containment rule, which was reported in the V2-05 handoff.

**Requested:** one rule in `auth.php`, which Codex owns. Routes under `portal/v2/` are outside the legacy containment, and they deny with the shell state. This would also settle the V2-05 and V2-04 pages.

## Not reviewed in this pass

- A-03, A-06 and A-07 visual conformance.
- Behaviour at 390 px.
- Keyboard and screen reader use.
- The migration 030 rollback procedure.

Accessibility conformance is not claimed.
