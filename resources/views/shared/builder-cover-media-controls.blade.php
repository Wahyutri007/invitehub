<section class="v64-cover-panel" data-v64-cover-panel hidden>
  <div class="v64-cover-panel-head">
    <div><strong>Foto Cover</strong><small>Komposisi foto utama</small></div>
    <label class="v64-cover-upload">
      <input type="file" accept="image/jpeg,image/png,image/webp" data-v64-cover-file>
      Upload Foto
    </label>
  </div>
  <div class="v64-cover-upload-status" data-v64-cover-status aria-live="polite"></div>

  <div class="v64-cover-mode-grid" aria-label="Mode tampilan foto cover">
    <button type="button" data-v64-cover-mode="full" title="Foto memenuhi cover"><i class="is-full"></i><span>Full</span></button>
    <button type="button" data-v64-cover-mode="split-left" title="Foto di sisi kiri"><i class="is-left"></i><span>Kiri</span></button>
    <button type="button" data-v64-cover-mode="split-right" title="Foto di sisi kanan"><i class="is-right"></i><span>Kanan</span></button>
    <button type="button" data-v64-cover-mode="card-left" title="Foto 3D di sisi kiri"><i class="is-card-left"></i><span>3D Kiri</span></button>
    <button type="button" data-v64-cover-mode="card-right" title="Foto 3D di sisi kanan"><i class="is-card-right"></i><span>3D Kanan</span></button>
  </div>

  <div class="v64-cover-position-grid">
    <label>Posisi horizontal <output data-v452-output-for="backgroundPositionX" data-suffix="%"></output><input type="range" min="0" max="100" step="1" data-v44-style-field="backgroundPositionX"></label>
    <label>Posisi vertikal <output data-v452-output-for="backgroundPositionY" data-suffix="%"></output><input type="range" min="0" max="100" step="1" data-v44-style-field="backgroundPositionY"></label>
    <label>Zoom foto <output data-v452-output-for="backgroundScale" data-suffix="%"></output><input type="range" min="100" max="180" step="1" data-v44-style-field="backgroundScale"></label>
  </div>
</section>
