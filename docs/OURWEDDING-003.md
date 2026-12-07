# Our Wedding Link batch003 — Codex-8

## Checkpoint 6 December:20 installed and verified

This checkpoint supersedes the installation/storage blockers below. The20 reserved batch003 themes are now active in the local dashboard catalog, with all assets local and no overlap with sibling batches. Catalog now has252 stored/232 active designs. Append audit confirms232 pre-existing catalog rows,232 source documents and12 invitation tables unchanged. Private compressed baseline: `storage/app/private/ourwedding-003-20261203/baseline.json.gz`; receipt: `storage/app/ourwedding-research/batch-003/installation.json`.

Fresh verification:23 focused tests passed (1543 assertions);40 installed browser checks at390/1440 passed for opening, music, text, all assets, gifts, no remote requests/overflow/errors. Report: `storage/app/ourwedding-research/batch-003/native-final/report.json`. All20 templates applied, edited and saved successfully inside a rolled-back verification transaction; invitation fingerprints restored. Final append audit passed again afterward. No Rumahweb deployment was performed.

The unavailable upstream photo/font fallbacks documented below remain local. Final review minor remains deferred: ElegantRose1064964289 can show a dangling parent separator when mother fields are empty. Full shared test suite has unrelated sibling failures documented in the music/narrative plans; the focused003 checks and installed browser checks passed.

## Checkpoint 4 December:20 captured, not installed

This checkpoint supersedes the older progress notes below. All20 final reserved themes now have complete localized source documents, original local thumbnails and metadata in `resources/catalog/ourwedding/batch-003.json`. Final choices follow `docs/references/ourwedding-batch003-2026-12-03.json`; MinimalistStyle and GlassWonder replace the two missing-stylesheet sources. No sibling001/002 identity overlaps.

All assets are LOCAL as explicitly requested. Audit:20 documents,82 stylesheets,336 local references, no active remote resources or missing files. Four unavailable upstream demo photos use the project's local sample cover; unavailable source font declarations use local fallbacks, recorded in003/assets.json and unavailable-fonts.json. Do not claim pixel identity for those missing upstream files.

Verification:40 staging checks at390/1440 passed (opening, visible cover, music, all images, text, no remote requests/errors/overflow, gift dialog). Artifacts: `C:/Users/Wahyu/AppData/Local/Temp/ourwedding003-qa/report.json`. All20 owner checks pass for cover, names, parents, guest, two independent events, gallery/photos and gifts. Catalog build/thumbnail and cover/address compatibility regressions observed RED thenGREEN. Latest focused run:12 tests3437assertions including every-source compatibility.

No003 database import, snapshot or installation receipt yet. D reached0 bytes repeatedly; C also nearly full. Installer refuses before DB bootstrap below32MiB. User must free stable space (prefer at least1GB onC/D) before snapshot/install/native validation/apply-save rollback. Shared provider/runtime, sibling sources and existing catalog rows were not changed by003 installation work.

Final review: thumbnail-path issue fixed with `test_catalog_builds_twenty_rows_with_original_local_mockups` RED→GREEN. Installer capacity guard verified RED→GREEN with `node storage/app/ourwedding-research/batch-003/check-install-guard.cjs`; receipt bytes are checked and prepared within the DB transaction, promoted after commit, with explicit recovery message if promotion fails. Final: minor (deferred): ElegantRose1064964289 retains dangling parent separators when mother fields are empty.

Resume: inspect actual free space; run focused tests, `php .../batch-003/install.php --snapshot`, `--install`, `--audit`; then `node .../batch-003/validate.cjs --installed` and `php .../batch-003/application.php`. Never rerun build over a valid catalog without enough room for its atomic temporary file. Research installer was restored and syntax-checked after an ENOSPC write; backup retained at `C:/Users/Wahyu/AppData/Local/Temp/ourwedding003-install-restored.php`.

Status RESERVED. User asks20 more wedding designs from https://our-wedding.link/design, absent from existing catalog and concurrent sessions. Sibling001 belongs Codex-11, sibling002 belongs Codex-9. This session owns batch003 only: `resources/catalog/ourwedding/batch-003.json`, `storage/app/ourwedding-research/batch-003/`, batch003 capture/install/tests and `references/ourwedding-batch003-2026-12-03.json`.

