# Responsive pilot design specification

Viewport examples below are Figma widths. Full-height PNGs show the complete document and have separate scroll behavior from a real viewport. Final breakpoint boundaries are an implementation proposal. [Design system](DESIGN_SYSTEM.md)

| Width | Principal Dashboard | Teacher Attendance | Rules |
|---|---|---|---|
| **1440** | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52) · [PNG](design-system-v1/principal-1440.png) | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-2) · [PNG](design-system-v1/teacher-attendance-1440.png) | Full sidebar. Preserve approved Principal composition. Teacher roster exposes status and provenance in their own columns. |
| **1280** | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-2) · [PNG](design-system-v1/principal-1280.png) | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-218) · [PNG](design-system-v1/teacher-attendance-1280.png) | Retain 224 px sidebar, compact gutters, and reduce module widths while keeping all chart values and attendance controls. |
| **768** | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-182) · [PNG](design-system-v1/principal-768.png) | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-434) · [PNG](design-system-v1/teacher-attendance-768.png) | Compact header and disclosure navigation. Principal chart spans the content width. Teacher highlights the chosen mark in the control and omits the redundant status column. |
| **390** | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-311) · [PNG](design-system-v1/principal-390.png) | [Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-580) · [PNG](design-system-v1/teacher-attendance-390.png) | One-column reading order, school at top, two-up summary where space permits. Principal table pairs each numerator and denominator in one column. Teacher stacks date/class/period and uses a two-by-two mark group and a full-width save action. |

The proposed shell changes below laptop width. At narrow widths keep drawer and save actions aligned to document order. A drawer close returns focus to its trigger. Test keyboard reachability and 320 CSS px reflow after implementation. Keep chart data and records intact when the grid collapses. Preserve distinguishable focus, status text and a stable reading order.

[Principal reporting states](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=32-438) · [Reporting states PNG](design-system-v1/principal-reporting-states.png) · [Teacher mobile drawer](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=31-913) · [Drawer PNG](design-system-v1/teacher-mobile-drawer.png)
