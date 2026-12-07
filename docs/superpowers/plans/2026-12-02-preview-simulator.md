# Interactive invitation preview

User correction: the intended continuation is a phone simulator preview with a working opening, animations and music. Prioritize this over adding further catalog batches. The 40 already installed templates and all existing invitation data are retained.

Design: reuse the catalog modal, default to a graphite phone frame with a real 390 x 844 iframe viewport scaled to fit the available space. Keep tablet/desktop size switches. Add replay, accessible close and loading/error feedback. The template's own colors, fonts and ornaments remain inside the device.

Behavior: interactive catalog previews start with a cover gate; clicking Buka Undangan reveals the content and starts an original local instrumental. Pause/resume and replay work. Existing cinematic/decoration runtimes animate sections. Reduced motion is honored. Builder and thumbnail rendering keep their editable/static behavior. Demo forms remain non-submitting.

- [ ] Reproduce the missing opening/audio in browser and add interaction regression coverage.
- [ ] Implement the device simulator, opening gate and local demo music.
- [ ] Test mobile/desktop, replay/close, reduced motion, thumbnail/builder compatibility, and actual audio playback.
- [ ] Record verification and catalog continuation state for the next session.

Baseline observed in browser: opening controls 0, audio elements 0, iframe 388 x 776, always `invite-embed-mode`.
