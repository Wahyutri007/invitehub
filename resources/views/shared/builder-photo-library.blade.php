<?php
$photoFrameCatalog = $photoFrameCatalog ?? builder_photo_frame_catalog();
$photoAnimationCatalog = $photoAnimationCatalog ?? builder_photo_animation_catalog();
$photoFrameCategories = array_values(array_unique(array_column($photoFrameCatalog, 'category_label')));
?>
<div class="builder-sidebar-panel v65-photo-library-panel" data-v50-sidebar-panel="photo-frames">
  <script type="application/json" data-v65-photo-catalog><?= json_encode(['frames' => $photoFrameCatalog, 'animations' => $photoAnimationCatalog], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
  <div class="v57-library-head">
    <div><strong>100 Frame Foto</strong><small>Pilih frame, lalu jatuhkan foto dari Media</small></div>
    <span class="v57-count"><?= count($photoFrameCatalog) ?></span>
  </div>
  <div class="v65-photo-workflow">
    <span>1</span><p><strong>Pilih frame</strong><small>Klik atau tarik ke komponen</small></p>
    <span>2</span><p><strong>Isi foto</strong><small>Tarik gambar dari Media ke frame</small></p>
  </div>
  <div class="v57-catalog-tools v65-photo-tools">
    <input type="search" placeholder="Cari frame foto" data-v65-photo-frame-search aria-label="Cari frame foto">
    <select data-v65-photo-frame-category aria-label="Kategori frame foto"><option value="">Semua kategori</option><?php foreach ($photoFrameCategories as $category): ?><option value="<?= e(strtolower($category)) ?>"><?= e($category) ?></option><?php endforeach; ?></select>
  </div>
  <div class="v65-photo-frame-grid" data-v65-photo-frame-library>
    <?php foreach ($photoFrameCatalog as $frame): ?>
      <button type="button" draggable="true" class="v65-photo-frame-card" data-v65-add-photo-frame="<?= e($frame['id']) ?>" data-frame-family="<?= e($frame['family']) ?>" data-frame-variant="<?= e($frame['variant']) ?>" data-frame-category="<?= e(strtolower($frame['category_label'])) ?>" data-frame-search="<?= e(strtolower($frame['name'] . ' ' . $frame['category_label'])) ?>" title="Tambahkan <?= e($frame['name']) ?>">
        <span class="v65-frame-card-preview photo-frame-<?= e($frame['family']) ?> frame-variant-<?= e($frame['variant']) ?>"><i></i></span>
        <strong><?= e($frame['name']) ?></strong><small><?= e($frame['category_label']) ?></small>
      </button>
    <?php endforeach; ?>
  </div>
</div>
