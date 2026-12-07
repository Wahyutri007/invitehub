# Narrative Cards Implementation Plan

> **For agentic workers:** Use executing-plans to implement inline with a final independent read-only review.

**Goal:** Repair the overlapping schedule in preview 5437 and give stories and schedule entries separate, readable cards with theme variations.

**Architecture:** Extend the existing InvitationSections normalization. Preserve source section identity and navigation, event copy, owner content and customer photos. Normalize only recognized legacy timeline rows; scope new styles to narrative hosts. Choose stable card variants per source template and palette per existing media theme.

**Tech Stack:** Laravel 12, PHP 8.4, Blade, local CSS, PHPUnit, Playwright/Chrome.

**Spec:** User screenshot and request on 6 December 2026. Each story and agenda entry must have its own card, vary with the invitation, and avoid text over repeated photos. Implementation choices delegated by the request.

## Global Constraints

- Preserve unrelated work from other sessions, including music integration.
- All assets local; no database migration or customer data edits.
- Keep titles, times, descriptions, section visibility, navigation and editing bindings.
- Stable, bounded theme/layout attributes; escape user copy; no new dependency.

## Review Focus

- Long descriptions and times must wrap without clipping or overlap at 320, 390 and desktop widths.
- A narrow invitation on a desktop viewport must not acquire a desktop two-column story.
- Repeated normalization must not duplicate cards or lose owner story text.
- Existing source sections, images, links and editor bindings must remain intact.
- Missing template identity/theme must produce a readable default rather than unsafe attributes.

### Task 1: Normalize and theme narrative cards

Files: InvitationSections.php, invitation-story.blade.php, invitation-sections.css, new invitation-agenda.blade.php, NarrativeCardsTest.php.

- [x] RED: Real source 79 keeps all four agenda entries, wraps each in a card, removes photographic schedule backdrop, preserves headings/IDs; owner story and escaping survive; themes/layouts vary deterministically.
- [x] GREEN: Normalize source timeline cards, add scoped theme/variant attributes and responsive styles using container width rather than viewport assumptions.
- [x] Verify focused tests, actual preview 5437 and representative variants on mobile/desktop, then isolated full suite (shared failures recorded below).
- [x] Final independent read-only review, repair important findings and record verification.

Ruling: Changes are made in the existing shared working tree with small patches because sibling sessions are using it. No branch reset, commit or deployment.

Music work remains authorized; finish its browser verification and activation documentation after this reported visual defect is repaired. OurWedding003 remains staged until the earlier append audit is completed.

Verification: NarrativeCardsTest initially 3 RED, then GREEN; owner agenda, customer photo and nested navigation-target regressions each observed RED→GREEN. Final focused music/narrative/workspace/access suite: 45 passed, 164 assertions (music-narrative-focused-final2.log). Browser report storage/app/music-qa/browser-report.json: 18 checks across sources79/161/114, widths320/390/1440; no card overlap/clipping/page overflow or JS runtime errors. Actual screenshots for journal, framed and arch inspected. Pint test and PHP/JS syntax checks passed for changed files.

Final independent read-only review: review_music_narrative. Important story photo loss fixed by test_source_story_cards_retain_customer_photos_and_escape_their_titles RED→GREEN. Music account-quota finding fixed and verified with two actual MySQL worker processes (see music plan). Reviewer declined live provider behavior (no user account/key), rendered responsiveness (covered by our QA), unrelated dirty changes (outside scope); those boundaries are accepted without claiming their verification.

Ruling: Full shared suite ran: 206 passed, 6 failed, 19450 assertions, 485.09s. Failures concern sibling work: AdatTemplateCatalog class still being created during the run (2), DesignCatalog thumbnail expectation, canonical theme and sync2 thumbnails, and an event fact in sibling source ourwedding-508609173 before InvitationSections runs. Preserve their edits and record limits instead of changing unrelated behavior. Final changed-feature suite is green. Full log: storage/logs/music-narrative-full.log. No claim that the entire shared workspace is green.

Follow-up of Adat/DesignCatalog/InvitationThemeMedia:19 passed/3 failed (1178 assertions); Adat now passes after sibling implementation, remaining3 are the catalog thumbnail/canonical theme/sync2 checks. No sibling files were modified to make these tests pass. Previously authorized OurWedding003 append subsequently completed with40 installed browser checks and20 apply/edit/save rollback checks; see docs/OURWEDDING-003.md.
