# Baltimore Schools 2.0: Independent Design and Design System Audit

**Author:** Claude Code (temporary role: Senior Product Designer and Design System Architect)
**Date:** 11 December 2026
**Status:** For owner review. Exploration only: nothing here is approved, and nothing changes Codex's work.
**Companion document:** [DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md](DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md)
**Proof of concept:** Figma page [Design System — Claude Exploration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=47-2) · previews in [claude-exploration/](claude-exploration/)

---

## 0. How to read this report

Each finding carries one of three evidence levels:

| Mark | Meaning |
|---|---|
| **[Verified]** | I measured it from the Figma file with read-only Plugin API scripts (counts, bindings, properties, variable values). |
| **[Observed]** | I saw it in a rendered screenshot of the node. It is a visual judgement. |
| **[Assumption]** | Inference or opinion. It is labelled so you can weigh it. |

**Sources I inspected:**
- Baltimore Schools 2.0 Figma file `jyGwpHE6PT3YMphxNM8x0o`: all 16 pages, all variable collections and styles, the components page, and the eight pilot frames.
- FlowDesk Figma file `AvdezKqGvnT7unG3PWPDfO` and its `DESIGN_SYSTEM.md`.
- The repository design documents listed in the brief, plus [DESIGN_ENGINEERING_CONTRACTS.md](../engineering/DESIGN_ENGINEERING_CONTRACTS.md).

**Access limitations:**
- I did not open the live Dribbble pages. Finexy and Tessera were reviewed from the two images Codex committed, `references/image 1.png` (Tessera) and `references/image 2.png` (Finexy), which are the same references Codex worked from. If there are more shots in either Dribbble set, send them and I will extend section 2.
- I could not run prototype interactions. Interaction states were judged from the static state boards.
- AGENTS.md assigns `docs/design/` to Codex. I created only the two files you requested and the `claude-exploration/` preview folder, and changed no Codex file.

---

## 1. Executive summary

1. **The visual direction is good. Keep it.**
   - Refined V2 is calm, credible and distinct.
   - Its data presentation is unusually honest: denominators everywhere, a zero-based chart paired with an exact table, and non-colour cues.
   - The green identity, Bricolage Grotesque for numbers and the card language should all survive.
2. **The component library is not a system yet.** It is a set of well-drawn specimens.
   - There are 10 component sets, 120 variants and 29 standalone components. None has a boolean or instance-swap property, and none has a description. **[Verified]**
   - Icons are 113 inline vectors; there are no icon components. **[Verified]**
   - The approved Principal V2 frame contains **9 instances**, all navigation or header controls. Its metric cards, chart, table and insight card are raw frames (72 of them). **[Verified]**
   - The library was therefore built *around* the pilots, not *from which* the pilots were built.
3. **The token layer has the right values but the wrong shape.**
   - Two naming generations share one collection: 28 flat names such as `canvas`, `action`, `chartLow` sit alongside `Surface/Canvas`.
   - A primitive ramp step aliases a semantic-sounding primitive (`Color/Brand/600 → Color/chart`).
   - Every collection has a single "Mode 1", so there is no density and no breakpoint mode.
   - There are 125 text styles, of which 91 are leftovers from explorations. **[Verified]**
4. **FlowDesk is better on discipline, not on talent.** Its advantage is process:
   - 100% auto-layout and 100% stroke binding, against 71% and 49% here;
   - descriptions on every component (50/50, against 0/39 here);
   - mode-based layout tokens, token status labels and an archived baseline. **[Verified]**
5. **Recommendation: keep the foundation values and pilot visuals, restructure the tokens additively, and replace the component architecture.**
   - Build the new library beside V1.
   - Migrate the pilots with no-diff render checks, then deprecate V1 components.
   - This is neither "expand as is" nor "start over". Section 7, question 9, gives the reasoning.
6. **The proof of concept shows the target standard.** It contains:
   - 145 variables in 4 collections, two of them multi-mode;
   - 14 text styles and 5 effect styles;
   - 8 component sets with 71 variants, plus 20 standalone components (19 icons and a role-agnostic Sidebar);
   - 12 boolean and 6 instance-swap properties;
   - 100% of fills, strokes and text bound, and a description on every component;
   - a composition check that switches density with one mode change. **[Verified]**

---

## 2. Reference study: Finexy and Tessera

