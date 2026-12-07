# Akad Digitech Implementation Plan

> **For agentic workers:** Use superpowers:executing-plans to implement task by task.

**Goal:** Add 20 usable wedding themes and match the supplied catalog-card reference.

**Architecture:** Extend the existing imported catalog and source renderer with an explicit provider namespace. Keep source documents and assets local; retain existing editor and invitation data flows.

**Tech Stack:** Laravel 12, PHP 8.4, Blade, browser JavaScript, local Chrome/Playwright.

**Spec:** `docs/superpowers/specs/2026-12-03-akaddigitech-design.md`

## Global constraints

- Append 20 wedding themes; never replace or deactivate other themes.
- Preserve all unrelated concurrent changes; no commits or schema changes.
- Keep provider IDs distinct and validate paths against a fixed provider list.
- Original assets and same-viewport comparison determine visual fidelity.
- Source forms and tracking must not submit to the original website.

## Review focus

- Same numeric ID across providers resolves to the correct source document.
- Applying and saving a new theme retains its provider and source layout.
- Names, dates, photos, location, guests, and music come from the invitation owner.
- Mockup images stay fully visible; buttons work with keyboard and mobile.
- Failed source assets are recorded, and imports preserve prior rows/data.

### Task 1: Source capture and provider integration

**Files:** `scripts/capture-akaddigitech.cjs`, `resources/catalog/akaddigitech/`, `public/assets/templates/akaddigitech/`, `tests/Feature/AkadTemplateCatalogTest.php`, `app/Support/ImportedTemplateCatalog.php`, `app/Support/SourceTemplatePreview.php`, `app/Support/helpers.php`.

- [x] Capture catalog inventory and representative source markup before implementation.
- [x] Write failing tests for provider resolution, duplicate handling, and editor round trip; run on SQLite.
- [x] Add the smallest provider-aware extension, retaining old defaults.
- [x] Capture and sanitize 20 documents; localize all required resources and mark editor fields.
- [x] Verify provider tests and existing source renderer regressions.

### Task 2: Preview runtime and catalog cards

**Files:** `public/assets/css/akaddigitech-preview.css`, `public/assets/js/akaddigitech-preview.js`, source preview view, shared catalog thumbnail view/CSS, public/dashboard/admin catalog views.

- [x] Connect local opening, navigation, media, gallery, and form behavior to preserved markup.
- [x] Display square source mockups for these 20 new themes only, as clarified by the user. Preserve other cards.
- [x] Check cards and every new preview at mobile and desktop widths; compare source and local captures.
- [x] Run focused tests and formatting; address measured visual and behavior failures.

### Task 3: Append and verify

**Files:** `docs/AKADDIGITECH-20.md`, `docs/references/akaddigitech-2026-12-03.json`, isolated evidence under `storage/app/akaddigitech-research/batch-001/`.

- [x] Back up the existing catalog and fingerprint invitation tables.
- [x] Sync only the 20 new rows inside a transaction; compare all old rows and invitation fingerprints.
- [x] Verify live application previews, apply/edit/save with rollback, and active catalog totals.
- [x] Document the twenty themes, verification evidence, and remaining source limitations.
