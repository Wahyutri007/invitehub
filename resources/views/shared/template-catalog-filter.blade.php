<?php
$catalogQuery = (array)($templateCatalog['query'] ?? []);
$catalogAction = (string)($templateCatalogAction ?? '');
?>
<section class="template-catalog-tools" aria-label="Filter katalog template">
  <form class="template-catalog-filter" method="get" action="<?= e($catalogAction) ?>">
    <?php if (!empty($catalogQuery['wedding_id'])): ?>
      <input type="hidden" name="wedding_id" value="<?= e($catalogQuery['wedding_id']) ?>">
    <?php endif; ?>
    <label class="template-catalog-search">
      <span>Cari template</span>
      <input type="search" name="q" value="<?= e($templateCatalog['q'] ?? '') ?>" placeholder="Nama atau gaya template">
    </label>
    <label>
      <span>Jenis acara</span>
      <select name="type">
        <option value="">Semua acara</option>
        <?php foreach ($invitationTypes as $typeKey => $type): ?>
          <option value="<?= e($typeKey) ?>"<?= ($templateCatalog['type'] ?? '') === $typeKey ? ' selected' : '' ?>><?= e($type['label'] ?? ucfirst($typeKey)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span>Kategori</span>
      <select name="category">
        <option value="">Semua kategori</option>
        <?php foreach (($templateCatalog['categories'] ?? []) as $category): ?>
          <option value="<?= e($category) ?>"<?= ($templateCatalog['category'] ?? '') === $category ? ' selected' : '' ?>><?= e(ucwords(str_replace('-', ' ', $category))) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn btn-outline" href="<?= e($catalogAction . (!empty($catalogQuery['wedding_id']) ? '?wedding_id=' . urlencode((string)$catalogQuery['wedding_id']) : '')) ?>">Reset</a>
  </form>
  <p><strong><?= e($templateCatalog['total'] ?? 0) ?></strong> template ditemukan</p>
</section>