| | Finexy (finance dashboard) | Tessera (productivity app) |
|---|---|---|
| **What makes it work** | <ul><li>One saturated featured card among quiet grey cards.</li><li>Generous 20–24 px radii.</li><li>Soft grey canvas with white cards.</li><li>Large confident numbers with small trend chips.</li><li>Pill-tab top navigation.</li><li>Restrained palette, with one accent doing all the work.</li></ul> | <ul><li>Three-level shell: icon rail, contextual sidebar, workspace.</li><li>Dense but legible lists, each row with avatar, status chip and overflow menu.</li><li>Tabs inside the workspace.</li><li>A contextual right panel.</li><li>Small status chips with a dot plus a word.</li><li>Consistent 12–14 px type in the UI chrome.</li></ul> |
| **Already transferred to BS2** **[Observed]** | <ul><li>Featured green metric card.</li><li>Rounded white cards on `#F4F6F4`.</li><li>Large Bricolage metrics.</li><li>Restrained palette.</li></ul> | <ul><li>Sidebar with grouped sections.</li><li>Account control top right.</li><li>Status badges with icon and word.</li></ul> |
| **Not yet transferred (opportunity)** | <ul><li>Trend or comparison chips on metrics (needs a data contract for prior periods).</li><li>A filterable list card with search and filter in its header.</li></ul> | <ul><li>Information density: BS2 shows 4 roster rows where Tessera would show 12.</li><li>A contextual detail panel (student or record) instead of page navigation.</li><li>Tabs inside a workspace.</li><li>An activity or exceptions list.</li><li>Search.</li></ul> |
| **Do not transfer** | <ul><li>Photographic cards, gradients and lime accent.</li><li>Finance metaphors.</li></ul> | <ul><li>Rainbow chart colours.</li><li>Gradient profile banner.</li><li>AI or upsell cards.</li><li>Collaboration features the product does not have.</li></ul> |

**[Assumption]** The pilots borrowed more of Finexy's *surface* than Tessera's *structure*. For a school system, structure matters more:
- teachers handle 25–30 student rosters;
- principals need exception lists, not decoration.

The next design iteration should borrow Tessera's density and contextual panel more deliberately.

---

## 3. FlowDesk benchmark comparison

All numbers were measured with the same read-only script on both files' component pages, and on the POC page. **[Verified]**

| Measure | FlowDesk | BS2 V1 (Codex) | Claude POC |
|---|---:|---:|---:|
| Component sets / variants | 32 / 144 | 10 / 120 | 8 / 71 |
| Standalone components | 18 | 29 | 20 (19 icons + Sidebar) |
| BOOLEAN properties | 9 | **0** | 12 |
| INSTANCE_SWAP properties | 1 | **0** | 6 |
| Components with a description | 50 / 50 | **0 / 39** | 28 / 28 |
| Frames using auto-layout | 184 / 184 (100%) | 279 / 393 (71%) | 120 / 139 (all 19 non-AL frames are icon vector containers) |
| Solid fills bound to variables | 637 / 637 | 187 / 187 | 231 / 231 |
| Strokes bound to variables | 199 / 199 | **107 / 220 (49%)** | 138 / 138 |
| Texts using a text style | n/m | 249 / 249 | 145 / 145 |
| Icon components / inline vectors in non-icon components | icons as components | **0 / 113** | 19 / 0 |
| Collections with more than one mode | Layout (Desktop/Tablet/Mobile) | **none** | Density (2), Layout (3) |
| Variables with WEB code syntax | 121 / 121 | 224 / 256 | 145 / 145 |
| Text styles | 34 | **125** (91 from explorations) | 14 |

*n/m = not measured.*

### What made FlowDesk effective

The same principles are transferable here.

1. **Every component describes itself.** Descriptions carry usage, properties and code notes, so the component is its own documentation.
2. **Variables have a status:** Active, Active · code, Reserved or Deprecated. Nobody guesses whether a token is safe to use.
3. **Modes carry structure.** The Layout collection has Desktop, Tablet and Mobile modes, so one frame property re-flows a whole screen.
4. **Review boards per component group,** each with title, usage notes and the set laid out with labels.
5. **Baseline protection.** Frozen, detached copies of approved frames on an archive page, plus PNG exports as the pixel baseline.
6. **A change log with visual impact per change** (e.g. "C-30: 306 paddings bound to tokens; no visual effect").
7. **Consolidation phases.** FlowDesk went through audit, consolidation and status labelling *before* expansion. BS2 expanded foundations (Phase B) before consolidating its component layer.

**[Assumption]** FlowDesk was a marketing site with a smaller product surface, so it was an easier system to make tidy. BS2 has five portals and more complex data. The bar should be higher here, not lower.

---

## 4. Audit of the existing work

### 4.1 Visual design

| Area | Finding | Evidence |
|---|---|---|
| Overall quality | Calm, modern and professional. Clearly not a government website. Good restraint with colour. | [Observed] V2 1440, Principal 1280, Teacher 1440 |
| Hierarchy | The featured 96% card leads correctly. The **page title is the second-largest object** on every screen (44/52 Bricolage), competing with the data and costing about 90 px of height. | [Verified] style `Display 44/52`; [Observed] |
| Typography | Bricolage for metrics is the strongest typographic decision: it gives the product character. Inter for UI is correct. Problems: <ul><li>125 styles;</li><li>two competing V1 sets for the same roles (`BS2 V1` with 12, `BS2 Foundations` with 22);</li><li>no tabular figures specified for tables.</li></ul> | [Verified] |
| Composition | V2 is balanced. At 1280 the "Week in review" card repeats the lowest-day insight already shown by the chart badge and the highlighted table row: three treatments of one fact. | [Observed] |
| Information density | Low for a working tool. Teacher Attendance shows **4 students**: a realistic class of 25–30 is never designed. At 4 × 70 px rows plus summary cards, a 30-student desktop roster is roughly 2,600 px tall. At 390 px each student card is about 160 px, so about 4,800 px. | [Observed]; heights [Assumption] from frame measurements |
| Cards | Consistent 18 px radius, 1 px subtle border, no shadow. Good. Sizes inside a row vary (Absent 20 and Missing 5 are stacked small cards beside a large featured card), which reads slightly unresolved at 1280. | [Observed] |
| Navigation | Clear groups, a selected state with fill. Sidebars are separate hard-coded components per role. | [Verified] `Sidebar/Principal`, `Sidebar/Teacher` |
| Iconography | Consistent outline icons, but drawn inline in every component (113 vectors), so they cannot be swapped or re-coloured systematically. | [Verified] |
| Charts | <ul><li>Zero baseline, exact values above bars, a table pairing, and a lowest-day highlight with a label: all exemplary for honesty.</li><li>But five bars at 94–98% on a 0–100 scale are visually identical, so the chart does not help detect anything.</li></ul> | [Observed] |
| Responsive | Four widths are designed for both pilots, with written rules. The **1280 Principal frame drifts from the approved 1440 V2** in three ways not covered by [RESPONSIVE_DESIGN_SPEC.md](RESPONSIVE_DESIGN_SPEC.md): <ul><li>the period control moves from the header to under the subtitle;</li><li>card icons are removed;</li><li>the Week in review copy changes.</li></ul> | [Observed] 22:52 vs 32:2 |

