# Baltimore Schools 2.0: Design System Architecture Proposal

**Author:** Claude Code
**Date:** 11 December 2026
**Status:** Approved by the owner on 12 December 2026 (D-A to D-F, recorded as D-021 to D-026), with ten refinements. **Revision 2 (12 December 2026)** adds the refinements, the three-file structure and the corrected migration path. Where revision 2 conflicts with the original text, revision 2 wins.
**Implementation docs:** [../design-system/README.md](../design-system/README.md) · [Phase 1 plan](../design-system/PHASE_1_PLAN.md)
**Evidence and audit:** [CLAUDE_DESIGN_AUDIT.md](CLAUDE_DESIGN_AUDIT.md)
**Working demonstration:** Figma page [Design System — Claude Exploration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=47-2)

This is the system I would build if I owned the product from the start, adapted to what already exists:
- the approved V2 identity;
- Codex's V1 variable IDs, which are bound in the approved frames;
- the engineering contracts and the PHP/Bootstrap stack.

Items marked **(POC)** are already demonstrated in Figma.

---

## Revision 2: approved refinements (12 December 2026)

1. **Raw frames are not automatically defects.** Layout wrappers, chart plots and page compositions may use plain frames. Only reusable UI must be a component.
2. **Auto Layout wherever applicable.** Exceptions such as chart geometry, overlapping decoration and absolute badges are documented on the component's board.
3. **The role-agnostic sidebar is validated against all five portals** (Principal, Teacher, Student, Parent, Administrator), with varying item counts, groups, permission-hidden items, active, collapsed and responsive states, before it is approved.
4. **The table cell width solution (FILL columns) is validated** with realistic column sets before the table family grows. Variant multiplication for widths is avoided.
5. **Responsive modes come with real responsive testing:** frames at 1440, 1280, 768, 390 and 320, plus an overflow-detection script ([Phase 1 plan §9.3](../design-system/PHASE_1_PLAN.md)).
6. **Pixel-level regression with documented tolerances** (delta 8/255, 0.1% of pixels) where byte comparison is unsuitable. The tool is `tools/design/png_diff.mjs`.
7. **Figma property → application parameter mapping** is explicit. Design-only properties (for example, "show annotation") are marked "Figma only" and never forced into the app.
8. **The 14 POC type styles are a starting point, not a maximum.** The library starts from every V1 style the approved screens use.
9. **Approved token values are preserved exactly during migration.** The POC's differing values (page title 36, sidebar 240, gutter 24, Green/50 for on-feature text, missing Spacing/28 and Radius 8/12/24) are withdrawn and logged as change requests CR-01 to CR-03 in [CHANGELOG.md](../design-system/CHANGELOG.md).
10. **Counts are not targets.** Variant, token and coverage numbers are reported for information. Quality gates are "no unexplained items".

**Census finding (Phase 0).** The approved Principal V2 binds 21 "Reference exploration" variables and 18 exploration text styles in addition to BS2 V1. The exploration collections are therefore **not** removable until Phase 6 rebinding is complete, and the library captures their values (Phase 1 plan §2).

---

## 1. Principles

1. **Built from, not built around.** Every screen is assembled from library instances. A raw frame in a product screen is a defect to fix, not a style choice.
2. **Variants for states, properties for content.** Variants model mutually exclusive visual states and sizes. Optional parts use booleans, swappable parts use instance swap, and words use text properties. **(POC)**
3. **Modes for context.** Density and breakpoint live in variable modes, so a screen changes context with one switch rather than a different component. **(POC)**
4. **Honest data by construction.** Metric and table components carry Loading, Unavailable and Empty states, and always show a denominator. Status is never colour alone. **(POC)**
5. **Documented in place.** Every component and variable has a description in Figma. Every family has a labelled board with usage rules. **(POC)**
6. **One source for code.** Figma variables generate the CSS tokens. Component properties map one-to-one to PHP partial parameters.
7. **Consolidate before expanding.** No new family until the previous one passes the quality checks in section 13.

---

## 2. Token architecture

### 2.1 Layers and collections

