<?php
$photoFrameCatalog = $photoFrameCatalog ?? builder_photo_frame_catalog();
$photoAnimationCatalog = $photoAnimationCatalog ?? builder_photo_animation_catalog();
?>
<div class="v44-tab-panel v65-photo-inspector" data-v44-panel="photo">
  <div class="v65-photo-empty" data-v65-photo-empty>
    <strong>Pilih frame foto di canvas</strong>
    <p>Klik frame untuk mengatur posisi, ukuran, crop, bingkai, dan animasinya.</p>
    <button type="button" class="btn btn-outline full" data-v65-open-photo-frames>Buka Frame Foto</button>
  </div>
  <div data-v65-photo-editor hidden>
    <div class="v65-photo-inspector-head">
      <span data-v65-photo-preview><i></i></span>
      <div><small>Frame foto terpilih</small><strong data-v65-photo-name>Foto</strong></div>
    </div>
    <div class="v65-photo-actions">
      <button type="button" data-v65-photo-duplicate title="Duplikat foto">Duplikat</button>
      <button type="button" data-v65-photo-layer="up" title="Naikkan layer">Layer +</button>
      <button type="button" data-v65-photo-layer="down" title="Turunkan layer">Layer -</button>
      <button type="button" class="danger" data-v65-photo-delete title="Hapus foto">Hapus</button>
    </div>
    <label>Caption<input type="text" data-v65-photo-field="caption" placeholder="Caption opsional"></label>
    <label>URL gambar<input type="url" data-v65-photo-field="src" placeholder="Pilih dari Media atau isi URL"></label>
    <div class="v44-field-pair">
      <label>Frame<select data-v65-photo-field="framePreset"><?php foreach ($photoFrameCatalog as $frame): ?><option value="<?= e($frame['id']) ?>" data-family="<?= e($frame['family']) ?>" data-variant="<?= e($frame['variant']) ?>"><?= e($frame['name']) ?></option><?php endforeach; ?></select></label>
      <label>Isi gambar<select data-v65-photo-field="objectFit"><option value="cover">Crop memenuhi frame</option><option value="contain">Tampilkan utuh</option></select></label>
    </div>
    <details open><summary>Posisi &amp; ukuran</summary><div class="v65-photo-fields">
      <div class="v44-field-pair"><label>Posisi X<input type="range" min="-20" max="120" step="0.5" data-v65-photo-field="x"></label><label>Posisi Y<input type="range" min="-20" max="120" step="0.5" data-v65-photo-field="y"></label></div>
      <div class="v44-field-pair"><label>Lebar<input type="range" min="8" max="140" step="0.5" data-v65-photo-field="width"></label><label>Tinggi<input type="range" min="8" max="140" step="0.5" data-v65-photo-field="height"></label></div>
      <div class="v44-field-pair"><label>Rotasi<input type="range" min="-180" max="180" step="1" data-v65-photo-field="rotation"></label><label>Opacity<input type="range" min="0.1" max="1" step="0.05" data-v65-photo-field="opacity"></label></div>
      <div class="v44-field-pair"><label>Crop X<input type="range" min="0" max="100" step="1" data-v65-photo-field="objectPositionX"></label><label>Crop Y<input type="range" min="0" max="100" step="1" data-v65-photo-field="objectPositionY"></label></div>
    </div></details>
    <details open><summary>Animasi foto</summary><div class="v65-photo-fields">
      <label>Preset animasi<select data-v65-photo-field="animation"><?php foreach ($photoAnimationCatalog as $animation): ?><option value="<?= e($animation['id']) ?>" data-family="<?= e($animation['family']) ?>" data-duration="<?= e($animation['duration']) ?>"><?= e($animation['name']) ?> - <?= e($animation['category_label']) ?></option><?php endforeach; ?></select></label>
      <div class="v44-field-pair"><label>Durasi<input type="range" min="0.6" max="30" step="0.1" data-v65-photo-field="duration"></label><label>Jeda<input type="range" min="0" max="12" step="0.1" data-v65-photo-field="delay"></label></div>
      <button type="button" class="btn btn-outline full" data-v65-photo-preview-animation>Putar ulang animasi</button>
    </div></details>
    <details><summary>Garis &amp; bayangan</summary><div class="v65-photo-fields">
      <div class="v44-field-pair"><label>Warna<input type="color" data-v65-photo-field="borderColor"></label><label>Ketebalan<input type="range" min="0" max="20" step="1" data-v65-photo-field="borderWidth"></label></div>
      <div class="v44-field-pair"><label>Radius<input type="range" min="0" max="100" step="1" data-v65-photo-field="radius"></label><label>Bayangan<input type="range" min="0" max="50" step="1" data-v65-photo-field="shadow"></label></div>
    </div></details>
  </div>
  <div class="v65-gallery-layout">
    <strong>Layout foto komponen</strong>
    <label>Susunan<select data-v65-gallery-field="mediaLayout"><option value="free">Bebas seperti Canva</option><option value="grid">Grid rapi</option><option value="masonry">Kolase editorial</option><option value="scroll-left">Auto scroll ke kiri</option><option value="scroll-right">Auto scroll ke kanan</option><option value="depth">Depan - belakang 3D</option><option value="convex">Cembung 3D</option><option value="filmstrip">Film strip</option><option value="stack">Tumpukan foto</option></select></label>
    <label>Tinggi area foto<input type="range" min="240" max="1200" step="10" data-v65-gallery-field="mediaHeight"></label>
    <button type="button" class="btn btn-outline full" data-v65-add-empty-photo>Tambah frame kosong</button>
  </div>
</div>
