<div class="v44-tab-panel" data-v44-panel="decoration">
  <div class="v54-decoration-empty" data-v54-decoration-empty>
    <strong>Klik ornamen di canvas</strong>
  </div>
  <div class="v54-decoration-editor" data-v54-decoration-editor hidden>
    <div class="v54-decoration-picker" data-v54-decoration-list aria-label="Ornamen pada bagian ini"></div>
    <div class="v54-decoration-summary">
      <img src="" alt="" data-v54-decoration-preview>
      <div><strong data-v54-decoration-name>Ornamen</strong><small>Ornamen terpilih</small></div>
    </div>
    <div class="v54-position-presets" aria-label="Posisi cepat">
      <button type="button" data-v54-position="top-left">Kiri atas</button>
      <button type="button" data-v54-position="top-right">Kanan atas</button>
      <button type="button" data-v54-position="center">Tengah</button>
      <button type="button" data-v54-position="bottom-left">Kiri bawah</button>
      <button type="button" data-v54-position="bottom-right">Kanan bawah</button>
    </div>
    <div class="v44-field-pair">
      <label>Kiri / kanan<input type="number" min="-20" max="120" step="1" data-v54-decoration-field="x"></label>
      <label>Atas / bawah<input type="number" min="-20" max="120" step="1" data-v54-decoration-field="y"></label>
    </div>
    <div class="v44-field-pair">
      <label>Ukuran<input type="number" min="8" max="180" step="1" data-v54-decoration-field="width"></label>
      <label>Putar<input type="number" min="-180" max="180" step="1" data-v54-decoration-field="rotation"></label>
    </div>
    <label>Kejelasan <output data-v54-output-for="opacity"></output><input type="range" min="0.05" max="1" step="0.05" data-v54-decoration-field="opacity"></label>
    <div class="v44-field-pair">
      <label>Gerakan<select data-v54-decoration-field="animation"><?php foreach ((array)config('invitation-builder.decoration_animations', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>Lama gerak<input type="number" min="1" max="20" step="0.5" data-v54-decoration-field="duration"></label>
    </div>
    <label>Urutan tampilan<select data-v54-decoration-field="zIndex"><option value="2">Di belakang tulisan</option><option value="6">Di depan tulisan</option></select></label>
    <details>
      <summary>Warna dan efek tambahan</summary>
      <div class="v67-element-advanced-body">
        <div class="v44-field-pair">
          <label>Efek<select data-v54-decoration-field="effect"><?php foreach ((array)config('invitation-builder.decoration_effects', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
          <label>Cara menyatu<select data-v54-decoration-field="blendMode"><?php foreach ((array)config('invitation-builder.decoration_blend_modes', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="v54-effect-grid">
          <label>Kelembutan <output data-v54-output-for="blur" data-suffix="px"></output><input type="range" min="0" max="12" step="0.5" data-v54-decoration-field="blur"></label>
          <label>Terang <output data-v54-output-for="brightness"></output><input type="range" min="0.3" max="2" step="0.05" data-v54-decoration-field="brightness"></label>
          <label>Kekuatan warna <output data-v54-output-for="saturation"></output><input type="range" min="0" max="2" step="0.05" data-v54-decoration-field="saturation"></label>
          <label>Geser warna <output data-v54-output-for="hue" data-suffix="deg"></output><input type="range" min="-180" max="180" step="1" data-v54-decoration-field="hue"></label>
          <label>Bayangan <output data-v54-output-for="shadow" data-suffix="px"></output><input type="range" min="0" max="30" step="1" data-v54-decoration-field="shadow"></label>
        </div>
      </div>
    </details>
    <div class="v54-decoration-actions">
      <button type="button" data-v54-flip="x">Balik kanan-kiri</button>
      <button type="button" data-v54-flip="y">Balik atas-bawah</button>
      <button type="button" data-v54-duplicate>Gandakan</button>
      <button type="button" class="danger" data-v54-delete>Hapus</button>
    </div>
  </div>
</div>
