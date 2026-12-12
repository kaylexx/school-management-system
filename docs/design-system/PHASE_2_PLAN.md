# Phase 2 Plan: Core Components and Navigation

**Status:** Delivered 2026-12-12 under D-031, awaiting owner review. The plan below is kept as written; section 9 records the outcome.
**Owner:** Claude, Lead Product Designer and Design System Architect (D-028).
**Target file:** Baltimore Schools — Design System (`ztCormP5f8byyaVkJV1GZ2`), pages `03 — Core Components` and `04 — Navigation`, plus `Tooltip` and `Menu` on page `06`.
**Built on:** the Phase 1 foundations (variables, styles, icons, documentation kit). No new values are introduced unless they are raised as proposals.

---

## 1. Decisions needed before or at the start of Phase 2

Each one changes what gets built. Without a decision, the default in the last column applies.

| Item | Question | Effect on Phase 2 | Default |
|---|---|---|---|
| CR-05 | Confirm the Compact values (36 / 44 / 16 / 48 / 8 / 16 / 12 / 8) | Every control is verified in both density modes | Build with the Phase 1 values; keep CR-05 open |
| CR-07 | One icon stroke: 1.65 or 1.70 per 24 px | Icon instances inside buttons, fields and navigation | Keep the V1 component strokes; do not normalise |
| CR-06 | Tabular figures on `Number/Default` and the metric styles | Table cells and pagination counts | Proportional figures, as approved |
| P1-01 to P1-04 | Approve the scrim, the modal and floating elevations, and the card minimum width | Menu, drawer and the sticky save bar shell | Use them only in documentation examples, still marked PROPOSED |
| Library publishing | Move the three files into a team project and publish the library (owner action) | Codex and the product file consume components | Build unpublished; publish at the Phase 2 gate |

## 2. Scope

### 2.1 Core components (page 03)

| Component | Variants and properties | Tokens consumed |
|---|---|---|
| Button | Hierarchy = Primary / Secondary / Tertiary / Destructive; Size = Default / Large; State = Default / Hover / Pressed / Focus / Disabled / Loading; Leading icon (boolean + instance swap); Trailing icon (boolean + instance swap); Label (text) | `Component/Button/*`, `Density/Control/Height`, `Radius/Control`, `Action/Button` style, `Focus/Ring` effect |
| Icon button | Hierarchy = Secondary / Tertiary; State as for Button; Icon (instance swap); accessible-name note | 44 × 44 target on touch layouts in both densities; visible size follows Density |
| Text field | State = Default / Hover / Focus / Error / Disabled / Read-only; Label, Helper, Error text; Leading icon; Clear button | `Component/Field/*`, `Density/Control/Large height`, `Border/Control`, `Feedback/Danger ink` |
| Search field | A Text field configuration with a search icon and a clear button | Used by the attendance roster search (D-030) |
| Textarea | State as Text field; character count (optional) | as Text field |
| Select | State as Text field; Open (boolean) shows `Menu` | `Elevation/Overlay`, `Icon/Chevron down` |
| Checkbox, Radio | Checked = Off / On / Mixed (checkbox only); State = Default / Hover / Focus / Disabled; Label | `Border/Control` 3.38:1, `Action/Primary` |
| Switch | On / Off; State as Checkbox; Label | as Checkbox |
| Segmented control | Items 2–4; Selected index; State; Size | Foundation for the Phase 4 attendance status control (Present / Absent / Late only) |
| Badge and Status chip | Tone = Neutral / Success / Warning / Danger / Info; Icon (boolean); Size | `Feedback/*`; status chips always carry text (1.4.1) |
| Tag | Removable (boolean) | `Radius/Pill` |
| Avatar | Size S / M / L; Initials / Image / Icon | Fictional initials only |
| Tooltip (page 06) | Placement = Top / Bottom / Left / Right | `Elevation/Overlay`, `Caption/Default` |
| Menu (page 06) | Item = Default / Hover / Selected / Disabled / Destructive; Leading icon; Divider | `Elevation/Overlay`, `Radius/Control` |

### 2.2 Navigation (page 04)

| Component | Variants and properties | Notes |
|---|---|---|
| Navigation item | State = Default / Hover / Selected / Focus; Icon (instance swap); Label; Count badge (boolean) | `Component/Navigation/*`; text never truncates; wraps at 320 px |
| Navigation group | Label; Items slot | `Navigation/Group` style, `Surface/Sidebar` |
| Sidebar | Portal = Principal / Teacher / Parent / Student / Admin (content presets); School context; Account footer | Width `Layout/Sidebar/Width`; visibility `Layout/Sidebar/Visible` |
| Top bar | Title and date; Menu button (bound to `Layout/Navigation/Menu button visible`); Actions slot | Uses the Layout page title styles per mode |
| Mobile drawer | Open / Closed; Scrim (P1-01, if approved); Close button | Focus trap, Escape and a visible close button are written into the spec |
| Tabs | Items 2–6; Selected; Overflow scroll | |
| Breadcrumb | Levels 2–4; Truncation rule | |
| Pagination | Compact / Full; current page; disabled ends | Counts use `Number/Default` |
| App shell (pattern preview) | Sidebar + Top bar + content area | A validation frame only; templates arrive in Phase 5 |

The five sidebar presets are content variants of one component. Navigation labels come from the existing portals (read-only review of `portal/*` page names). No new features are invented.

## 3. Construction rules