### 4.2 Foundations

| Area | Finding | Evidence |
|---|---|---|
| Primitives | 132 variables. Ramps exist (Brand, Neutral, Danger, and so on) and the approved anchors are preserved exactly. Problems: <ul><li>The collection also holds **semantic-named values** (`Color/canvas`, `Color/action`, `Color/chartLow`).</li><li>31 primitives are aliases (e.g. `Color/Brand/600 → Color/chart`), so the ramp depends on a role name. The dependency is inverted.</li><li>32 primitives have no code syntax.</li></ul> | [Verified] |
| Semantics | 105 variables, all aliased, all scoped, all with code syntax. Good hygiene. But 28 are **legacy flat names** (`canvas`, `surface`, `ink`, `action`, `chartLow`…) beside the structured `Surface/…`, `Text/…`, `Action/…` names. In the picker, both appear as equals. | [Verified] |
| Component tokens | 19 tokens (Button, Field, Navigation, Card, Table, Panel). Reasonable scope, aliased correctly. | [Verified] |
| Modes | Every collection has one mode named "Mode 1". There is no density mode (essential for rosters and grade sheets) and no breakpoint mode. Grids are styles, not tokens. | [Verified] |
| Text styles | 125 in total: 19 + 18 + 18 from the A/B/C explorations, 13 + 23 from the refined and reference explorations, 12 V1 and 22 Foundations. A designer cannot tell which style is canonical. | [Verified] |
| Spacing and radius | The 4-based scale and the radius set are sensible. A Radius/10 control and Radius/18 card are good choices. | [Verified] |
| Elevation | Overlay shadow only, cards flat. Correct for this product. | [Verified] |
| Accessibility | Contrast values in [DESIGN_QA_REPORT.md](DESIGN_QA_REPORT.md) are **correct**. I recomputed them from variable values and got the same ratios (8.81, 6.37, 6.74, 5.56, 6.17, 7.20, 3.67). The focus colour is distinct from selection green, which is a good decision. | [Verified] by independent computation |
| Data visualization | Rules are documented on the board: zero baseline, labelled series, table equivalent. Chart colour roles exist. No chart components exist yet. | [Verified] |
| Documentation | Ten foundation boards and a JSON export read back from Figma. Solid. | [Verified] |

### 4.3 Component architecture

| Area | Finding | Evidence |
|---|---|---|
| Native components | Yes, all native. 10 sets, 120 variants, 29 standalone. | [Verified] |
| Properties | **TEXT only.** No BOOLEAN, no INSTANCE_SWAP. Optional parts (icons, helper text, counts) become extra variants or separate components. | [Verified] |
| Variant axes | Visual kinds are modelled as variants: <ul><li>Button: `Kind = Primary…Icon` × 6 states = 30 (Icon is a layout, not an intent).</li><li>Field: `Kind = Text…Textarea` × 6 = 36.</li></ul> No Size axis anywhere. | [Verified] |
| Sizing | The default Button is **148 × 44 fixed width, padding bound to `Spacing/0`**. Labels cannot grow; longer labels will overflow or need detaching. | [Verified] |
| Defaults | The Selection control's shared TEXT default shows "Checkbox" on the radio and switch variants. The specimen copy is "Continue", "Text" or "Choose a value". | [Observed] components board |
| Nested components | 16 nested instances across the whole library. Sidebars do not nest Nav items as exposed instances. | [Verified] |
| Variable binding | Fills and text are excellent (100%). Strokes are 49%. | [Verified] |
| Auto layout | 71% of frames. No multi-child absolute frames: the non-AL frames are mostly simple containers. | [Verified] |
| Naming | Mixed: `BS2 V1 / …`, `Navigation / Attendance` (exploration-local), `BS2 V1 / Approved Principal Navigation`. There are four "Approved Principal …" one-off duplicates of the generic controls. | [Verified] |
| Reusability | **Partly reusable, mostly pilot-specific.** <ul><li>Teacher Attendance does reuse Attendance option (16), Status badge (4), Field (3) and Button (1). That part is genuinely systemized.</li><li>Principal V2 reuses only navigation and header controls.</li><li>Data table has no properties; Table row has only Name and Detail.</li></ul> | [Verified] instance census |
| States | Interaction states exist for buttons, fields, nav and attendance options. **Data states** (loading, unavailable) exist only as a separate "Content state" panel, not inside the KPI card or table. | [Verified] |
| Documentation on canvas | There are no row or column labels on variant grids and no usage notes beside sets. | [Observed] |

