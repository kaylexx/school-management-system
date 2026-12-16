# V2-01 independent review

**Initial review:** `e994c64` on `redesign-v2`. **Reviewer:** Codex. **Final correction verdict: Pass at `c8e692c`.** Recommend V2-01 for owner acceptance.

| Severity | Finding and evidence | Correction and recheck |
| --- | --- | --- |
| Medium | **Removed home address breaks an existing return-home link.** `portal/student_enroll.php:62` points to `../index.html`. The enrollment entry still returned 200 locally, while its home link’s target returned W-06 with HTTP 404. Old external bookmarks to the previous root filename have the same outcome. Legacy pages' relative `public/index.html` links are a separate pre-existing issue. | Preserve the former root URL with a narrowly scoped redirect for GET/HEAD to the new homepage. Test that target, the existing enrollment return link, a genuinely missing nested public route, and unchanged portal and private-path status codes. |
| Medium | **Hero contrast misses the approved screen requirement.** The W-01 specification calls for 4.5:1 for white text over photos. The committed contrast evidence reports the title at 3.47:1 at 768 px. The builder evaluated it against a 3:1 large-text threshold. The project specification is the acceptance target. | Use the approved darker-overlay allowance to reach 4.5:1 over the title and recheck all white hero text at the approved widths and the 1024 breakpoint. |
| Low | **Shared target size falls short of the 44 px project contract.** Builder measurements and CSS show the logo at 40 px and desktop footer links at 32 px high. | Increase the interactive hit areas while preserving the visual alignment, or record an explicit owner exception. Check centering and reflow at 320 px and in desktop footer columns. |

No critical or high finding was observed within the reviewed scope. The approved temporary gating, FAQ omissions, semantic heading, wrapped brand, darker overlays, JPEG use, placeholder copy and retained legacy pages are accepted review adjustments. Keep institutional facts and media rights at their existing release gate.

## Independent verification

- The public-site CLI suite passed 159/159. Its expected 404 for the former home filename does not cover the caller regression above. The public W-06 response uses 404, both public pages load the shared assets, and the former template direct-access deny remained 403.
- PHP lint passed on all four changed PHP files. The guard inventory found zero unclassified portal routes. The read-only migration status reported all 24 migrations applied.
- All 12 baseline suite commands independently exited 0. This includes authentication (23), route guards (163), login hardening (12), registration (32), simulated notifications (30), attendance reporting (5), school authority integrity (18), legacy relationship containment (18), scoped relationship HTTP (76), offline staff identity, verified workflow HTTP and the development dataset (41).
- A bounded Chromium/Edge Playwright run with external page requests blocked verified W-01 at 320, 390, 768, 1024, 1280 and 1440 px and nested W-06 at 320, 390 and 1440 px. All statuses matched, there was one h1 per page, no horizontal overflow or failed asset response, and zero outbound requests. The first tab reached the skip link, activation focused main, and the native menu opened on Close and restored focus to its opener on Escape. Its About link closed the menu and moved to the fragment.
- Visually compared fresh captures with the frozen phase-8 reference exports for W-01 at 390/768/1440 and W-06 at 390/1440. Layout, hierarchy, card arrangement and W-06 recovery action align subject to the accepted omissions. Fresh one-shot captures did not force offscreen lazy assets into view. For below-fold imagery and contrast, reviewed the committed full-scroll capture evidence and measured contrast report. This was a sampled visual review rather than pixel equivalence.
- The supplied CDP driver exited at its Page.enable handshake during the first bounded attempt. The Chromium/Edge fallback completed. Real browser zoom, screen readers, Safari, Firefox, real devices and slow-network performance remain unverified in this review.

[Builder evidence](evidence/v2-01/README.md) · [Review package](V2_01_REVIEW_PACKAGE.md) · [Frozen handoff](../design-system/V2_FINAL_HANDOFF.md)

## Final correction recheck

| Finding | Independent result at `c8e692c` |
| --- | --- |
| Former home URL | Corrected. The Apache suite exercised GET and HEAD 301 to the site root, Student enrollment return-home link, non-redirect POST, nested public 404 and existing forbidden routes. |
| Hero contrast | Corrected in the sampled widths. Browser captures with text hidden sampled every pixel within 48 text boxes across 320, 390, 768, 900, 1024, 1100, 1180, 1279, 1280 and 1440 px. Lowest result was 4.551:1 at 320 px. At 768 px, the lowest was 7.566:1. |
| Interactive targets | Corrected. The affected home and footer links measured at least 44×44 CSS px at ten widths on W-01 and at 320, 390 and 1440 on W-06. No W-01 horizontal overflow was observed. |

The focused public suite passed 169/169. Auth 23/23, route guards 163/163, login hardening 12/12, registration 32/32 and the synthetic dataset 41/41 passed sequentially. Read-only migration status still showed 001–024 applied. Tests ran locally, with outside browser requests blocked and notifications simulated. The comprehensive V2-01 review was outside this correction recheck. Owner acceptance remains separate.