| Collection | Modes | Purpose | Bound in components? |
|---|---|---|---|
| **Primitives** | Value | Raw ramps and dimension scales. Colour primitives have no scopes, so they never appear in pickers. | Never |
| **Semantic** | Light (Dark or High-contrast later, if ever needed) | Purpose names: Surface, Text, Border, Icon, Action, Feedback, Attendance, Data, Radius, Stroke | Yes: the default |
| **Density** | Comfortable · Compact | Control height, padding, gaps, table row height, card padding | Yes: sizes and spacing |
| **Layout** | Desktop · Tablet · Mobile | Page margin, section gap, gutter, columns, sidebar width, content max width | Yes: page and template frames |
| **Component** *(only when needed)* | inherits | Slots that genuinely diverge from semantics (e.g. `Button/Primary fill`) | Sparingly |

**(POC)** The first four collections have 145 variables in total.

V1's Component tokens collection (19) can stay. I would not grow it unless a component truly needs its own slot. Most component colours should bind straight to semantics.

### 2.2 Naming

- **Paths:** `Domain/Role[ modifier]`, e.g. `Text/Secondary`, `Action/Primary hover`, `Attendance/Late fg`. No flat names and no literal names (`chartLow`) in Semantic.
- **Primitives:** `Color/<Ramp>/<Step>`, `Space/<px>`, `Radius/<px|full>`, `Size/<px>`, `Border/<px>`. A primitive never aliases a role.
- **CSS:** `var(--bs2-<path, lower-case, / and spaces → ->)`.
  - The `bs2` prefix avoids Bootstrap 5's `--bs-*` namespace.
  - The WEB code syntax is set on every variable. **(POC)**
- **Status label:** each variable description starts with one of:
  - `Active`;
  - `Active · code` (consumed by CSS only);
  - `Reserved`;
  - `Deprecated → <replacement>`.

  This is FlowDesk's practice and the safest way to migrate V1.

### 2.3 Migration of V1 tokens (revised: separate library file, no visual change)

Under D-C, the production tokens live in the **library file**, not in the product file. The product file's BS2 V1 and exploration collections stay **frozen and untouched** until Phase 6.

1. **Build the library collections** with names from 2.2 and values **identical** to V1 (Phase 1). This includes values used only through exploration variables.
2. **Publish a mapping table** V1 name → library variable as the migration contract: `docs/design-system/migration/v1-to-library.md`.
3. **Prove parity by script:** every mapped library variable resolves to exactly the V1 value.
4. **Phase 6, step 1:** in the product file, rebind the approved frames from the V1 and exploration variables to the published library variables. Re-export the frames and run `png_diff` against the baselines. They must be `IDENTICAL` or `PASS`.
5. **Deprecate, then remove.** The V1 and exploration collections are marked deprecated. They are deleted only after a dependency check shows zero bindings (D-F), and with owner approval.

---

## 3. Color system

- **Identity:** keep the approved anchors exactly.
  - Action `#175442`, Feature `#153D31`, Chart `#287355`, Selected `#DDEDE3`.
  - Canvas `#F4F6F4`, Ink `#18261F`, Muted `#4C5E54`, Divider `#E5EBE5`, Control outline `#7B897F`.
  - Lowest-day amber `#916426`, Warning ink and surface, Danger `#9D2F3D`, Focus `#245CA0`.

  **(POC)** The ramps are built *around* the anchors, which are marked ★ on the board.
- **Ramps:**
  - Green 50–900 and green-tinted Neutral 0–900, so greys feel related to the brand.
  - Amber, Red and Blue, each with only the steps actually used.
- **Roles:**
  - Surface (Canvas, Raised, Sunken, Hover, Selected, Feature, Disabled);
  - Text (Primary, Secondary, Tertiary, Disabled, On action, On feature, Selected, Danger);
  - Border (Subtle, Control, Strong, Focus, Danger, Selected);
  - Icon;
  - Action (Primary, Secondary, Danger × default/hover/pressed; Disabled);
  - Feedback (Success, Warning, Danger, Info × fg/bg);
  - **Attendance** (Present, Late, Absent, Unmarked × fg/bg);
  - **Data** (Series primary, Series attention, Track, Gridline).
- **Rules:**
  - Focus is blue so it never reads as selection.
  - Danger is for destructive actions and errors only.
  - Amber marks attention, never "bad performance" on its own.
  - One Featured surface per view.
