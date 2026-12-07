<?php
$catalogDashboard = $catalogDashboard ?? false;
$wedding = $wedding ?? null;
$previewUrl = base_url('templates/preview.php?id='.(int) $template['id']);
$image = \App\Support\InvitationIllustrations::thumbnail($template);
$isMockup = str_starts_with((string) ($template['slug'] ?? ''), 'akaddigitech-') && !str_contains($image, '/illustrated-invitations/');
$tags = $template['catalog_tags'] ?? \App\Support\DesignCatalog::tags($template);
$styleTags = array_values(array_diff($tags, ['fleksibel', 'basic', 'premium']));
$styleLabel = \App\Support\DesignCatalog::CATEGORIES[$styleTags[0] ?? 'fleksibel'];
$allowed = !$catalogDashboard || template_user_can_access($template, $user);
$cardColors = [];
foreach (['primary_color', 'secondary_color'] as $key) {
    $color = (string) ($template[$key] ?? '');
    if (preg_match('/^#[a-f0-9]{3}(?:[a-f0-9]{3})?$/i', $color)) $cardColors[] = $color;
}
?>
<article class="dc-card<?= !empty($ranked) ? ' dc-card-ranked' : '' ?>">
  <?php if (!empty($ranked)): ?><span class="dc-rank" aria-hidden="true"><?= (int) ($rank ?? 1) ?></span><?php endif; ?>
  <div class="dc-card-content">
    <a class="dc-card-art<?= $isMockup ? ' dc-card-mockup' : ' dc-card-devices' ?>" href="<?= e($previewUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Lihat desain <?= e($template['name']) ?> (tab baru)">
      <?php if ($image !== ''): ?>
        <?php if ($isMockup): ?>
          <img src="<?= e($image) ?>" alt="Preview <?= e($template['name']) ?>" width="768" height="768" loading="lazy" decoding="async">
        <?php else: ?>
          <span class="dc-device-stage">
            <span class="dc-phone dc-phone-back" aria-hidden="true"><img src="<?= e($image) ?>" alt="" width="390" height="844" loading="lazy" decoding="async"></span>
            <span class="dc-phone dc-phone-front"><img src="<?= e($image) ?>" alt="Preview <?= e($template['name']) ?>" width="390" height="844" loading="lazy" decoding="async"></span>
          </span>
        <?php endif; ?>
      <?php else: ?>
        <span class="dc-art-placeholder"><span aria-hidden="true">♡</span><?= e($template['name']) ?></span>
      <?php endif; ?>
      <span class="dc-flexible-badge"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m13 3 4 4-8 8-5 1 1-5Z M11 5l4 4M3 18h14"/></svg>Desain fleksibel</span>
      <span class="dc-card-view">Lihat desain <span aria-hidden="true">↗</span></span>
    </a>
    <div class="dc-card-heading"><h3><a href="<?= e($previewUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($template['name']) ?></a></h3></div>
    <div class="dc-card-meta"><span><?= e($styleLabel) ?></span><span><?= !empty($template['is_premium']) ? 'Premium' : 'Basic' ?></span><span class="dc-swatches" aria-label="Warna desain"><?php foreach (array_unique($cardColors) as $color): ?><i style="background:<?= e($color) ?>"></i><?php endforeach; ?></span></div>
    <?php if (!empty($template['adat'])): $adat = $template['adat']; ?>
      <p class="dc-adat-style">Gaya <?= e($adat['label']) ?></p>
      <p class="dc-adat-ornaments"><?= e(implode(' · ', $adat['ornaments'])) ?></p>
      <details class="dc-adat-details">
        <summary>Tentang adat dan ornamen</summary>
        <p><?= e($adat['summary']) ?></p>
        <p class="dc-adat-note">Inspirasi visual <?= e($adat['tradition']) ?> · <?= e($adat['province']) ?>.</p>
      </details>
    <?php endif; ?>
    <?php if ($catalogDashboard): ?>
      <?php if (!$allowed): ?>
        <a class="dc-use-link" href="<?= e(base_url('dashboard/billing.php')) ?>">Lihat paket untuk desain ini <span aria-hidden="true">↗</span></a>
      <?php else: ?>
        <form method="post" action="<?= e(base_url('dashboard/templates.php')) ?>" class="dc-use-form"<?= $wedding ? ' onsubmit="return confirm(\'Terapkan desain ini ke undangan?\')"' : '' ?>>
          <?= app_csrf_field() ?>
          <input type="hidden" name="template_id" value="<?= (int) $template['id'] ?>">
          <?php if ($wedding): ?>
            <input type="hidden" name="wedding_id" value="<?= (int) $wedding['id'] ?>">
            <?php if (is_super_admin($user)): ?>
            <label class="dc-sr-only" for="dc-mode-<?= e(($cardKey ?? 'grid').'-'.$template['id']) ?>">Mode penerapan <?= e($template['name']) ?></label>
            <select id="dc-mode-<?= e(($cardKey ?? 'grid').'-'.$template['id']) ?>" name="mode"><option value="design">Pertahankan isi</option><option value="full">Pakai contoh isi</option></select>
            <?php else: ?><input type="hidden" name="mode" value="design"><?php endif; ?>
            <button type="submit">Terapkan <span aria-hidden="true">↗</span></button>
          <?php else: ?>
            <input type="hidden" name="action" value="create_from_template">
            <button type="submit">Gunakan desain <span aria-hidden="true">↗</span></button>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</article>
