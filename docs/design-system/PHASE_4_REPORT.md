# Phase 4 Report: School-Specific Components

**Status:** **Approved on 2026-12-12 (D-034).** The text below is the report as delivered, with the outcome added.
**Owner:** Claude (D-028). Authorized in D-033.
**File:** [Baltimore Schools — Design System](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2), page 08

## Summary

- Phase 4 adds 14 components with 90 variants for attendance, grades, timetable, people and messages. The library now has 83 components and 446 variants.
- All 11 approved screens are still pixel-identical to their baselines. The product file was only read.
- The approved Teacher roster was rebuilt from library parts. It looks the same but is **above the 0.1% limit**, because of icons, the status label and 1 px of padding. This is CR-11, now approved.
- Some designs show things the application cannot do yet. Each is marked as a concept on its board and listed under [Depends on Codex](#depends-on-codex).

## Boards

| Board | Figma | Preview |
|---|---|---|
| 8.1 Attendance mark and roster row | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=117-884) | [png](previews/phase-4/8.1-attendance-mark-and-roster-row.png) |
| 8.2 Attendance workflow | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=117-2035) | [png](previews/phase-4/8.2-attendance-workflow.png) |
| 8.3 Grades and assessment | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=120-4987) | [png](previews/phase-4/8.3-grades-and-assessment.png) |
| 8.4 Timetable and schedule | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=124-6211) | [png](previews/phase-4/8.4-timetable-and-schedule.png) |
| 8.5 People and relationships | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=125-6956) | [png](previews/phase-4/8.5-people-and-relationships.png) |
| 8.6 Messages and notifications | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=125-7864) | [png](previews/phase-4/8.6-messages-and-notifications.png) |
| 8.7 Composition tests | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=128-8053) | [png](previews/phase-4/8.7-composition-tests.png) |
| 12.0 Developer handoff (updated) | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=26-222) | [png](previews/phase-4/12.0-developer-handoff.png) |
| 99.0 Changelog (updated) | [open](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2?node-id=26-447) | [png](previews/phase-4/99.0-changelog.png) |

## Components

| Area | New components (variants) | Built from existing parts |
|---|---|---|
| Attendance | Mark option (20), Attendance mark (16), Roster row (9), Roster header (2), Class picker (2) | Live counts, save bar, save results, Auto-absence, loading, empty and error states |
| Grades | Grade value (4), Score field (6) | Grade table, subject cards, distribution bars, assignment lists |
| Timetable | Lesson block (8), Timetable header (4), Timetable row (1) | Day tabs, conflict alerts, empty and error states |
| School management | Person summary (2), Family link (8) | Class and school details, placement states, link review |
| Communications | Message item (6), Message entry (2) | Inbox, conversation, sending form, delivery results |