- **Contrast:** every text pair is at least 4.5:1, and every UI boundary at least 3:1.
  - **(POC)** 20 pairs computed from variable values (WCAG 2.x): body text from 5.48 to 15.72, controls 3.67, focus 5.56 and 6.74.
- **Charts:**
  - Single-series charts use Series primary, with Series attention for one highlighted value plus a text label.
  - Multi-series charts (later) need a categorical palette validated for colour-vision deficiency before any chart ships.

---

## 4. Typography

- **Families:**
  - **Bricolage Grotesque** for at most four roles: page title, section heading, subsection, metrics. Its character is strongest at large sizes.
  - **Inter** for everything a user reads or operates.
- **Scale:** 14 role styles, already in the POC.

| Group | Role | Size / line height |
|---|---|---|
| Display | Page title | 36/44 |
| Display | Page title mobile | 28/36 |
| Heading | Section | 22/28 |
| Heading | Subsection | 18/24 |
| Metric | Feature | 56/60 |
| Metric | Large | 36/40 |
| Metric | Medium | 24/28 |
| Body | Medium, Medium strong | 14/22 |
| Body | Small | 13/20 |
| Label | Medium | 14/20 |
| Label | Small | 12/16 |
| Caption | – | 12/16 |
| Data | Numeric | 14/20 |

- **Changes from V1:**
  - The page title drops from 44 to 36. In the pilots it is the second-largest object and costs a row of height on every screen.
  - Metric Feature drops from 60 to 56, so it fits a 360 px featured card at Comfortable density.
- **Numbers:** `font-variant-numeric: tabular-nums` on Data/Numeric, Metric and table cells, specified in code because Figma's Plugin API cannot set OpenType features.
- **Responsive:** only titles change by breakpoint. Body sizes stay at 14 px, a deliberate floor for dense data.
- **Cleanup:** archive the 91 exploration styles. Merge `BS2 V1` (12) and `BS2 Foundations` (22) into the single role set. Keep old IDs until they have no bindings.

---

## 5. Spacing, sizing, density and layout

- **Spacing:** a 4 px base and 8 px rhythm: 0, 2, 4, 8, 12, 16, 20, 24, 32, 40, 48, 64.
  - Components never bind raw spacing for their main paddings; they bind Density tokens.
- **Sizes:**
  - icon 16, 20, 24;
  - control 32 (Small), 36 (Compact), 44 (Comfortable), 48 (touch primary);
  - table row 44 or 56.
- **Density:**

| Mode | When | Values |
|---|---|---|
| Comfortable (default) | All touch layouts | 44 px targets |
| Compact (opt-in) | Desktop data entry: roster of more than about 15 students, grade sheet, admin tables | 36 px controls, 44 px rows |

  One frame-level mode switch. **(POC)** The composition check switches the table from 56 to 44 px rows with no other edits.
- **Breakpoints and layout:** implementation boundaries proposed at 1280, 1024 and 640, with Figma references at 1440, 1280, 768 and 390.

| Mode | Width | Shell | Columns | Gutter | Margin |
|---|---|---|---|---|---|
| Desktop | ≥ 1024 | sidebar 240 | 12 | 24 | 32 |
| Tablet | 640–1023 | drawer | 8 | 16 | 24 |
| Mobile | < 640 | drawer | 4 | 12 | 16 |

  Content max width is 1200. Reading width is 720.
- **Shell:** sidebar, header and workspace, with an optional contextual panel (360) on Desktop, borrowed from Tessera's structure. It is used for record details so the user does not lose list context.

---

## 6. Shape, elevation, motion, iconography

- **Radius:** Control 10, Inset 14, Card 18, Badge full. **(POC)**
- **Elevation:** **(POC)**

| Level | Use |
|---|---|
| 0 Flat | Cards: separation by surface and border |
| 1 Raised | Sticky bars |
| 2 Overlay | Menus and popovers. Equals V1 overlay. |
| 3 Modal | Dialog and drawer, with a scrim |
| Focus ring | 2 px gap plus a 2 px blue ring, on any fill |

- **Motion:** 100, 160 and 220 ms with standard easing. `prefers-reduced-motion` gives 0 ms for non-essential motion. This keeps Codex's proposal.
- **Icons:** one 20 px outline set with a 1.75 stroke, built as components.
  - Exposed through instance swap.
  - Coloured by Icon tokens.
  - Decorative icons are `aria-hidden`.
  - **(POC)** 19 icons.
  - Full set target: about 60, covering only what the product uses.

