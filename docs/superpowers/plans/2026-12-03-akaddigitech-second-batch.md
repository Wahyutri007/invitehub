# Akad Digitech Remaining Wedding Themes Implementation Plan

> Execute inline with executing-plans. User explicitly chose “Ambil12 sisa tema Akad saja” after learning the catalog has32 wedding designs and20 belong to the sibling session.

**Goal:** Append the12 remaining Akad Digitech wedding themes without duplicating batch001, while preserving the completed IndoInvite006 addition and all other catalog/user data.

**Architecture:** Reuse the sibling session's provider-aware importer/renderer and source capture flow. Isolate inventory, downloads, evidence and batch002 metadata. Do not overwrite the sibling's provider/runtime/card implementation or batch001 selections. Use provider-qualified identities.

**Tech Stack:** Laravel12/PHP8.4, Blade, existing local source runtime and Chrome/Playwright validation.

**Spec:** Source `https://inv.akaddigitech.id/katalog-undangan/`. Batch001 excludes20 selected public source URLs. This batch takes MotionCastleBlue/Green, MotionChina/Cocoa, LuxuryMamba04, Basic01–04 and Nura02–04. No khitanan/birthday pages and no invented design variants.

- [x] Reserve the12 source URLs, read page IDs/markup and back up current catalog/data before installation.
- [x] Capture/localize source assets and source mockup thumbnails in isolated work directories. Record unavailable upstream resources; never duplicate a sibling theme to fill the count.
- [x] Annotate editable owner fields and confirm opening, media, animations, gallery, local forms and source layout for all12 at390/1440px.
- [x] Prepare batch002 metadata, verify12 distinct wedding-only sources vs001, run focused/full appropriate checks and one final read-only review.
- [x] Append only the12 new rows transactionally, preserving all existing rows, documents and invitation-table fingerprints.
- [x] Verify native previews, apply/edit/save rollback and final counts; record actual source limitations.

Coordination: `AKADDIGITECH-SESSION-COORDINATION.md`. Source001 originally rejected LuxuryMamba because a demo couple photo returns404; investigate whether a documented owner-photo fallback can retain the design without inventing the missing decorative artwork. Public WordPress REST/sitemap endpoints return403; do not bypass those restrictions. Work only from the catalog's published preview links.

## Final evidence

Installed12 reserved sources,32 Akad total;172 active/192 stored. Final suite78/78 passing with15,816 assertions; focused12/12 and motion browser regressions passing.24 staged+24 native previews,12 owner checks and12 apply/edit/save rollback verified. Audit180 prior catalog rows/documents and12 invitation tables unchanged.

Final: fixed incorrect owner names/initials, event boundaries and residual demo facts, story clearing, owner calendar links ? AkadRemainingTemplatesTest owner-two-events regression RED?GREEN, suite78/78. Final reviewer review_akad_remaining identified these before install; no second review or unresolved important findings. No deferred minors or rulings. Source fallbacks documented in AKADDIGITECH-002.md. No commits, production deployment or shared MySQL restart.
