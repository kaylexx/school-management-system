# V2-01 evidence (2026-12-15, Claude)

Taken from http://localhost/pgcps/ with the final V2-01 files, in headless Chromium (Playwright build 1255). Every host other than localhost was blocked. No account and no session were used. The pages show no personal data. See the [review package](../../V2_01_REVIEW_PACKAGE.md).

| File | What |
|---|---|
| `W-01-1440.jpg`, `-1280`, `-1024`, `-768`, `-390`, `-320` | Full homepage at each width |
| `W-01-390-menu.jpg` | Menu open at 390. The ring on Sign in shows keyboard focus. |
| `W-06-1440.jpg`, `W-06-390.jpg` | Page not found (HTTP 404) |
| `W-01-forced-colors-1440.jpg`, `W-06-forced-colors-390.jpg` | Forced colours (simulated) |
| `capture-results.json` | Per capture: status, height, overflow, header overlap, broken images, fonts, console messages, failed and outside requests |
| `browser-checks.json` | Skip link, menu keyboard test, desktop focus order, overflow sweep at 25 widths, landmarks and headings, small targets, contrast on solid backgrounds, reduced motion |
| `hero-text-contrast.txt` | Contrast of the white text over the header photo: the brightest background pixel and the average behind each text box |

To repeat:
- `node tools/design/cdp_public.mjs capture <dir>`, `node tools/design/cdp_public.mjs checks <dir>` and `node tools/design/cdp_public.mjs scrim <dir>`;
- then `powershell -File tools/design/scrim_contrast.ps1 -dir <dir>`.