---

## 7. Component inventory

Tiered by dependency. Each row lists the variant axes and properties; anything else is a property, not a variant.

### 7.1 Core

| Component | Variants | Key properties | Notes |
|---|---|---|---|
| **Button** (POC) | Variant (Primary, Secondary, Tertiary, Danger) × State (5) × Size (Default, Small) | Label; Show and swap leading and trailing icon; Busy | Hug width; Default size binds Density |
| Icon button | Variant × State × Size | Icon (swap), accessible-name note | 44 px target on touch |
| **Text field** (POC) | State (Default, Hover, Focus, Error, Disabled, Read-only) | Label, Value, Helper, Required, icons (swap) | Covers text, search, date trigger and select trigger |
| Textarea, Select, Combobox | State | as Text field, plus Options panel | Popup behaviour documented with the native element preferred |
| Checkbox, Radio, Switch | Checked × State | Label, Description | Each a separate set: different semantics |
| Segmented control / Radio group | Size × State | Options (exposed items) | Basis of the compact attendance mark control |
| Tabs, Breadcrumb, Pagination | State | Labels, Count | |
| **Nav item** (POC), **Sidebar** (POC), Header, Drawer | State | Label, Icon, Count; Role | One sidebar for 5 portals |
| Badge, Tag, Avatar, Avatar group | Tone or Size | Label, Initials | Initials only; no student photos |
| Alert, Toast, Banner | Tone | Title, Message, Action | Separate save result and notification simulation (D-016) |
| Dialog, Menu, Popover, Tooltip | Size or Placement | Title, Body, Actions (exposed buttons) | Focus trap and return in the description |
| Skeleton, Spinner, Progress | Size or Value | – | |

### 7.2 Data and complex

| Component | Design |
|---|---|
| **Table** (POC, partial) | <ul><li>`Table header cell` (Align, Sortable).</li><li>`Table cell` (Type: Text, Strong, Numeric, Status, Person, Action, Checkbox; **add Width: Fill, S, M, L**).</li><li>`Table row` (Default, Hover, Selected, Attention; exposed cells).</li><li>Empty, Loading and Error rows.</li><li>Sticky header.</li><li>Selection column for bulk actions, only where a contract allows it (none does for attendance; see D-E).</li></ul> |
| **Metric card** (POC) | Emphasis (Default, Featured) × State (Ready, Loading, Unavailable); Label, Value, Context (denominator), Icon, Comparison |
| Chart family | <ul><li>Bar (vertical and horizontal), Line, Stacked bar, Sparkline.</li><li>Axis, Gridline, Legend, Tooltip, Annotation.</li><li>Every chart has a "View as table" counterpart.</li></ul> |
| Description list | Label and value pairs for detail panels |
| Filter bar | Search plus filter chips plus period selector plus Clear |
| Date and period picker panel | Day, week and custom range, school-calendar aware (school timezone, D-019) |

### 7.3 Education-specific

| Component | Purpose | Contract dependency |
|---|---|---|
| Attendance mark control | Compact radio group: Present, Late, Absent (Unmarked as the empty state), with keyboard P/L/A | C-06, C-07 |
| Roster row | Person plus mark plus provenance tag plus draft indicator | C-06, C-07 |
| Provenance tag | Manual, Automatic check, Not yet recorded | C-07 |
| Grade cell | Score entry with valid, invalid and missing states | UD-02, grading definitions |
| Assignment card | Course, due date, status (not submitted, submitted, graded) | Student and Parent scope |
| Timetable cell and grid | Period × day, conflict state | UD-01 |
| Person card | Student, Teacher or Parent with role tag | Scoping (C-04) |
| Child switcher | The Parent's linked children | D-013, B1-12 |
| Link-request status card | Pending, Approved, Rejected; never shows child data before approval | D-013 |
| School context | Current school, read-only unless multi-school authority exists | C-04 |
| Save bar | Sticky; draft count; Save; Saving, Saved and Error | D-016, C-08 (retry) |

---

## 8. Patterns

