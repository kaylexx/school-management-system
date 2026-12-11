# Principal Dashboard visual reference analysis

## Refined V2

The owner has approved Refined V2 as the visual benchmark. The initial handoff is documented in [Design System V1](DESIGN_SYSTEM.md) and the [responsive pilot specification](RESPONSIVE_DESIGN_SPEC.md).

The owner accepted the reference-driven aesthetic. This refinement is ready for final design review. The original and V2 frames sit beside each other on the [reference-driven exploration page](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=16-2).

| Deliverable | Link |
|---|---|
| Principal Dashboard — Refined V2 | [Editable Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52) · [1440 × 960 PNG](visual-exploration/principal-dashboard-refined-v2.png) |
| Side-by-side review | [Comparison PNG](visual-exploration/principal-dashboard-v2-comparison.png) |
| V2 specimens | [Component preview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-305) · [Shared visual foundation](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=16-288) |

V2 uses a 44 px Bricolage page title, a 60 px featured attendance rate and 36 px secondary counts. The upper bento widens the featured and supporting metric columns so the rate and coverage lead the composition while the chart retains a full zero-based axis. A subtle gradient is scoped to the featured metric. Coverage includes the exact recorded and expected counts. The shell adds a framed wordmark, grouped navigation with an aligned active marker, a school context label and a compact account control.

The chart uses rounded bars and full-scale tracks, with a labelled 94% point of emphasis. The daily table right-aligns numbers and uses a labelled Thursday row. The Week in Review panel keeps the lowest day alongside the source records and places the attendance action below the coverage explanation.

The initial V2 full-frame render was compared with Finexy, Tessera and the previous dashboard. A second pass aligned the active icon with its peers, increased wordmark clearance, emphasized the chart's lowest value and restored bottom padding on the specimen board. The final 1× dashboard and specimen renders were inspected. The fixture, navigation scope, and attendance definition remain identical for comparison. Final branding, school authorization, metric definitions, reporting-period behavior, destination readiness and runtime accessibility are pending.

## Initial reference analysis

Both owner-supplied images were inspected visually. [Finexy](references/image%202.png) is the primary composition and surface reference, approximately 70% of the design emphasis. [Tessera](references/image%201.png) contributes the remaining emphasis through navigation and contextual presentation. The screenshot pixel measurements below are approximate.

| Characteristic | Finexy | Tessera | Baltimore Schools translation |
|---|---|---|---|
| Shell and navigation | Rounded application canvas, short horizontal destinations, slim icon rail, compact account control. | Narrow global rail with a grouped text sidebar, main workspace, and contextual side panel. | A single labelled sidebar groups approved principal destinations. The header carries school and account context. No duplicate navigation rail. |
| Grid and hierarchy | Three near-equal upper columns vary internally. One feature card combines nested detail, a second contains a 2 × 2 tile group, and a third houses a chart. The activity table spans two columns below. | A broad work area and a narrower contextual rail. Status strips and paired panels divide the central area by purpose. | Use an asymmetric bento layout. Put the featured rate and nested coverage meter alongside two supporting counts and a daily chart. Place the daily table beside a contextual insight and follow-up panel. |
| Typography | Display greeting around 30 px in the supplied image, prominent 22–28 px numbers and compact supporting labels. | Strong numerical hierarchy with smaller repeated labels and readable, tightly spaced row copy. | Bricolage Grotesque for a 36 px heading, 40 px featured metric, section headings and 28 px secondary metrics. Inter at 14 px for tasks and data, with 12–13 px supporting detail. |
| Spacing and density | Roughly 14–16 px module gaps and compact inner card padding. White space surrounds groups and stays tighter inside data clusters. | Tight navigation rows, clearly separated groups and compact action clusters. | Use a 4/8 px spacing scale with 16 px tile gaps, 20–24 px panel padding and a readable daily table. Keep unsupported feeds and utilities out of the frame. |
| Surfaces, radius and borders | Neutral app canvas, white cards and slightly darker nested surfaces. Outer corners are softer than inner components. | Mostly white workspace with delicate borders, separators and tinted status details. | Use a soft neutral canvas, white cards, 18 px outer corners, 12 px nested surfaces and 10 px controls. Apply a restrained green accent to the featured metric, active navigation, chart and primary action. |
| Charts and numerical context | Chart within a nested panel. Soft guides, bounded bars and a compact legend keep the visualization grouped. | Coloured marks sit beside visible values and labels. Context and ranges stay close to plots. | Use editable rounded bars with a zero baseline for daily percentages. Show exact values and label Thursday as the lowest day. Keep the denominator and a daily table visible. |
| Iconography and controls | Compact outlined utility icons, short secondary controls and one conspicuous primary action. | Consistent small icons sit next to navigation labels. Borders distinguish secondary actions. | Use consistent 16–20 px outline icons with text labels. The report period is a compact secondary control. View attendance is the primary action, conditional on route readiness. |
| Context and activity | Dense activity table with short row labels and explicit status. | Context is organized in a narrow stack beside primary work, with small icon-led items. | Translate this into daily attendance records and an attendance insight, using the approved fictional school, period, and counts. No activity feed is implied. |

## Content and dependencies

The fixture reports 480 of 500 recorded marks as present or late (96%), 20 absent marks and 5 missing marks out of 505 expected. Thursday has the lowest recorded attendance at 94%. The source table shows the same daily values as the chart. School authorization, attendance definitions, reporting period behavior and destination readiness depend on engineering confirmation. [Product foundation](PRODUCT_DESIGN_FOUNDATION.md) · [Comparison fixture](VISUAL_DIRECTION_BRIEFS.md)

## Execution and review

| Deliverable | Reference |
|---|---|
| Principal Dashboard | [Editable Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=16-38) · [1440 × 940 PNG](visual-exploration/reference-driven-principal-dashboard.png) |
| Owner-supplied Finexy and Tessera images | [Figma reference board](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=16-22) |
| Type, colors and surfaces | [Figma visual foundation](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=16-288) |
| Controls, navigation, status, records and charts | [Figma component preview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=16-335) |

The upper bento columns are 368, 184 and 576 px wide, with 16 px gutters. The lower row uses 752 and 392 px columns. The dashboard has named color variables and text styles, Auto Layout, local component instances and native editable bars, chart labels, table text and outline icons. The reference board uses board-sized raster copies of the supplied images.

After inspecting the first render against both references, I lightened the school mark and primary-action icon, added subtle tracks to make the common chart baseline and full scale easier to read, elevated the coverage heading, and adjusted the supporting board spacing. I re-rendered and inspected the dashboard and each board. Figma reported no missing fonts or unstyled dashboard text in the original structural check. The subsequent heading edit uses the loaded Bricolage Grotesque Medium style. Color samples measured 8.81:1 for white on the primary action, 11.62:1 for featured metric text on green, 6.37:1 for secondary text on the canvas, and 3.67:1 for the reporting-period outline on white. These checks cover the design artifact. Interaction, live data, and runtime accessibility are pending.