**Verdict:** the components are mostly visual representations built to support the two pilots. Attendance option and Status badge are the exception: they are real, reused components.

### 4.4 Figma organization

| Area | Finding |
|---|---|
| Page structure | <ul><li>Good intent: the numbered sequence 00–12 plus 99 Archive.</li><li>But two exploration pages are numbered `02 —` and `03 —`, colliding with `02 — Foundations` and `03 — Components`.</li><li>Seven portal pages (06–12) are empty.</li></ul> [Verified] |
| Discoverability | Components sit in five stacked frames, not sections. There is no index of components and no page-level cover per group. |
| Variable pickers | Seven exploration collections remain in the file, so a designer binding a colour sees about 10 collections. [Verified] |
| Ease of use for another designer | Moderate. Foundations are easy to find. Components are hard to use correctly without reading the docs, because nothing is described in Figma. |
| Ease for an engineer | Good for tokens (code syntax and the JSON export). Weak for components: there is no property-to-parameter mapping and no descriptions. |

### 4.5 Product coverage across the five portals

I agree with the inventory in Codex's [DESIGN_SYSTEM_GAP_ANALYSIS.md](DESIGN_SYSTEM_GAP_ANALYSIS.md); it is accurate and well-scoped to the engineering dependencies. What it understates is that most gaps are **pattern** gaps, not component gaps.

| Portal | Can the current system support it? | Biggest missing pieces |
|---|---|---|
| Teacher | Partly | <ul><li>Roster at real scale (sticky header, compact density, keyboard marking).</li><li>Grade entry grid.</li><li>Assignment list and detail.</li><li>Timetable.</li></ul> |
| Principal | Partly | <ul><li>Exception lists ("classes missing marks").</li><li>People directory with filters.</li><li>Approval queue for link requests.</li><li>Chart family.</li><li>Detail panel.</li></ul> |
| Student | No | <ul><li>Self-view shell.</li><li>Course and assignment cards.</li><li>Grade display.</li><li>Personal timetable.</li></ul> |
| Parent | No | <ul><li>Child switcher.</li><li>Link-request status (pending, approved, rejected) that never exposes child data before approval (D-013).</li><li>Child summary.</li></ul> |
| Administrator | No | <ul><li>Account table with bulk-safe selection.</li><li>School management.</li><li>Create and confirm patterns.</li><li>Permission messaging.</li></ul> |
| Shared | Partly | <ul><li>Sign-in and verification (OTP).</li><li>Page header with actions.</li><li>Filters bar.</li><li>Empty, unavailable and error page templates.</li><li>Pagination.</li><li>Dialog.</li><li>Toast placement.</li></ul> |

---

## 5. Pilot screens: retain, refine, rebuild

### 5.1 Principal Dashboard (V2 1440 and responsive 1280/768/390)

| Element | Decision | Why |
|---|---|---|
| Shell, sidebar, header | **Retain** | Clear, calm, consistent with Tessera's structure. |
| Featured attendance card | **Retain** | The strongest element. It states the numerator and denominator ("480 of 500 recorded marks") and the coverage caveat. |
| Absent / Missing cards | **Refine** | Equalize the card rhythm. Consider merging them into one "Recording coverage" card with two figures. |
| Daily attendance chart | **Refine** | Honest, but low-signal: 94–98% looks flat. Options, to be decided with you: <ul><li>keep the bars with a direct-labelled exception;</li><li>or a dot plot on a truncated axis, clearly marked (not for bars);</li><li>or table-first with a sparkline.</li></ul> |
| Daily records table | **Retain**, rebuild from components | Correct content. It must be made of Table row and Table cell instances. |
| Week in review | **Rebuild** as "Needs attention" | It repeats the lowest day. A principal's next action is *which classes have missing marks*. This depends on contract C-02 (expected marks), so it is a proposal, not a design change yet. |
| Page title | **Refine** | 44 → 36 px desktop, 28 px mobile. |
| 1280 drift | **Fix** | Either document the 1280 changes as intentional, or align them with V2. |

### 5.2 Teacher Attendance (1440/1280/768/390 and states)