| Pattern | Contents |
|---|---|
| List with filter and detail panel | Filter bar, Table, and a contextual panel that keeps the list in view |
| Bulk action | Row selection, then an action bar, then confirmation for destructive actions. Only where a contract allows it. |
| Draft and save | Changed-row marking, draft count, sticky save bar, recoverable error that keeps the draft, separate notification status |
| Form section | Title, description, fields, inline validation, summary of errors at the top on submit |
| Data states | Loading (skeleton), Empty (valid zero result plus next step), Unavailable (permission or out of scope), Error (generic message plus retry when safe) |
| Destructive confirmation | Dialog naming the object and consequence; Danger button; Cancel focused by default |
| Authentication | Sign in, verification code (OTP paste and auto-advance), expired link, generic failure copy |
| Exceptions list | "Needs attention" rows with a reason and one action. Principal home. |

---

## 9. Templates

There is one shell, configured per portal: Sidebar role, plus Layout and Density modes.

| Template | Used by |
|---|---|
| Dashboard (metrics, chart and table, exceptions) | Principal; Teacher and Admin overviews if approved |
| List and detail | People, Accounts, Schools, Assignments, Linked children |
| Workflow form with save bar | Attendance, Grade entry, Profile |
| Calendar or timetable | Schedule (all roles) |
| Settings or form | Password change, profile |
| Auth | Sign-in, verify, error |
| System pages | 403, 404, unavailable, maintenance |

---

## 10. States model

There are three independent layers. Never multiply them into one variant matrix.

| Layer | Values | Where it lives |
|---|---|---|
| Interaction | Default, Hover, Pressed, Focus, Disabled (plus Selected and Read-only where meaningful) | Variants on controls |
| Data | Ready, Loading, Empty, Unavailable, Error | Variants on data components (Metric card, Table rows) and page-level patterns |
| Workflow | Clean, Draft, Saving, Saved, Save error, Notification simulated | Save bar and Roster row variants. Copy follows the D-016 contract. |

---

## 11. Accessibility standard

WCAG 2.2 AA is the floor. The following are built into the components rather than left to screens:
- **Contrast:** 4.5:1 for text, 3:1 for boundaries and focus. Verified from variable values.
- **Targets:** 44 × 44 px on touch (Comfortable). Compact density is desktop only.
- **Focus:** a visible focus variant on every interactive component, never colour-only.
- **Status:** icon plus word.
- **Errors:** an error state always includes its message.
- **Code notes in each description:** ARIA and semantic notes (`aria-current`, `aria-sort`, `aria-invalid`, `aria-describedby`, `aria-busy`, focus trap and return).
- **Data:** a table equivalent for every chart; a denominator for every percentage.
- **Runtime verification:** keyboard order, screen reader announcement of save and notification results, and 320 px reflow. These are checked with Playwright and axe after implementation. Static design cannot prove them.

---

## 12. Figma organization (revised under D-C)

| File | Contents |
|---|---|
| **Baltimore Schools — Design System** | Pages 00 Cover · 01 Foundations · 02 Iconography · 03 Core · 04 Navigation · 05 Data Display · 06 Feedback and Overlays · 07 Complex · 08 Education · 09 Patterns · 10 Templates · 11 Accessibility · 12 Developer Handoff · 99 Changelog and Deprecations. Each family has its own labelled section and a documentation board ([Phase 1 plan §8](../design-system/PHASE_1_PLAN.md)). |
| **Baltimore Schools — Product Design** | The existing file. Portal screens, flows and prototypes built from library instances. Codex owns it. |
| **Baltimore Schools — Explorations** | Unpublished experiments for Codex and Claude on separate pages, plus an archive. Never published, so nothing appears in production pickers. |

**Why separate the Iconography, Navigation, Feedback, Accessibility and Developer Handoff pages** from the original proposal? Navigation and feedback families are large enough to need their own pages. Accessibility and handoff are references used across every family.

---

## 13. Component documentation and quality bar

