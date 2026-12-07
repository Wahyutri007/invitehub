# Thirty Additional Source Templates Implementation Plan

> **Superseded before installation:** the owner's subsequent request uses the Khitanan/Aqiqah link and asks20 more invitations. Active execution: `2026-12-03-khitanan-aqiqah-twenty.md`; its20 rows are batch002. No30-row wedding batch from this plan was installed. Other sessions' batch003/004 are separately coordinated and preserved.

> **For agentic workers:** Execute inline with `executing-plans`; the owner explicitly requested30 more different themes using the verified source-document approach. No repeat design gate. One final read-only review.

**Goal:** Append30 distinct source themes to the20 working templates, preserving source presentation and existing invitation data.

**Architecture:** Reuse sanitized source HTML/CSS/local assets and SourceTemplatePreview. Capture inventory offsets20–49, validate staged documents in the browser, generate native editor metadata/thumbnails from those documents, then append only the prepared new catalog rows transactionally. Existing source documents and invitation records remain intact.

**Tech Stack:** Laravel12, Blade, PHP, Node/Playwright, existing catalog importer.

**Spec:** The owner's current request for30 different additional IndoInvite themes, with source-like appearance, plus the owner-data/editability contract documented in `../../INDOINVITE-BATCHES.md`.

## Global Constraints

- Exactly30 new source IDs, disjoint from the existing20. No duplicates or generic13-section substitution.
- Work in the already authorized dirty workspace; preserve unrelated edits, no reset/bulk commit.
- No external source scripts/submission endpoints; owner data/local forms remain functional.
- Back up catalog and record invitation fingerprints before append; never replace the existing catalog.
- Missing source assets must be investigated and documented; do not assert100% pixel identity without evidence.

## Tasks

- [ ] Generalize source capture range selection with a failing regression, preserving its20-theme default.
- [ ] Capture30 new source documents and local assets. Resolve unsupported structure/download failures before installation.
- [ ] Validate staged source previews at390/1440px and generate their local thumbnail/metadata batch.
- [ ] Test a50-theme catalog, personalization, edit/save, unique IDs and preservation of prior20. Append30 rows with backup/fingerprints.
- [ ] Verify all50 installed previews, representative slide/music/gallery/form behavior, isolated PHP tests and rollback application checks. Record actual evidence and source limitations.

## Interfaces and review focus

- `capture-source-previews.cjs OFFSET COUNT` produces `previews/<source_id>.json` and local assets; a range is validated before browser launch.
- The stage script consumes those documents and produces source screenshots plus `batch-002.json`, which feeds ImportedTemplateCatalog.
- Source-specific differences in cover wrappers, embedded popup markup, event/date/profile fields and media hosts must be exercised by new-theme tests.
- Preserve original20 source hashes and all invitation-table fingerprints. Catalog append must be idempotent and never use `--replace`.

## Ledger

- Baseline:20 source documents, batch001 installed, prior40 PHP tests/7144assertions and40 preview checks passed. Actual pre-append fingerprints will be recorded before installation.
- Ruling: the current request supersedes the previous exactly20 scope; the new target is50 total. Reuse the source-document renderer, not the historical geometric reconstruction pipeline.

Koordinasi Codex-12: batch-extra-004.json SUDAH terpasang,20 ID tambahan (10khitanan/10aqiqah), tanpa irisan dengan dua manifest sesi lain. Backup extra20 dan checksum12tabel undangan terverifikasi; uji40template apply/edit/save rollback lulus. Jangan mengganti katalog hanya dengan batch sesi sendiri. Detail final: docs/INDOINVITE-EXTRA20.md.

Koordinasi Codex-12: pemilik mengoreksi20tambahan sesi saya menjadi tema PERNIKAHAN. ID baru yang dipesan: 478, 477, 474, 472, 471, 467, 463, 447, 446, 445, 439, 437, 432, 431, 422, 421, 420, 419, 415, 408. Jangan ambil ID tersebut. Hanya mengganti batch-extra-004; batch sesi lain dipertahankan.

Koordinasi final Codex-12: koreksi pemilik sudah diterapkan. batch-extra-004 kini berisi20 sumber PERNIKAHAN (manifest indoinvite-wedding-extra20-2026-12-03.json);20 pilihan lama sesi saya berstatus inactive.56 tes/11.245 assertions dan100 apply/edit/save rollback lulus.12 tabel undangan serta byte baris katalog kedua sesi lain tetap sama. Jumlah aktif tetap80. Daftar dan bukti terbaru ada di docs/INDOINVITE-EXTRA20.md.
