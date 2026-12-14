# Take Attendance: Design QA of the Preview

**Date:** 2026-12-14. **Reviewer:** Claude. **Reviewed:** `portal/development_preview.php?view=teacher-attendance` at 1440 and 390.

## Result

**Not accepted yet: three corrections are needed.** They are changes to the page markup and CSS, and they need no new design decision. Structure, the 28 students, the counts (21, 2, 2, 3), filling only unmarked rows, and the confirmation before Reset match [T-02](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-13104).

## Correct before release

These are IB-01 to IB-03 in the [implementation backlog](IMPLEMENTATION_BACKLOG.md). They are part of batch V2-04 in the [roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md).

| ID | Finding | Correction |
|---|---|---|
| T1-1 | "No SMS" appears once in the toolbar. The teacher cannot see which student it is about. | Show the label under the name of each student it is about, as in the design (Cato Lindqvist and Remy Duquesne). Required by D-030. |
| T1-2 | The save bar is at the end of the page. On a phone the page is 5,858 px long, so a teacher must scroll past all 28 students to save. | Keep the bar at the bottom of the screen. Add `scroll-padding-bottom`, so that it never covers the row with the focus. |
| T1-3 | On a phone, the search field, Mark all present and Reset are 42 px high | At least 44 px |

## Small differences

T2-1 and T2-2 use the wrong parts, so they are corrected when the screen is built (IB-04). The place of the buttons in T2-3 can wait for Version 3.0.

| ID | Preview | Design |
|---|---|---|
| T2-1 | Present has a calendar icon, Absent a typed "×", Unmarked a circle | Tick, cross and minus from the library. Hide the icon from screen readers, so that "×" is not read aloud. |
| T2-2 | Class and period use the browser's own arrow and font | Select from the library |
| T2-3 | Buttons are to the left; search has no icon and is not full width on a phone | Buttons at the right on desktop; search with icon, full width on a phone |

## Specification corrected

Codex built a save that stores the whole class or nothing, and sends no message. The notes of T-02 now say the same. The message about partly saved marks is removed, and "Change it here" became "Ask the principal to correct a mark". The approved frames did not change.

T-03 still describes messages to families. DR-05 and DR-07 are now decided (D-039). The [screen specifications](SCREEN_SPECIFICATIONS.md#where-newer-rules-replace-a-note) say what applies instead. The frames did not change.

## Not checked

Screen readers, 200% text size, forced colors, other browsers, the widths 1280, 768 and 320, and saving real data.

Pictures: [1440](previews/phase-8/qa/teacher-attendance-1440.png), [390](previews/phase-8/qa/teacher-attendance-390.png), [corrected notes](previews/phase-8/T-02-notes.png)
