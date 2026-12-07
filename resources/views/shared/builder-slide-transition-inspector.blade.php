<?php
$slideTransitionCatalog = $slideTransitionCatalog ?? builder_slide_transition_catalog();
$slideTransitionCategories = array_values(array_unique(array_column($slideTransitionCatalog, 'family_label')));
?>
<section class="v70-transition-picker">
  <header>
    <div>
      <strong>100 transisi antar bagian</strong>
      <small data-v70-transition-selected>Tanpa transisi</small>
    </div>
    <button type="button" data-v70-preview-transition title="Putar transisi terpilih">Putar</button>
  </header>
  <div class="v70-transition-tools">
    <input type="search" placeholder="Cari rumah gadang, awan, batik..." data-v70-transition-search>
    <select data-v70-transition-category aria-label="Jenis transisi">
      <option value="">Semua bentuk</option>
      <?php foreach ($slideTransitionCategories as $category): ?>
        <option><?= e($category) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="v70-transition-grid" data-v70-transition-list>
    <button type="button" class="v70-transition-card is-none" data-v70-transition="none">
      <span class="v70-transition-thumb is-none"></span>
      <strong>Tanpa</strong>
      <small>Langsung tampil</small>
    </button>
    <?php foreach ($slideTransitionCatalog as $transition): ?>
      <button
        type="button"
        class="v70-transition-card"
        data-v70-transition-card
        data-v70-transition="<?= e($transition['id']) ?>"
        data-transition-number="<?= e($transition['number']) ?>"
        data-transition-family="<?= e($transition['family']) ?>"
        data-transition-family-label="<?= e($transition['family_label']) ?>"
        data-transition-category="<?= e($transition['category_label']) ?>"
        data-transition-variant="<?= e($transition['variant']) ?>"
        data-transition-direction="<?= e($transition['direction']) ?>"
        data-transition-duration="<?= e($transition['duration']) ?>"
        data-transition-name="<?= e($transition['name']) ?>"
      >
        <span class="v70-transition-thumb"></span>
        <strong><?= e($transition['name']) ?></strong>
        <small><?= e(str_pad((string)$transition['number'], 3, '0', STR_PAD_LEFT)) ?> &middot; <?= e($transition['category_label']) ?></small>
      </button>
    <?php endforeach; ?>
  </div>
</section>
