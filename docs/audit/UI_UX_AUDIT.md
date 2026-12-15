# UI/UX and Design System Audit

Evidence tags: **[V]** verified in source · **[A]** assumption · **[R]** runtime/visual verification needed (Playwright or a browser) · **[P]** proposed.

> **Scope note (collaboration model).** This document **inventories** the current interface and proposes a token and component **architecture** for engineering. It deliberately does **not** set a new visual direction (palette, typography choice, layout style). That is owned by the Design Lead (Codex), whose approved Figma design system will fill the token values and component specs referenced in §8.

Methodology: static analysis of CSS in `<style>` blocks, inline `style=""` attributes, per-portal CSS files and markup patterns. No screenshots were taken in this phase, so every visual and responsive claim is marked [R] unless it follows directly from the code.

Related: [INFORMATION_ARCHITECTURE](INFORMATION_ARCHITECTURE.md) · [MODERNIZATION_RECOMMENDATIONS](MODERNIZATION_RECOMMENDATIONS.md) · [DESIGN_SPECS.md](../../DESIGN_SPECS.md)

---

## 1. Visual languages currently in the product

| # | Surface | Framework | Font (declared) | Primary color(s) | Character | Tag |
|---|---|---|---|---|---|---|
| 1 | Landing, sign-in, registration, OTP | Custom CSS | **Lato** (loaded) | `#5B8FFC` (sign-in); landing defines `--primary-blue: #FFBF00`, which is **amber** | Figma-derived, split-screen, 8px radius | [V] |
| 2 | Teacher portal | Bootstrap 5.1.3 + inline CSS | **Nunito** (declared, **never loaded**, so a system fallback is used) | `#4e73df`, `#1cc88a`, gradient `#667eea → #764ba2` | "SB Admin 2"-style plus purple gradients | [V] |
| 3 | Student portal | Bootstrap 5.1.3 + `assets/css/modern-*.css` | Nunito (not loaded) | `#4e73df`, `#20c997`, Bootstrap 4 status colors | Gradient cards; per-subject colors | [V] |
| 4 | Parent portal | Bootstrap 5.1.3 + `assets/css/modern-parent-*.css` | Nunito (not loaded) | `#5e72e4`, `#825ee4`, `#2dce89`, `#fb6340` | "Argon"-style palette | [V] |
| 5 | Principal portal | Bootstrap 5.1.3 + inline CSS | **Segoe UI** and Nunito, mixed | `#7c4dff`/`#8b5cf6`, `#059669`, Tailwind-like tints | Purple, Tailwind-like | [V] |
| 6 | Admin portal | AdminLTE 3.2 / Bootstrap 4.6 | Source Sans Pro (loaded) | AdminLTE dark sidebar | Stock AdminLTE | [V] |
| 7 | `public/` | eLEARNING template, Bootstrap 5.0 | Template default | Template default | Third-party template | [V] |

Consequence: a user who moves from the landing page (Lato, blue) to sign-in (Lato, blue) to the parent dashboard (system font, Argon indigo) sees three brands in three clicks. [V] (visual confirmation [R])

## 2. Color audit

| Metric | Value | Tag |
|---|---|---|
| Distinct 6-digit hex colors in the portal CSS | **185** | [V] |
| `linear-gradient` declarations | 308 (teacher 69, student 70, parent 97, principal 72) | [V] |
| Distinct `box-shadow` definitions | 59 | [V] |
| CSS custom properties | defined per page/portal, **conflicting names**: `--primary-color` is `#4e73df` in teacher and `#5e72e4` in parent; `--danger` is `#dc3545` (student) and `#f5365c` (parent) | [V] |
| Semantic status colors | Four different "success" greens (`#1cc88a`, `#28a745`, `#2dce89`, `#059669`) and four "danger" reds | [V] |
| Brand naming bug | `css/landing.css` names amber `#FFBF00` `--primary-blue` / `--button-blue` | [V] |
| Contrast | Several white-on-gradient and gray-on-light combinations need measuring (for example `#858796` secondary text on `#f8f9fc`) | [R] |

## 3. Typography

| Finding | Tag |
|---|---|
| Lato is loaded only on landing and auth pages; the portals declare Nunito but never load it, so the rendered font depends on the operating system | [V] |
| The principal portal mixes `'Segoe UI', Tahoma…` (6 declarations) with Nunito (6) | [V] |
| Admin uses Source Sans Pro (AdminLTE default) | [V] |
| Font sizes mix `rem`, `px` and `em`. The most common sizes are 0.875rem, 0.8rem, 3rem, 2.5rem, 1.5rem, 0.75rem and 2rem, and more than 14 distinct sizes appear, with no defined scale | [V] |
| DESIGN_SPECS defines a type scale only for auth (48 / 24 / 16 / 14 / 12 px) | [V] |

