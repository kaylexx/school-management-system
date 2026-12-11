# Design System expansion foundations

**Phase B for owner review.** The approved Principal Dashboard and Teacher Attendance pilots are the visual benchmarks. Foundations and documentation are native Figma assets in the existing file. Component and pattern expansion is pending. [Getting started](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-770) · [Gap analysis](DESIGN_SYSTEM_GAP_ANALYSIS.md)

## Visual index

| Topic | Editable Figma | PNG |
|---|---|---|
| Design system cover and getting started | [Project Overview](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-770) | [Preview](foundations-expansion/getting-started.png) |
| Color | [01 · Color](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-2) | [Preview](foundations-expansion/color.png) |
| Typography | [02 · Typography](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-266) | [Preview](foundations-expansion/typography.png) |
| Spacing and sizing | [03 · Spacing and sizing](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-364) | [Preview](foundations-expansion/spacing-sizing.png) |
| Layout and grids | [04 · Layout and grids](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-440) | [Preview](foundations-expansion/layout-grids.png) |
| Radius, borders and elevation | [05 · Shape and elevation](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-515) | [Preview](foundations-expansion/shape-elevation.png) |
| Iconography | [06 · Iconography](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-564) | [Preview](foundations-expansion/iconography.png) |
| Motion and transitions | [07 · Motion and transitions](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-620) | [Preview](foundations-expansion/motion.png) |
| Accessibility | [08 · Accessibility](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-652) | [Preview](foundations-expansion/accessibility.png) |
| Data visualization | [09 · Data visualization](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-685) | [Preview](foundations-expansion/data-visualization.png) |
| Interface writing | [10 · Interface writing](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=39-742) | [Preview](foundations-expansion/interface-writing.png) |

## Token architecture

| Collection | Count | Rule |
|---|---:|---|
| `BS2 V1 / Primitives` | 132 | Raw ramps and dimensions. Reuse an alias when an approved anchor or another ramp already holds the color. |
| `BS2 V1 / Semantics` | 105 | Name the purpose as `Domain/Role`, for example `Text/Primary` and `Selection/Fill`. Use these in layouts. |
| `BS2 V1 / Component tokens` | 19 | Alias a shared role when a component needs an explicit slot, for example `Button/Primary fill` or `Field/Focus ring`. |

The expansion added 168 variables, 22 native typography styles and three elevation styles. The four existing native grid styles remain available. Existing variables and style IDs remain valid. Prefer canonical slash-delimited paths for new assets. Web names use the `--bs2-` prefix with kebab-case role names. Component families retain the V1 names during review. Apply a consistent `Family / Component` naming and meaningful properties when Phase C is approved.

The [machine-readable export](FOUNDATION_TOKENS.json) was read back from Figma and contains 256 variables, 155 verified alias references, resolved values, Figma IDs, CSS names where available, typography, elevation and grids. The JSON is a versioned handoff snapshot. It is not a compiled stylesheet or an automated sync workflow.

### Foundations in use

- **Color.** Approved anchors are `#175442` for action, `#153D31` for the featured surface, `#F4F6F4` for the canvas, `#FFFFFF` for raised cards and `#18261F` for primary text. Brand, neutral, success, warning, danger and information scales support semantic states. Success reuses the approved green ramp. The additional tones are proposed for new uses. Light mode is the documented scope.
- **Typography.** Bricolage Grotesque Medium, Semibold and Bold cover page titles, headings and metrics. Inter Regular, Medium and Semibold cover body, controls, forms, labels and tables. The expanded type board lists every weight, size, line height and letter spacing. Exact pilot anchors include 44/52 for desktop display, 60/64 for featured metrics and 14/22 for body.
- **Geometry.** Start with a 4 px base and 8 px grouping cadence. Use the 36, 44 and 48 px controls according to density. Aim for a 44 px hit area for repeated touch work. Use 10 px control, 18 px panel and pill radii for the established roles. Dividers use 1 px. Keyboard focus specimens use 2 px.
- **Responsive layout.** The 1440, 1280, 768 and 390 px references use 12, 12, 8 and 4 columns. The content guardrails are 1440 px maximum canvas content and 720 px reading width. Desktop rail is 224 px, the drawer specimen is 288 px. These are design examples. Verify real reflow and breakpoint boundaries after implementation.
- **Motion and icons.** Use 100, 160 and 220 ms for fast, standard and slow visual transitions, and 0 ms for reduced nonessential animation. Treat these durations as proposed. Use 16–24 px outlines with a consistent weight, accessible names for icon-only controls and clear labels for status or destructive actions.
- **Charts and content.** Use labeled series, a zero baseline for bars, explicit numerators and denominators, and equivalent text or table data. Use plain, status-specific language. Preserve the difference between an empty result, unavailable data, record persistence and notification simulation.

## QA and implementation gates

Inspected all ten foundation boards and the cover at export resolution. Corrected the zero-motion display and expanded the chart text equivalent to all five values, then re-rendered both boards. The new foundation boards reported zero missing fonts and zero raster fills. All eight approved pilot renders, including desktop, laptop, tablet and mobile, were byte-identical to their baselines. The existing component definitions were outside the scope of this review and retain their earlier variant QA status.

Approved color pairings remain sampled at 8.81:1 for white on primary green, 6.37:1 for supporting text on canvas, 6.17:1 for danger ink on its tint and 7.20:1 for warning ink on its tint. Focus blue is 6.74:1 against white and 5.56:1 against the selected tint. These samples are static contrast checks. Component behavior, animation, semantics and accessibility require runtime verification.

Figma MCP imposed payload limits. The token mutation and export used separate calls, and the JSON was assembled from native readback. Team library publishing and generated frontend CSS are pending separate approval. The next work is core components in Phase C, then education components and templates after their gates.

[Contracts and unresolved workflow decisions](../engineering/DESIGN_ENGINEERING_CONTRACTS.md) · [Design QA baseline](DESIGN_QA_REPORT.md) · [Pilot component library](COMPONENT_LIBRARY.md)