1. **One base, many variants.** Each family is a component set with variant properties named `Hierarchy`, `Size` and `State`. Content uses text, boolean and instance-swap properties, not extra variants.
2. **Icons only through instance swap.** The preferred values are limited to the 17 `Icon/*` components. Icon sizes are 16, 18, 20 or 24, set by proportional scaling so the stroke scales too (see section 6).
3. **Every value bound.** Fills, strokes, padding, gaps, radii and heights bind to Component, Density, Layout or Semantic variables. Lint target: 0 unbound paints and 0 raw numeric fields, except documented exceptions.
4. **Density through variables.** No Compact copies of components. Each component is checked in both modes on its board.
5. **Component tokens.** New entries in the Component collection only where a component needs its own handle, following the V1 pattern (for example `Button/Secondary outline` aliases `Border/Control`). Each new entry is an addition with no new value.
6. **States are designed, not implied.** Hover, pressed, focus, disabled, error and loading are drawn and contrast-checked.
7. **Descriptions.** Every component and property gets a description, plus a link to its board and its CSS mapping.
8. **Fictional data only.** Names, `@example.test` addresses and `555-01xx` numbers.

## 4. Documentation boards

There is one board per family, using the Phase 1 template:

- purpose;
- anatomy;
- variants matrix;
- states;
- density comparison;
- responsive behaviour;
- content guidelines;
- do and don't;
- accessibility (keyboard, focus, name and role, contrast);
- developer handoff (properties to HTML attributes and CSS custom properties);
- related components.

## 5. Validation (Phase 2 gate)

| Check | Method | Pass condition |
|---|---|---|
| Lint | Extended Phase 1 lint script | 0 unbound paints, 0 missing descriptions, 0 detached instances, every icon slot an instance of `Icon/*` |
| Reconstruction parity | Rebuild the Principal V2 sidebar and top bar, the Teacher attendance field row and buttons from components in a scratch frame. Export them and pixel-compare with crops of the baselines. | `PASS` (≤ 0.1% changed pixels) or each difference explained by an open CR (for example CR-07 strokes) |
| Baseline regression | Re-export the 11 approved frames | 11 of 11 `IDENTICAL`. The product file is still not modified. |
| Density matrix | Every component in Comfortable and Compact | No clipping. Touch targets ≥ 44 on Tablet and Mobile. |
| Breakpoint matrix | Sidebar, Top bar and Drawer in all four Layout modes, plus 320 px | No horizontal overflow (Phase 1 overflow script) |
| Accessibility | Board 11.0 component checklist | Every item answered per component |
| Contrast | All state pairs computed from variables | AA text, 3:1 non-text |

## 6. Known Figma limitations and workarounds

| Limitation | Workaround |
|---|---|
| A bound icon width or height does not scale the vector stroke | Scale icon instances proportionally. Where a component must switch icon size by density, nest two pre-scaled instances and toggle them with a boolean, or keep the stroke weight in a variable bound to the vector. The chosen option is decided on the Button board and applied consistently. |
| Boolean variables cannot take scopes | Documented exception (Layout booleans) |
| `get_screenshot` exports at 1× only | Previews are 1:1 with the canvas. For 2× inspection the owner can export from Figma directly. |
| Component properties cannot bind to variables for text content | Content presets (sidebar per portal) are variants or instance overrides |
| Publishing and team projects cannot be done through the API | Owner action at the gate |

## 7. Work order

1. Button and Icon button. This settles the icon-size approach.
2. Text field, Search field, Textarea, Select.
3. Checkbox, Radio, Switch, Segmented control.
4. Badge, Status chip, Tag, Avatar, Tooltip, Menu.
5. Navigation item and group, then Sidebar with the five portal presets.
6. Top bar, Mobile drawer, Tabs, Breadcrumb, Pagination.
7. App shell validation frame, reconstruction parity, the full validation suite, previews and the report.

Estimate: 6 to 8 working sessions. The plan stops at the Phase 2 review checkpoint.

## 8. Engineering coordination (for Codex; no engineering work by Claude)

- `docs/design-system/tokens/bs2-tokens.css` is ready for T-E-30, the token mapping in the application. Phase 2 adds a property → HTML/CSS mapping table per component on page 12.
- CR-08 (Mark all present fills only unmarked rows) is an approved design. It becomes an implemented contract only after Codex implements and confirms it.
- Phase 2 does not change application behaviour.

## 9. Outcome (2026-12-12)

| Check | Result |
|---|---|
| Construction | 33 components, 224 variants, 121 properties. 0 unbound paints, 0 unbound spacing values, 0 missing descriptions, 0 detached icons. Two text layers have no matching text style: small avatar initials and the semibold selected navigation label. |
| Composition | Principal sidebar and top bar `IDENTICAL`. Teacher field row differs by 150 px (0.1176%, limit 0.1%), all inside the three icon boxes, from the approved CR-07 icon drawings. |
| Approved frames | 11 of 11 `IDENTICAL` |
| Density | Controls 44 / 36 and navigation items 42 / 36 in both modes |
| 390 and 320 px | No overflow after fixes, with two limits: Tabs scroll sideways, and Button labels over about 40 characters overflow in Figma at 320 px (the code contract truncates them) |

**Differences from the plan**

- Button "Default" size is called Medium. Icon button has Primary but no Loading state.
- Avatar has no image variant, because student photos need a separate decision.
- Top bar holds the school and account only, as in the approved V2. The page title belongs to the page header pattern in Phase 5.
- The app shell preview was replaced by the composition tests on Board 4.7.
- Textarea character count and Tabs with 2 or 6 items were not built.