## 4. Spacing, radius, layout and responsiveness

| Aspect | Observation | Tag |
|---|---|---|
| Spacing | Padding values are mostly rem-based (1rem ×139, 1.5rem ×77, 0.5rem, 0.75rem, 2rem) with px exceptions (20px, 12px, 10px); roughly an 8px grid but not enforced | [V] |
| Border radius | 10px ×91, 8px ×63, 15px ×47, 12px ×31, 0.35rem, 0.375rem, 20px, 25px, 50px: **10+ radius values** | [V] |
| Breakpoints | Almost only `max-width: 768px` (24 uses); 480 / 576 / 992 / 1200 px each appear once or twice | [V] |
| Portal layout | Bootstrap grid with the sidebar as `col-md-2` and content as `col-md-10` (for example [teacher/index.php:254](../../portal/teacher/index.php#L254)); there is **no off-canvas or toggle behavior**, so below 768px the sidebar stacks above the content | [V] layout, [R] visual |
| Admin layout | AdminLTE `wrapper` / `main-sidebar` / `content-wrapper` with a push-menu | [V] |
| Auth layout | 50/50 split screen; the form stacks on mobile per DESIGN_SPECS | [V] / [R] |
| Motion | 99 `translateY` hover lifts and many transitions; **no `prefers-reduced-motion` handling** | [V] |
| Print | Only the student dashboard has `@media print` | [V] |

## 5. Component inventory

| Component | Current implementations | Issues | Tag |
|---|---|---|---|
| **Buttons** | Bootstrap `btn-*` (269 uses), custom `.auto-run-btn`, `.quick-send-btn`, gradient buttons, AdminLTE buttons | Several sizes, radii and gradient fills; loading states are hand-made per page | [V] |
| **Form controls** | Bootstrap `form-control`/`form-select`; custom auth inputs (48px, icon right); AdminLTE forms | 51 `<label for>` for 331 inputs; validation is client-side `alert()` | [V] |
| **Tables** | Plain Bootstrap tables (509 `table` references); admin uses DataTables-style AJAX rendering | No shared sort, filter or pagination pattern; pagination exists only on principal pages; responsiveness not checked [R] | [V] |
| **Cards** | 135 `class="card…"` plus custom stat cards with gradients | 4+ stat-card variants | [V] |
| **Modals** | Bootstrap modals (363 references); admin AdminLTE modals | Forms inside modals rebuilt per page | [V] |
| **Feedback** | `alert()`/`confirm()` ×199; custom `showToast()` on some principal pages (33 toast references); inline alerts | Inconsistent; native dialogs block the page and are not themeable | [V] |
| **Badges / status pills** | Bootstrap badges (264) | Status-to-color mapping differs per portal (present/absent/late) | [V] |
| **Navigation** | 40 copies of the sidebar; AdminLTE sidebar; landing navbar | See [INFORMATION_ARCHITECTURE §3](INFORMATION_ARCHITECTURE.md#3-navigation-structures) | [V] |
| **Charts** | Chart.js (CDN and v2.9.4 local), 10 `<canvas>` elements | Chart colors hard-coded per chart | [V] |
| **Calendar** | FullCalendar 5.11 (principal schedule) | Only instance | [V] |
| **Progress bars** | 130 references | Mixed gradient and solid fills | [V] |
| **Empty, loading and error states** | Ad hoc spinners (17); "coming soon" alerts | No standard pattern | [V] |
| **Avatars / images** | `via.placeholder.com` external placeholders | Depends on a third party; missing image fallback | [V] |

## 6. Accessibility concerns

| # | Concern | Evidence | Severity | Tag |
|---|---|---|---|---|
| 1 | Form inputs without programmatic labels | 51 `<label for>` / 331 inputs across portals | High | [V] |
| 2 | Click handlers on non-interactive elements (`div`, `tr`, `span`, `td`, `li`) | 21 occurrences | High | [V] |
| 3 | Native `alert()`/`confirm()` for errors and success | 199 calls | Medium | [V] |
| 4 | Very few ARIA attributes in the portals (17); no `aria-current` on the active nav item; no skip link | — | Medium | [V] |
| 5 | Few custom focus styles (12 `:focus` rules), while many custom buttons and links override Bootstrap styles | — | Medium | [V] / [R] |
| 6 | No reduced-motion support despite pervasive hover animation | — | Low | [V] |
| 7 | Color-only status (attendance present/absent/late, grade colors) | badges and pills | Medium | [V] / [R] |
| 8 | Contrast of gradient backgrounds and gray text | — | Medium | [R] |
| 9 | Images without `alt` | 5 | Low | [V] |
| 10 | The OTP input uses 6 separate single-character fields; screen-reader grouping and paste support need checking | [portal/verify_otp.php:253-258](../../portal/verify_otp.php#L253) | Medium | [R] |
| 11 | Fake controls: testimonial arrows and the language switch do nothing | auth pages, landing | Low | [V] |
| 12 | `<html lang="en">` is present, but the Spanish toggle does not change the language | landing | Low | [V] |

A full WCAG 2.2 AA audit should be run with Playwright plus axe-core once an isolated environment exists. Installing axe-core needs dependency approval. [P]

## 7. DESIGN_SPECS.md gap analysis

| Covered | Not covered |
|---|---|
| Sign-in states (inactive, active, reveal password, incorrect email or password), student and parent registration, OTP (planned), the auth color and type scale, inputs, primary button, checkbox, testimonial card, split-screen layout | Any authenticated portal screen; navigation; tables; cards; modals; toasts; badges; charts; empty, loading and error states; dark sidebar vs light; responsive behavior of dashboards; accessibility targets; iconography rules; data-visualization colors; brand name and logo usage |

Inconsistencies between the spec and the implementation:
- The spec says the logo text is "Maryland School"; the README and project names say PGCPS and Baltimore. [V]
- The spec marks the landing page "80% complete", yet the landing CSS uses amber instead of the spec's `#5B8FFC`. [V] Whether this is intentional is a design decision. [A]

## 8. Proposed design-system architecture for engineering [P]

These are **structural** proposals. All token values come from Codex's approved Figma variables.

### 8.1 Token layers

```
tokens.css
├── Primitive tokens     --color-blue-500, --space-4, --radius-md, --font-size-300 …   (values from Figma)
├── Semantic tokens      --color-action-primary, --color-text-muted, --color-status-absent,
│                        --color-surface-raised, --focus-ring …                        (map to primitives)
└── Component tokens     --button-height-md, --sidebar-width, --table-row-height …      (only where needed)
```

- One file, loaded first on every page, replacing the per-portal `:root` blocks. [P]
- The **status palette is defined once** (present, absent, late, excused; grade bands; message states) and shared across all roles. [P] *(Note, 2026-12-12: "excused" was a proposal only. It is not an attendance status in the schema or the application; see `docs/design-system/ATTENDANCE_SCOPE_FINDINGS.md`.)*
- Role differentiation (if Design wants it) comes only from a semantic `--color-role-accent`, never from separate palettes. [P]
- Figma variable names should map 1:1 to CSS custom property names to simplify handoff (Code Connect is optional). [P]

### 8.2 Component layer (server-rendered PHP partials + CSS)

| Partial | Replaces |
|---|---|
| `layout/head.php`, `layout/app-shell.php` (sidebar + topbar + content slot) | 40 sidebar copies, per-page `<head>` |
| `nav/sidebar.php` driven by a per-role menu array | hard-coded menus and active states |
| `ui/stat-card.php`, `ui/card.php` | 4+ stat-card variants |
| `ui/data-table.php` (+ small JS for sort, filter, paginate) | ad hoc tables |
| `ui/form-field.php` (label, input, help, error, ARIA) | unlabeled inputs |
| `ui/modal.php`, `ui/confirm-dialog` (JS) | per-page modals, `confirm()` |
| `ui/toast.js` | `alert()` |
| `ui/badge.php` (status → token) | per-portal badge colors |
| `ui/empty-state.php`, `ui/skeleton` | ad hoc spinners and "coming soon" |

### 8.3 Handoff contract with Design (proposed)

1. Codex delivers the Figma variables (primitives + semantics), the component specs with states, and the screen designs per portal.
2. Claude implements `tokens.css` and the partials, then migrates screens **only from approved frames**.
3. Visual QA uses Playwright screenshots at agreed breakpoints, compared against Figma (Codex owns approval).
4. Open design decisions that Codex should resolve: **brand name**, logo, primary palette (blue `#5B8FFC` vs the amber landing), typography (Lato across the product?), role-accent policy, dark sidebar vs light sidebar, chart palette.

## 9. Styling inconsistencies by portal (quick reference)

| Portal | `<style>` CSS lines | Inline `style=""` | External CSS | Notable issues |
|---|---|---|---|---|
| Teacher | ≈ 2,440 | 29 | none | Purple gradients; profile and reports pages built on static data |
| Student | ≈ 1,200 | 29 | 4 files (≈ 2,320 lines) | Subject-specific color variables (`--english-color`…) |
| Parent | ≈ 2,220 | 53 | 2 files (≈ 1,120 lines) | Two `--primary-color` values in the same portal |
| Principal | ≈ 2,860 | 145 | none | Tailwind-like palette; Segoe UI; the most inline styles |
| Admin | 0 | 71 | AdminLTE | Bootstrap 4; broken asset paths |
| Auth / landing | — | some | 3 files (≈ 2,040 lines) | The best-documented surface (DESIGN_SPECS) |