**Definition of done for every component:**
- [ ] Native component or set; variants only for states and sizes.
- [ ] Optional parts use boolean properties; swappable parts use instance swap; words use text properties.
- [ ] 100% auto-layout; widths hug or fill (no fixed widths unless the component is fixed by nature).
- [ ] 100% of fills, strokes, radii, paddings and gaps bound to tokens; every text uses a style.
- [ ] A description: purpose, properties, do and don't, code element and ARIA.
- [ ] A board with a labelled variant grid and at least one in-context instance.
- [ ] A render check at both densities, and at Mobile where relevant.
- [ ] Its contrast pairs listed on the Color board.
- [ ] A matching PHP partial and contract row (section 14), once implementation is authorized.

The POC meets every item except the last, which is gated.

---

## 14. Design-to-code

The stack is PHP with Bootstrap/AdminLTE and jQuery. Engineering conventions already plan `portal/lib/view.php`.

1. **Tokens.**
   - A CLI script (in `tools/`, run by engineering) reads `FOUNDATION_TOKENS.json`, which is exported from Figma by readback as Codex already does.
   - It writes `public/css/tokens.css` with `--bs2-*` custom properties, with density and layout modes as classes or media queries.
   - A drift check compares the JSON and the CSS and fails the build on mismatch.
2. **Bootstrap mapping.** A thin `theme.css` maps Bootstrap/AdminLTE variables and classes to `--bs2-*` tokens. Legacy pages change appearance only when D-012 frames are approved.
3. **Components.** Each library component gets a PHP partial whose parameters equal its Figma properties. For example, `button(['variant'=>'primary','size'=>'default','label'=>'Save attendance','leading_icon'=>'check','busy'=>false])`.
   - The output is escaped with `e()`.
   - It follows the HTML and ARIA in the Figma description.
4. **Fixtures.** Screens are designed with the same synthetic sizes as the B1-07 dataset (classes of 25–30 students), so design and runtime agree.
5. **Verification.** Playwright screenshots at 1440, 1280, 768 and 390 are compared with the approved Figma exports (with a tolerance), plus axe checks. A design QA checklist is part of each UI pull request.
6. **Order.** Batch 01B security (auth library, guards) comes first. Then tokens and theme. Then pilots. Then the portals.

---

## 15. Governance

- **Ownership (proposed; owner decides):**
  - Claude: system architecture, library, documentation, code mapping.
  - Codex: screen design and exploration using the library.
  - Owner: approval at gates.
- **Change process:**
  1. Proposal (issue or TASKS row).
  2. Change on a branch page or POC section.
  3. Render diff against the archive baseline.
  4. Owner approval.
  5. Merge.
  6. Changelog entry with its "visual effect" column (the FlowDesk practice).
- **Versioning:** semantic versioning on the library (`v1.x` for additive changes, `v2` for breaking changes). Each version has PNG exports and a token JSON snapshot in the repository.
- **Deprecation:** mark the component or variable `Deprecated → replacement`, keep it for one cycle, migrate instances, then delete when it has zero usage. Usage is counted with read-only scripts.
- **Audits:** after each phase, run the same quality probe used in this audit (auto-layout, bindings, properties, descriptions) and record the numbers in the changelog.
- **Scope guard:** no component for a feature that the engineering contracts do not support. Examples are labelled as examples, as in the POC.

---

## 16. Recommended path and decisions needed

**Recommendation:**
- Keep the identity and foundation *values*.
- Restructure tokens additively (section 2.3).
- Replace the component architecture, built beside V1.
- Rebuild the pilots from instances with no visual change, then apply the approved usability changes.

**Decisions for you:**

| # | Decision | Options |
|---|---|---|
| D-A | Direction | Approve or adjust the POC architecture |
| D-B | Ownership split | See section 15 |
| D-C | Rebuild location | Same file (new numbered pages, explorations moved) or a new library file. **Recommended: a new library file published to the team, with product screens consuming it.** This needs a manual publish step by you; the MCP cannot publish libraries. |
| D-D | Pilot usability changes | Audit §5: which essential items to apply at migration |
| D-E | Attendance scope questions | Is there an Excused status? Is bulk "mark remaining" allowed (C-07)? **Revision 2:** researched in [ATTENDANCE_SCOPE_FINDINGS.md](../design-system/ATTENDANCE_SCOPE_FINDINGS.md). Excused does not exist. Mark all present, Reset and search already exist in legacy as draft actions. Recommendations await owner decision. |
| D-F | POC disposal | Keep the POC page as a reference, or delete it (page, 4 collections and 19 styles) once the rebuild starts |
