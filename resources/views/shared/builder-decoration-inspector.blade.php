<div class="v44-tab-panel" data-v44-panel="decoration">
  <div class="v54-decoration-empty" data-v54-decoration-empty>
    <strong>Belum ada ornamen</strong>
    <span>Pilih ornamen dari panel kiri.</span>
  </div>
  <div class="v54-decoration-editor" data-v54-decoration-editor hidden>
    <div class="v54-decoration-picker" data-v54-decoration-list aria-label="Ornamen pada section"></div>
    <div class="v54-decoration-summary">
      <img src="" alt="" data-v54-decoration-preview>
      <div><strong data-v54-decoration-name>Ornamen</strong><small>Layer terpilih</small></div>
    </div>
    <div class="v54-position-presets" aria-label="Posisi cepat">
      <button type="button" data-v54-position="top-left" title="Kiri atas">Kiri atas</button>
      <button type="button" data-v54-position="top-right" title="Kanan atas">Kanan atas</button>
      <button type="button" data-v54-position="bottom-left" title="Kiri bawah">Kiri bawah</button>
      <button type="button" data-v54-position="bottom-right" title="Kanan bawah">Kanan bawah</button>
      <button type="button" data-v54-position="center" title="Tengah">Tengah</button>
    </div>
    <label>Posisi horizontal <output data-v54-output-for="x" data-suffix="%"></output><input type="range" min="-20" max="120" step="1" data-v54-decoration-field="x"></label>
    <label>Posisi vertikal <output data-v54-output-for="y" data-suffix="%"></output><input type="range" min="-20" max="120" step="1" data-v54-decoration-field="y"></label>
    <label>Ukuran <output data-v54-output-for="width" data-suffix="%"></output><input type="range" min="8" max="180" step="1" data-v54-decoration-field="width"></label>
    <label>Rotasi <output data-v54-output-for="rotation" data-suffix="deg"></output><input type="range" min="-180" max="180" step="1" data-v54-decoration-field="rotation"></label>
    <label>Opacity <output data-v54-output-for="opacity"></output><input type="range" min="0.05" max="1" step="0.05" data-v54-decoration-field="opacity"></label>
    <div class="v44-field-pair">
      <label>Efek<select data-v54-decoration-field="effect"><?php foreach ((array)config('invitation-builder.decoration_effects', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>Blend<select data-v54-decoration-field="blendMode"><?php foreach ((array)config('invitation-builder.decoration_blend_modes', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
    </div>
    <div class="v54-effect-grid">
      <label>Blur <output data-v54-output-for="blur" data-suffix="px"></output><input type="range" min="0" max="12" step="0.5" data-v54-decoration-field="blur"></label>
      <label>Cahaya <output data-v54-output-for="brightness"></output><input type="range" min="0.3" max="2" step="0.05" data-v54-decoration-field="brightness"></label>
      <label>Saturasi <output data-v54-output-for="saturation"></output><input type="range" min="0" max="2" step="0.05" data-v54-decoration-field="saturation"></label>
      <label>Hue <output data-v54-output-for="hue" data-suffix="deg"></output><input type="range" min="-180" max="180" step="1" data-v54-decoration-field="hue"></label>
      <label>Bayangan <output data-v54-output-for="shadow" data-suffix="px"></output><input type="range" min="0" max="30" step="1" data-v54-decoration-field="shadow"></label>
    </div>
    <div class="v44-field-pair">
      <label>Animasi<select data-v54-decoration-field="animation"><?php foreach ((array)config('invitation-builder.decoration_animations', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>Durasi <output data-v54-output-for="duration" data-suffix="s"></output><input type="range" min="1" max="20" step="0.5" data-v54-decoration-field="duration"></label>
    </div>
    <label>Lapisan<select data-v54-decoration-field="zIndex"><option value="2">Di belakang konten</option><option value="6">Di depan konten</option></select></label>
    <div class="v54-decoration-actions">
      <button type="button" data-v54-flip="x">Balik horizontal</button>
      <button type="button" data-v54-flip="y">Balik vertikal</button>
      <button type="button" data-v54-duplicate>Duplikat</button>
      <button type="button" class="danger" data-v54-delete>Hapus</button>
    </div>
  </div>
</div>
