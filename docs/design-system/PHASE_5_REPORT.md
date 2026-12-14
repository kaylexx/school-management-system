# Phase 5 Report: Page Templates

**Status:** **Approved (D-035).** Built on 2026-12-12, authorized in D-034. The text below is the report as delivered.
**Owner:** Claude (D-028)
**File:** [Baltimore Schools — Design System](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2), pages 09 and 10

## Summary

- Eleven page templates cover all 47 planned screens. They are shown in 75 frames, made from the approved components.
- Only two components were added: Page header and Page shell. The library now has 85 components and 396 variables.
- The three product decisions in D-034 (grading scales, rooms, messaging) are designed as **proposed requirements**. None of them works in the application today.
- All 11 approved screens are still pixel-identical to their baselines.
- Everything here is a Figma design. Keyboard, screen-reader and zoom behaviour still has to be tested in code.

## Templates

| Template | Examples shown | Figma | Desktop | Mobile |
|---|---|---|---|---|
| 10.1 Dashboard | Teacher and Parent overview | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=139-57) | [1440](previews/phase-5/10.1-dashboard-1440.png) | [390](previews/phase-5/10.1-dashboard-390.png) |
| 10.2 Record list | Students | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=143-3811) | [1440](previews/phase-5/10.2-record-list-1440.png) | [390](previews/phase-5/10.2-record-list-390.png) |
| 10.3 Record detail | One student | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=143-5340) | [1440](previews/phase-5/10.3-record-detail-1440.png) | [390](previews/phase-5/10.3-record-detail-390.png) |
| 10.4 Attendance | Take attendance | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=142-3639) | [1440](previews/phase-5/10.4-attendance-1440.png) | [390](previews/phase-5/10.4-attendance-390.png) |
| 10.5 Timetable | Week, and day on phones | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=142-6039) | [1440](previews/phase-5/10.5-timetable-1440.png) | [390](previews/phase-5/10.5-timetable-390.png) |
| 10.6 Grade entry | One assignment | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=142-7001) | [1440](previews/phase-5/10.6-grade-entry-1440.png) | [390](previews/phase-5/10.6-grade-entry-390.png) |
| 10.7 Academic report | School report | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-12930) | [1440](previews/phase-5/10.7-academic-report-1440.png) | [390](previews/phase-5/10.7-academic-report-390.png) |
| 10.8 Communication | Teacher messages; Parent messages (**proposed**) | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-16427) | [1440](previews/phase-5/10.8-communication-1440.png), [proposed](previews/phase-5/10.8-parent-messages-proposed-1440.png) | [390](previews/phase-5/10.8-communication-390.png) |
| 10.9 Settings and account | Account; Grading scale (**proposed**) | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-18306) | [1440](previews/phase-5/10.9-account-1440.png), [proposed](previews/phase-5/10.9-grading-scale-proposed-1440.png) | [390](previews/phase-5/10.9-account-390.png) |
| 10.10 Authentication | Sign in, registration, email confirmation, recovery | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=147-16483) | [1440](previews/phase-5/10.10-sign-in-1440.png) | [390](previews/phase-5/10.10-sign-in-390.png) |
| 10.11 Page states | Loading, empty, part not available, no access | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=146-20533) | [1440](previews/phase-5/10.11-state-not-available-1440.png) | [390](previews/phase-5/10.11-state-loading-390.png) |

Each section starts with an "About" board: when to use the template, what may change, and what it needs from Codex.

| Board | Figma | Preview |
|---|---|---|
| 9.1 Page anatomy and behaviour | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=149-321) | [png](previews/phase-5/9.1-page-anatomy.png) |
| 9.2 Proposed product requirements | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=149-928) | [png](previews/phase-5/9.2-proposed-requirements.png) |

## Responsive findings

