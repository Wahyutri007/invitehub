<?php $builderFontFamilies = (array)config('invitation-builder.font_families', []); ?>
<div class="v44-tab-panel v56-element-panel" data-v44-panel="element">
  <div class="v56-element-empty" data-v56-element-empty>
    <strong>Pilih isi di canvas</strong>
    <span>Klik teks apa pun di canvas, lalu geser atau tarik handle untuk mengubah ukurannya.</span>
  </div>
  <div class="v56-element-editor" data-v56-element-editor hidden>
    <div class="v56-element-summary">
      <div><small>Elemen terpilih</small><strong data-v56-element-name>Judul</strong></div>
      <button type="button" data-v56-reset-element title="Kembalikan tata letak elemen">Reset</button>
    </div>
    <div class="v56-element-grid">
      <label>Posisi X (%)<input type="number" min="-100" max="100" step="1" data-v56-element-field="x"></label>
      <label>Posisi Y (%)<input type="number" min="-100" max="100" step="1" data-v56-element-field="y"></label>
    </div>
    <label>Lebar <output data-v56-output-for="width" data-suffix="%"></output><input type="range" min="10" max="140" step="1" data-v56-element-field="width"></label>
    <label>Ukuran huruf <output data-v56-output-for="fontSize" data-suffix="px"></output><input type="range" min="0" max="180" step="1" data-v56-element-field="fontSize"></label>
    <div class="v56-element-grid">
      <label>Rotasi<input type="number" min="-180" max="180" step="1" data-v56-element-field="rotation"></label>
      <label>Lapisan<select data-v56-element-field="zIndex"><option value="5">Normal</option><option value="8">Paling depan</option></select></label>
    </div>
    <label>Transparansi <output data-v56-output-for="opacity"></output><input type="range" min="0.1" max="1" step="0.05" data-v56-element-field="opacity"></label>
    <label>Font<select data-v56-element-field="fontFamily" data-v56-font-select>
      <option value="inherit">Mengikuti font komponen</option>
      <?php foreach ($builderFontFamilies as $fontKey => $font): ?>
        <option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option>
      <?php endforeach; ?>
    </select></label>
    <label>Perataan<select data-v56-element-field="alignment"><option value="inherit">Mengikuti komponen</option><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label>
  </div>
</div>
