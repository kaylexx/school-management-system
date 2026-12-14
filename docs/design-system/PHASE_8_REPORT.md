# Phase 8 Report: Public Website, Administrator Setup and Closure

**Date:** 2026-12-14. **Owner:** Claude. **For:** the project owner.

## Result

**Phase 8 is closed, and so is the Version 2.0 design assignment.** On 2026-12-14 the owner approved the 47 product screens (D-036), then the public website and the Administrator setup (D-037). All 56 screens are approved and frozen. This is acceptance of the design. It does not mean that the screens are built, tested in use or ready for production.

| Deliverable | Where |
|---|---|
| Final engineering handoff with the implementation matrix | [V2_FINAL_HANDOFF.md](V2_FINAL_HANDOFF.md) |
| Text, actions and states of all screens | [SCREEN_SPECIFICATIONS.md](SCREEN_SPECIFICATIONS.md) |
| Open decisions | [DECISION_REGISTER.md](DECISION_REGISTER.md) |
| Ideas for the next version | [V3_DESIGN_BACKLOG.md](V3_DESIGN_BACKLOG.md) |
| Principal dashboard, final QA | [PRINCIPAL_DASHBOARD_DESIGN_QA.md](PRINCIPAL_DASHBOARD_DESIGN_QA.md) |
| Take attendance, QA of the preview | [TEACHER_ATTENDANCE_DESIGN_QA.md](TEACHER_ATTENDANCE_DESIGN_QA.md) |
| Figma index | [Page 12](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=147-2) |

## Public website

[Open in Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-11)

| Page | Sizes | Preview |
|---|---|---|
| [W-01 Homepage](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-973) | 1440, 1280, 768, 390, 320, menu | [Desktop](previews/phase-8/W-01-1440.jpg), [tablet](previews/phase-8/W-01-768.jpg), [phone](previews/phase-8/W-01-390.jpg) |
| [W-02 Help and contact](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2781) | 1440, 390 | [png](previews/phase-8/W-02.png) |
| [W-03 Privacy notice](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3243) | 1440, 390 | [png](previews/phase-8/W-03.png) |
| [W-04 Terms of use](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3549) | 1440, 390 | [png](previews/phase-8/W-04.png) |
| [W-05 Accessibility](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3853) | 1440, 390 | [png](previews/phase-8/W-05.png) |
| [W-06 Page not found](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-4139) | 1440, 390 | [png](previews/phase-8/W-06.png) |

### What was taken from the reference

The owner's reference is a school website with a strong photo layout. Its structure was adapted. Its logo, text and photos were not used.

| In the reference | In Baltimore Schools |
|---|---|
| Menu on top of a large photo | Same, with our header and a sign-in button |
| Three solid cards that overlap the photo | School offices, teachers, and parents and students |
| Two columns with photos at different heights | About: everyone works from the same record |
| Dark band with three cards | Attendance, assignments and grades, family access |
| Photo to the edge of the page | Choose the right account |
| Portraits with white captions | The four groups who use the system |
| Photo across the page with a card | Your school stays in charge |
| Questions with the first one open | Five common questions |
| Card in the middle of a photo, then the footer | Sign in, then the footer |

Left out: a video button (there is no video) and arrows between cards (all cards fit).

### What is true today

The homepage has no numbers, awards, partners, quotes or staff names, because none were supplied. The notes of W-01 list every statement and what must work before it is published. For example, "families see the same word" needs decision DR-09.

### To replace before production

| Temporary | Replace with |
|---|---|
| [9 photos](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-212) made by AI. The people do not exist. | Own photos with permission |
| Phone 555-0100, office@example.test, office hours | Real contact details |
| Draft text in W-03, W-04 and W-05, with gaps in brackets | Text checked by a lawyer or the district |

## Administrator setup

| Old page | Result | Reason |
|---|---|---|
| Sessions | **Designed:** [A-05 School years](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-2623) ([png](previews/phase-8/A-05.png)) | Attendance, grades and reports need dates. Today the year is fixed text in the code. |
| Levels | **Designed:** [A-06 Grades and classes](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-5047) ([png](previews/phase-8/A-06.png)) | A class needs a school, grade and year |
| Courses | **Designed:** [A-07 Subjects](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6952) ([png](previews/phase-8/A-07.png)) | Lessons and grades need a subject for each school |
| Departments | Version 3.0 | No screen uses them |
| Program types | Version 3.0 | No screen uses them |
| Textbooks | Version 3.0 | No screen uses them, and file uploads are closed |
| Course of study | Stop using it | Belongs to a college system. Subjects covers what a school needs. |

Each screen has its purpose, users, data, rules, limits, states and dependencies in Figma. All three need new or extended data storage, and DR-10 and DR-11 are open.

## Design audit

Checked by script in all 56 sections of the portal, sign-in and public pages of the product file, about 27,600 layers.

| Check | Result |
|---|---|
| Links to library components | None broken |
| Colors without a variable | None |
| Missing fonts, or other fonts than Bricolage Grotesque and Inter | None |
| Text smaller than 12 px | None |
| Overlapping sections | None |
| "Excused" as a status, or real email addresses | None |
| Local components | Only the 10 parts of the public website |
| White text on photos | Lowest contrast measured 5.6:1, needed 4.5:1 |
| The 11 approved original screens | All `IDENTICAL` to their baselines, checked again after the last change |
| Notes against the new engineering rules | **Corrected:** the notes of T-02 described partly saved marks and a message to families |
| Sidebar, selected item | Right weight, but no linked text style. Moved to the backlog (V3-31). |

The 47 approved screens did not change. Only the notes beside T-02 did.

## Limits

- Nothing here is built. Keyboard, screen readers, zoom and other browsers still need tests in code.
- The supporting pages are drawn at 1440 and 390. Their layout at other widths is described.
- The old Administrator screens do not show the new menu group yet.
- The public website parts stay in the product file, not in the published library. Their build rules are in the [public website specification](PUBLIC_WEBSITE_SPEC.md).

## After closing

| Topic | Where |
|---|---|
| What was accepted | [V2_DESIGN_ACCEPTANCE.md](V2_DESIGN_ACCEPTANCE.md) |
| Work left for building, tests and content | [IMPLEMENTATION_BACKLOG.md](IMPLEMENTATION_BACKLOG.md) |
| Open decisions, starting with who builds (DR-01) | [DECISION_REGISTER.md](DECISION_REGISTER.md) |

The implementation is on hold until the owner assigns it. The visual review PDFs requested earlier are no longer needed.
