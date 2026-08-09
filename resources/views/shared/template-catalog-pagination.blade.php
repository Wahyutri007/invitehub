<?php
$currentCatalogPage = (int)($templateCatalog['page'] ?? 1);
$lastCatalogPage = (int)($templateCatalog['last_page'] ?? 1);
$catalogTotal = (int)($templateCatalog['total'] ?? 0);
$catalogPerPage = (int)($templateCatalog['per_page'] ?? 12);
$catalogFrom = $catalogTotal > 0 ? (($currentCatalogPage - 1) * $catalogPerPage) + 1 : 0;
$catalogTo = min($catalogTotal, $currentCatalogPage * $catalogPerPage);
$catalogPageQuery = (array)($templateCatalog['query'] ?? []);
$catalogPageAction = (string)($templateCatalogAction ?? '');
$catalogPageUrl = static function (int $page) use ($catalogPageAction, $catalogPageQuery): string {
    $query = array_filter(array_merge($catalogPageQuery, ['page' => $page]), static fn($value): bool => $value !== '' && $value !== null);
    return $catalogPageAction . '?' . http_build_query($query);
};
$catalogNumberPages = array_values(array_unique(array_merge(
    [1, $lastCatalogPage],
    range(max(1, $currentCatalogPage - 2), min($lastCatalogPage, $currentCatalogPage + 2))
)));
sort($catalogNumberPages, SORT_NUMERIC);
?>
<?php if ($lastCatalogPage > 1): ?>
<nav class="template-pagination" aria-label="Halaman katalog template">
  <div class="template-pagination-summary"><strong><?= e($catalogFrom) ?>-<?= e($catalogTo) ?></strong><span>dari <?= e($catalogTotal) ?> template</span></div>
  <div class="template-pagination-controls">
    <a class="template-page-edge<?= $currentCatalogPage <= 1 ? ' is-disabled' : '' ?>" href="<?= e($catalogPageUrl(1)) ?>"<?= $currentCatalogPage <= 1 ? ' aria-disabled="true" tabindex="-1"' : '' ?> title="Halaman pertama">&laquo; Awal</a>
    <a class="template-page-arrow<?= $currentCatalogPage <= 1 ? ' is-disabled' : '' ?>" href="<?= e($catalogPageUrl(max(1, $currentCatalogPage - 1))) ?>"<?= $currentCatalogPage <= 1 ? ' aria-disabled="true" tabindex="-1"' : '' ?> aria-label="Halaman sebelumnya">&lsaquo;</a>
    <div class="template-page-numbers">
      <?php $previousCatalogNumber = 0; foreach ($catalogNumberPages as $page): ?>
        <?php if ($previousCatalogNumber > 0 && $page - $previousCatalogNumber > 1): ?><span class="template-page-ellipsis">...</span><?php endif; ?>
        <a href="<?= e($catalogPageUrl($page)) ?>"<?= $page === $currentCatalogPage ? ' class="is-active" aria-current="page"' : '' ?>><?= e($page) ?></a>
        <?php $previousCatalogNumber = $page; ?>
      <?php endforeach; ?>
    </div>
    <a class="template-page-arrow<?= $currentCatalogPage >= $lastCatalogPage ? ' is-disabled' : '' ?>" href="<?= e($catalogPageUrl(min($lastCatalogPage, $currentCatalogPage + 1))) ?>"<?= $currentCatalogPage >= $lastCatalogPage ? ' aria-disabled="true" tabindex="-1"' : '' ?> aria-label="Halaman berikutnya">&rsaquo;</a>
    <a class="template-page-edge<?= $currentCatalogPage >= $lastCatalogPage ? ' is-disabled' : '' ?>" href="<?= e($catalogPageUrl($lastCatalogPage)) ?>"<?= $currentCatalogPage >= $lastCatalogPage ? ' aria-disabled="true" tabindex="-1"' : '' ?> title="Halaman terakhir">Akhir &raquo;</a>
  </div>
  <form class="template-page-jump" method="get" action="<?= e($catalogPageAction) ?>">
    <?php foreach ($catalogPageQuery as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
    <label for="template-page-select">Lompat ke</label>
    <select id="template-page-select" name="page">
      <?php for ($page = 1; $page <= $lastCatalogPage; $page++): ?><option value="<?= e($page) ?>"<?= $page === $currentCatalogPage ? ' selected' : '' ?>>Halaman <?= e($page) ?></option><?php endfor; ?>
    </select>
    <button type="submit">Buka</button>
  </form>
</nav>
<?php endif; ?>