# Design System Changelog

The newest entries come first. Proposed changes stay under "Proposed" until the owner approves them.

## Change requests

| ID | Change | Current approved value | Status |
|---|---|---|---|
| CR-01 | Page title 36/44 | Display 44/52 | Pending |
| CR-02 | Sidebar width 240 | 224 | Pending |
| CR-03 | Desktop gutter 24 | 16 | Pending |
| CR-04 | Consolidate overlay shadow colour #17261F into #18261F | Two near-identical values | Pending |
| CR-05 | Compact density (36 / 44 / 16 / 48 / 8 / 16 / 12 / 8), desktop only | Comfortable only | **Approved (D-031)**. The CSS applies it from 1280 px only. |
| CR-06 | Tabular figures on `Number/Default` | Proportional figures | Pending. **Proposal ready:** [board](previews/phase-2/CR-06-tabular-figures-proposal.png), [real rendering](previews/phase-2/CR-06-real-rendering.png). Recommended for `Number/Default` only, not the Metric styles. |
| CR-07 | Icon stroke 1.65 on the 24 px grid | Mixed 1.65, 1.70 and 1.80 | **Approved (D-031)** for the library. Product screens unchanged until migration. Evidence: [v1-usage-census.json](migration/v1-usage-census.json) |
| CR-08 | Mark all present fills only unmarked rows | Legacy overwrites the draft | **Design approved (D-030, D-031)**. Not implemented until Codex confirms it. [Findings](ATTENDANCE_SCOPE_FINDINGS.md) |

### Phase 1 additions, approved in D-031

| ID | Token | Value |
|---|---|---|
| P1-01 | `Surface/Scrim` → `Color/Overlay/Scrim` | #101B15 at 48% |
| P1-02 | `Elevation/Modal` | 0 16 48, #18261F 16% |
| P1-03 | `Elevation/Floating` | 0 −4 16, #18261F 8% |
| P1-04 | `Layout/Card/Min width` | 240 (Desktop XL, Desktop, Tablet), 160 (Mobile). Subject to realistic-content tests in Phase 3. |

## 2.0.0: Phase 2 Core Components and Navigation (2026-12-12, awaiting owner review)

**Added**

- 33 components with 224 variants and 121 properties on pages 03, 04 and 06. See [COMPONENT_API.md](COMPONENT_API.md).
- 70 variables (324 in total): Primitives 24, Semantic 4, Density 1, Component 41. Most carry values already present in the approved designs.
- **New sizes for owner review**, with no equivalent in the approved screens: small and large avatar (24, 44), count badge (20), checkbox and radio (20), switch (40 × 24), textarea minimum (96), tooltip maximum width (280), menu minimum width (200), badge micro padding (2), Compact navigation item (36).
- Boards 3.1 to 3.7, 4.1 to 4.7, 6.1 and the CR-06 proposal. Board 12.0 gained the component-to-code mapping.
- Documents: COMPONENT_API, PHASE_3_PROPOSAL, PUBLISHING, and `previews/phase-2/`.

**Fixed in the token export**

- `--bs2-focus-ring` was declared twice, and the second declaration referred to itself, so the focus ring would not have rendered. The shadow is now `--bs2-focus-ring-style`.
- Compact density did not reach component tokens inside a compact container. They are now declared again there.
- Compact density now applies only from 1280 px.

**Unchanged**

- No approved value changed. All 254 Phase 1 variables keep their values. Pixel regression: 11 of 11 `IDENTICAL`. The product file was read only.

## 1.0.0: Phase 1 Foundations (2026-12-12)

**Added (library `ztCormP5f8byyaVkJV1GZ2`)**

- Variables (254): Primitives 102 (hidden from publishing), Semantic 113, Density 8 × 2 modes (Comfortable, Compact), Layout 12 × 4 modes (Desktop XL, Desktop, Tablet, Mobile), Component 19. Every variable has a description, scopes and WEB code syntax `var(--bs2-*)`.
- Styles: 22 text, 7 effect, 4 grid, 1 paint (`Gradient/Feature`).
- 17 icon components (`Icon/*`) migrated from the V1 geometry.
- Documentation kit (board header, section heading, status badge, guideline, note) and 16 boards: 1.0–1.10b, 2.0, 11.0, 12.0, 99.0.
- Page headers on all 14 pages rebound from literal scaffold colours to variables.
- Additions with no new value: `Text/Link`, `Icon/Subdued`, `Icon/On feature`, `Attendance/Unmarked *`, `Attendance/No SMS *`, `Brand/25` and `Neutral/160` ramp steps, `Label/Strong`, `Body/Supporting`, two layout booleans.
- `docs/design-system/tokens/bs2-tokens.css` and `.json`, `migration/` reports, `previews/phase-1/`.

**Unchanged**

- No approved value changed. Parity: 279 values, 0 mismatches. Pixel regression: 11 of 11 `IDENTICAL`.
- The product file was read only.

## 0.0.1: Phase 0 (2026-12-12)

**Added**

- The library file "Baltimore Schools — Design System" with 14 pages (00 to 12, 99), each with a page header that states its scope and status.
- The file "Baltimore Schools — Explorations" with separate Codex and Claude exploration pages and an archive page.
- `docs/design-system/`: README, Phase 1 plan, Codex handoff, baselines manifest, attendance scope findings, and this changelog.
- `tools/design/png_diff.mjs` for pixel regression.

**Unchanged**

- The product file `jyGwpHE6PT3YMphxNM8x0o`: all pages, the V1 collections and styles, the approved pilots, and the Claude POC page (47:2), which is preserved under D-F.
