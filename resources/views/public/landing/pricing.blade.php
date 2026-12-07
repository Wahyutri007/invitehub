<section id="harga" class="ih-pricing ih-section" aria-labelledby="ih-pricing-title">
  <div class="ih-container">
    <div class="ih-section-heading"><h2 id="ih-pricing-title">Paket undangan</h2><p>Bandingkan masa aktif dan fitur setiap paket sebelum memilih.</p></div>
    <div class="ih-pricing-grid">
      <?php foreach ($packages as $package): $discount = package_discount_details($package); $isFeatured = ($package['slug'] ?? '') === 'basic'; ?>
      <article class="ih-price-card<?= $isFeatured ? ' is-featured' : '' ?>">
        <div class="ih-price-top"><h3><?= e($package['name']) ?></h3><?php if ($discount['active']): ?><span class="ih-price-label"><?= e($discount['badge']) ?></span><?php endif; ?></div>
        <p class="ih-price-description"><?= e($package['description'] ?? '') ?></p>
        <div class="ih-price-amount"><?php if ($discount['active']): ?><del><?= e(format_rupiah($discount['normal_price'])) ?></del><?php endif; ?><strong><?= $discount['final_price'] <= 0 ? 'Gratis' : e(format_rupiah($discount['final_price'])) ?></strong><span><?= e(package_duration_label($package)) ?></span></div>
        <?php if ($discount['active'] && !empty($discount['end_at'])): ?><p class="ih-promo-period">Promo hingga <?= e(date('d M Y H:i', strtotime((string) $discount['end_at']))) ?></p><?php endif; ?>
        <a class="ih-button <?= $isFeatured ? 'ih-button-primary' : 'ih-button-outline' ?>" href="<?= e($landingUser ? base_url('dashboard/billing.php?package='.(int) ($package['id'] ?? 0)) : base_url('auth/register.php?package='.rawurlencode((string) ($package['slug'] ?? 'free')))) ?>"><?= $landingUser ? 'Pilih paket' : ((int) $package['price'] === 0 ? 'Mulai gratis' : 'Pilih paket ini') ?><x-marketing-icon name="arrow" /></a>
        <ul class="ih-package-features">
          <li><x-marketing-icon name="check" /><?= (int) $package['max_weddings'] < 0 ? 'Undangan tanpa batas' : e($package['max_weddings']).' undangan' ?></li>
          <li><x-marketing-icon name="check" /><?= e($package['max_gallery']) ?> foto galeri</li>
          <li><x-marketing-icon name="check" /><?= e($package['max_storage_mb'] ?? 25) ?> MB penyimpanan</li>
          <li class="<?= empty($package['allow_music']) ? 'is-unavailable' : '' ?>"><x-marketing-icon :name="empty($package['allow_music']) ? 'close' : 'check'" /><?= !empty($package['allow_music']) ? 'Musik pilihan' : 'Tanpa musik' ?></li>
          <li class="<?= empty($package['allow_gift']) ? 'is-unavailable' : '' ?>"><x-marketing-icon :name="empty($package['allow_gift']) ? 'close' : 'check'" /><?= !empty($package['allow_gift']) ? 'Amplop digital' : 'Tanpa amplop digital' ?></li>
          <li class="<?= empty($package['allow_custom_slug']) ? 'is-unavailable' : '' ?>"><x-marketing-icon :name="empty($package['allow_custom_slug']) ? 'close' : 'check'" /><?= !empty($package['allow_custom_slug']) ? 'Tautan undangan personal' : 'Tautan standar' ?></li>
        </ul>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
