# Adat reference fidelity and artwork implementation plan

> Execute inline with executing-plans, TDD and one final read-only review. User explicitly asks to continue implementing the reference style with appropriate local artwork for Indonesian traditions.

**Goal:** Refine the existing 38 provincial Adat templates to match the reference composition and replace generic decorative framing with detailed regional watercolor artwork.

**Architecture:** Reuse the installed `adat` provider and editable/personalized source document. Add a versioned, local original ornamental frame for each provincial cultural focus. Keep shared source runtime/forms unchanged. Asset manifests track prompts, generator source paths and SHA256; no remote runtime dependency.

**Spec/design:** https://weddingniadanroni.my.id/ and the project's captured reference. Full viewport invitation opening, photographic/customer cover, fine calligraphy, paper texture, oval portrait with dense watercolor flowers at the lower edge, traditional textile borders, small regional architecture, calm section flow and floral transitions. Existing38provincial themes are the starting scope; they are named examples, not an exhaustive claim about every ethnic tradition. Each region's frame has appropriate textile/architectural elements, with no people or invented sacred symbols. Preserve user-supplied names/photos/section settings, event sides, gifts, music and local forms.

**Tech:** Laravel12, Blade, local PNG/SVG/fonts/CSS, original imagegen watercolor assets, PHPUnit and Playwright.

## Tasks

- [x] Inspect live/captured reference and existing 38 themes; preserve unrelated shared edits.
- [x] Generate and inspect 38 distinct transparent regional watercolor frames; save originals locally and a provenance manifest.
- [x] RED: each region has its own local frame, proper responsive composition and preserved customer photos/decorations. GREEN: integrate frames and refine spacing, typography, backgrounds and section transitions using scoped CSS.
- [x] Verify 38 templates at 390/1440 plus 320/short screens, opening, image decode, music, gallery/local RSVP and personalization. Refresh Adat catalog thumbnails without replacing saved invitation content. Run focused regressions and record full-suite limits.
- [x] Final read-only review and fix Important findings, record evidence and limits. No commit, branch reset, unrelated catalog edits or Rumahweb deployment.

## Review focus

- Transparent frame edges must not obscure portrait faces or text; no broken images, off-canvas sections or decorative overlays trapping input.
- Regional artwork must persist when customer photographs replace sample images.
- Missing optional owner data and disabled sections must remain readable and keep navigation valid.
- Frame choices/palette stay attached to the same region after save/apply.
- Every displayed new asset is local and original generation provenance is recorded; never copy reference personal photos or guest messages.

Ruling: Existing work already installed38themes and captured reference. Extend those files with narrow patches; do not duplicate the provider or append another38rows. Decorative watercolor frames are illustrations inspired by named regional forms, not certified reproductions of ceremonial objects.

## Verification

- 38 original regional RGBA frames verified by SHA256, with 38 unique hashes; all inspected in contact sheets.
- `php artisan test tests/Feature/AdatReferenceArtworkTest.php tests/Feature/AdatTemplateCatalogTest.php --no-ansi --do-not-cache-result`: 8 passed, 1241 assertions.
- Installed-site browser audit: 90 passed cases across all 38 themes. Four representative cases rerun after final event-card spacing polish. Music, gallery, safe preview RSVP, local resource loading, font, ornaments, valid navigation and horizontal overflow checked. Report: `storage/app/adat-fidelity/qa/report.json`.
- Apply/edit/save: 38 passed; rollback and unchanged invitation fingerprints verified. Catalog search, current thumbnail and preview link passed at 390 and 1440 pixels.
- Pint check passed for the five scoped PHP files; scoped `git diff --check` clean.
- Full isolated SQLite suite: 214 passed, 6 failed, 19771 assertions. The same six failures reproduced when both shared class changes from this follow-up were removed in memory, without changing checkout or DB. Existing failures concern nested galleries in Akad/source templates, one catalog thumbnail assertion, canonical media pack and duplicate legacy gallery strip. Logs: `storage/app/adat-fidelity/{full-suite,baseline}.log`.
- Fresh read-only final reviewer: no Critical, Important or Minor findings. No cultural-authenticity certification is claimed for illustrative regional motifs. No merge, push or deployment performed.
