<?php
$decorationCatalog = $decorationCatalog ?? builder_decoration_catalog();
$decorationCategories = array_values(array_unique(array_map(fn (array $item): string => (string)($item['category_label'] ?? 'Dekorasi'), $decorationCatalog)));
sort($decorationCategories);
?>
<div class="builder-sidebar-panel" data-v50-sidebar-panel="decorations">
  <div class="v54-decoration-library-head">
    <div><strong>50 Ornamen Unik</strong><small>50 gambar berbeda, siap ditempatkan bebas</small></div>
    <span><?= count($decorationCatalog) ?></span>
  </div>
  <form class="v57-direct-upload" data-v57-ornament-upload enctype="multipart/form-data">
    <label><input type="file" accept="image/jpeg,image/png,image/webp" data-v57-ornament-file><span>Upload ornamen sendiri</span></label>
    <small>Setelah upload, klik posisi yang diinginkan pada canvas.</small>
    <div class="v57-direct-upload-status" data-v57-ornament-status aria-live="polite"></div>
  </form>
  <div class="v55-decoration-tools">
    <input type="search" placeholder="Cari ornamen" data-v55-decoration-search aria-label="Cari ornamen">
    <select data-v55-decoration-category aria-label="Filter kategori ornamen">
      <option value="">Semua kategori</option>
      <?php foreach ($decorationCategories as $category): ?><option value="<?= e(strtolower($category)) ?>"><?= e($category) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="v55-placement-status" data-v55-placement-status hidden>
    <img src="" alt="" data-v55-placement-preview>
    <div><strong data-v55-placement-name>Ornamen</strong><small>Pilih titik di kanvas</small></div>
    <button type="button" data-v55-cancel-placement title="Batalkan penempatan" aria-label="Batalkan penempatan">&times;</button>
  </div>
  <div class="v54-decoration-library" data-v54-decoration-library>
    <?php foreach ($decorationCatalog as $decoration): ?>
      <?php $defaults = $decoration['defaults'] ?? []; $search = strtolower(($decoration['name'] ?? '') . ' ' . ($decoration['category_label'] ?? '')); ?>
      <button
        class="v54-decoration-card"
        type="button"
        draggable="true"
        data-v54-add-decoration
        data-decoration-url="<?= e($decoration['url']) ?>"
        data-decoration-name="<?= e($decoration['name']) ?>"
        data-decoration-category="<?= e(strtolower((string)($decoration['category_label'] ?? 'dekorasi'))) ?>"
        data-decoration-search="<?= e($search) ?>"
        data-decoration-x="<?= e($defaults['x'] ?? 50) ?>"
        data-decoration-y="<?= e($defaults['y'] ?? 50) ?>"
        data-decoration-width="<?= e($defaults['width'] ?? 42) ?>"
        data-decoration-opacity="<?= e($defaults['opacity'] ?? 1) ?>"
        data-decoration-rotation="<?= e($defaults['rotation'] ?? 0) ?>"
        data-decoration-flip-x="<?= !empty($defaults['flipX']) ? '1' : '0' ?>"
        data-decoration-flip-y="<?= !empty($defaults['flipY']) ? '1' : '0' ?>"
        data-decoration-animation="<?= e($defaults['animation'] ?? 'none') ?>"
        data-decoration-effect="<?= e($defaults['effect'] ?? 'none') ?>"
        data-decoration-z-index="<?= e($defaults['zIndex'] ?? 2) ?>"
        title="Pilih, lalu tentukan posisi di kanvas"
      >
        <span><img src="<?= e($decoration['url']) ?>" alt="" loading="lazy"></span>
        <strong><?= e($decoration['name']) ?></strong>
        <small><?= e($decoration['category_label'] ?? 'Dekorasi') ?></small>
      </button>
    <?php endforeach; ?>
  </div>
</div>
