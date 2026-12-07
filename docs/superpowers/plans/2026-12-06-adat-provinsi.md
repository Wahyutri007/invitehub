# Tema Adat Provinsi Implementation Plan

> **For agentic workers:** Execute inline using `executing-plans`. The owner requested implementation in the existing project with the reference below. Do not reset the dirty workspace or replace other catalog batches.

**Goal:** Add a usable Adat wedding collection covering all 38 provinces, with region-specific assets and the invitation experience of https://weddingniadanroni.my.id/.

**Architecture:** Reuse the source-document renderer, block editor and local RSVP/music/gallery contracts. Add a local `adat` provider with authored Blade markup, shared local styles, provincial scene assets and verified decorative downloads. Catalog rows retain a persistent provider/region identity when applied and saved.

**Tech Stack:** Laravel12, Blade, existing source preview JavaScript, local CSS/PNG/SVG/fonts, Playwright.

**Spec / design:** Full-screen photo opening, calligraphic couple names, an oval portrait inside layered floral ornaments, light paper interior, provincial architecture and textile borders. Match the reference's opening → greeting → couple → date → events → gallery → gifts → RSVP/wishes → closing flow. Each province has a named cultural focus, a separate palette and suitable motif; a province is not treated as one exhaustive ethnic identity. One base per province is the minimum; an optional user answer may expand named variants. Public examples use project sample data, never copied guest comments/accounts or the reference couple's personal photographs. Download decorative assets only and record their source/checksum. Existing local music remains available after a user gesture. Responsive desktop canvas retains a cover side panel, mobile uses the full viewport with no phone frame.

**Global constraints:** Preserve saved invitations and other catalog rows; append38 own rows transactionally after a verified backup. No source scripts/forms/trackers. All required assets local. Respect reduced motion, keyboard opening, music pause, and input escaping. Keep category `adat`, searchable province and tradition names. Do not claim all1300+ ethnic traditions are covered by38examples.

## Tasks

- [x] Inspect reference after opening and capture styles/ornaments; inventory existing38scene assets.
- [x] Define province/culture/motif data and create local theme assets with provenance.
- [x] Add failing tests for38province coverage, distinct source identity, Adat filtering, asset presence and personalized/local form behavior.
- [x] Implement provider, authored document and catalog rows using existing editor contracts.
- [x] Verify source-style opening, gallery/music, RSVP, section visibility/editing, mobile/desktop layout; generate actual preview thumbnails.
- [x] Back up, append collection and verify old catalog/invitation fingerprints; run focused/full checks and read-only final review.

## Evidence and limits

-38provincial templates installed,252other template rows unchanged. Saved invitation data checksums verified; apply/edit/save38templates passed with rollback.
-76browser checks at390/1440px passed: opening, music, local image decode, layout width, plus gallery/example form interactions. Fixtures also prove live builder name updates, applied customer photos/names/local RSVP and isolated gallery lightbox.
-31focused PHP tests /1824assertions passed. Blade cache, PHP syntax and JavaScript syntax passed. New files formatted with Pint.
-Full broad suite ran:209passed,4failed /21071assertions. Outstanding failures are in the existing mockup expectation, OurWedding media pack/gallery strip expectations and OurWedding508609173 owner event fixture. These paths are outside the Adat-specific branch; the overall suite is not claimed green.
-Read-only reviewer confirmed thumbnail lookup, isolated gallery adapter and hidden navigation corrections. A carousel sizing conflict was then corrected by scoping former grid image rules to direct children.
-38base themes are named visual starting points. They do not exhaust every ethnic tradition within each province. User's optional question about additional named variants had no response during implementation, so no arbitrary extra template count was installed.

## Review focus

- Every province appears once, province/adat names are searchable, same province may include named variants.
- Applying/editing preserves identity; customer names/photos/dates/accounts replace samples and RSVP stays local.
- Unavailable decorative downloads never become broken images; all media can render offline from the app.
- Cover opening/music/scroll/gallery works on keyboard and narrow screens; reduced motion stays readable.
- Catalog install and verification never change existing invitation records.