| Width | Layout |
|---|---|
| 1440 | Sidebar 224, margins 28, gaps 16. Main column with a side column where the page needs one. |
| 1280 | Same structure, margins 24 |
| 768 | Menu drawer and 64 px top bar. One or two columns. Tables keep the most important columns. |
| 390 | One column, margins 16, gaps 12. Tables become lists or cards. Primary action under the title. |
| 320 | Same as 390. Nothing scrolls sideways in the frames drawn. |

**Not every page is drawn at every width.** Each template has 1440 and 390. The main examples of 10.1 to 10.9 also have 1280, 768 and 320. Missing widths:

| Template | Not drawn | Why it is low risk |
|---|---|---|
| 10.10 Authentication | 1280. Only Sign in has 768 and 320. | One centred form with the same parts on every page |
| 10.11 Page states | 1280, 768, 320 | Uses the same page shell and state panels |
| Second examples: Parent overview, Parent messages, Grading scale | 1280 and 320; Parent overview also 768 | The main example covers the layout |

This is less than the roadmap asked for (every template at five widths). These widths will be drawn with the real screens in Phase 7, unless you want them now.

## Accessibility findings

| Subject | Result |
|---|---|
| Landmarks, headings, page titles, focus order | Specified on board 9.1 |
| Targets | 44 px on phones and tablets |
| Colour | No status is shown by colour alone. All colours come from pairs whose contrast was checked in earlier phases. |
| Reflow | Verified in Figma at 320 px for the frames listed above |
| Long content | No text runs outside its container |
| **Needs working code** | Keyboard use, focus after saving and moving, screen readers, 200% text, 400% zoom, sticky save bar, live announcements |

## Corrections to earlier work

| Item | Change | Why |
|---|---|---|
| Top bar, Mobile | Height 72 → 64; outlined menu button; 12 px scope text; plain account button | It did not match the four approved phone and tablet screens |
| Page title on phones | Templates use 36/40. The 32/40 style is for signed-out pages and very narrow screens. | The approved 390 px screens use 36/40 |
| Tokens | Added `--bs2-size-top-bar-small` and `--bs2-component-top-bar-height-small` (64 px) | For the corrected top bar |

Known small difference: the library avatar is 34 px and the approved phone screens use 36. It is on the Phase 6 list.

## Checks

| Check | Result |
|---|---|
| Approved screens | 11 of 11 `IDENTICAL` |
| Earlier variables | 394 of 394 unchanged; 2 added |
| Construction | 13,152 layers on pages 09 and 10: no colour, text style or gap without a token |
| Token file | 5.0.0: no undefined, duplicate or circular names |

## Proposed requirements (D-034)

| Subject | Design | Needed before building |
|---|---|---|
| Grading scales | One approved scale for each school and year. Letters are hidden until a scale is approved. | Who proposes and approves; what happens to existing grades (G-1) |
| Rooms | The second booking is refused. Sharing needs a reason, an end date and approval by another person. | Who may approve (S-3) |
| Parent messages | Always about one child, only to staff who work with that child, with a way to report a concern | Retention, access and oversight rules (M-4) |
| Student messages | Off by default. Own teachers only, about school work. No student-to-student messages. | Safeguarding policy and your decision on the first release (M-4) |

Codex has to confirm that these can be built safely. Until then, every screen that shows them says "Proposed".

## For Codex

| Item | Finding |
|---|---|
| M-5: false success messages | Codex has recorded and corrected these as ENG-NOTIFY-01 and ENG-NOTIFY-02 ([defects](../engineering/ENGINEERING_DEFECTS.md)). The actions now say they are unavailable. Design has not tested this. Real sending is still open. |
| Password length | Parent registration accepts 6 characters. Staff recovery needs 8 to 72. The design shows one rule, so please choose one. |
| Recovery for families | Only staff can recover an account. Parents and students have no route. |
| Partial saving | Attendance saving does not return a result for each student. The design needs it to show which rows failed. |
| Principal dashboard | [Design QA](PRINCIPAL_DASHBOARD_DESIGN_QA.md): 3 P1 and 9 P2 items |

## Next

Phase 6, after your review and after the library is published. See [migration readiness](migration/PHASE_6_READINESS.md).
