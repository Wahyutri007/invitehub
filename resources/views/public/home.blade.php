<?php
public_header(APP_NAME . ' - Buat Undangan Digital untuk Semua Acara', ['asset_profile' => 'marketing']);
render_landing_ads('top_bar', 1);
?>
<header class="landing-nav" data-landing-nav>
  <a class="brand brand-with-logo" href="<?= e(base_url('index.php')) ?>"><img src="<?= e(brand_mark_url()) ?>" alt="" class="brand-mark-image" width="42" height="42"><strong><?= e(brand_name()) ?></strong></a>
  <button type="button" class="landing-menu-toggle" data-landing-menu-toggle aria-expanded="false" aria-controls="landing-menu" aria-label="Buka menu navigasi">
    <span></span><span></span><span></span>
  </button>
  <div class="landing-menu" id="landing-menu" data-landing-menu aria-hidden="true">
    <div class="landing-menu-head">
      <span>Menu Navigasi</span>
      <button type="button" class="landing-menu-close" data-landing-menu-close aria-label="Tutup menu">×</button>
    </div>
    <nav aria-label="Navigasi landing page">
      <?php if (!empty($syari['enabled'])): ?><a href="#syari">Syar'i</a><?php endif; ?>
      <a href="#fitur">Fitur</a>
      <a href="#template">Template</a>
      <a href="#harga">Harga</a>
      <a href="#faq">FAQ</a>
    </nav>
    <div class="nav-actions">
      <a href="<?= e(base_url('auth/login.php')) ?>">Login</a>
      <a class="btn btn-primary" href="<?= e(base_url('auth/register.php')) ?>">Daftar Gratis</a>
    </div>
  </div>
</header>
<button type="button" class="landing-menu-backdrop" data-landing-menu-backdrop aria-label="Tutup menu navigasi" tabindex="-1" aria-hidden="true"></button>

<section class="hero-section">
  <div class="hero-copy">
    <p class="eyebrow"><?= e(brand_name()) ?> &middot; Invitation Builder untuk Semua Acara</p>
    <h1>Buat undangan digital yang rapi untuk setiap momen.</h1>
    <p class="hero-text">Tidak perlu coding dan tidak perlu desain dari nol. Susun undangan untuk akad, ulang tahun, wisuda, seminar, syukuran, atau acara komunitas; lalu tambahkan RSVP, galeri, ucapan, hadiah digital, dan link personal tamu.</p>
    <div class="hero-actions">
      <a class="btn btn-primary btn-lg" href="<?= e(base_url('auth/register.php')) ?>">Buat Undangan Sekarang</a>
      <a class="btn btn-ghost btn-lg" href="#template">Lihat Template</a>
    </div>
    <div class="hero-metrics">
      <span><strong>4 langkah</strong><small>Daftar, pilih template, isi data, share link</small></span>
      <span><strong>Multi-user</strong><small>Cocok untuk pribadi, keluarga, sekolah, dan event organizer</small></span>
      <span><strong>RSVP online</strong><small>Data tamu lebih mudah dipantau</small></span>
    </div>
  </div>
  <div class="phone-preview">
    <div class="phone-frame">
      <div class="invite-mini">
        <span class="mini-badge">You Are Invited</span>
        <h2>Malam Apresiasi</h2>
        <p>Sabtu, 12 Desember 2026</p>
        <div class="mini-cover"></div>
        <button>Buka Undangan</button>
      </div>
    </div>
  </div>
</section>

<?php render_landing_ads('after_hero'); ?>