| Element | Decision | Why |
|---|---|---|
| Date / class / period selection | **Retain** | Clear and correct order. Validation states are documented. |
| Mark control (4 options, icon and word) | **Retain the semantics, refine the form** | The radio-group semantics, icon-plus-word and 44 px targets are right. Four 104 px buttons per row is heavy at 30 rows. Use a compact segmented radio group in Compact density on desktop. |
| Status column (desktop) | **Remove** | It duplicates the selected segment. Codex already removed it at 768; do the same at all widths. |
| Record source column | **Retain** | Essential provenance (manual or automatic), pending C-07. |
| Summary cards (2/1/1/0) | **Refine** | Four large cards consume a row. Put the counts inline in the roster header, or in a sticky summary bar. |
| Save bar | **Refine** | It must be sticky (desktop and mobile) at real roster length. Today it sits after the 4th row. |
| Interaction state board | **Retain** | Excellent: Saving, Saved, Save error with draft preserved, Simulated notification separated from the save result (D-016). |
| Fixture | **Rebuild** | Design and test at 28–30 students, with long names, and with one auto-marked and one unmarked row. |

### 5.3 Essential usability vs aesthetic refinements

**Essential usability** (these affect task success):
1. Real roster scale: density, sticky save and summary, and fast marking. Keyboard support is required; bulk "mark remaining" is subject to your approval and contract C-07.
2. Remove the duplicated Status column.
3. A Principal exception list with an action (dependent on C-02 and C-04).
4. Responsive drift documented or fixed.
5. Data states (loading, unavailable, empty) inside the metric and table components, not as separate panels.
6. Tabular figures for numeric columns.

**Aesthetic refinements** (these affect polish):
1. Page title size.
2. Card rhythm in the metric row.
3. Chart signal.
4. Merge the repeated lowest-day treatments.
5. Icon set as components for consistency.

---

## 6. Design system gap analysis

| Layer | Exists in V1 | Gap |
|---|---|---|
| Token architecture | Primitives, Semantics, Component tokens; code syntax; JSON export | <ul><li>Remove flat legacy names (Deprecated status first).</li><li>Fix inverted aliases.</li><li>Add Density and Layout modes.</li><li>Add token status labels.</li></ul> |
| Typography | 12 + 22 V1 styles | Collapse to about 14 role styles. Archive the 91 exploration styles. Specify tabular figures. |
| Icons | Inline vectors | An icon component library with instance swap. |
| Core components | Button, Field, Selection, Tabs, Nav item, Toast, Alert, Dialog (specimens) | Sizes; boolean and instance-swap properties; descriptions; padding-driven widths; Select, Combobox, Date picker panel, Checkbox group, Radio group, Textarea, Pagination, Menu, Popover, Tooltip, Tag/chip, Avatar group, Skeleton, Spinner, Progress, Breadcrumb, Segmented control. |
| Data display | KPI card, Table row (2 text properties), Data table (no properties), Chart container | Typed cells, row states, header with sort, a selection column, empty and loading rows, a metric card with states, a chart family (bar, line, stacked, legend, tooltip, axis), and description lists. |
| Education | Attendance option, Status badge | Roster row, grade cell, assignment card, timetable cell and grid, person card, child switcher, link-request status card, school context, provenance tag, period selector. |
| Patterns | State specimens | Filter bar, list-detail with contextual panel, bulk actions, form section, save bar, confirm destructive action, empty, unavailable and error, sign-in and verification. |
| Templates | Two pilots | A dashboard, list, detail, form and settings template per portal shell. |
| Documentation | Markdown docs and foundation boards | Component descriptions, a usage board per family, labelled variant grids, a change log, deprecation markers. |
| Handoff | JSON tokens | A Figma property to PHP partial parameter mapping, a generated tokens.css, and visual regression baselines. |

---

## 7. Answers to the thirteen questions

**1. What has Codex done well?**
- **A strong, approved visual direction.** It is restrained and credible, and right for the audience.
- **Exemplary data honesty and accessibility thinking:**
  - denominators on every number;
  - a zero-baseline chart paired with an exact table;
  - icon plus word on every status;
  - a blue focus colour distinct from green selection;
  - contrast numbers that I independently confirmed.
- **Contract awareness.** Designs mark unresolved engineering rules instead of inventing behaviour:
  - auto-marked rows are read-only pending C-07;
  - "Unmarked" is not a stored value;
  - notification simulation is separate from the save result.

  This is rare and valuable.
- **Good hygiene where it was applied:** 100% fill and text-style binding, code syntax on semantics, and a JSON export read back from Figma rather than typed by hand.
- **Thorough states and responsive coverage** for the two pilots, and honest QA reporting that says runtime behaviour is unverified.

**2. What has Codex done poorly?**
- **Component architecture:**
  - no boolean or instance-swap properties;
  - no descriptions;
  - inline icons;
  - kinds modelled as variants;
  - fixed-width buttons with zero padding;
  - per-role sidebars;
  - four "Approved Principal" one-off duplicates.
- **The pilots are not built from the library.** The approved Principal frame has 9 instances and 72 raw frames.
- **Token layer clutter:**
  - two naming generations in one collection;
  - semantic names inside primitives;
  - no modes;
  - 125 text styles.
- **File organization:** colliding page numbers, exploration collections left in the file, unlabelled variant grids.
- **Process:** expanded foundations (Phase B) before consolidating components. The reports describe breadth accurately but do not flag these architectural weaknesses.

**3. What is missing from the existing design system?**
See section 6. In short:
- multi-mode tokens (density, breakpoint);
- an icon library;
- size and slot properties;
- typed table cells and row states;
- data states inside components;
- a chart family;
- education components (roster row, grade cell, timetable, child switcher, link status);
- patterns (filter bar, list-detail, bulk actions, save bar);
- templates for three portals with no designs at all (Student, Parent, Administrator);
- component-level documentation and a code mapping.

