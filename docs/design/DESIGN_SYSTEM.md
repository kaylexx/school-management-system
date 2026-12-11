# Baltimore Schools 2.0 Design System V1

**Expansion in review:** Phases A and B add product-wide foundations in the existing Figma file. The approved pilots and their existing component bindings are preserved. The V1 pilot library below remains available while the broader component library awaits review. [Gap analysis](DESIGN_SYSTEM_GAP_ANALYSIS.md) · [Expanded foundations and handoff](DESIGN_SYSTEM_FOUNDATIONS.md) · [Machine-readable token export](FOUNDATION_TOKENS.json)

**Status:** V1 and the pilot adaptations are for owner review. Principal Dashboard — Refined V2 is the approved visual benchmark. The school mark and name remain provisional. The system lives in the existing Figma file. [Foundations](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=27-109) · [Approved benchmark](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=22-52)

## Foundations

The `BS2 V1 / Primitives` collection holds the extracted values. `BS2 V1 / Semantics` aliases the primitive colors and declares web syntax. Feedback colors extend the palette where the benchmark had no corresponding state. Keep the approved feature gradient confined to the featured attendance card.

| Role | Approved V2 value | Application |
|---|---|---|
| Canvas / surface / nested | `#F4F6F4` / `#FFFFFF` / `#F2F5F2` | Workspace, card, quiet inset |
| Ink / muted / quiet | `#18261F` / `#4C5E54` / `#596A60` | Primary, supporting and subdued text |
| Dividers / control outline | `#E5EBE5` / `#7B897F` | Decorative separators / visible functional boundaries |
| Action / selected | `#175442` / `#DDEDE3` | Primary action and selected navigation |
| Feature / gradient edge | `#153D31` / `#1C6047` | Featured metric and desktop gradient endpoint |
| On feature / supporting | `#F8FCF7` / `#C2DACD` | Text on the featured surface |
| Chart / lowest day / track | `#287355` / `#916426` / `#DEE8E0` | Value, lowest value, full-scale track |
| Warning ink / surface | `#704817` / `#FBF2E3` | Lowest-day and Late context |
| New state extensions | Focus `#245CA0`, error `#9D2F3D` on `#FAE9EC`, info `#334E79` on `#E8EFF8` | Keyboard focus, Absent/errors, advisory/simulated notifications |

| Named style | Font | Size / line height |
|---|---|---|
| Display | Bricolage Grotesque Semibold | 44 / 52 |
| Feature | Bricolage Grotesque Bold | 60 / 64 |
| Metric | Bricolage Grotesque Semibold | 36 / 40 |
| Section / Title | Bricolage Grotesque Semibold / Medium | 22 / 28 and 18 / 24 |
| Body / Strong / Nav | Inter Regular / Semibold / Medium | 14 / 22, 14 / 20, 14 / 20 |
| Label / Small / Caption | Inter Medium / Regular / Regular | 13 / 20, 13 / 20, 12 / 16 |
| Brand | Bricolage Grotesque Semibold | 15 / 20 |

- Spacing primitives are 0, 4, 8, 12, 16, 20, 24, 28, 32, 40, 48 and 64 px. Radius primitives are 4, 8, 10, 12, 14, 18, 24 and 99 px. Use 18 px on cards, 10 px on controls and a pill for status. A 1 px border separates quiet surfaces. The keyboard focus specimen uses a 2 px outline.
- The overlay elevation style uses an 8 px vertical offset, 24 px blur and 12% dark green tint. Base cards rely on surface and border separation. Keep shadow use to transient controls.
- Named grid styles use 12, 12, 8 and 4 columns at the 1440, 1280, 768 and 390 px examples. Use 16 px gutters except 12 px at mobile. The 224 px desktop sidebar sits outside the content grid.
- Use consistent outlined icons at 16–20 px. Decorative icons are hidden from assistive technology. Icon-only triggers need accessible names and at least 44 px touch targets where shown. Pair warning, error and attendance colors with labels or symbols. Use the zero-based chart and exact daily table together.

The responsive designs and library are handoff inputs for review. Publishing a team-wide library and implementing CSS are separate approval gates. [Components](COMPONENT_LIBRARY.md) · [Responsive rules](RESPONSIVE_DESIGN_SPEC.md) · [Design QA](DESIGN_QA_REPORT.md)
