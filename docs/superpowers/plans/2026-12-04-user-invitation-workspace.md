# User Invitation Workspace Implementation Plan

> **For agentic workers:** Use executing-plans to implement this plan inline, task by task.

**Goal:** Replace the user builder with a template-first content workspace, separate wedding receptions, and personalized guest links.

**Architecture:** Keep existing PDO/session authorization and invitation records. Add a focused workspace controller/service and views; reuse the original template renderer and existing media upload helper. Store reception mode and guest-side assignments in invitation_meta without changing the event enum or deleting existing invitations.

**Tech Stack:** Laravel, PHP/PDO, Blade, plain CSS/JavaScript, PHPUnit.

**Spec:** Requirements below, including the user's confirmed separate bride/groom links.

## Requirements and constraints

- Template selection comes first; users edit content rather than design a canvas.
- Edit names, parents, cover, gallery, music, text components and digital gift details.
- Joint reception or separate bride/groom receptions, each with its own date, time, location and Maps link.
- Public links support both sides or one side. A guest can be assigned a side and has an unguessable personalized link.
- Components can be edited, hidden or removed; the opening cover stays required by the existing renderer.
- Preserve all existing user invitations and data; enforce ownership, CSRF, package limits and safe URLs.
- Replace normal-user dashboard, editor and core navigation. Remove admin invitation-creation calls to action.
- Use quiet plum/ivory styling, local fonts, clear forms and mobile layouts. No external messages are sent.

## Review focus

- Invalid dates/URLs must not partially overwrite event records.
- Switching from separate to joint must preserve the saved second reception for later restoration.
- A guest's assigned side takes precedence over a changed public URL query.
- Component requests must not accept another invitation's UID or overwrite source design metadata.
- Direct legacy user routes must lead into the new workspace; admin management remains usable.

## Tasks

### 1. Workspace content and reception service

Files: `app/Support/InvitationWorkspace.php`, `tests/Feature/InvitationWorkspaceTest.php`.

- [x] Write and run failing tests for reception validation, separate/joint filtering, side links and source-style-preserving component changes.
- [x] Implement validation and transactional updates using existing tables; merge invitation_meta.
- [x] Run focused tests and verify malformed input leaves stored data intact.

### 2. User routes and forms

Files: `app/Http/Controllers/InvitationWorkspaceController.php`, existing dashboard/wedding controllers, `routes/web.php`, `resources/views/workspace/*`.

- [x] Implement owned invitation loading and CSRF-checked form actions for details, events, photos, components, guests and publication.
- [x] Replace user home/list/editor with the new content workflow; template changes preserve content.
- [x] Integrate side-filtered events into the public renderer and preserve guest scope.
- [x] Verify ownership and publication rules with focused integration tests.

### 3. Identity and verification

Files: `public/assets/css/user-workspace.css`, `public/assets/js/user-workspace.js`, dashboard shell helpers, `DESIGN.md`.

- [x] Build responsive app shell, clear section tabs, save/error states, real invitation preview and guest link controls.
- [x] Remove admin create calls to action and old personal-builder entry points.
- [x] Run PHP/JS checks, focused regression tests and desktop/mobile browser flow with a disposable owned fixture.
- [x] Record results and remaining limitations here. No commits or publishing requested.

## Verification

- Final stable focused suite: 25 tests / 64 assertions passed (workspace, public URLs, landing). Includes uploaded/CDN photo preservation through the illustration layer.
- Broader source-renderer suite: 48 tests / 7541 assertions passed. Replaced an ambiguous source-test cover URL with a unique owner fixture: the previous fixture was also one imported template's demo photo.
- Live MySQL HTTP checks: 17 main-flow and 16 editing/upload checks passed. Includes ownership, CSRF, invalid-date preservation, separate side rendering, guest-side override protection, publication, component editing/removal, actual multipart cover upload, music off, gifts and guest changes.
- Source block styles were identical before/after editing; only the explicitly removed gallery block disappeared.
- Desktop 1440px and mobile 390px browser captures inspected; no horizontal document overflow or JavaScript page errors.
- Ngrok workspace loaded both CSS files over HTTPS, emitted zero localhost links, and generated correct together/bride/groom URLs.
- Super-admin assistance uses the same working editor assets. Admin dashboard no longer offers blank invitation creation.
- 140 compiled Blade views passed PHP syntax checks; owned PHP files and JavaScript syntax checks passed.
- Independent review findings fixed: admin shell, ineffective duplicate quote field, relative component URLs, and preservation of uploaded/CDN photos and share images.
- Final HTTP check confirmed the uploaded cover remains in both the rendered invitation and Open Graph share image, with the edited story still visible.
- Deleted only the two disposable fixture users, their two invitations and their one uploaded photo; destroyed their test sessions. Existing customer invitations were retained.

Concurrent catalog illustration work changes thumbnail behavior: three existing `DesignCatalogTest` raw-image/fallback expectations now fail against `InvitationIllustrations::thumbnail`. A subsequently added `IllustratedInvitationTest` expectation for a legacy story description containing a pipe also fails in that workstream. Those unrelated expectations were retained; the final workspace/public-URL/landing suite passes. An earlier combined illustration integration run passed 31 tests before that additional story assertion was introduced.

Required cover component remains protected by the existing source renderer. Switching reception mode hides the saved second reception instead of deleting it. Side links filter displayed events; access restrictions remain controlled by public/guest-only/PIN settings.
