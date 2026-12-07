# Illustrated Invitations Implementation Plan

> Implement inline with executing-plans; do not delegate or change sibling provider code.

**Goal:** Original illustrated people throughout invitations, an automatic horizontal gallery and an illustrated chronological story.

**Architecture:** Dedicated presentation classes and shared Blade sections, hooked into invitation, preview, catalog and landing views. Keep source files/database rows unchanged. Reuse native browser APIs without packages. The owner requested no backups.

**Tech Stack:** Laravel12, Blade, PHP8.2+, CSS and vanilla JavaScript; existing Playwright for runtime verification.

**Spec:** docs/ILLUSTRATED-INVITATIONS.md

- [x] Generate and optimize original bride/groom/couple/gallery/family images; retain prompts and provenance.
- [x] RED: test photo replacement with decorations/QR preserved, gallery empty/single/multiple cases, safe story parsing and public-view integration.
- [x] Implement presentation and gallery/story components; preserve author content and hidden sections.
- [x] Implement autoplay, pause, navigation, swipe, accessible modal and reduced motion; verify in browser.
- [x] Render new catalog thumbnails without modifying source catalogs or database records.
- [x] Run focused PHP/browser checks, relevant regressions, formatting, and record limitations.

Review: no real photographs in visible photo slots; single photo must not autoplay; offscreen/reduced-motion galleries stop; empty story stays empty; QR and decorative ornaments remain intact; mobile does not overflow; editor can still select/edit original blocks.
