# Design System V1 and pilot QA

**Status:** Static visual review complete. Runtime behavior, assistive-technology behavior and conformance remain unverified.

## Render and review evidence

- Rendered and inspected Teacher Attendance and Principal Dashboard at 1440, 1280, 768 and 390 px. Reviewed the attendance interaction board, principal reporting board, mobile drawer and foundations. Checked reading order, spacing, target dimensions in the Figma layers, alignment, chart/data parity, numerical emphasis and text overflow. [Frame links and full-resolution exports](RESPONSIVE_DESIGN_SPEC.md)
- Sized expanded frames to contain their entire content. Corrected a loading skeleton that exceeded its card width, gave the tablet insight enough room for wrapped text, clarified the initial and saving states, and added a named close specimen to the drawer. Re-rendered the affected screens and boards and verified all 12 recorded PNG dimensions.
- Preserved the approved Principal V2 after swapping four controls to V1 components. The final 1440 × 960 export is byte-identical to the previously approved PNG.
- Used the named Bricolage Grotesque and Inter styles from V2. Visually verified the focused field specimen, text labels and mark icons, separated save and simulation feedback, and count/percentage consistency in the Principal chart and table.

## Sampled contrast

| Pair | Ratio |
|---|---:|
| White on primary green | 8.81:1 |
| Muted text on canvas | 6.37:1 |
| Focus stroke on white / selected green tint | 6.74:1 / 5.56:1 |
| Error text on error tint | 6.17:1 |
| Warning text on warning tint | 7.20:1 |
| Control outline on white | 3.67:1 |

## Pending engineering and approval

- The owner still needs to approve Design System V1 and the pilot handoff and confirm final branding.
- Confirm school scoping and authorization, attendance reporting definitions and date behavior, and the Principal attendance destination.
- Confirm Teacher roster scoping and date/class/period validity, save outcome mapping, stale-write and retry behavior, and what Unmarked and auto-marked corrections are allowed to do. The designs show read-only auto-marked provenance pending this contract. D-016 governs synthetic notification messaging.
- After Claude confirms guarded synthetic runtime readiness, verify responsive behavior at the four examples and at 320 px, focus visibility and order, drawer close and focus return, form announcements, scroll and sticky-action behavior, reader equivalents for chart data, and the supported save and notification outcomes using Playwright and manual accessibility checks.
- Interaction states are editable design specimens with annotations. They are not wired to live handlers or offered as evidence of runtime operation.

[Design system](DESIGN_SYSTEM.md) · [Attendance specification](TEACHER_ATTENDANCE_SPEC.md) · [Engineering task board](../engineering/TASKS.md)