**4. Is the existing component architecture scalable?**
- **The foundations are, after cleanup.**
- **The components are not.** Without slots (boolean or instance swap), every new icon, optional part or size multiplies variants or forces detaching. Five role sidebars would each need maintenance. The Data table cannot represent a new table without detaching.

**5. How does the current work compare with FlowDesk?**
- **Visual quality is comparable.** BS2's data presentation is arguably more thoughtful.
- **System discipline is clearly behind.** Section 3 quantifies the gaps:
  - properties 0 vs 10;
  - descriptions 0% vs 100%;
  - auto-layout 71% vs 100%;
  - stroke binding 49% vs 100%;
  - no modes vs breakpoint modes;
  - 125 vs 34 text styles.

**6. What would you do differently?**
- Consolidate before expanding.
- Build the components first and make the pilots out of them, treating any raw frame in a pilot as a defect.
- Model only real states as variants; use properties for optional parts and content.
- Put density and breakpoints in variable modes.
- Document inside Figma: descriptions, labelled grids, usage boards.
- Design at real data scale (30 students).
- Keep exploration assets out of the production collections and styles.

The POC demonstrates each of these.

**7. Which existing assets should we preserve?**
- The approved visual direction and every V2 anchor colour, which are kept as primitives in the POC.
- Bricolage for display and metrics.
- The spacing and radius scales.
- The contrast-verified pairs.
- The foundation boards' content.
- The Attendance option and Status badge semantics.
- The Teacher state board.
- Data-honesty rules.
- The responsive rules.
- The archive of explorations, moved to 99 — Archive.
- The JSON export approach.

**8. Which assets should we rebuild?**
- All component sets (Button, Field, Selection, Nav, Tabs, KPI/Featured, Table, Feedback), rebuilt with properties, sizes, slots and descriptions.
- The sidebars, as one role-agnostic Sidebar.
- The icons, as components.
- The text style set, collapsed.
- The semantic collection, cleaned up: deprecate flat names and fix aliases.
- Both pilots, re-assembled from the new library with no visual change.

**9. Should we expand the existing design system or replace its architecture?**
**A hybrid.**
- **Tokens:** restructure additively. Existing variable IDs are bound in the approved pilots, so mark the flat names Deprecated, add the clean names and modes, re-bind, then delete. Replacing them outright would break every binding in the approved frames for no visual gain.
- **Components:** replace. Their architectural flaws (no slots, fixed widths, kinds as variants) cannot be fixed by adding variants.
- **Process:** build the new library beside V1, migrate the pilots with byte-level render comparisons as Codex already does, then mark V1 components deprecated and move them to Archive.

**10. What improvements would you make to the approved pilot screens?**
See section 5. In priority order:
1. Real roster scale: density, sticky save and summary, compact mark control.
2. Remove the duplicate Status column.
3. A Principal "Needs attention" list replacing Week in review (pending C-02).
4. Data states inside components.
5. Title size.
6. Card rhythm.
7. Chart signal.
8. Document or fix the 1280 drift.

None of these changes the approved identity.

**11. Can you take ownership of the design system and product design responsibilities?**

Yes, for the **design system architecture, the Figma library, documentation, and design-to-code**. The POC is the evidence; judge it rather than this claim.

Note that I am recommending myself in a report about someone else's work, so weigh this answer accordingly.

My weaknesses relative to a human designer or Codex:
- I cannot run user research or usability sessions.
- I cannot see prototypes in motion.
- My visual judgement comes from rendered screenshots.

Suggested split, which is your decision:
- **Claude** owns the system (tokens, components, patterns, documentation, governance) and its implementation in code. This closes the Figma-to-code loop in one owner.
- **Codex** continues screen design for the portals *using* the library, and visual exploration.
- **You** approve at each gate.

If you prefer a single owner, I can also take on screen design, but I would want a review partner for visual critique.

**12. What limitations do you have when working with Figma through the MCP tools?**
- **File and library:**
  - cannot rename the file or save named versions;
  - cannot publish a team library;
  - variables are file-wide, so the POC collections are visible in everyone's pickers. They are prefixed "Claude POC /" for that reason.
- **Instances:**
  - nested instance width overrides inside instances did not apply through the API. Found in this POC's composition check; the proposal recommends a cell Width variant.
  - cannot append into instance slots;
  - `findOne` cannot reach hidden instance children.
- **Rendering:**
  - screenshots render at 1× only;
  - transparency flattens;
  - OpenType features (tabular figures) cannot be set.
- **Scripts:**
  - each call is limited to about 50 KB of script;
  - mutations must be sequential.
- **Other:**
  - fonts are limited to those installed;
  - I cannot view live Dribbble pages or interactive prototypes;
  - some quirks (shared TEXT property defaults, stale bound paints) need workarounds, which I track in project memory.