<?php if (!empty($syari['enabled'])): ?>
<section id="syari" class="syari-note-section" aria-labelledby="syari-title">
  <div class="syari-note-copy">
    <span class="syari-note-mark" aria-hidden="true">۞</span>
    <p class="eyebrow"><?= e($syari['landing_syari_eyebrow']) ?></p>
    <h2 id="syari-title"><?= e($syari['landing_syari_title']) ?></h2>
    <p><?= e($syari['landing_syari_description']) ?></p>
    <div class="syari-principles">
      <article><strong>Redaksi Santun</strong><span>Gunakan bahasa yang baik, jelas, dan tidak berlebihan.</span></article>
      <article><strong>Fitur Fleksibel</strong><span>Musik, galeri, amplop digital, dan komponen lain dapat dipakai atau dinonaktifkan.</span></article>
      <article><strong>Privasi Tamu</strong><span>Gunakan link personal dan kelola informasi tamu secara bertanggung jawab.</span></article>
      <article><strong>Doa &amp; Silaturahmi</strong><span>Jadikan undangan sebagai sarana menyampaikan kabar baik dan mempererat hubungan.</span></article>
    </div>
    <p class="syari-disclaimer"><?= e($syari['landing_syari_note']) ?></p>
    <a class="btn btn-primary btn-lg" href="<?= e(base_url('auth/register.php')) ?>"><?= e($syari['landing_syari_cta']) ?></a>
  </div>
  <aside class="syari-note-card">
    <span>بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيم</span>
    <h3>Indah dalam tampilan, baik dalam penyampaian.</h3>
    <p>Pilih komponen yang diperlukan, sesuaikan redaksi bersama keluarga, dan gunakan preset visual yang tenang serta mudah dibaca.</p>
    <ul><li>Preset warna lembut</li><li>Mode tanpa musik</li><li>Komponen catatan adab</li><li>Kontrol privasi dan link tamu</li></ul>
  </aside>
</section>
<?php endif; ?>

<section id="fitur" class="section">
  <div class="section-head">
    <p class="eyebrow">Keunggulan Utama</p>
    <h2>Semua kebutuhan undangan digital dalam satu platform.</h2>
  </div>
  <div class="feature-grid">
    <?php
    $features = [
      ['Mudah Digunakan', 'User cukup mengisi form, undangan langsung siap tampil.'],
      ['Tanpa Coding', 'Cocok untuk keluarga, komunitas, sekolah, dan penyelenggara acara.'],
      ['Template Beragam', 'Tersedia gaya formal, hangat, minimal, meriah, hingga elegan.'],
      ['RSVP Online', 'Tamu bisa konfirmasi hadir, tidak hadir, atau masih ragu.'],
      ['Ucapan Digital', 'Tamu bisa mengirim doa dan ucapan secara online.'],
      ['Hadiah Digital', 'Tampilkan rekening atau e-wallet untuk hadiah acara.'],
      ['Galeri Foto', 'Upload foto acara atau momen pilihan.'],
      ['Link Personal', 'Undangan bisa menyapa nama tamu secara otomatis.'],
    ];
    foreach ($features as $i => $f): ?>
      <article class="feature-card"><span><?= $i + 1 ?></span><h3><?= e($f[0]) ?></h3><p><?= e($f[1]) ?></p></article>
    <?php endforeach; ?>
  </div>
</section>

<?php render_landing_ads('after_features'); ?>

<section class="section alt">
  <div class="section-head">
    <p class="eyebrow">Cara Kerja</p>
    <h2>Dari daftar akun sampai link undangan siap dibagikan.</h2>
  </div>
  <div class="steps">
    <div><strong>01</strong><h3>Daftar Akun</h3><p>Buat akun gratis, lalu masuk ke dashboard pribadi.</p></div>
    <div><strong>02</strong><h3>Pilih Template</h3><p>Pilih tampilan yang sesuai dengan jenis dan karakter acara.</p></div>
    <div><strong>03</strong><h3>Isi Data</h3><p>Lengkapi judul, penyelenggara, jadwal, lokasi, galeri, musik, dan informasi pendukung.</p></div>
    <div><strong>04</strong><h3>Bagikan Link</h3><p>Kirim undangan ke WhatsApp, Instagram, atau media sosial lainnya.</p></div>
  </div>
</section>

