# Batch002 Wedding Replacement Implementation Plan

> Execute inline with executing-plans. Continue in the shared worktree as already authorized; no branch reset or unrelated edits. One final read-only review.

**Goal:** Replace only the20 active child-event choices in batch002 with20 different wedding themes, following the owner's correction “ambil yg nikahan aja dulu yg beda”.

**Architecture:** Reuse source documents, local assets, existing sanitizer/renderer and catalog importer. Retire the old002 catalog rows without deleting source documents or saved invitations. Preserve every unrelated catalog row and all invitation-table fingerprints.

**Tech Stack:** Laravel12/PHP, Blade, existing Node/Playwright source capture and browser validation.

**Spec:**20 wedding sources from public account1952; IDs/names disjoint from all installed/reserved batches. Customer names, both parents, photos, dates, venue, responses and gifts remain editable through existing application fields.

- [x] Reserve20 unique wedding source IDs and snapshot installed catalog/invitation data before changes.
- [x] Capture/localize missing documents and assets; reuse only verified uninstalled wedding captures with matching source URL. No overwrites of existing installed source IDs.
- [x] Require wedding event_type and source/account/identity matching; verify source text, music, local resources, layout at390/1440 and personalized owner facts; generate actual thumbnails and staged metadata.
- [x] Observe RED catalog regression for wedding-only002, replace batch002 metadata, run focused/full checks and final read-only review.
- [x] Install20 wedding rows transactionally and mark only former002 rows inactive. Keep active catalog count stable; retain backups/inactive rows for existing references.
- [x] Verify native previews, apply/edit/save rollback, source parity, unchanged unrelated catalog/data fingerprints, and update current documentation.

Review focus: missing upstream assets, duplicate source identities, source event facts surviving personalization, editor binding changes, and stale active child-event choices. Reuse the proven renderer without changing shared application behavior unless a demonstrated regression requires it.

Capture evidence:8 prior uninstalled wedding captures verified by source URL/title;12 sources captured/localized. Title is “The Wedding of Justins & Sisca”; identity validation was corrected to the observed title before capture acceptance.483 rejected because required ornament1771471784.webp returns404;479 Sage substituted. Baseline holds100 stored catalog rows,100 active,12 invitation-table fingerprints and hashes of all existing source documents. No existing installed source document was overwritten.

Another session restored its separate child batch as005 before this snapshot; the installer uses the actual baseline active count. Installation yields120 stored/100 active, retiring only former002.80 unrelated catalog rows and all100 prior source documents are byte-identical. Twelve invitation-table fingerprints remain unchanged after the120-template apply/edit/save rollback check.58 PHP tests /12,180 assertions pass; final reviewer reports no material findings. No shared application renderer behavior changed this turn.

Final:40/40 native endpoint browser checks passed and report IDs/widths match all20 replacements;40/40 staging checks also confirmed.100 active catalog text compositions match source;20 wedding replacements active and20 former002 choices inactive. Existing local8017 server remains available; the automated browser processes closed after verification. User-facing catalog filter: `/dashboard/templates.php?type=wedding`.