**13. How would you ensure that the design system translates accurately into the application?**
1. **One token source.** Read the variables back from Figma, generate `tokens.json`, then `tokens.css` (`--bs2-*` custom properties), with a drift check that fails when the CSS and Figma differ.
2. **A component contract per component.** Each Figma property maps to a PHP partial parameter (e.g. `Button: Variant, Size, Label, Leading icon` → `button(['variant'=>…, 'size'=>…, 'label'=>…, 'icon'=>…])`), with the HTML and ARIA spelled out in the description.
3. **Visual regression.** Run Playwright screenshots of implemented screens at 1440/1280/768/390 against the approved Figma exports, with a tolerance threshold, plus axe accessibility checks.
4. **The same fixtures in design and the dev database.** The B1-07 synthetic dataset already exists; design at its real sizes.
5. **Gates.** Respect D-012: no restyling until frames are approved. Run security Batch 01B first, since authenticated pages are not yet guarded. A design QA checklist applies to each PR.

---

## 8. Prioritized roadmap

Effort is indicative. Each phase ends with your approval.

| Priority | Phase | Contents | Depends on |
|---|---|---|---|
| **P0** | Decide | <ul><li>Review this audit and the POC.</li><li>Decide ownership.</li><li>Freeze edits to V1 components.</li></ul> | You |
| **P1** | Foundations consolidation | <ul><li>Add clean semantic names and Density/Layout modes to the V1 collections (additive).</li><li>Mark flat names Deprecated.</li><li>Fix inverted aliases.</li><li>Collapse text styles to about 14.</li><li>Move exploration styles and collections to Archive.</li><li>Token status labels.</li><li>Icon library.</li></ul> | P0 |
| **P1** | Core components | <ul><li>Button, Icon button, Text field, Select, Textarea, Checkbox, Radio, Switch, Segmented control.</li><li>Tabs, Nav item, Sidebar, Header, Breadcrumb.</li><li>Badge, Tag, Avatar.</li><li>Alert, Toast, Dialog, Menu, Tooltip.</li><li>Skeleton, Spinner, Progress, Pagination.</li></ul> All with descriptions and labelled boards. | P1 foundations |
| **P1** | Data components | Table cell (with Width), header, row, empty and loading rows; Metric card; Chart family (bar, legend, tooltip, axis). | Core |
| **P2** | Pilot migration | Rebuild both pilots from the library with no visual change (render diff), then apply the essential usability items you approve. | Data components; C-02/C-04/C-07 decisions |
| **P2** | Education components | Roster row, mark control (compact), grade cell, assignment card, timetable, person card, child switcher, link-request status, provenance tag. | Contracts C-01…C-08, UD-02 |
| **P3** | Patterns and templates | Filter bar, list-detail panel, bulk actions, save bar, forms, auth/OTP, error pages. Shell templates for all 5 portals. | B1-08 to B1-12 (auth and scoping) |
| **P3** | Code | `tokens.css` generation, PHP view partials, visual regression. | D-012 approval; Batch 01B security complete |

---

## 9. Proof of concept summary

**Page:** [Design System — Claude Exploration](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=47-2) (`47:2`).

**Isolation:**
- Every POC variable, text style and effect style is prefixed `Claude POC /`.
- After the build I re-checked:
  - Codex's 159 component nodes, the V1 variable counts (132 / 105 / 19) and the 125 Codex text styles are unchanged;
  - all eight pilot frames are unchanged in size;
  - no POC component is instanced outside the POC page.

**Status:** all **[Verified]**.

### 9.1 Boards and previews

| # | Board | Figma | Preview |
|---|---|---|---|
| 00 | Cover | [48:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=48-2) | [png](claude-exploration/00-cover.png) |
| 01 | Color (ramps and 20 measured contrast pairs) | [49:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=49-2) | [png](claude-exploration/01-color.png) |
| 02 | Typography | [50:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=50-2) | [png](claude-exploration/02-typography.png) |
| 03 | Spacing, density and elevation | [50:93](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=50-93) | [png](claude-exploration/03-spacing-density-elevation.png) |
| 04 | Icons | [48:12](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=48-12) | [png](claude-exploration/04-icons.png) |
| 05 | Button | [52:2](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=52-2) | [png](claude-exploration/05-button.png) |
| 06 | Text field | [53:40](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=53-40) | [png](claude-exploration/06-text-field.png) |
| 07 | Status badge and data table | [54:115](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=54-115) | [png](claude-exploration/07-status-badge-data-table.png) |
| 08 | Metric card | [56:305](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=56-305) | [png](claude-exploration/08-metric-card.png) |
| 09 | Navigation | [56:440](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=56-440) | [png](claude-exploration/09-navigation.png) |
| 10 | Composition check (Comfortable vs Compact) | [57:518](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=57-518) | [png](claude-exploration/10-composition-check.png) |

PNGs are at native 1× resolution (1440 px wide), the maximum that `get_screenshot` renders.

### 9.2 Variables (145)

