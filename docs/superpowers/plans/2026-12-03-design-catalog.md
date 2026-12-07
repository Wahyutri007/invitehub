# Clean invitation catalog implementation plan

> **For agentic workers:** Use executing-plans for inline implementation. Track verification here; no commits or unrelated workspace changes are requested.

**Goal:** Make the catalog clean and browsable like https://our-wedding.link/design, with the same event tabs and category names.

**Architecture:** A small DesignCatalog presenter groups existing active templates without changing stored theme data. Shared Blade catalog sections work on a public /design page and inside the existing authenticated Template Library. Dedicated CSS and JavaScript keep the rest of the application unchanged.

**Tech stack:** Existing Laravel, Blade, PHP, CSS, vanilla JavaScript.

**Spec:** User request of 2026-12-03 and reference page. White background, pink accent (#ed2349), dark type, rounded category pills, a featured design, horizontal preview rows, search and filtered pagination. Tabs: Pernikahan and Acara lain. Categories: Semua, Desain fleksibel, Adat, Minimalis, Floral, Elegan, Islami, Vintage, Animasi & 3D, Game, Dark & moody, Basic, Premium, Eksklusif, Luxury. Use existing images and brand; do not imply unavailable features or fabricated popularity.

## Constraints and review focus

- Preserve template access checks, CSRF, wedding ownership and design/full application modes.
- Preserve wedding_id and valid event type through category/search/pagination links.
- Empty categories and invalid query values must produce a usable page.
- No public access to inactive templates; event tabs must not mix wedding and other events.
- Mobile navigation, category scrolling and card rows must fit the viewport and remain keyboard accessible.
- Keep concurrent edits, imported assets and robots.txt untouched.

## Task 1: Catalog presentation and filters

- [x] Add focused tests for event separation, reference categories, style matching, search, empty results and bounded pagination.
- [x] Run the tests and confirm failure before adding App\Support\DesignCatalog.
- [x] Implement the presenter and rerun tests until green.

## Task 2: Shared catalog interface

- [x] Add public /design controller route and shared catalog/card views.
- [x] Replace Template Library presentation, retaining its existing POST actions and ownership checks.
- [x] Add scoped design-catalog.css and progressive navigation/carousel JavaScript; link the catalog from the landing page.
- [x] Verify rendered views and category/context links with focused tests.

## Task 3: Browser verification

- [x] Inspect desktop and mobile screenshots, keyboard focus, search/category/tab links, horizontal rows, empty results and preview destinations.
- [x] Run the relevant PHP tests, PHP/JS syntax checks and inspect the final diff.

## Progress

- Reference inspected in a real browser, including category names and preview rows. Implementation proceeds inline in the user's shared working directory to preserve their active app and concurrent session work.
- Public and authenticated dashboard inspected at 1262px and 390px. No horizontal document overflow at 390px. Category/search, menu Escape, other-event tabs and pagination verified; visible preview images loaded. Dashboard POST forms retain CSRF and their existing endpoint. Temporary QA session was cleared.
- Independent scoped code review found array-shaped query inputs could cause HTTP 500. Regression test failed before normalization, then passed; malformed URL shapes now return HTTP 200. Seven catalog tests pass with 38 assertions.
- PHP syntax, JavaScript syntax and scoped diff whitespace checks pass. Initial full suite passed 78 tests / 15,808 assertions. A subsequent run hit disk exhaustion while writing a source-preview test artifact; browser profiles were closed before the final rerun.
- Final full suite: 79 tests passed, 15,813 assertions (94.84s). Public /design responds HTTP 200 and exposes all 15 reference category names. Temporary QA authentication state is empty; no test browser remains open.

## Follow-up: catalog belongs on the homepage

- User clarified the screenshot refers to the existing homepage catalog section. Replaced its six large example cards with the shared clean category/search interface and a full grid of matching active templates. Landing navigation now points to #template; filters and search submit to index.php#desain.
- Homepage uses unpaginated catalog results while /design and the dashboard retain their existing pagination. Current homepage renders all 132 wedding designs, and the Acara lain tab exposes 40 other designs. Embedded heading is h2 under the existing landing h1.
- Regression tests reproduced the missing unlimited mode before implementation, then passed. Desktop 1440px and mobile 320px/390px checked; no document overflow. Browser verified category/search and keyboard event-tab navigation to index.php?event=other#desain (40 cards).
- Final follow-up full suite: 81 tests passed, 15,828 assertions (92.24s). PHP/JavaScript syntax and scoped whitespace checks pass.
