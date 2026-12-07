# Invitation Section Editor Implementation Plan

> Implement inline with executing-plans. Do not delegate or change provider captures/runtime. The owner has requested direct execution without backups.

**Goal:** Repair the clipped invitation preview and add an approachable editor for reusing sections across all active templates, ordering sections and selecting animations.

**Architecture:** Keep the existing content workspace and add a Bagian & animasi tab. Build the section catalog from active template block payloads plus existing component definitions. Store only server-resolved preset keys and allowed motion settings in existing wedding_blocks style JSON. Retain the base template identity and owner text when replacing a section. Render borrowed section styles in isolated local iframe documents so one template's CSS cannot break another. Reuse source composition/personalization and existing illustrations; add one composition integration layer after personalization. No schema changes, backups, destructive catalog operations or account changes.

**Tech Stack:** Laravel12/PHP8.4, Blade, PDO, vanilla CSS/JavaScript, existing Playwright.

**Spec:** The owner's screenshot shows an Akad cover inside a 290x580 iframe: first heading y=-25px, open button y=592px. Preview must show the complete cover and allow opening/scrolling. Desktop preview uses a 390x844 virtual phone scaled to available width. Mobile provides a visible preview button and dismissible panel. Keep the plum/ivory workspace identity and local Hub Sans; plain Indonesian labels, compact controls and a clear save bar.

## Constraints and review focus

- Preserve existing invitation content, owner photos, guest links, gifts, package restrictions and source template identity.
- Authorize every request against the invitation owner; require CSRF for writes. Accept preset IDs, never client HTML/source paths or arbitrary style JSON.
- Group all available template sections by component type with template search, event filters and paginated choices. Core/admin components remain available according to their capability requirements.
- Protect the single required cover; enforce the 80-block limit. Reject duplicate/foreign UIDs, invalid preset/type combinations and disallowed animations before writing.
- Keep text when changing a section's appearance. Reorder, show/hide, add and remove sections explicitly, with keyboard-friendly controls.
- Selected animations must replay in preview and persist in the public invitation; respect reduced motion and keep original animation as the default.
- Isolate provider styles, avoid nested-frame navigation traps, fit iframe height without resize loops, and make forms/gallery/cover interactions work.

## Tasks

- [x] RED/browser: reproduce clipped headings/open button; repair scaled phone preview, mobile preview and explicit refresh.
- [x] RED/PHP: catalog grouping/resolution, ownership/premium filtering, text-preserving replacement, protected cover, order/visibility and invalid-input atomicity.
- [x] Implement section catalog/editor service and normalization of whitelisted preset/motion metadata.
- [x] Implement isolated reusable section rendering and parent/child height, opening, navigation and motion interactions; integrate source and native invitation views.
- [x] Add grouped library, search, section previews, add/replace, sorting, visibility, text editing and animation controls in the workspace.
- [x] Verify live HTTP saves/ownership/CSRF on disposable fixtures, real cover behavior, cross-provider component reuse and mobile/desktop rendering. Run focused and full PHP suites, syntax and scoped Pint; record evidence and remaining limitations.

## Test evidence and handoff

Verified on 2026-12-05:

- Focused PHP suite: **48 passed, 214 assertions**. Regression tests were observed failing before the nested-component extraction, local asset rebasing and RSVP title/button fixes.
- Catalog audit: **1,939/1,939 rendered** across 212 active templates and the basic component definitions. This checks generated documents and opening controls; it is not a browser visual audit of every variation. A QR audit fixture initially lacked a slug; correcting that fixture and rerunning its failed case passed.
- Browser component sample: **67/67 passed** at 390px and 320px, including illustrations, visible sections, clipping, covers, owner bank details, real RSVP fields, QR and calendar downloads.
- Live HTTP/editor browser checks: cross-provider gallery/story and cover replacement, preservation of owner text, order, duplication, hidden rows, persisted motion settings, gallery lightbox, height synchronization, seven live motion effects, mobile library, ownership, CSRF and stale revision rejection.
- Original invitation30 preview: complete 390x844 cover, first heading/open button in view, actual illustration loads, opening, refresh and mobile preview panel passed.
- Scoped Pint and syntax checks on the four new JavaScript files passed.
- Full PHP suite: **191 passed, 11 failed, 19,373 assertions**. The same existing failures observed before final verification remain in DesignCatalogTest (1), InvitationThemeMediaTest (2), MusicCatalogAccessTest (7, database fixture setup), and SourceTemplatePreviewTest (1, source event personalization). Their source capture, music and media implementations were left with their concurrent owners. Reused event sections additionally verify owner facts and provide a working shared renderer when a source region omits them.

Evidence: `storage/logs/section-editor-focused.log`, `section-editor-suite-final.log`, `section-preview-final.log`, `section-editor-browser.log`, `section-previews-final.log`, `section-library-final-audit.log`, `section-library-final-recheck.log`; structured reports and screenshots in `storage/app/section-editor/`.

Existing Premium invitation30 was inspected for reproduction only. No content changes or publishing were applied to it. Three disposable invitations were used for HTTP tests; final cleanup is recorded below.

Cleanup: all three disposable invitations removed, zero dependent fixture rows remain. Premium account31 and original invitation30 remain present. See `storage/logs/section-fixture-cleanup.log`. Temporary inspection scripts were removed. No backups or schema migrations were created.