<section id="template" class="section landing-template-section">
  <div class="section-head landing-template-heading">
    <p class="eyebrow">Katalog Template</p>
    <h2>Lihat bentuk undangan mobile sebelum mulai mendesain.</h2>
    <p>Setiap miniatur mengikuti urutan komponen template asli. Buka preview untuk memeriksa versi Mobile, Tablet, dan Desktop beserta border animasinya.</p>
  </div>
  <?php $landingDefinitions = default_wedding_blocks(); ?>
  <div class="template-grid landing-template-showcase">
    <?php foreach ($layoutTemplates as $template): ?>
      <?php
        $templateId = (int)($template['id'] ?? 0);
        $visibleBlocks = array_values(array_filter((array)($template['blocks'] ?? []), static fn(array $block): bool => !array_key_exists('visible', $block) || !empty($block['visible'])));
        $eventType = normalize_invitation_type((string)($template['event_type'] ?? 'general'));
        $eventConfig = invitation_type_catalog()[$eventType];
        $previewUrl = $templateId > 0 ? base_url('templates/preview.php?id=' . $templateId) : '';
        $thumbnailUrl = safe_public_url((string)($template['preview_image'] ?? ''), true);
      ?>
      <article class="template-card landing-layout-template" style="--primary:<?= e($template['primary_color'] ?? '#a97822') ?>;--secondary:<?= e($template['secondary_color'] ?? '#f4f6f7') ?>;">
        <div class="landing-template-stage landing-template-exact-stage">
          <div class="landing-template-stage-meta"><span><?= e($eventConfig['label'] ?? 'Undangan Umum') ?></span><strong><?= !empty($template['is_premium']) ? 'Premium' : 'Gratis' ?></strong></div>
          <?php if ($previewUrl !== ''): ?>
            <div class="landing-template-phone landing-template-exact-phone">
              <div class="landing-template-phone-chrome"><i></i><i></i><i></i><span><?= e(slugify((string)$template['name'])) ?></span></div>
              <?php if ($thumbnailUrl !== ''): ?><img class="catalog-static-thumbnail" src="<?= e($thumbnailUrl) ?>" alt="Preview <?= e($template['name']) ?>" width="390" height="760" loading="lazy" decoding="async" fetchpriority="low"><?php else: ?><iframe src="<?= e($previewUrl . '&thumbnail=1') ?>" title="Preview <?= e($template['name']) ?>" loading="lazy" tabindex="-1"></iframe><?php endif; ?>
            </div>
          <?php else: ?>
            <div class="landing-template-fallback"><strong><?= e($template['name']) ?></strong><span>Preview tersedia setelah instalasi database selesai.</span></div>
          <?php endif; ?>
        </div>
        <div class="landing-template-card-body">
          <div class="landing-template-card-meta"><span><?= e(ucfirst((string)($template['category'] ?? 'Layout'))) ?></span><span><?= e($template['block_count'] ?? count($visibleBlocks)) ?> komponen</span></div>
          <h3><?= e($template['name']) ?></h3>
          <p><?= e($template['description'] ?? '-') ?></p>
          <div class="landing-template-tags"><?php foreach (array_slice($visibleBlocks, 0, 4) as $tagBlock): $tagType = (string)($tagBlock['type'] ?? 'intro'); ?><small><?= e($landingDefinitions[$tagType]['label'] ?? ucfirst($tagType)) ?></small><?php endforeach; ?></div>
          <div class="landing-template-actions">
            <?php if ($previewUrl !== ''): ?><button class="btn btn-outline" type="button" data-catalog-preview-open data-preview-device="mobile" data-preview-title="<?= e($template['name']) ?>" data-preview-url="<?= e($previewUrl) ?>" data-preview-full-url="<?= e($previewUrl) ?>">Preview</button><?php else: ?><button class="btn btn-outline" type="button" disabled>Preview</button><?php endif; ?>
            <a class="btn btn-primary" href="<?= e(base_url('auth/register.php')) ?>">Gunakan</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>  </div>
</section>
<?php render_landing_ads('before_pricing'); ?>

