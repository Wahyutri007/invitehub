<?php $builderFontFamilies = (array)config('invitation-builder.font_families', []); ?>
<div class="v44-tab-panel v56-element-panel" data-v44-panel="element">
  <div class="v56-element-empty" data-v56-element-empty>
    <strong>Klik tulisan di canvas</strong>
  </div>
  <div class="v56-element-editor" data-v56-element-editor hidden>
    <div class="v56-element-summary">
      <div><small>Tulisan terpilih</small><strong data-v56-element-name>Judul</strong></div>
      <div class="v67-element-inspector-actions">
        <button type="button" data-v56-reset-element title="Kembalikan posisi awal">Posisi awal</button>
        <button type="button" class="danger" data-v67-delete-element title="Hapus tulisan">Hapus</button>
      </div>
    </div>
    <div class="v67-element-primary-controls">
      <label>Ukuran huruf<input type="number" min="6" max="180" step="1" inputmode="numeric" data-v56-element-field="fontSize"></label>
      <label>Lebar kotak teks<input type="number" min="10" max="140" step="1" inputmode="numeric" data-v56-element-field="width"></label>
    </div>
    <label>Jenis huruf<select data-v56-element-field="fontFamily" data-v56-font-select>
      <option value="inherit">Mengikuti komponen</option>
      <?php foreach ($builderFontFamilies as $fontKey => $font): ?>
        <option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option>
      <?php endforeach; ?>
    </select></label>
    <label>Posisi tulisan<select data-v56-element-field="alignment"><option value="inherit">Mengikuti komponen</option><option value="left">Rata kiri</option><option value="center">Di tengah</option><option value="right">Rata kanan</option></select></label>
    <details class="v67-element-advanced">
      <summary>Posisi bebas dan tampilan</summary>
      <div class="v67-element-advanced-body">
        <div class="v56-element-grid">
          <label>Kiri / kanan<input type="number" min="-100" max="100" step="1" data-v56-element-field="x"></label>
          <label>Atas / bawah<input type="number" min="-100" max="100" step="1" data-v56-element-field="y"></label>
        </div>
        <div class="v56-element-grid">
          <label>Putar<input type="number" min="-180" max="180" step="1" data-v56-element-field="rotation"></label>
          <label>Urutan tampilan<select data-v56-element-field="zIndex"><option value="5">Biasa</option><option value="8">Paling depan</option></select></label>
        </div>
        <label>Kejelasan <output data-v56-output-for="opacity"></output><input type="range" min="0.1" max="1" step="0.05" data-v56-element-field="opacity"></label>
      </div>
    </details>
  </div>
</div>