The third column needed no new component. Elements, states and tokens for code are in [COMPONENT_API.md](COMPONENT_API.md#education-components).

## Responsive verification

| Width | What changes |
|---|---|
| 1440 and 1280 | Roster, grade table and week timetable are full tables. Compact density makes 28 roster rows 1,728 px high instead of 1,952. |
| 768 | Roster and timetable stay tables, with narrower columns and short day names |
| 390 and 320 | Roster and grade entry become cards, the timetable becomes a day list, and messages use two pages. Nothing scrolls sideways. |

A 28-student roster can be marked at 390 px with 44 px targets and the save bar in view. It needs about 5,400 px of scrolling, so the bar always shows how many students are still unmarked.

## Accessibility findings

| Finding | Result |
|---|---|
| Attendance marks | Selected text is at least 6.1:1 on its tint and option outlines at least 3.3:1. Icon, weight, fill and outline change together. |
| Grades | Bar on track 4.55:1. No grade or letter is shown by colour alone. |
| Keyboard, as specified | One Tab stop per student: 28 stops for 28 students instead of 112 |
| Missing information | "Not graded yet" and "Nothing recorded" replace 0% and empty cells |
| Not proven here | Keyboard use, screen readers, 200% zoom, the sticky save bar and live announcements. They need working code (Codex). |

## Checks

| Check | Result |
|---|---|
| Approved screens | 11 of 11 `IDENTICAL` |
| Teacher roster rebuilt from the library | Above the limit at all three widths. See CR-11. |
| Earlier variables | 376 of 376 unchanged |
| Construction | 9,489 layers on page 08: no colour, text style or spacing without a token, and no text outside its container |
| Token file | 4.0.0. No undefined, duplicate or circular names |
| Statuses | Present, Absent and Late only. Unmarked is a draft. No Excused. |

## Change request

### CR-11: Teacher roster rebuilt from the library

| | |
|---|---|
| Current value | Icons drawn for the Teacher V1 screen; status label without the library chip; phone cards with 11 px padding on the left and 9 px on the right |
| Proposal | Library icons, the library Status chip, and 10 px on both sides of the phone card |
| Reason | One icon family (as in CR-07) and even padding (as in CR-09) |
| Comparison at 1440 | [Approved](previews/phase-4/compositions/cr-11-roster-1440-approved.png), [library](previews/phase-4/compositions/cr-11-roster-1440-library.png). 0.61 to 0.78% of pixels differ, only in the option icons and the status label. |
| Comparison at 768 | [Approved](previews/phase-4/compositions/cr-11-roster-768-approved.png), [library](previews/phase-4/compositions/cr-11-roster-768-library.png). 0.24 to 0.38%, icons only. |
| Comparison at 390 | [Approved](previews/phase-4/compositions/cr-11-roster-390-approved.png), [library](previews/phase-4/compositions/cr-11-roster-390-library.png). 4.42 to 4.54%, because the contents move by 1 px. The card height is the same. |
| Accessibility | No effect |
| Existing designs | None now. The Teacher screens change slightly when they are migrated in Phase 6. |
| Recommendation | Approve, as an exception limited to these three causes |

The 0.1% limit and the approved images are unchanged.

## Decisions

**Outcome (D-034):** P4-1, P4-2 and CR-11 are approved. Grading scales become configurable (G-1). Rooms cannot be double-booked by default, and sharing must be an explicit exception (S-3). Parent messaging with authorized staff is wanted, and student messaging needs safeguards (M-4). The last three are product requirements, not existing features.

| ID | Decision | Recommendation |
|---|---|---|
| P4-1 | Approve Phase 4 and start Phase 5 | Approve |
| CR-11 | Above | Approve |
| P4-2 | Three new sizes with no approved equivalent: timetable period column 112, lesson minimum height 84, score field 112 | Approve |
| G-1 | One grade scale for the school. The application has three: teacher entry ends D at 65, the class summary ends D at 60, and the Principal dashboard counts D and F together below 70. | The school's official scale, from the owner |
| S-3 | May two classes share a room? A room clash only warns today. | Keep it as a warning until decided |
| M-4 | Are parent and student messages a wanted feature? Today the parent page shows samples only. | Decide before that screen is designed in Phase 7 |

G-1, S-3 and M-4 do not block Phase 5.

## Depends on Codex

Found by reading the code on 2026-12-12. Nothing was run against real data.

| ID | Finding | Effect on the design |
|---|---|---|
| **M-5** | **Principal "send message" and "send absence notifications" report success but send and store nothing** | The page must not report success until sending works |
| M-1, UD-06 | Sent history is sample data for teachers, and the totals are always 0 for the Principal | History is a concept |
| M-2, M-3 | Families without a phone number, and a result per family, are not returned | The last check and the result list are concepts |
| G-2 | Teachers grade a fixed list of 8 assignments written into the page | Assignment choice waits |
| G-3 | Grades are saved one student at a time | "Save all" is a concept. Each row keeps its own Save button until then. |
| G-4 | A score above the maximum is accepted by the server | The field shows the error; the server must refuse it |
| S-1 | The student timetable is sample data. The parent page reads real lessons. | Needs the same source |
| S-2 | The Principal sees at most three teacher clashes and no room clashes | Marking clashes in the grid is a concept |
| R-1 | The tested link-review service lists requests without names | A reviewer needs to see who is asking |
| R-2 | After a link is ended, its request still reads "approved" | The page must also check the link |
| Existing | C-01, C-02, C-05 to C-08, CR-08, CD-03, UD-01, UD-02, B1-12, C-04 | Attendance scope, double saving, override, class assignment and child access |

## Next

Phase 5 (patterns and page templates). Scope, acceptance criteria and effort are in [DESIGN_ROADMAP.md](DESIGN_ROADMAP.md).
