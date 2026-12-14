# Visual Baselines

**Established:** 2026-12-12 (Phase 0). **Policy:** [PHASE_1_PLAN.md §9](PHASE_1_PLAN.md#9-validation-and-visual-regression).

The approved pilot frames in the product file (`jyGwpHE6PT3YMphxNM8x0o`) are the visual baseline for the library migration. They were exported fresh through the Figma MCP (`get_screenshot`, 1×) on 2026-12-12. All 11 frames were **byte-identical** (sha256) to the PNGs Codex had already committed in `docs/design/design-system-v1/`. So:

- Figma rendering of unchanged frames is deterministic.
- Codex's committed PNGs are the baseline files. No duplicate copies are kept.
- Any future export that is not `IDENTICAL` means that something in the frame, its bindings or the renderer has changed.

| Baseline file (`docs/design/design-system-v1/`) | Frame | Node | sha256 |
|---|---|---|---|
| principal-1440.png | Principal V2, 1440 | 22:52 | 52cf2f9c56d0df694acf147e46e0b55c49c49d514b9bda6604143903b0392cf5 |
| principal-1280.png | Principal, 1280 | 32:2 | 52582cf8c4c492ea89ae8fa59c385cfd1bb9d2e2b263ea261f8c66455384482d |
| principal-768.png | Principal, 768 | 32:182 | 46555f13366d1cb0ee7225a38583d509952159c8444d1eafef2e8244b1124cae |
| principal-390.png | Principal, 390 | 32:311 | eea41ee1ff890fbfcb421ef0b432ab324aed35e9db0536d5e5d9e2e0eac077a0 |
| principal-reporting-states.png | Principal reporting states | 32:438 | 29a50d48e02baf37e292583f7a13d49e160562762c16b34377d1824adeb37115 |
| teacher-attendance-1440.png | Teacher attendance, 1440 | 31:2 | 5f13734513586e892865d4ffdcee54c3ad84d1ec4b689bb618493b68b4a80559 |
| teacher-attendance-1280.png | Teacher attendance, 1280 | 31:218 | 7946699a3974487b714b2e79a84c28e3106b8f1eafe62627954a0fa3b0dd12d1 |
| teacher-attendance-768.png | Teacher attendance, 768 | 31:434 | f125234bbd96f0179b0c875cd39037d9ec30369c22eae6dbb6d4b76861437347 |
| teacher-attendance-390.png | Teacher attendance, 390 | 31:580 | 07992336d16c35ae08537e6bcd8d3628933c01deebff766c83a0570712c89590 |
| teacher-attendance-states.png | Teacher attendance states | 31:747 | aa1e2c153eb4bbae22686da3e5f85c7e23f243a2158414508053ec0b57efbe0b |
| teacher-mobile-drawer.png | Teacher mobile drawer | 31:913 | e3f41d50a4f7ffeb6c8d9b7c5175622c9ad8d278716c542dcc493c84fb20a3cb |

`foundations.png` (sha256 efdf14c7…) is Codex's foundations board. It is not a product screen and is not part of the regression set.

## How to compare

1. Export the candidate frames into a scratch folder, using the same file names. Use `principal-1440-v2.png` for 22:52, or map it with `--map`.
2. Run:

   ```
   node tools/design/png_diff.mjs docs/design/design-system-v1 <candidateDir> --map=principal-1440-v2.png:principal-1440.png
   ```

3. Read the result:
   - `IDENTICAL`: sha256 equal.
   - `PASS`: changed pixels (any channel off by more than 8/255) are at or below 0.1%.
   - `FAIL`: changed pixels are above the limit.
   - `SIZE`: the dimensions differ.
   - `MISSING`: there is no candidate file.

   Exit code 1 means at least one frame did not pass.

The tool is dependency-free Node (22). It decodes 8-bit, non-interlaced PNGs. It was verified on 2026-12-12 against identical files, re-encoded identical pixels, a size mismatch and a 5,000-pixel mutation.

## Phase 1 check (2026-12-12)

After Phase 1, all 11 frames were re-exported from the product file at 1× through `get_screenshot` (maxDimension = the frame's longest side) and compared:

```
node tools/design/png_diff.mjs docs/design/design-system-v1 <scratch>/regress-p1 --map=principal-1440-v2.png:principal-1440.png
```

Result: **11 of 11 `IDENTICAL`** (sha256 equal). The approved frames, their bindings and the frozen collections are unchanged.

## Phase 2 check (2026-12-12)

Approved frames, exported again after Phase 2: **11 of 11 `IDENTICAL`**.

Three approved areas were also rebuilt from library components. The images are in [previews/phase-2/compositions/](previews/phase-2/compositions/) (`*-approved.png` and `*-library.png`).

| Area | Result |
|---|---|
| Principal sidebar, 224 × 960 | `IDENTICAL` |
| Principal top bar, 1216 × 72 | `IDENTICAL` |
| Teacher field row, 1160 × 110 | `FAIL`: 150 px, 0.1176% against a 0.1% limit. All changed pixels are inside the three icon boxes. The library draws the calendar and chevron differently (CR-07, approved). |

### Accepted exception: Teacher field row (D-032)

| | |
|---|---|
| Scope | Only the Teacher field row composition: approved node 31:67 (1160 × 110) against library node 46:529 |
| Size | 150 px, 0.1176% |
| Cause | The library icon family (CR-07) |
| Confirmed again in Phase 3 | All 150 px are in three places: calendar icon (90 px), first select chevron (30 px), second select chevron (30 px). No pixel differs anywhere else. |
| Limit | Stays at 0.1% for every other comparison. Any changed pixel outside those three icons is a failure. |

## Phase 3 check (2026-12-12)

Approved frames, exported again after Phase 3: **11 of 11 `IDENTICAL`**.

Ten approved areas were rebuilt from Phase 3 components (board 5.5, node 87:309). Same rule: more than 8/255 on any channel, limit 0.1%. Pixels in the rounded outer corners are skipped because the two files have different page backgrounds.

| Area | Result |
|---|---|
| Featured metric | `PASS`, 1 px |
| Recording coverage | `PASS`, 2 px. The component is 1 px taller than the approved 105. |
| Lowest day insight | `PASS`, 1 px |
| Daily chart | `PASS`, 77 px, 0.0684% |
| Daily records table | `PASS`, 38 px, 0.0212% |
| Save bar | `PASS`, 0 px |
| Loading roster | `PASS`, 37 px, 0.0406%. Compared over the top 140 px, because the approved frame is 28 px taller. |
| Absent metric | `FAIL`, 274 px, 0.8796%. Icon tile only, 2 px further left (CR-09). |
| Missing attendance metric | `FAIL`, 287 px, 0.9213%. Same cause (CR-09). |
| Saved alert | `FAIL`, 47 px, 0.1135%. Check icon only (CR-10). |

### Closeout check (2026-12-12, after the Phase 3 approval)

Everything was exported and compared again after the approval edits.

- Approved frames: **11 of 11 `IDENTICAL`**.
- Ten rebuilt areas: the same result as above (the chart moved from 77 to 80 px, 0.0711%, still `PASS`).
- Teacher field row: 150 px, 0.1176%, in the same three icons and nowhere else.

## Phase 4 check (2026-12-12)

Approved frames, exported again after Phase 4: **11 of 11 `IDENTICAL`**.

The first four students of the approved Teacher roster were rebuilt from library parts (board 8.7, node 128:8053). Same rule and limit; the 10 px corners are skipped.

| Width | Result | Where |
|---|---|---|
| 1440 | `FAIL`, 0.6054 to 0.7780% | Option icons and the status label |
| 768 | `FAIL`, 0.2438 to 0.3786% | Option icons only |
| 390 | `FAIL`, 4.4209 to 4.5405% | Contents move 1 px because the padding is even. Height is the same. |

Approved as CR-11 (D-034), as an exception for these causes only. A second check confirmed that nothing else changed: student names and record sources have 0 changed pixels, and every difference is inside the four options or the status label. The 0.1% limit stays for everything else.

## Phase 5 check (2026-12-12)

Approved frames, exported again after the Phase 5 templates were built: **11 of 11 `IDENTICAL`**. The named version in the product file was saved right after this check. Later edits on that day were made only in the library file.

## Phase 6 check (2026-12-14)

Approved frames, exported again after all 47 product screens were built: **11 of 11 `IDENTICAL`**.

The library copies of the same screens: 7 `PASS`, 4 `FAIL` (Teacher 1440, 1280, 390 and menu). All four come from CR-07 and CR-11 and stay inside their allowed areas. Numbers and links are in the [Phase 6 report](PHASE_6_REPORT.md). The limit and the images are unchanged.

## Version 2.0 additions check (2026-12-14)

Approved frames, exported again after the 4 new screens and 18 updates were built: **11 of 11 `IDENTICAL`**. The limit and the images are unchanged. The additions have no baseline images yet: the approved frames (D-043) are exported from the final Figma version when their screen is built.

### Intentional differences (approved)

The baseline images are not edited to hide these. The tool still reports `FAIL` for them, and each must match this list exactly.

| Difference | Expected result | Allowed area | Approved in |
|---|---|---|---|
| Absent metric card | 274 px, 0.8796% | Icon tile only | CR-09, D-033 |
| Missing attendance metric card | 287 px, 0.9213% | Icon tile only | CR-09, D-033 |
| Saved alert | 47 px, 0.1135% | Check icon only | CR-10, D-033 |
| Teacher field row | 150 px, 0.1176% | Calendar icon and two chevrons only | CR-07, D-032 |
| Teacher roster rows | 1440: 421 to 541 px per row. 768: 103 to 160 px. 390: 2,663 to 2,735 px per card. | The four options and the status label only. Names and sources must stay identical. | CR-11, D-034 |
| Sidebar margins and groups | Not compared with the live component | Whole sidebar; the Phase 2 copy on board 4.7 is still identical | D-032, D-033 |

### Unexpected regressions

None.

The Phase 2 sidebar result applies to the frozen copy on board 4.7 (77:1722). The live sidebar differs on purpose since D-032.

## Additional safeguard

Done on 2026-12-12: the product file has the named version **"Pre-migration baseline 2026-12-12"** (2432265543919175286). It is a restorable copy of the frames as well as the images.