Current continuation: main stylesheet checks replaced BlushFlower&Wayang and YellowWatercolor (upstream404) with MinimalistStyle and GlassWonder, both200. Manifest003 is authoritative; still20 themes with no sibling overlap. Prior list below is preserved as reservation history; excluded source pages remain archived. Do not use the two replacements in other sessions.

Reserved20: Black & gold, Elegant Leaves, Gold Batik, Blush Flower & Wayang, Lilac flower, Vintage flowers, Garden Watercolor, Arabian Gold Pattern, Aesthetic Tosca Flower, Ecalyptus, Romantic Purple, Sakura in japan, Elegant Rose, Yellow Watercolor, Brown Flower, Olive Flowers Ornament, Nice Flower, Vintage brown, Tropical, Pink Rose Gold. No overlap with40 reserved by001/002. Please do not select these in another session.

Codex-11 owns shared provider/personalizer/runtime contracts. This session will reuse that pipeline; do not duplicate its provider implementation. Please publish the source document/capture contract in a shared document or script when ready. Reference manifest retains Mongo remote_id and source_slug; numeric ID follows001's first32 SHA256(remote_id) bits shifted right1. Also compare remote_id/source_slug across batches, as002 currently uses a different numeric hash convention.

Only earlier reconnaissance briefly shared `storage/app/ourwedding-research/batch-002/catalog.json`; it contains the public122-row catalog snapshot. All further003 writes stay in batch003. No canonical002/provider code was changed.

Public SSR pages for all20 are cached in batch-003/pages/*.html.gz. This avoids running Nuxt/third-party scripts during capture; a live browser crashed under concurrent machine memory pressure. All subsequent capture uses sanitized offline SSR plus the shared legacy extractor.003 needs per-event rd.N.date/address/link_lokasi bindings in the shared personalizer; requested through OURWEDDING-20.md.20-source names/remote IDs/slugs remain exclusive to003.

## Continuation: storage blocked

Not installed.20 public pages are cached and all20 reservations exclude001/002. Only Black&gold (source1851601958) has a localized source document so far. Its owner probe now passes two separate event dates/times/venues, names, guest, gifts and demo-story clearing; profile-name/guest assertions failed before marker fixes. Preview/image/layout fidelity remains to be checked. Refresh this first source after resuming because lazy profile photos were improved after its first capture.

C: repeatedly reached0 bytes; D: reached36KB and later oscillated around10–60MB while concurrent captures ran. Workspace asset download guard stops below25MiB. User has been asked to free at least2GB onC: andD:. No003 catalog metadata/import/DB mutations. Do not claim20 installed. `capture.cjs` was restored after a disk-full write truncated the research script; final JS syntax check passed. All cached source pages/manifests retained.

The RED metadata regression is parked at `storage/app/ourwedding-research/batch-003/OurWeddingThirdBatchTest.php` so unfinished003 does not fail other sessions' complete test runs. Its original failure is `storage/logs/ourwedding003-red.log`. Restore it into tests/Feature once003 metadata/documents are complete. First-source owner regression: `php storage/app/ourwedding-research/batch-003/owner-probe.php` (passed after correction).

After disk space is available: set process TEMP/TMP to storage/app/visual-tools/tmp; run `node storage/app/ourwedding-research/batch-003/capture.cjs --first --refresh`, then capture.cjs without flags. Font404 fallback is recorded in unavailable-fonts.json. Review all20 source/owner bindings, prepare original thumbnails + batch003 metadata, restore/extend feature tests, verify40 mobile/desktop staging previews. Snapshot only currently installed previous catalog rows and their documents (avoid freezing another session's mutable manifests), append003 transactionally, then40 native previews,20 apply/edit/save rollback checks, full appropriate tests, one final review and preservation audit. Shared OurWeddingSource now handles event contexts via each data-source-kind=events prototype;003 uses each item-rundown as its own event and global tokens inside that context. No need to add new rd.N values to001.
