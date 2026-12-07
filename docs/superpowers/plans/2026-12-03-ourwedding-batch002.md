# OurWedding batch002 implementation plan

Goal:20 distinct wedding templates from the requested catalog, append only.

Constraints: reserve designs before capture; no batch001/provider runtime edits; independent asset paths; all current invitation and catalog records must remain intact.

- [x] Reserve20 disjoint names/slugs/IDs in docs/references/ourwedding-batch002-2026-12-03.json.
- [x] Capture source DOM/styles/media into batch002 paths; annotate using provider contract.
- [x] Add metadata and focused tests for20 sources, local assets, personalization and editor roundtrip.
- [x] Install only batch002 using transaction and before/after fingerprints.
- [x] Verify20 previews at mobile/desktop; application tests rollback; preserve old rows and source documents.

Design choice: reuse the provider being implemented by Codex-11 and follow its final document contract. Batch002 owns no shared provider code.

Checkpoint: disk exhaustion stopped capture before installation. See docs/OURWEDDING-002.md. Focused tests observed RED (batch002 metadata absent); PHP/JS syntax valid.

Completed4 Desember2026:20 appended, previous192 preserved; see docs/OURWEDDING-002.md and receipt.