| Collection | Modes | Count | Contents |
|---|---|---:|---|
| Claude POC / Primitives | Value | 68 | <ul><li>Green, Neutral, Amber, Red and Blue ramps (45 colours; the 14 approved anchors are kept exactly and described "Anchor").</li><li>Space (12), Radius (7), Size (8), Border (2).</li><li>Colour primitives have no scopes, so they are hidden from pickers.</li></ul> |
| Claude POC / Semantic | Light | 63 | <ul><li>Surface 7, Text 9, Border 6, Icon 5, Action 10, Feedback 8, Attendance 8, Data 4, Radius 4, Stroke 2.</li><li>All aliased, scoped and described where non-obvious.</li></ul> |
| Claude POC / Density | Comfortable · Compact | 8 | Control height and padding, gap, table row height, cell padding, card padding and gap, nav item height. |
| Claude POC / Layout | Desktop · Tablet · Mobile | 6 | Page margin, section gap, gutter, columns, sidebar width, content max width. |

All 145 variables have WEB code syntax `var(--bs2-…)`.
- The prefix matches Codex's `--bs2-` convention and avoids Bootstrap 5's own `--bs-*` namespace.
- Where a POC name equals a V1 name (e.g. `Surface/Canvas`), the CSS name is the same on purpose: the POC is a candidate *shape* for V1, not a second token set to ship.

### 9.3 Styles

- **Text (14):**
  - Display/Page title 36/44, Display/Page title mobile 28/36;
  - Heading/Section 22/28, Heading/Subsection 18/24;
  - Metric/Feature 56/60, Metric/Large 36/40, Metric/Medium 24/28 (all in Bricolage Grotesque);
  - Body/Medium 14/22, Body/Medium strong, Body/Small 13/20;
  - Label/Medium 14/20, Label/Small 12/16;
  - Caption 12/16, Data/Numeric 14/20 (all in Inter).
- **Effects (5):**
  - Elevation/0 Flat, 1 Raised, 2 Overlay (matches V1 overlay), 3 Modal;
  - Focus/Ring (a 2 px white gap plus a 2 px focus ring).

### 9.4 Components and properties

| Component | ID | Variants | Properties |
|---|---|---|---|
| Icon/* (19) | `48:21`… | – | Stroke bound to Icon/Default; used through instance swap |
| Button | `52:407` | Variant (Primary, Secondary, Tertiary, Danger) × State (Default, Hover, Pressed, Focus, Disabled) × Size (Default, Small) = 40 | Label (text), Show leading icon, Show trailing icon, Busy (boolean), Leading icon, Trailing icon (instance swap) |
| Text field | `53:127` | State (Default, Hover, Focus, Error, Disabled, Read-only) = 6 | Label, Value, Helper (text); Show label, Required, Show helper, Show leading icon, Show trailing icon (boolean); Leading icon, Trailing icon (instance swap) |
| Status badge | `54:140` | Status (Present, Late, Absent, Unmarked) = 4 | Fixed icon and word per status (deliberately no text property) |
| Table header cell | `54:151` | Align (Left, Right) = 2 | Label (text), Sortable (boolean) |
| Table cell | `54:169` | Type (Text, Strong, Numeric, Status, Person) = 5 | Text, Secondary, Initials (text); nested Status badge exposed |
| Table row | `54:242` | State (Default, Hover, Selected, Attention) = 4 | Five exposed Table cell instances |
| Metric card | `56:382` | Emphasis (Default, Featured) × State (Ready, Loading, Unavailable) = 6 | Label, Value, Context, Comparison (text); Show icon, Show comparison (boolean); Icon (instance swap) |
| Nav item | `56:473` | State (Default, Hover, Selected, Focus) = 4 | Label, Count (text); Show count (boolean); Icon (instance swap) |
| Sidebar | `56:476` | – | Role, Section label (text); 8 exposed Nav item slots and Sign out |

**Measured quality:**

| Measure | Result |
|---|---|
| Fills bound | 231 / 231 |
| Strokes bound | 138 / 138 |
| Texts with a text style and bound fill | 145 / 145 |
| Components described | 28 / 28 |
| Raw vectors outside icon components | 0 |
| Nested instances | 204 |

### 9.5 Problems found while building (kept visible on purpose)

- **Nested cell widths** could not be overridden through the API inside row instances. The composition uses equal-width columns. The proposal adds a cell `Width` variant.
- **Shared TEXT properties** show one default across variants. That is why the Table cell specimen reads "Value", and why the Status badge has no text property.
- **Buttons initially rendered at a fixed 120 px.** `resize()` locks the sizing mode; I caught this in the render review and fixed it to hug. The same failure mode explains the fixed-width V1 button.

---

## 10. Limitations and unresolved dependencies

- **Live references:** Dribbble pages not opened; static images only.
- **Runtime:** nothing here is implemented or tested in the application. Authenticated pages remain unguarded until B1-08/B1-09, so no authenticated UI testing has been done (unchanged engineering constraint).
- **Product decisions needed before the pilot changes in section 5:**
  - C-02 (expected marks);
  - C-04 (school scoping);
  - C-07 (auto-mark precedence and bulk marking);
  - UD-02;
  - whether "Excused" exists as a status. The POC deliberately shows only the four statuses the current design uses.
- **Shared variable namespace:** the POC collections are visible to anyone editing this file. If you reject the direction, I will delete the page, the 4 collections and the 19 styles in one step.
- **Codex ownership:** AGENTS.md assigns `docs/design/` and the Figma file to Codex. I added only the two requested documents, the preview folder and one new page. Any adoption of this direction needs a coordination note in TASKS.md, which I have not edited.
