<?php
$catalogDashboard = $catalogDashboard ?? false;
$catalogHeadingTag = !empty($catalogEmbedded) ? 'h2' : 'h1';
$catalogQuery = $designCatalog['query'];
$catalogUrl = static function (array $changes = []) use ($catalogAction, $catalogQuery): string {
    $query = array_filter(array_replace($catalogQuery, ['page' => null], $changes), static fn ($value): bool => $value !== '' && $value !== null);
    return $catalogAction.($query ? '?'.http_build_query($query) : '').'#desain';
};
$isWeddingCatalog = $designCatalog['event'] === 'wedding';
?>
<div class="dc-catalog" data-design-catalog>
  <?php if ($designCatalog['browse'] && $designCatalog['featured']): ?>
  <section class="dc-hero" aria-label="Desain sorotan" data-design-hero>
    <?php foreach ($designCatalog['featured'] as $featuredIndex => $featured): ?>
      <div class="dc-hero-slide" data-design-slide<?= $featuredIndex > 0 ? ' hidden' : '' ?>>
        <div class="dc-hero-copy">
          <div class="dc-hero-label"><span>Desain sorotan</span><small><?= $isWeddingCatalog ? 'Pernikahan' : 'Acara lain' ?></small></div>
          <h2><?= e($featured['name']) ?></h2>
          <p><?= $isWeddingCatalog ? 'Sentuhan istimewa untuk cerita yang ingin selalu dikenang. Temukan desain yang paling terasa seperti kalian.' : 'Bagikan kabar bahagia dengan undangan yang pas untuk momen istimewamu.' ?></p>
          <div class="dc-hero-meta"><span><?= e(\App\Support\DesignCatalog::CATEGORIES[array_values(array_diff($featured['catalog_tags'], ['fleksibel', 'basic', 'premium']))[0] ?? 'fleksibel']) ?></span><span><?= !empty($featured['is_premium']) ? 'Premium' : 'Basic' ?></span></div>
          <div class="dc-hero-actions"><a class="dc-button dc-button-pink" href="<?= e(base_url('templates/preview.php?id='.(int) $featured['id'])) ?>" target="_blank" rel="noopener noreferrer">Coba langsung <span aria-hidden="true">↗</span></a><a class="dc-button dc-button-white" href="#desain">Jelajahi desain <span aria-hidden="true">↓</span></a></div>
        </div>
        <a class="dc-hero-art" href="<?= e(base_url('templates/preview.php?id='.(int) $featured['id'])) ?>" target="_blank" rel="noopener noreferrer" aria-label="Lihat desain <?= e($featured['name']) ?> (tab baru)">
          <img class="is-portrait" src="<?= e(\App\Support\InvitationIllustrations::thumbnail($featured)) ?>" alt="Preview desain <?= e($featured['name']) ?>" width="390" height="844"<?= $featuredIndex === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?> decoding="async">
        </a>
      </div>
    <?php endforeach; ?>
    <div class="dc-hero-controls" aria-label="Pilih desain sorotan">
      <?php foreach ($designCatalog['featured'] as $featuredIndex => $featured): ?><button type="button" data-design-dot="<?= (int) $featuredIndex ?>" aria-label="Tampilkan <?= e($featured['name']) ?>" aria-pressed="<?= $featuredIndex === 0 ? 'true' : 'false' ?>"></button><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="dc-browser" id="desain" aria-labelledby="dc-title">
    <div class="dc-browser-top"><div><<?= $catalogHeadingTag ?> id="dc-title" class="dc-title">Desain undangan</<?= $catalogHeadingTag ?>><p><?= (int) $designCatalog['available'] ?> desain. Pilih kategori atau cari yang Anda suka.</p></div>
      <nav class="dc-event-tabs" aria-label="Jenis undangan">
        <a href="<?= e($catalogUrl(['event' => 'wedding', 'type' => null, 'category' => null, 'q' => null, 'view' => null])) ?>"<?= $isWeddingCatalog ? ' aria-current="page"' : '' ?>>Pernikahan</a>
        <a href="<?= e($catalogUrl(['event' => 'other', 'type' => null, 'category' => null, 'q' => null, 'view' => null])) ?>"<?= !$isWeddingCatalog ? ' aria-current="page"' : '' ?>>Acara lain</a>
      </nav>
      <form class="dc-search" method="get" action="<?= e($catalogAction) ?>#desain" role="search">
        <?php foreach ($catalogQuery as $key => $value): if (in_array($key, ['q', 'view'], true)) continue; ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
        <input type="search" name="q" value="<?= e($designCatalog['q']) ?>" placeholder="<?= $designCatalog['category'] === 'adat' ? 'Cari adat, provinsi, atau motif' : 'Cari: jawa, floral, minimalis' ?>" aria-label="Cari desain" maxlength="120">
        <button type="submit" aria-label="Cari desain"><span aria-hidden="true">↵</span></button>
      </form>
    </div>
    <nav class="dc-categories" aria-label="Kategori desain">
      <?php foreach ($designCatalog['categories'] as $categoryKey => $categoryLabel): ?>
        <a class="dc-category<?= $categoryKey === 'fleksibel' ? ' dc-category-flexible' : '' ?>" href="<?= e($catalogUrl(['category' => $categoryKey, 'view' => null])) ?>"<?= $categoryKey === $designCatalog['category'] ? ' aria-current="page"' : '' ?>><?php if ($categoryKey === 'fleksibel'): ?><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m13 3 4 4-8 8-5 1 1-5Z M11 5l4 4M3 18h14"/></svg><?php endif; ?><?= e($categoryLabel) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($designCatalog['category'] === 'adat'): ?>
      <p class="dc-adat-guide">Cari nama adat, provinsi, atau motif, misalnya Minang, Baduy, atau kawung. Buka keterangan pada desain untuk mengenali inspirasinya.</p>
    <?php endif; ?>
    <?php if (!$isWeddingCatalog): ?>
      <form class="dc-other-types" method="get" action="<?= e($catalogAction) ?>#desain">
        <input type="hidden" name="event" value="other">
        <?php foreach ($catalogQuery as $key => $value): if (in_array($key, ['event', 'type'], true)) continue; ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
        <label for="dc-event-type">Jenis acara</label><select id="dc-event-type" name="type"><option value="">Semua acara lain</option><?php foreach ($invitationTypes as $typeKey => $typeConfig): if ($typeKey === 'wedding') continue; ?><option value="<?= e($typeKey) ?>"<?= $typeKey === $designCatalog['type'] ? ' selected' : '' ?>><?= e($typeConfig['label']) ?></option><?php endforeach; ?></select><button type="submit">Tampilkan</button>
      </form>
    <?php endif; ?>
  </section>

  <div class="dc-results">
    <?php if ($designCatalog['browse'] && $designCatalog['sections']): ?>
      <?php foreach ($designCatalog['sections'] as $section): ?>
        <section class="dc-shelf" aria-labelledby="dc-heading-<?= e($section['id']) ?>">
          <div class="dc-section-heading"><h2 id="dc-heading-<?= e($section['id']) ?>"><?= e($section['title']) ?></h2><a href="<?= e($catalogUrl(['category' => $section['category'], 'view' => $section['category'] === '' ? 'all' : null])) ?>">Lihat semua <span aria-hidden="true">↗</span></a></div>
          <div class="dc-shelf-wrap"><div class="dc-shelf-track<?= $section['ranked'] ? ' dc-ranked-track' : '' ?>" id="dc-row-<?= e($section['id']) ?>" tabindex="0" aria-label="<?= e($section['title']) ?>, geser untuk melihat desain lain">
            <?php foreach ($section['items'] as $rankIndex => $template): ?>
              @include('shared.design-card', ['template' => $template, 'ranked' => $section['ranked'], 'rank' => $rankIndex + 1, 'cardKey' => $section['id']])
            <?php endforeach; ?>
          </div><button class="dc-shelf-arrow dc-shelf-prev" type="button" data-design-scroll="-1" aria-controls="dc-row-<?= e($section['id']) ?>" aria-label="Geser <?= e($section['title']) ?> ke kiri" hidden>‹</button><button class="dc-shelf-arrow dc-shelf-next" type="button" data-design-scroll="1" aria-controls="dc-row-<?= e($section['id']) ?>" aria-label="Geser <?= e($section['title']) ?> ke kanan" hidden>›</button></div>
        </section>
      <?php endforeach; ?>
      <div class="dc-browse-all"><a class="dc-button dc-button-white" href="<?= e($catalogUrl(['view' => 'all'])) ?>">Lihat semua <?= (int) $designCatalog['total'] ?> desain <span aria-hidden="true">↗</span></a></div>
    <?php else: ?>
      <div class="dc-section-heading"><h2><?= e($designCatalog['categories'][$designCatalog['category']] ?: 'Semua desain') ?></h2><span><?= (int) $designCatalog['total'] ?> desain<?= $designCatalog['q'] !== '' ? ' untuk “'.e($designCatalog['q']).'”' : '' ?></span></div>
      <div class="dc-grid">
        <?php foreach ($designCatalog['items'] as $template): ?>
          @include('shared.design-card', ['template' => $template, 'ranked' => false, 'cardKey' => 'grid'])
        <?php endforeach; ?>
      </div>
      <?php if (!$designCatalog['items']): ?>
        <div class="dc-empty"><span aria-hidden="true">⌕</span><h2>Desain belum ditemukan</h2><p>Coba kata pencarian lain atau jelajahi semua kategori.</p><a class="dc-button dc-button-white" href="<?= e($catalogUrl(['category' => null, 'q' => null, 'view' => null])) ?>">Lihat semua desain</a></div>
      <?php endif; ?>
      <?php if ($designCatalog['last_page'] > 1): ?>
        <nav class="dc-pagination" aria-label="Halaman katalog">
          <?php if ($designCatalog['page'] > 1): ?><a href="<?= e($catalogUrl(['page' => $designCatalog['page'] - 1])) ?>" aria-label="Halaman sebelumnya">‹</a><?php endif; ?>
          <?php for ($page = 1; $page <= $designCatalog['last_page']; $page++): ?><a href="<?= e($catalogUrl(['page' => $page])) ?>"<?= $page === $designCatalog['page'] ? ' aria-current="page"' : '' ?>><?= $page ?></a><?php endfor; ?>
          <?php if ($designCatalog['page'] < $designCatalog['last_page']): ?><a href="<?= e($catalogUrl(['page' => $designCatalog['page'] + 1])) ?>" aria-label="Halaman berikutnya">›</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
