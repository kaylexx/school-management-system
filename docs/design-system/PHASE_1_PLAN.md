# Phase 1 Plan: Foundations

**Status:** Approved (D-029) and **delivered 2026-12-12**; awaiting owner review at the Phase 1 checkpoint. See [Phase 1 outcome](#phase-1-outcome-2026-12-12) for what was built and where it differs from this plan.
**Owner:** Claude, Lead Design System Architect (D-B).
**Target file:** Baltimore Schools — Design System (`ztCormP5f8byyaVkJV1GZ2`), pages `01 — Foundations` and `02 — Iconography`.
**Source of truth for values:** the approved **BS2 V1** collections and styles in the product file (`jyGwpHE6PT3YMphxNM8x0o`). The Claude POC values are **not** the source; where the POC differed, it was exploratory.

This plan covers foundations only. It does not include components (Phase 2 onwards).

## Phase 1 outcome (2026-12-12)

The plan below is kept as approved. These are the differences between it and what was built:

| Topic | Plan | Built | Why |
|---|---|---|---|
| Semantic names | Short role names in places (`Chart/Expected`) | V1 sentence-case role names throughout (`Surface/Canvas`, `Chart/Expected span`, `Text/On feature secondary`) | The product file's V1 Semantics collection already has complete role names; mirroring them makes Phase 6 rebinding one-to-one. |
| New neutral step for #DDE7E0 | `Neutral/125` | `Neutral/160` | #DDE7E0 is one unit *darker* than Neutral/150 (#DEE8E0), so it sorts after 150. |
| Layout mode names | Desktop / Laptop / Tablet / Mobile | Desktop XL (1440) / Desktop (1280) / Tablet (768) / Mobile (390) | Names describe the frame width rather than a device. 320 px is a reflow check on the Mobile mode. |
| Overlay legacy shadow | `Shadow/Overlay-legacy` | Effect style `Elevation/Overlay legacy` | Effects are styles, not variables. Marked deprecated (CR-04). |
| Layout booleans | — | `Layout/Sidebar/Visible`, `Layout/Navigation/Menu button visible` (additions) | Lets one frame switch sidebar and menu button by mode. |
| Card minimum width | — | `Layout/Card/Min width` 240 / 160 (proposed, P1-04) | Wrapping metric rows reflow 4 → 2 → 1 without separate layouts. |
| Proposed effects and scrim | Modal elevation and scrim mentioned for Phase 3 | `Elevation/Modal` (P1-02), `Elevation/Floating` (P1-03), `Surface/Scrim` (P1-01), all marked PROPOSED | Needed by the attendance save bar and drawer specs; kept visibly separate from approved values. |

**Results:** 254 variables in 5 collections, 22 text styles, 7 effect styles, 4 grid styles, 1 paint style, 17 icon components, a 5-component documentation kit and 16 boards. Value parity: 279 V1 and approved-exploration values checked, 0 mismatches, 0 unmapped ([migration/parity-2026-12-12.json](migration/parity-2026-12-12.json)). Pixel regression: 11 of 11 baselines `IDENTICAL` ([BASELINES.md](BASELINES.md#phase-1-check-2026-12-12)). Previews: [previews/phase-1/](previews/phase-1/).

---

## 1. Goals and non-goals

**Goals**

1. Rebuild the foundations in the library file as a clean variable architecture. The structure is primitive → semantic → mode-aware, with WEB code syntax.
2. **Preserve every approved V1 value exactly** (refinement 9). The library at the end of Phase 1 must be able to reproduce the approved pilots pixel for pixel once Phase 6 rebinds them.
3. Name tokens so that the same names work in Figma, in CSS (`--bs2-*`) and in documentation.
4. Document every foundation on a board that follows the template in §8.
5. Produce a **V1 → library mapping table**. This is the migration contract that Phase 6 uses to rebind the product file.

**Non-goals in Phase 1**

- No visual changes. The POC's proposals are logged as change requests (§4.4), not applied. These include a 36 px page title, a 240 px sidebar, a 24 px gutter and Green/50 #F2F8F4 on featured cards.
- No dark mode. The collection structure allows a second colour mode later, but no values are defined.
- No changes to the product file. V1 collections remain in place and keep driving the approved pilots until Phase 6.
- No components, beyond the icon components in §7.

---

## 2. What the approved pilots actually use (census, 2026-12-12)

This is a read-only census of the 11 approved frames and the V1 component sets. It decides what must exist from day one.

| Source | Distinct variables used | Notes |
|---|---|---|
| BS2 V1 / Semantics | 27 | `ink` ×640, `muted` ×600, `surface` ×536, `line` ×372, `control` ×222 … |
| BS2 V1 / Primitives | 14 | Spacing 0/4/8/12/16/24/28 and Radius 4/8/10/12/14/18/99 |
| Reference exploration / Color | 18 | **The approved Principal V2 still binds exploration variables** |
| Reference exploration / V2 accents | 3 | `Chart/Track`, `Feature/Gradient edge`, `Navigation/Group surface` |

**Text styles.** 12 BS2 V1 styles are used, plus 18 "Reference exploration" styles: Page title, Featured metric, Chart value, Records value, and others.

**Unbound paints.** 279 unbound strokes and 2 unbound solid fills. No raster images.

**Consequences**

- The approved V2 identity is not fully expressed in BS2 V1. Part of it lives in exploration variables and styles. Phase 1 must **capture those values as well**, so the library can represent V2 without depending on exploration collections. Each one becomes either an alias of an existing value or a new, named semantic token.
- There are 279 hard-coded strokes. Phase 6 rebinding must handle them, mostly as `Border/Subtle` (#E5EBE5). The parity script in §9.2 records the colour of each one before migration.
- The full list is kept in `docs/design-system/migration/v1-usage-census.json`. It is generated during Phase 1 by re-running the census script, so it is not hand-maintained.

---

## 3. Collections and modes

| # | Collection | Modes | Scope | Contents |
|---|---|---|---|---|
| 1 | **Primitives** | `Value` | Hidden from publishing (`hiddenFromPublishing = true`) | Raw colour ramps, spacing, radius, size, stroke, motion and font values. Never applied directly to layers. |
| 2 | **Semantic** | `Light` | Published | Role-based colour and dimension aliases (`Text/Primary`, `Surface/Raised`, `Border/Subtle`, `Space/Inset/M` …). Every value is an alias of a primitive. |
| 3 | **Density** | `Comfortable` (default), `Compact` | Published | Control heights, table row heights, cell padding, list gaps. The Compact values are new. They are only used by the refined pilot (D-D step 2) and need owner approval. |
| 4 | **Layout** | `Desktop-XL` (1440), `Desktop` (1280), `Tablet` (768), `Mobile` (390) | Published | Grid columns, gutters, page offsets, sidebar width and type-scale overrides for page titles. |
| 5 | **Component** | `Value` | Published, used sparingly | Only where a component needs a value that no semantic role expresses. Examples: `Sidebar/Width`, `Metric/Featured/Gradient-end`. Each one needs a written justification (refinement 10: do not optimise for counts). |

**Why five collections, not one per family.** Modes are per collection. Density and Layout must switch independently of each other and of colour. Putting colour, density and layout in one collection would force every mode combination to be defined by hand.

**Why `Light` is a mode name rather than "Default".** It reserves the slot for a future `Dark` mode without renaming. No dark values are defined in Phase 1.

**Four layout modes, not three.** The V1 grids for 1440 and 1280 differ only in page offset (28 vs 24). A separate `Desktop-XL` mode costs one column of values and avoids special-casing the offset in templates.

### 3.1 Scoping

Every variable gets explicit `scopes`, so pickers show only relevant tokens.

- Text colours → `TEXT_FILL`
- Surfaces → `FRAME_FILL`, `SHAPE_FILL`
- Borders → `STROKE_COLOR`
- Spacing → `GAP`, `WIDTH_HEIGHT` (for spacers only)
- Radius → `CORNER_RADIUS`
- Primitives → `[]`, hidden from all pickers

### 3.2 Code syntax

Set `WEB` syntax on every published variable with `setVariableCodeSyntax('WEB', 'var(--bs2-…)')`. Note: `codeSyntax` is read-only and must be set through that method. Primitives get syntax too, so developers can trace aliases.

---

## 4. Naming

### 4.1 Rules

- Figma path separator `/`, Title Case segments: `Text/Primary`, `Surface/Raised`, `Space/Inset/M`.
- CSS: `--bs2-` + kebab-case path: `--bs2-text-primary`, `--bs2-surface-raised`, `--bs2-space-inset-m`.
- The prefix is `bs2`, never `bs`, to avoid Bootstrap 5's `--bs-*`.
- Primitive ramps use numeric steps (`Brand/600`); semantic tokens use roles (`Action/Primary`). Semantic names never contain a hue or a step number.
- State suffixes are fixed: `/Hover`, `/Pressed`, `/Disabled`, `/Focus`, `/Selected`.
- No abbreviations except `M`, `S`, `L`, `XL` for sizes.

### 4.2 Primitive families (exact V1 values)

**Brand (green)**

| Step | Value |
|---|---|
| 50 | #F0F7F2 |
| 100 | #DDEDE3 |
| 200 | #C2DACD |
| 300 | #A0C9B4 |
| 400 | #6BAC90 |
| 500 | #3C886A |
| 600 | #287355 |
| 700 | #1C6047 |
| 800 | #175442 |
| 900 | #153D31 |
| 950 | #0D2D24 |

**Neutral**

| Step | Value |
|---|---|
| 0 | #FFFFFF |
| 25 | #F8FAF8 |
| 50 | #F4F6F4 |
| 75 | #F2F5F2 |
| 100 | #E5EBE5 |
| 150 | #DEE8E0 |
| 200 | #D0DBD3 |
| 300 | #B6C4BA |
| 400 | #98A89E |
| 500 | #7B897F |
| 600 | #596A60 |
| 700 | #4C5E54 |
| 800 | #34453B |
| 900 | #18261F |
| 950 | #101B15 |

**Warning**

| Step | Value |
|---|---|
| 50 | #FBF2E3 |
| 100 | #F3E3C5 |
| 300 | #DEBE83 |
| 500 | #BC8A41 |
| 650 | #916426 |
| 800 | #704817 |
| 900 | #4E2E10 |

**Danger**

| Step | Value |
|---|---|
| 50 | #FFF5F6 |
| 100 | #FAE9EC |
| 300 | #EAB4BE |
| 500 | #C55D70 |
| 700 | #9D2F3D |
| 800 | #7E2130 |
| 900 | #581722 |

**Information**

| Step | Value |
|---|---|
| 50 | #F4F7FB |
| 100 | #E8EFF8 |
| 300 | #BCD0E9 |
| 500 | #6D95C4 |
| 650 | #245CA0 |
| 750 | #334E79 |
| 900 | #1C3457 |

**Success.** Not a separate ramp. Success semantics alias Brand, as in V1.

**Values used by the pilots but missing from the V1 ramps.** These come from the exploration collections and V1 flat names.

| Value | Where it is used | Plan |
|---|---|---|
| #DDE7E0 | `Chart/Expected span` | Add `Neutral/160` (built as 160, one unit darker than 150) |
| #1C6047 | `Feature/Gradient edge` | Already `Brand/700`: alias |
| #DEE8E0 | `Chart/Track` | Already `Neutral/150`: alias |
| #F8FCF7 | `onFeature` | Add `Brand/25`. Do **not** substitute Brand/50 (#F0F7F2). |
| #17261F | V1 Overlay shadow colour | Differs from `Neutral/900` #18261F by one unit. Keep as a separate effect value, `Elevation/Overlay legacy` (effect style), until the owner accepts consolidation (change request CR-04). |

Any further values found when the census is re-run are added the same way, never rounded to a nearby step.

**Dimensions (exact V1)**

| Family | Values |
|---|---|
| Spacing | 0, 4, 8, 12, 16, 20, 24, 28, 32, 40, 48, 64 |
| Radius | 4, 8, 10, 12, 14, 18, 24, 99 (pill) |
| Size/Control | S 36, M 44, L 48 |
| Size/Icon | S 16, M 18, L 20, XL 24 |
| Size/Target | Minimum 24, Preferred 44 |
| Width | Sidebar 224, Drawer 288, Content max 1440, Reading max 720 |
| Stroke | Subtle 1, Focus 2 |
| Motion (ms) | Fast 100, Base 160, Slow 220, Reduced 0 |
| Viewport | 390, 768, 1280, 1440 |

### 4.3 Semantic layer (V1 flat name → library role)

This is the core of the migration mapping. Every V1 flat name maps to exactly one library role, and every role aliases a primitive whose value equals the V1 value.

| V1 flat name | V1 value | Library semantic | Aliases primitive |
|---|---|---|---|
| canvas | #F4F6F4 | `Surface/Canvas` | Neutral/50 |
| surface | #FFFFFF | `Surface/Raised` | Neutral/0 |
| nested | #F2F5F2 | `Surface/Nested` | Neutral/75 |
| Navigation/Group surface | #F8FAF8 | `Surface/Navigation` | Neutral/25 |
| ink | #18261F | `Text/Primary` | Neutral/900 |
| muted | #4C5E54 | `Text/Secondary` | Neutral/700 |
| quiet | #596A60 | `Text/Tertiary` | Neutral/600 |
| line | #E5EBE5 | `Border/Subtle` | Neutral/100 |
| grid | #E5EBE5 | `Chart/Gridline` | Neutral/100 |
| control | #7B897F | `Border/Control` | Neutral/500 |
| action | #175442 | `Action/Primary` | Brand/800 |
| highlight | #DDEDE3 | `Surface/Selected` | Brand/100 |
| feature | #153D31 | `Surface/Feature` | Brand/900 |
| Feature/Gradient edge | #1C6047 | `Surface/Feature-Edge` | Brand/700 |
| onFeature | #F8FCF7 | `Text/On-Feature` | Brand/25 (new step) |
| featureMuted | #C2DACD | `Text/On-Feature-Muted` | Brand/200 |
| chart | #287355 | `Chart/Series-Primary` | Brand/600 |
| chartLow | #916426 | `Chart/Series-Low` | Warning/650 |
| chartFocus | #916426 | `Chart/Focus` | Warning/650 |
| Chart/Track | #DEE8E0 | `Chart/Track` | Neutral/150 |
| Chart/Expected span | #DDE7E0 | `Chart/Expected span` | Neutral/160 (new step) |
| success | #175442 | `Status/Success/Text` | Brand/800 |
| successBg | #DDEDE3 | `Status/Success/Surface` | Brand/100 |
| warnInk | #704817 | `Status/Warning/Text` | Warning/800 |
| warnBg | #FBF2E3 | `Status/Warning/Surface` | Warning/50 |
| danger | #9D2F3D | `Status/Danger/Text` | Danger/700 |
| dangerBg | #FAE9EC | `Status/Danger/Surface` | Danger/100 |
| info | #334E79 | `Status/Info/Text` | Information/750 |
| infoBg | #E8EFF8 | `Status/Info/Surface` | Information/100 |
| focus | #245CA0 | `Border/Focus` | Information/650 |
| disabled | #596A60 | `Text/Disabled` | Neutral/600 |
| disabledBg | #E5EBE5 | `Surface/Disabled` | Neutral/100 |

**Additional roles.** These have no V1 flat name but are needed by components. Each is an alias, never a new value.

- `Action/Primary/Hover`: Brand/900
- `Action/Primary/Pressed`: Brand/950
- `Text/On-Action`: Neutral/0
- `Text/Link`: Brand/800
- `Border/Strong`: Neutral/200
- `Status/Neutral/Surface`: Neutral/75
- `Status/Neutral/Text`: Neutral/700

If a hover value turns out to need a new colour, it becomes a change request, not a silent addition.

**Exploration variables used by the approved Principal V2.** These are 18 Color and 3 accent variables. The plan maps each one by **value** onto the table above. The census script reports every exploration-variable usage, together with its resolved value and the library role it will rebind to. Any exploration value that matches no V1 value is listed for owner review, not absorbed.

**Contrast check (verified in the POC audit, to be re-run by script).** `Text/Primary`, `Text/Secondary` and `Text/Tertiary` on `Surface/Canvas`, `Surface/Raised` and `Surface/Nested` must reach ≥ 4.5:1. Status text on its own surface must also reach ≥ 4.5:1. `Border/Control` on `Surface/Raised` must reach ≥ 3:1 for non-text UI. Results go on the Foundations board and in `11 — Accessibility`.

### 4.4 Change requests raised but not applied

These are logged in `CHANGELOG.md` under "Proposed". Each needs separate owner approval (D-D: typography, chart and aesthetic changes are reviewed separately).

| ID | Proposal | Current V1 |
|---|---|---|
| CR-01 | Page title 36/44 | Display 44/52 |
| CR-02 | Sidebar 240 | 224 |
| CR-03 | Desktop gutter 24 | 16 |
| CR-04 | Consolidate shadow colour #17261F into #18261F | Two values |
| CR-05 | Compact density values (§5.2) | None |
| CR-06 | Tabular figures as default on numeric styles | Not set |

CR-06 is low risk and listed in D-D. It still needs approval because it changes rendered glyph widths.

---

## 5. Typography, spacing, density and layout

### 5.1 Typography roles

These start from the exact V1 and Foundations styles. Refinement 8 applies: the starting set is not a maximum. Roles are added when a component needs one, with a description.

| Library style | Font | Size/Line | V1 source |
|---|---|---|---|
| `Display/Page` | Bricolage Grotesque SemiBold | 44/52 | BS2 V1 / Display |
| `Display/Page-Compact` | Bricolage SemiBold | 36/40 | Foundations / Page compact |
| `Display/Page-Mobile` | Bricolage SemiBold | 32/40 | Foundations / Page mobile |
| `Display/Feature` | Bricolage Bold | 60/64 | V1 / Feature |
| `Metric/Default` | Bricolage SemiBold | 36/40 | V1 / Metric |
| `Metric/Insight` | Bricolage SemiBold | 34/38 | Foundations |
| `Metric/Compact` | Bricolage SemiBold | 28/36 | Foundations |
| `Heading/Section` | Bricolage SemiBold | 22/28 | V1 / Section |
| `Heading/Title` | Bricolage Medium | 18/24 | V1 / Title |
| `Body/Default` | Inter Regular | 14/22 | V1 / Body |
| `Body/Large` | Inter Regular | 16/24 | Foundations |
| `Body/Strong` | Inter Semi Bold | 14/20 | V1 / Strong |
| `Body/Small` | Inter Regular | 13/20 | V1 / Small |
| `Label/Default` | Inter Medium | 13/20 | V1 / Label |
| `Label/Status` | Inter Medium | 13/20 | Foundations / Support/Status |
| `Label/Helper` | Inter Regular | 13/20 | Foundations / Support/Helper |
| `Caption/Default` | Inter Regular | 12/16 | V1 / Caption |
| `Action/Button` | Inter Semi Bold | 14/20 | Foundations |
| `Navigation/Item` | Inter Medium | 14/20 | V1 / Nav |
| `Navigation/Group` | Inter Semi Bold | 12/16 | Foundations |
| `Table/Cell` | Inter Regular | 14/22 | Foundations |
| `Table/Number` | Inter Semi Bold | 14/20 | Foundations |
| `Brand/Wordmark` | Bricolage SemiBold | 15/20 | V1 / Brand |

**Exploration text styles used by the approved pilots.** These are Page title, Featured metric, Chart value, Records value, Secondary metric, Lowest day metric, Supporting copy and others. Before any library style is created, each one is read (font, size, line height, letter spacing). Each is then matched to a library style with **identical** properties. Where no match exists, a new named style is added; for example `Metric/Chart-Value` may be needed. The goal is that the approved Principal V2 can be rebound without one changed glyph.

**Letter spacing and font features.** These are copied from V1 per style. Tabular figures follow CR-06.

**Font names in the Plugin API.** Bricolage uses the style "SemiBold"; Inter uses "Semi Bold". Phase 1 scripts handle both.

**Responsive type.** Page titles switch through Layout mode by using separate styles (`Display/Page`, `Page-Compact`, `Page-Mobile`) chosen by the template. Figma text styles cannot be mode-bound for size on every plan, so there is a variable fallback: `Type/Page/Size` and `Type/Page/Line` in the Layout collection, bound to the font size and line height fields. Phase 1 tests whether binding text-style size to variables works on the Website plan. If it does not, the separate-style approach is used and documented.

### 5.2 Spacing and sizing

- **Semantic spacing:**
  - `Space/Inset/XS` 4, `S` 8, `M` 12, `L` 16, `XL` 24, `2XL` 28
  - `Space/Stack/XS` 4 … `XL` 24
  - `Space/Inline/XS` 4 … `L` 16
  - `Space/Section` 24 and 32

  All aliases of Spacing primitives. The 28 value is preserved because the pilots use it.
- **Radius roles:**
  - `Radius/Control` 10 (most used, ×728)
  - `Radius/Small` 8
  - `Radius/Card` 14
  - `Radius/Card-Large` 18
  - `Radius/Panel` 12
  - `Radius/Badge` 99
  - `Radius/Tiny` 4
  - `Radius/Sheet` 24

  The final role names are confirmed against usage in the census (which node types use which radius).
- **Density (Comfortable = V1 values; Compact = CR-05, pending):**

  | Variable | Comfortable | Compact (proposed) |
  |---|---|---|
  | `Control/Height` | 44 | 36 |
  | `Table/Row-Height` | from the V1 table (measured in Phase 1) | −8 |
  | `Table/Cell-Padding-X` | 12 | 8 |
  | `List/Gap` | 12 | 8 |

  Compact is not used by any baseline frame.

### 5.3 Layout specification (exact V1 grid styles)

| Mode | Viewport | Columns | Gutter | Page offset | Sidebar | Notes |
|---|---|---|---|---|---|---|
| Desktop-XL | 1440 | 12 | 16 | 28 | 224 persistent | V1 1440 grid |
| Desktop | 1280 | 12 | 16 | 24 | 224 persistent | V1 1280 grid |
| Tablet | 768 | 8 | 16 | 24 | Drawer 288 (overlay) | V1 768 grid |
| Mobile | 390 | 4 | 12 | 16 | Drawer 288 (overlay) | V1 390 grid |

- Layout grids are recreated as grid styles named `Layout/Desktop-XL` and so on. Gutters and offsets are bound to Layout variables where the plan supports variable-bound grids; otherwise the literal values are used and documented.
- **Reflow at 320 CSS px** (WCAG 1.4.10). Layout `Mobile` must hold without horizontal scroll at 320. This is tested in §9.3.

### 5.4 Elevation and effects

| Style | Value | Source |
|---|---|---|
| `Elevation/Raised` | 0 3 10, #18261F at 7% | Foundations / Raised |
| `Elevation/Overlay` | 0 8 24, #18261F at 12% | Foundations / Overlay |
| `Elevation/Overlay-Legacy` | 0 8 24, #17261F at 12% | V1 Overlay, kept until CR-04 is decided |
| `Focus/Ring` | spread 2, `Border/Focus` | Plus a 2 px offset in code |

---

## 6. Primitive → semantic relationship rules

1. Layers bind **semantic** variables only. Primitives are hidden from publishing and have empty scopes, so they cannot be picked by accident.
2. Every semantic variable is an **alias**. A raw value in Semantic, Density or Layout is a lint failure. Density and Layout may hold raw numbers only when the value is mode-specific and has no primitive equivalent; each such case is documented.
3. One role, one primitive per mode. If two roles always resolve to the same primitive (for example `line` and `grid`), both stay. They express different intent and may diverge later.
4. Component tokens alias semantic tokens, never primitives directly.
5. Changing a primitive value is a visual change and requires a change request. Re-pointing a semantic alias to a different primitive with the **same** value is a refactor and can be done within a phase.

---

## 7. Iconography strategy

**What exists.** V1 uses 113 inline vector paths across the pilots, plus icon-like glyphs in the component sets. They share no single source.

**Plan**

1. **Inventory.** Read every vector-bearing node in the V1 component sets and the approved frames (`vectorPaths`, stroke width, bounding box). Cluster identical geometry. Expect about 25 to 40 distinct glyphs (home, users, calendar, check, chevron, alert, message, chart, settings and others).
2. **One family.** All icons are **outline, 1.5 px stroke on a 24 px grid**, with round caps and joins. This matches the dominant V1 geometry, which the inventory confirms before the decision is final. Where V1 contains a filled or mismatched glyph, it is redrawn in the family style and listed as a visual change (CR-07, batch approval) because the pilots' rendered pixels would change.
3. **Components.**
   - Each glyph becomes a component `Icon/<Name>` in a 24 × 24 frame with the vector centred, stroke bound to a `currentColor`-equivalent. The vector colour is bound to `Icon/Default`, and parents override it through instance properties.
   - Sizes come from `Size/Icon` (16/18/20/24) by scaling the instance, not by separate components.
   - Every icon-bearing component exposes an **instance-swap property** with preferred values limited to the icon set.
4. **Naming.** Name icons after what they depict (`Icon/Calendar`, `Icon/Bell`, `Icon/Alert-Triangle`), not after one use (`Icon/Notifications`), so the same glyph can serve several meanings. Meaning is set by the component's label.
5. **Code mapping.** Each icon exports as an SVG with `stroke="currentColor"`. The developer handoff (`12 — Developer Handoff`) lists name → SVG file → usage. SVG export to the repository is done in Phase 8, not now.
6. **Licensing.** All glyphs are redrawn or derived from the existing V1 geometry. No third-party icon sets are imported without owner approval (D-007 applies by analogy).
7. **Accessibility.** Decorative icons are hidden from assistive technology. Icon-only buttons require a text label property, which is enforced in Phase 2.

---

## 8. Documentation board template

Every family, from foundations onwards, gets one board on its page. The board is an auto-layout frame of 1440 width that hugs its height. It contains these sections in this order. Empty sections are allowed only for foundations, and are marked "Not applicable" with a reason.

1. **Header:** name, one-sentence purpose, status (Draft / Review / Approved / Deprecated), version and owner.
2. **Anatomy:** a labelled diagram with numbered callouts.
3. **Variants and states:** the full matrix, using real instances.
4. **Properties:** a table of property, type, values, default, description, and app parameter (see 10).
5. **Usage:** when to use it and when to use something else.
6. **Do and don't:** paired examples, each with a one-line reason.
7. **Responsive and density behaviour:** each Layout and Density mode shown, including a long-content stress case.
8. **Accessibility:** contrast results, target size, focus order, ARIA role or semantic HTML, and keyboard behaviour.
9. **In context:** realistic fictional school data, including a 28 to 30 student roster where relevant.
10. **Engineering mapping:** the Figma property → app parameter table, CSS tokens, the target file under `portal/`, and design-only properties marked "Figma only" (refinement 7).

For foundations, sections 2 and 3 become "Scale" and "Tokens". They show swatches and specimens bound to the actual variables, so a value change is visible on the board.

The board template itself is built in Phase 1 as a component, `Doc/Board`, with slots, on page `00`. Every later phase reuses it.

---

## 9. Validation and visual regression

### 9.1 Baselines

The baselines are the 11 approved frames. Their PNGs in `docs/design/design-system-v1/` are byte-identical to fresh exports (see [BASELINES.md](BASELINES.md)). They are re-exported and compared at every phase gate.

### 9.2 Value parity script (Phase 1 gate)

A `use_figma` read script runs against both files. It resolves every library semantic variable to its final hex or number and compares it with the V1 value from the §4.3 mapping table.

- **Pass:** 100% exact match. Hex is compared at 8-bit precision; numbers must match exactly.
- The output is saved as `docs/design-system/migration/parity-YYYY-MM-DD.json`.
- The same script lists every V1 and exploration variable or style used by the baselines that has **no** library counterpart. That list must be empty to pass.

### 9.3 Responsive layout testing (refinement 5)

For each layout template and, from Phase 2, each component:

1. Instantiate it in frames at 1440, 1280, 768, 390 **and 320**, with the matching Layout mode.
2. Run an overflow script that flags:
   - any child whose bounds exceed its auto-layout parent;
   - any TEXT node whose rendered width exceeds its container;
   - any fixed width over the viewport width.
3. Use long-content variants: a 40-character student name, a 3-line alert, 30 rows, and 6-digit numbers.

The results are recorded on the board and in the phase report.

### 9.4 Pixel regression (refinement 6)

- **Tool:** `tools/design/png_diff.mjs`. It is dependency-free and written for this project, because PIL and PHP GD are unavailable.
- **Order of checks:**
  1. sha256 identical → `IDENTICAL`.
  2. Otherwise a per-pixel comparison: a pixel counts as changed if any RGBA channel differs by more than **delta = 8** out of 255.
  3. The frame passes if changed pixels ≤ **0.1%**.
- **Why these tolerances:**
  - Figma rasterisation is deterministic for unchanged frames (verified 2026-12-12: 11/11 identical).
  - After rebinding to library variables with identical values, the output should also be identical.
  - Delta 8 absorbs anti-aliasing differences if a font or renderer update happens between baseline and candidate.
  - 0.1% of a 1440 × 1024 frame is about 1,470 pixels: enough for a few glyph edges, not enough for a moved element or a changed colour.
- **Stricter rule for Phase 6 step 1** (rebuild preserving appearance): an `IDENTICAL` or `PASS` result is required on all 11 frames. Any `FAIL` blocks the gate until it is explained.
- **Refined versions (D-D step 2) are not compared against the baselines.** They are reviewed visually by the owner and Codex, with side-by-side exports.

Command:

```
node tools/design/png_diff.mjs docs/design/design-system-v1 <candidateDir> --map=principal-1440-v2.png:principal-1440.png
```

### 9.5 Lint script (each phase gate)

Reports, for the library file:

- unbound fills and strokes on components;
- raster images;
- detached instances;
- components without descriptions;
- auto-layout coverage, with documented exceptions (refinement 1–2);
- variables without scopes or WEB syntax.

Numbers are reported for information. The gate is "no unexplained items", not a percentage target (refinement 10).

---

## 10. Acceptance criteria (Phase 1 gate)

Phase 1 is complete when **all** of the following hold.

1. Five collections exist with the modes in §3. Primitives are hidden from publishing, and every variable has scopes and WEB code syntax.
2. The value parity script (§9.2) reports a 100% match for all mapped V1 values, and an empty "unmapped" list for baseline usages, including exploration variables and styles.
3. Every semantic, density, layout and component variable is an alias, or has a documented raw-value exception.
4. Text styles cover every style used by the baselines, with identical font, size, line height, letter spacing and features.
5. Effect and grid styles reproduce the V1 values in §5.3 and §5.4.
6. Contrast results are recorded for every text and surface pair in §4.3, and all required pairs pass.
7. An icon inventory exists, the family decision is confirmed, and the `Icon/*` components are built and documented on page `02` with instance-swap readiness. Any redrawn glyph is listed under CR-07.
8. The `Doc/Board` template component exists, and the Foundations boards use it with all applicable sections.
9. The V1 → library mapping table is published as `docs/design-system/migration/v1-to-library.md`, generated from the script output.
10. The product file is unchanged: re-exports of the 11 baselines are `IDENTICAL`.
11. `CHANGELOG.md` lists everything added, plus the open change requests CR-01 to CR-07.
12. There are no new visual changes in any approved frame.

---

## 11. MCP limitations and workarounds

| Limitation (verified) | Workaround |
|---|---|
| `figma.root.name` returns "Document"; files cannot be renamed via the API | The owner renames files manually (see [README.md](README.md) owner actions) |
| Cannot publish a library or create team projects via the API | Manual owner action once Phase 1 is approved |
| Cannot save a named version via `use_figma` | `save_file_version` exists on this MCP server but is untested here; otherwise manual. Proposed for the gate, with owner confirmation. |
| `variable.codeSyntax` is read-only | `setVariableCodeSyntax('WEB', …)` |
| Variables cannot be read across files in one script | Run a read script per file and diff the JSON outputs locally |
| Screenshots are max 1× and can be large | Export per frame; compare with `png_diff.mjs` |
| `resize()` locks the sizing mode to FIXED | Reset `primaryAxisSizingMode = 'AUTO'` afterwards |
| A nested exposed instance width cannot be overridden inside row instances | Use FILL columns. This is validated before the table family expands (refinement 4, Phase 3). |
| A shared TEXT property holds one default across variants | Use per-variant default text through overrides, or separate properties |
| Failed scripts roll back atomically | Work in small, idempotent scripts that find or create by name |
| Scripts have a size and time limit | Split builds: primitives, then semantics, then styles, then boards |
| Text-style size binding to variables may depend on the plan | Test in Phase 1 (§5.1); fall back to separate styles |
| The focus-ring drop shadow needs `clipsContent` and a fill | Documented in the Focus/Ring board |

---

## 12. Additional reference images requested from the owner

The existing Finexy and Tessera references cover dashboards, cards and charts well. To set foundations and later families with confidence, the following are needed. They will be studied before the matching phase, not imitated.

1. **Data tables:** dense rows, sorting, column headers, row selection, pagination (needed for Phase 3; also informs Density in Phase 1).
2. **Forms:** text fields, selects, validation and error states, helper text, grouped settings.
3. **Mobile:** navigation drawer or bottom navigation, mobile tables or lists, sticky actions.
4. **Empty, loading and error states:** illustration-free preferred.
5. **Modals, drawers and toasts.**
6. **Settings or profile pages.**
7. **Calendar or schedule views** (education: timetable, attendance by day).

Placement: `docs/design/references/` (Codex's folder, so add them there only with Codex's or the owner's agreement), or directly in the Explorations file on page `02 — Design system explorations (Claude)`.

---

## 13. Work order and estimated sessions

1. Census re-run and value export to JSON (read-only).
2. Primitives, then Semantic, then Density and Layout, then Component tokens, run as separate scripts.
3. Text, effect and grid styles.
4. Parity script; fix until 100%.
5. Icon inventory, then the family decision, then icon components.
6. The `Doc/Board` template, then the Foundations and Iconography boards.
7. Contrast script, then the Accessibility page entries.
8. Re-export the baselines and run `png_diff` (product file unchanged).
9. Phase 1 report, then stop at the checkpoint.
