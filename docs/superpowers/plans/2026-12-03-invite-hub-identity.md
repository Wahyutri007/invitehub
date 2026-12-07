# Invite Hub public identity implementation plan

**Goal:** Redesign the complete landing with a distinct elegant and premium identity, preserving all existing public catalog and account/package flows.

**Design:** /DESIGN.md. **Product truth:** /PRODUCT.md.

**Implementation:** Shared marketing layout/header/footer, local monogram SVG and fonts, scoped CSS and small menu/advertising JavaScript. Reuse existing catalog and database package data. No new dependencies, imports, commits or database branding writes.

Refinement requested after the first version: preserve the elegant plum/ivory identity but make the page more natural. Replace formulaic poetic copy with concrete invitation language; use a rectangular photograph and upright preview, remove decorative seals and repeated taglines, bring the complete catalog directly below the hero, and combine features/how-to into one quieter section. Keep all configured content, prices, catalog filters and account destinations. Static Blade/CSS edits only; verify existing focused tests and inspect the rendered result at desktop, tablet and phone widths.

Catalog-card reference request: use one shared preview format across public and dashboard cards. Preserve original Akad Digitech mockup artwork; present portrait screenshots from other themes as two upright phone frames on a square studio backdrop, inside the same landscape thumbnail area. Use each theme's existing image for the full cover and detail view; no new raster files, iframe previews, provider changes or database writes. Keep labels, original preview links, access rules and application forms. Verify portrait/mockup/empty-image cases, all focused catalog tests and rendered desktop/mobile cards.

Ngrok priority fix: `base_url()` now uses the actual web request origin and recognizes HTTPS forwarded by a loopback proxy or explicitly trusted proxy. Console commands retain configured BASE_URL. `safe_public_url()` rebases stored application assets/uploads to that origin while preserving external URLs, other service ports and non-asset URLs. RED reproduced localhost CSS/image URLs; targeted tests pass 22/22 (90 assertions), including proxy trust, local access, console fallback and original catalog/application behavior.

Live recovery and verification completed on 2026-12-04. MySQL was stopped and its startup log reported insufficient space for `ibtmp1`. Temporarily archived generated research screenshots with SHA-256 verification to free startup space, then started the existing Laragon MySQL configuration/data on loopback. InnoDB completed normal crash recovery and released temporary space. All 81 research screenshots were restored to their original paths with hashes checked. No database records, configuration or ngrok tunnel settings were replaced. The existing PHP server recovered once MySQL became available; no PHP process restart was needed.

Verified through the actual ngrok domain: 132 wedding cards rendered with loaded CSS/fonts/images, no localhost image URLs and no page overflow; the other-event page rendered 40 cards. Public preview covers from IndoInvite and Akad Digitech loaded with original content and no localhost resource URLs. Captures are `storage/app/catalog-design-research/ngrok-restored-catalog.jpg`, `ngrok-preview-indoinvite.jpg`, `ngrok-preview-akad.jpg` and `ngrok-preview-akad-mobile.jpg`. The code-native paired-phone catalog treatment is visible in the public capture. Owned browser session closed.

Refinement verified on 2026-12-04: focused tests remain 13/13 passing (67 assertions). Inspected desktop/phone hero, desktop pricing and tablet how-to captures in `storage/app/catalog-design-research/natural-*.jpg`. At 1440, 1024, 768, 390 and 320px, no horizontal page overflow; hero photograph renders with square corners and preview stays upright. Mobile navigation opens/closes with focus return, FAQ toggles, Floral returns 16 designs, monochrom search returns one, and Acara lain returns 40, all on the homepage. All 132 wedding designs remain available. Hidden image ads stay hidden. Browser error log empty; owned browser session closed. Scoped detector: zero primary findings, 92 advisory observations on secondary shades, responsive typography and small artwork corners. JavaScript syntax and scoped diff checks pass. No additional full-suite run for these static changes; the earlier import failures below remain outside this refinement.

- [x] Add regression coverage for working hero preview, empty-catalog fallback and real package pricing/discount/account destinations. Confirm failure before implementing the views.
- [x] Build the shared marketing identity and complete home content, keeping all catalog results and configurable Syar'i/advertising content.
- [x] Apply the identity to public /design.
- [x] Verify desktop/mobile layout, navigation, FAQ, search/category/event tabs, package destinations, visible images and contrast.
- [x] Run focused and full PHP tests, syntax/diff checks and scoped independent review.
- [x] Record final implementation tokens and verification results.

Verification on 2026-12-03:

- Focused `MarketingLandingTest|DesignCatalogTest`: 13 tests, 67 assertions pass. Node syntax and scoped `git diff --check` pass.
- Full suite: 86 pass, 5 fail (15,319 assertions). Three failures concern removed DOM nodes in `SourceTemplatePreview.php:664`; two concern an absent OurWedding batch-002 manifest. These files were not changed by this landing redesign; concurrent import work remains in progress.
- Browser at 1440px and 390px: working mobile open/Escape/focus return, FAQ keyboard toggle, registration package URLs, 132 wedding cards, Floral filtering (16), monochrom search (1), and Acara lain (40). Categories/search/tabs keep visitors on the homepage. No horizontal overflow, visible broken images or browser errors observed.
- Review findings fixed and checked in the browser: image advertisements respect `[hidden]` after the `.has-image` display rule, and the configured Syar'i eyebrow renders again.
- Sampled text contrast: muted ink on ivory 4.97:1, plum on ivory 11.67:1, light copy on plum 8.67:1.
- Scoped Impeccable detector: zero primary findings; 142 advisory observations about responsive font sizes, secondary shades and invitation arch radii absent from the compact token table. Visual decisions retained after desktop/mobile inspection.
- Tokens and scope are recorded in root `DESIGN.md` and `.impeccable/design.json`. Browser captures are in `storage/app/catalog-design-research/brand-*.jpg`. Owned browser verification session closed.
