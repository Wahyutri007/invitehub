# Browser Template Batches Implementation Plan

> Current scope: the owner's 3 December instruction replaces the generic reconstruction/simulator workflow with exactly20 source-document previews. See `2026-12-03-template-source-preview-finish.md` and `../../INDOINVITE-BATCHES.md` for the completed continuation. Batch002 below is historical and is not an instruction to add more templates now.

> **For agentic workers:** Execute inline with `executing-plans`; the user explicitly requested implementation in this project, in batches of 20, without another design gate.

**Goal:** Replace the old selectable catalog with working local templates reconstructed from public IndoInvite previews, delivering the first batch of 20 and a repeatable continuation path.

**Architecture:** Browser extraction records actual theme colors, typography, backgrounds and ornament layers. Store required assets locally and convert the observed designs to native editor blocks. Transactional catalog replacement backs up old rows and preserves all invitation rows and referenced media.

**Tech Stack:** Laravel 12, PHP 8.2+, Blade, existing JavaScript builder, browser automation.

**Spec:** `docs/superpowers/specs/2026-12-02-template-catalog-replacement-design.md`, amended by the user's instruction to work directly from the browser in batches of 20 and remove old catalog templates.

## Global Constraints

- Preserve all existing invitations, guest data, blocks and their assets.
- Work in the current dirty workspace as explicitly requested; preserve preexisting edits and do not reset files.
- No external source scripts or form endpoints in rendered templates; local RSVP, gifts and editor remain functional.
- Do not label catalog thumbnails or generic placeholders as completed imported templates.
- Keep a source manifest with observed differences and completed batch IDs. No claim that 477 themes are finished after only 20.

## Review Focus

- Failed asset download must prevent installing a broken template.
- Repeated batch import must update existing source IDs without duplicate templates.
- Catalog replacement must preserve invitation content and assets, including old selected template references.
- Old seed/default paths must not regenerate the retired catalog.
- Native preview and live rendering must load local assets, remain editable, and fit mobile and desktop.

## Tasks

### 1. Capture first 20 designs in a browser

- [x] Inspect public sample DOM and collect observed background/layers/colors/fonts for the first 20 unique IDs in the existing manifest.
- [x] Download visual assets into `public/assets/images/indoinvite/` and record source URLs/checksums in a manifest. Store only visual data, not external scripts, forms, demo personal data, or tokens.
- [x] Verify every template has a meaningful background/ornament composition; flag any unsupported structure rather than silently inventing it.

### 2. Native template catalog and replacement

- [x] Add focused PHP tests for conversion, local assets, valid blocks, and rejecting incomplete manifests; observe failure before implementation.
- [x] Implement `ImportedTemplateCatalog` and an Artisan batch install command. Back up old templates/media metadata; replace old catalog transactionally while preserving invitation rows and files.
- [x] Test against an isolated SQLite connection: repeat imports, rollback on invalid input, old rows removed, invitation records unchanged.
- [x] Update default/seeder paths to install the new catalog rather than the generator. Keep historical generator code/assets if still required by invitations or preexisting tests.

### 3. Apply and verify

- [x] Execute first-batch replacement after passing tests; verify database before/after fingerprints for invitations and related data.
- [x] Open local previews at 390px and desktop widths, check decorations and asset loading, then capture local thumbnails that accurately represent the implementation.
- [x] Verify applying/editing an imported template in an isolated test or rollback transaction.
- [x] Record completed IDs, limitations, verification output and commands for the next batch. Report actual installed count.

## Execution ledger

- 2026-12-02: Batch 001 completed in the continuation session. See `docs/INDOINVITE-BATCHES.md` for installed IDs, verified preservation counts, backup, limitations, test evidence, and next offset (20).
- Task 1 complete: 20 source captures, local artwork and font manifests checked. Native composition uses the existing 13-block renderer; source photographs and some source-specific behavior are adapted explicitly.
- Task 2 complete: local catalog/import command/defaults installed; regression coverage rejects missing images, fonts, portraits, duplicate source IDs and empty replacement. Isolated SQLite replacement/idempotency tests pass.
- Task 3 complete: 20 local templates installed, 462 prior catalog choices retired after verified backup. 40 browser checks and 20 apply/edit/save rollback checks pass. Local thumbnails generated. All invitation checksums unchanged across replacement.
- Ruling: The old spec's pending source/export decision is superseded by the user's browser reconstruction instruction; no additional approval was required.
- Ruling: The current dirty workspace is retained; only catalog-related continuation changes are added. No mass commit/reset.
- Ruling: JSON numeric serialization can change `50.0` to `50`; apply/save comparison checks the serialized style contract rather than PHP scalar types.
- Final review: independent read-only reviewer found incomplete font/portrait validation; fixed after failing regression tests. Renderer fallback and duplicate portrait regressions were also reproduced and fixed. Unrelated editor/Nusantara work remains outside this review.
- Remaining scope: 457 source identities, starting at offset 20. Full pixel/behavior parity is not claimed; adaptations are documented.

- Ruling: User's latest instruction selects direct browser reconstruction and authorizes old catalog removal. No further approval gate is needed.
- Ruling: A batch is 20 unique source themes, starting with the already captured catalog order; reconstruction uses local functional components and publicly observable visuals.

## Batch 002 continuation

- Scope: next 20 identities at offset 20, continuing the user's browser reconstruction instruction. Batch 001 is complete and must not be replaced or removed.
- Ruling: retain this existing execution ledger and the dirty workspace; append the next batch without resetting files, retiring further rows, or committing unrelated changes.
- Pre-flight: capture JSON feeds the asset preparation script; prepared batches/font metadata feed the importer; installed rows feed browser validation; screenshots and validation feed local thumbnails. All stages reuse the verified Batch 001 interfaces.
- [ ] Capture and prepare the next 20 source designs and local assets.
- [ ] Inspect local compositions, correct unreadable colors where needed, and generate local thumbnails.
- [ ] Verify browser rendering, application/edit/save, import idempotency and unchanged invitation checksums; document actual totals and next offset.
- Baseline: isolated SQLite suite passed (26 tests, 6,301 assertions) before Batch 002 changes.
- Capture fix: source classes such as `sampul_legacy`, `sampul_redsence`, and `sampul_sunmoon` were missed by the old hard-coded portrait selector. A local browser regression failed with `photo: null`, then passed after identifying bounded personal-photo elements by their URL and rendered size. Full-canvas photographs and decorative artwork are excluded from portrait insertion.
- Navigation fix: source 497 displayed its opening button and 42 stylesheets while `document.readyState` remained `loading`; waiting for DOMContentLoaded timed out. Capture now waits for the response and the actual opening control, then retains bounded stylesheet/image/font loading waits. Failed source captures are retried before preparation.
- Ruling: photos from source demos remain excluded; only portrait geometry is captured and local example media is used. Source-specific framing, slide behavior and openings remain adapted to the existing native editor as documented for Batch 001.

