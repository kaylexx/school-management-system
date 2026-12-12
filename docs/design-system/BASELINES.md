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

## Additional safeguard (owner action)

Save a named version in the product file's version history, for example **"Pre-migration baseline 2026-12-12"**. This keeps a restorable copy of the frames as well as the images.
