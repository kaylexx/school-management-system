# Teacher Attendance pilot specification

**Scope:** Fictional roster, selection, marking, draft and save feedback. The four layouts depict the same unsaved change. [Teacher Attendance page](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-6) · [State board](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-747) · [State PNG](design-system-v1/teacher-attendance-states.png)

North Harbor Middle School, Friday 11 December 2026, Grade 7 Science, Period 2. Avery Quinn starts Present, Jordan Vale Late, Casey Rowan Absent with auto-marked provenance, and Morgan Ellis Unmarked. The illustrated draft changes Morgan to Present. The draft summary is 2 Present, 1 Late, 1 Absent and 0 Unmarked. Unmarked is the absence of a saved mark. A destructive reset to that state is outside the approved contract.

| State | Design behavior |
|---|---|
| Initial selection | Date, class, period. Disable save without a valid loaded roster and draft. Preserve a usable keyboard order. |
| Populated roster | Include student name, current status, record provenance and the contextual mark control. Show Casey's recorded mark as read-only in this concept pending engineering policy. |
| Unsaved draft | Highlight the changed row, update the draft counts and show the save action with the number of unsaved changes. The rule for leaving or changing context with a draft requires agreement. |
| Saving | Show Saving…, prevent duplicates, keep scope and current changes visible, announce progress. |
| Saved | Announce Attendance saved only after the server confirms persistence. Return to clean state. |
| Save error | Preserve the draft and selected context. Show Retry save when the error is recoverable, with the copy in the state specimen. Auth and stale errors need distinct contracts. |
| Empty roster | Show a legitimate zero-result state after a successful response. |
| Loading | Show placeholders and expose a programmatic busy state while loading the selected roster. |
| Unavailable | Keep scope visible and distinguish inaccessible/unavailable data from a valid empty roster. |
| Simulated notification | If the service reports `simulated=true`, announce “Notification simulated. No SMS or email was sent.” Treat this as independent of the attendance save result under D-016. The Morgan-to-Present fixture does not itself imply a delivery attempt. |

On mobile keep labels and record source attached to the student. Each mark is at least 44 px high. An implementation with a persistent bottom save area must reserve its space, respect the device safe area and preserve focus visibility. Use native form grouping and announce persistence separately from notification status. Engineering must confirm roster scoping, period validity, status semantics, duplicate handling, automatic override, stale writes and notification mapping. [Engineering decisions](../engineering/DECISIONS.md) · [Responsive designs](RESPONSIVE_DESIGN_SPEC.md)