<section id="harga" class="section alt">
  <div class="section-head">
    <p class="eyebrow">Paket Harga</p>
    <h2>Mulai gratis, upgrade saat membutuhkan fitur lebih lengkap.</h2>
  </div>
  <div class="pricing-grid">
    <?php foreach ($packages as $package): ?>
      <?php $discount = package_discount_details($package); ?>
      <article class="pricing-card <?= ($package['slug'] ?? '') === 'basic' ? 'popular' : '' ?> <?= $discount['active'] ? 'pricing-card-discounted' : '' ?>">
        <?php if ($discount['active']): ?>
          <span class="pricing-discount-badge"><?= e($discount['badge']) ?></span>
        <?php elseif (($package['slug'] ?? '') === 'basic'): ?>
          <span class="popular-badge">Paling Cocok</span>
        <?php endif; ?>
        <h3><?= e($package['name']) ?></h3>
        <?php if ($discount['active']): ?>
          <div class="pricing-original-price"><?= e(format_rupiah($discount['normal_price'])) ?></div>
          <div class="price"><?= $discount['final_price'] <= 0 ? 'Gratis' : e(format_rupiah($discount['final_price'])) ?></div>
          <div class="pricing-saving">Hemat <?= e(format_rupiah($discount['discount_amount'])) ?></div>
          <?php if (!empty($discount['end_at'])): ?><small class="pricing-promo-period">Promo sampai <?= e(date('d M Y H:i', strtotime((string)$discount['end_at']))) ?></small><?php endif; ?>
        <?php else: ?>
          <div class="price"><?= ((int)$package['price'] === 0) ? 'Gratis' : e(format_rupiah($package['price'])) ?></div>
        <?php endif; ?>
        <p><?= e($package['description'] ?? '-') ?></p>
        <ul>
          <li><?= ((int)$package['max_weddings'] < 0) ? 'Unlimited undangan' : e($package['max_weddings']) . ' undangan' ?></li>
          <li>Maksimal <?= e($package['max_gallery']) ?> foto galeri</li>
          <li><?= e($package['max_storage_mb'] ?? 25) ?> MB penyimpanan media</li>
          <li><?= e(package_duration_label($package)) ?></li>
          <li><?= !empty($package['allow_music']) ? 'Musik background' : 'Tanpa musik background' ?></li>
          <li><?= !empty($package['allow_gift']) ? 'Amplop digital' : 'Tanpa amplop digital' ?></li>
          <li><?= !empty($package['allow_custom_slug']) ? 'Custom link undangan' : 'Link standar' ?></li>
        </ul>
        <a class="btn btn-primary full" href="<?= e($landingUser ? base_url('dashboard/billing.php?package=' . (int)($package['id'] ?? 0)) : base_url('auth/register.php?package=' . rawurlencode((string)($package['slug'] ?? 'free')))) ?>"><?= $landingUser ? 'Pilih & Buat Invoice' : 'Pilih Paket' ?></a>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section id="faq" class="section faq-section">
  <div class="section-head">
    <p class="eyebrow">FAQ</p>
    <h2>Pertanyaan yang sering ditanyakan.</h2>
  </div>
  <div class="faq-list">
    <details open><summary>Apakah user bisa membuat undangan sendiri?</summary><p>Bisa. Setelah register dan login, user dapat membuat undangan dari dashboard masing-masing.</p></details>
    <details><summary>Apakah admin bisa mengatur semua user?</summary><p>Bisa. Super Admin dapat mengaktifkan, suspend, mengganti paket, dan melihat data user.</p></details>
    <details><summary>Apakah RSVP tersimpan online?</summary><p>Ya, RSVP dan ucapan disimpan ke database MySQL sehingga bisa dipantau dari dashboard.</p></details>
    <details><summary>Apakah bisa diupload ke hosting cPanel?</summary><p>Bisa. Project sudah memakai struktur Laravel dan MySQL, dengan public document root diarahkan ke folder public.</p></details>
    <details><summary>Apakah isi dan nuansa undangan dapat disesuaikan?</summary><p>Bisa. Pengguna dapat memilih redaksi, warna, tipografi, animasi, musik, galeri, serta komponen yang sesuai dengan jenis dan nilai acara.</p></details>
    <details><summary>Berapa lama paket aktif?</summary><p>Tergantung paket: admin dapat mengatur periode 1 bulan, 3 bulan, 6 bulan, 1 tahun, lifetime, atau sampai tanggal acara ditambah masa tenggang.</p></details>
  </div>
</section>

<section class="cta-section">
  <h2>Siap membuat undangan yang indah, santun, dan bermakna?</h2>
  <p>Mulai dari template, builder visual, redaksi yang dapat disesuaikan, RSVP, hingga link personal untuk setiap tamu.</p>
  <a class="btn btn-light btn-lg" href="<?= e(base_url('auth/register.php')) ?>">Daftar Gratis Sekarang</a>
</section>

<?php render_landing_ads('floating', 1); ?>

<footer class="landing-footer landing-footer-branded">
  <div class="landing-footer-brand"><img src="<?= e(brand_logo_url()) ?>" alt="<?= e(brand_name()) ?>" class="landing-footer-logo"><div><strong><?= e(brand_name()) ?></strong><p><?= e(brand_tagline()) ?></p></div></div>
  <div><a href="<?= e(base_url('auth/login.php')) ?>">Login</a><a href="<?= e(base_url('auth/register.php')) ?>">Register</a></div>
</footer>
@include('shared.invitation-preview-modal')
<?php public_footer(); ?>
