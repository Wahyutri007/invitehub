<?php
$photoFrameCatalog = $photoFrameCatalog ?? builder_photo_frame_catalog();
$photoAnimationCatalog = $photoAnimationCatalog ?? builder_photo_animation_catalog();
?>
<div class="v44-tab-panel v65-photo-inspector" data-v44-panel="photo">
  <div class="v65-photo-empty" data-v65-photo-empty>
    <strong>Klik foto di canvas</strong>
    <button type="button" class="btn btn-outline full" data-v65-open-photo-frames>Pilih Bentuk Foto</button>
  </div>
  <div data-v65-photo-editor hidden>
    <div class="v65-photo-inspector-head">
      <span data-v65-photo-preview><i></i></span>
      <div><small>Foto terpilih</small><strong data-v65-photo-name>Foto</strong></div>
    </div>
    <div class="v65-photo-actions">
      <button type="button" data-v65-photo-duplicate title="Gandakan foto">Gandakan</button>
      <button type="button" data-v65-photo-layer="up" title="Tampilkan lebih depan">Ke depan</button>
      <button type="button" data-v65-photo-layer="down" title="Tampilkan lebih belakang">Ke belakang</button>
      <button type="button" class="danger" data-v65-photo-delete title="Hapus foto">Hapus</button>
    </div>
    <label>Keterangan foto<input type="text" data-v65-photo-field="caption" placeholder="Boleh dikosongkan"></label>
    <div class="v44-field-pair">
      <label>Bentuk foto<select data-v65-photo-field="framePreset"><?php foreach ($photoFrameCatalog as $frame): ?><option value="<?= e($frame['id']) ?>" data-family="<?= e($frame['family']) ?>" data-variant="<?= e($frame['variant']) ?>"><?= e($frame['name']) ?></option><?php endforeach; ?></select></label>
      <label>Tampilan foto<select data-v65-photo-field="objectFit"><option value="cover">Penuhi bingkai</option><option value="contain">Tampilkan utuh</option></select></label>
    </div>
    <details open><summary>Ukuran dan posisi</summary><div class="v65-photo-fields">
      <div class="v44-field-pair"><label>Lebar<input type="number" min="8" max="140" step="1" inputmode="numeric" data-v65-photo-field="width"></label><label>Tinggi<input type="number" min="8" max="140" step="1" inputmode="numeric" data-v65-photo-field="height"></label></div>
      <div class="v44-field-pair"><label>Kiri / kanan<input type="number" min="-20" max="120" step="1" data-v65-photo-field="x"></label><label>Atas / bawah<input type="number" min="-20" max="120" step="1" data-v65-photo-field="y"></label></div>
      <div class="v44-field-pair"><label>Putar<input type="number" min="-180" max="180" step="1" data-v65-photo-field="rotation"></label><label>Kejelasan<input type="range" min="0.1" max="1" step="0.05" data-v65-photo-field="opacity"></label></div>
    </div></details>
    <details><summary>Geser isi foto</summary><div class="v65-photo-fields">
      <div class="v44-field-pair"><label>Kiri / kanan<input type="range" min="0" max="100" step="1" data-v65-photo-field="objectPositionX"></label><label>Atas / bawah<input type="range" min="0" max="100" step="1" data-v65-photo-field="objectPositionY"></label></div>
    </div></details>
    <details open><summary>Animasi foto</summary><div class="v65-photo-fields">
      <label>Gaya animasi<select data-v65-photo-field="animation"><?php foreach ($photoAnimationCatalog as $animation): ?><option value="<?= e($animation['id']) ?>" data-family="<?= e($animation['family']) ?>" data-duration="<?= e($animation['duration']) ?>"><?= e($animation['name']) ?> - <?= e($animation['category_label']) ?></option><?php endforeach; ?></select></label>
      <div class="v44-field-pair"><label>Lama gerak<input type="number" min="0.6" max="30" step="0.1" data-v65-photo-field="duration"></label><label>Tunda mulai<input type="number" min="0" max="12" step="0.1" data-v65-photo-field="delay"></label></div>
      <button type="button" class="btn btn-outline full" data-v65-photo-preview-animation>Putar animasi</button>
    </div></details>
    <details><summary>Garis dan bayangan</summary><div class="v65-photo-fields">
      <div class="v44-field-pair"><label>Warna garis<input type="color" data-v65-photo-field="borderColor"></label><label>Tebal garis<input type="number" min="0" max="20" step="1" data-v65-photo-field="borderWidth"></label></div>
      <div class="v44-field-pair"><label>Sudut foto<select data-v65-photo-field="radius"><option value="0">Kotak</option><option value="12">Sedikit bulat</option><option value="28">Bulat</option><option value="50">Sangat bulat</option><option value="100">Lingkaran</option></select></label><label>Bayangan<input type="number" min="0" max="50" step="1" data-v65-photo-field="shadow"></label></div>
    </div></details>
    <details><summary>Alamat gambar</summary><label>Sumber foto<input type="url" data-v65-photo-field="src" placeholder="Pilih foto dari Media"></label></details>
  </div>
  <div class="v65-gallery-layout">
    <strong>Susunan foto komponen</strong>
    <label>Susunan<select data-v65-gallery-field="mediaLayout"><option value="free">Bebas seperti Canva</option><option value="grid">Kotak rapi</option><option value="masonry">Kolase</option><option value="scroll-left">Berjalan ke kiri</option><option value="scroll-right">Berjalan ke kanan</option><option value="depth">Depan dan belakang</option><option value="convex">Melengkung</option><option value="filmstrip">Pita foto</option><option value="stack">Tumpukan foto</option></select></label>
    <label>Tinggi area foto<input type="number" min="240" max="1200" step="10" data-v65-gallery-field="mediaHeight"></label>
    <button type="button" class="btn btn-outline full" data-v65-add-empty-photo>Tambah Tempat Foto</button>
  </div>
</div>
