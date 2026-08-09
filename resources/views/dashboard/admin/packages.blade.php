<?php
dashboard_header('Paket Harga');
?>
<section class="panel package-page-head">
  <div class="panel-head package-page-head-inner">
    <div>
      <p class="eyebrow">Package Manager v<?= e(APP_VERSION) ?></p>
      <h2>Kelola paket, promo, dan model masa aktif</h2>
      <p>Atur harga, diskon, kuota, serta pilihan masa aktif: periode tetap, sampai tanggal acara, atau lifetime.</p>
    </div>
    <div class="package-head-actions">
      <a href="#add-package" class="btn btn-outline">Tambah Paket Baru</a>
      <a href="#edit-package-list" class="btn btn-primary">Atur Paket & Durasi</a>
    </div>
  </div>
  <div class="package-stat-grid package-stat-grid-5">
    <article><span>Total Paket</span><strong><?= e($totalPackages) ?></strong><p>Seluruh paket platform.</p></article>
    <article><span>Paket Aktif</span><strong><?= e(count($activePackages)) ?></strong><p>Dapat dipakai user.</p></article>
    <article><span>Promo Aktif</span><strong><?= e($activeDiscounts) ?></strong><p>Diskon yang sedang berjalan.</p></article>
    <article><span>Free / Berbayar</span><strong><?= e($freePackages) ?> / <?= e($premiumPackages) ?></strong><p>Komposisi paket.</p></article>
    <article><span>Storage Tertinggi</span><strong><?= e($maxStorage) ?> MB</strong><p>Kuota terbesar.</p></article>
  </div>
</section>

<section class="panel package-promo-guide">
  <div>
    <p class="eyebrow">Promotional Pricing</p>
    <h2>Diskon tetap transparan untuk calon pengguna</h2>
    <p>Harga normal tetap ditampilkan dengan coretan, harga promo tampil lebih dominan, dan periode promo diinformasikan agar tidak menyesatkan.</p>
  </div>
  <div class="package-promo-guide-list">
    <span><strong>Persentase</strong><small>Contoh 20% dari harga normal</small></span>
    <span><strong>Nominal</strong><small>Contoh potongan Rp 25.000</small></span>
    <span><strong>Terjadwal</strong><small>Aktif otomatis sesuai tanggal</small></span>
  </div>
</section>

<section class="panel" id="add-package">
  <div class="panel-head"><div><h2>Tambah Paket Baru</h2><p>Buat paket beserta harga promo opsional dalam satu form.</p></div></div>
  <form method="post" class="package-form">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">

    <div class="package-form-section">
      <h3>Informasi Utama</h3>
      <div class="package-form-grid package-form-grid-4">
        <label>Nama Paket<input type="text" name="name" required placeholder="Contoh: Premium WO"></label>
        <label>Slug<input type="text" name="slug" placeholder="premium-wo"></label>
        <label>Harga Normal<input type="number" name="price" value="0" min="0"></label>
        <label>Urutan<input type="number" name="sort_order" value="0"></label>
      </div>
    </div>

    <div class="package-form-section package-discount-section">
      <div class="package-section-title-row"><div><h3>Diskon & Promo</h3><p>Biarkan jenis diskon “Tanpa Diskon” apabila paket tidak sedang promo.</p></div><span class="promo-chip">Opsional</span></div>
      <div class="package-form-grid package-form-grid-4">
        <label>Jenis Diskon<select name="discount_type"><option value="none">Tanpa Diskon</option><option value="percent">Persentase (%)</option><option value="fixed">Potongan Nominal (Rp)</option></select></label>
        <label>Nilai Diskon<input type="number" name="discount_value" value="0" min="0" placeholder="20 atau 25000"></label>
        <label>Badge Promo<input type="text" name="discount_label" maxlength="80" placeholder="Promo Launching"></label>
        <label>Status Paket<select name="status"><option value="active">active</option><option value="inactive">inactive</option></select></label>
        <label class="package-date-field">Mulai Promo<input type="datetime-local" name="discount_start_at"></label>
        <label class="package-date-field">Selesai Promo<input type="datetime-local" name="discount_end_at"></label>
      </div>
    </div>

    <div class="package-form-section">
      <h3>Limit & Kuota</h3>
      <div class="package-form-grid package-form-grid-4">
        <label>Max Undangan<input type="number" name="max_weddings" value="1"><small>-1 untuk unlimited</small></label>
        <label>Max Galeri<input type="number" name="max_gallery" value="5" min="0"></label>
        <label>Storage (MB)<input type="number" name="max_storage_mb" value="25" min="1"></label>
        <label>Max Upload/File (MB)<input type="number" name="max_upload_mb" value="8" min="1"></label>
      </div>
    </div>

    <div class="package-form-section package-duration-section">
      <div class="package-section-title-row"><div><h3>Model Masa Aktif</h3><p>Pilih durasi tetap, mengikuti tanggal acara, atau lifetime.</p></div><span class="promo-chip">Billing</span></div>
      <div class="package-form-grid package-form-grid-3">
        <label>Model Masa Aktif
          <select name="duration_type" data-duration-type>
            <option value="fixed_days">Periode Tetap</option>
            <option value="wedding_date">Sampai Tanggal Acara</option>
            <option value="lifetime">Lifetime</option>
          </select>
        </label>
        <label class="duration-fixed-field">Jumlah Hari<input type="number" name="duration_days" value="365" min="0"><small>Preset umum: 30, 90, 180, atau 365 hari.</small></label>
        <label class="duration-wedding-field" hidden>Masa Tenggang Setelah Acara<input type="number" name="grace_days" value="30" min="0" max="365"><small>Paket aktif sampai tanggal acara + jumlah hari ini.</small></label>
      </div>
      <div class="duration-preset-row" data-duration-presets>
        <button type="button" data-duration-days="30">1 Bulan</button>
        <button type="button" data-duration-days="90">3 Bulan</button>
        <button type="button" data-duration-days="180">6 Bulan</button>
        <button type="button" data-duration-days="365">1 Tahun</button>
      </div>
    </div>

    <div class="package-form-section">
      <h3>Fitur Paket</h3>
      <div class="package-form-grid package-form-grid-4">
        <label>Musik<select name="allow_music"><option value="0">Tidak</option><option value="1">Ya</option></select></label>
        <label>Amplop Digital<select name="allow_gift"><option value="0">Tidak</option><option value="1">Ya</option></select></label>
        <label>Custom Slug<select name="allow_custom_slug"><option value="0">Tidak</option><option value="1">Ya</option></select></label><label>Tema/Template Premium<select name="allow_premium_assets"><option value="0">Tidak</option><option value="1">Ya</option></select></label>
      </div>
    </div>

    <div class="package-form-section"><h3>Deskripsi</h3><div class="package-form-grid package-form-grid-1"><label>Deskripsi Paket<textarea name="description" rows="4" placeholder="Jelaskan target pengguna dan fitur utamanya."></textarea></label></div></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Tambah Paket</button></div>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Ringkasan Paket & Promo</h2><p>Perbandingan harga normal, harga promo aktif, dan status periode diskon.</p></div></div>
  <div class="package-summary-grid">
    <?php foreach ($packages as $p): ?>
      <?php $discount = package_discount_details($p); $statusClass = ($p['status'] === 'active') ? 'badge-active' : 'badge-archived'; ?>
      <article class="package-summary-card <?= $discount['active'] ? 'has-active-discount' : '' ?>">
        <?php if ($discount['active']): ?><span class="package-promo-ribbon"><?= e($discount['badge']) ?></span><?php endif; ?>
        <div class="package-summary-top">
          <div><h3><?= e($p['name']) ?></h3><p><?= e($p['slug']) ?></p></div>
          <span class="badge <?= e($statusClass) ?>"><?= e($p['status']) ?></span>
        </div>
        <div class="package-price-row package-price-row-discount">
          <div>
            <?php if ($discount['active']): ?><del><?= e(format_rupiah($discount['normal_price'])) ?></del><?php endif; ?>
            <strong><?= $discount['final_price'] <= 0 ? 'Gratis' : e(format_rupiah($discount['final_price'])) ?></strong>
          </div>
          <small><?= $discount['active'] ? 'Hemat ' . e(format_rupiah($discount['discount_amount'])) : ((int)$p['price'] <= 0 ? 'Gratis' : 'Harga normal') ?></small>
        </div>
        <?php if ($discount['configured']): ?>
          <div class="package-discount-status status-<?= e($discount['status']) ?>">
            <strong><?= $discount['status'] === 'active' ? 'Promo aktif' : ($discount['status'] === 'scheduled' ? 'Promo terjadwal' : 'Promo berakhir') ?></strong>
            <span><?= e(package_discount_period_label($discount)) ?></span>
          </div>
        <?php endif; ?>
        <div class="package-mini-pills">
          <?= $featurePill('Undangan', ((int)$p['max_weddings'] < 0 ? 'Unlimited' : (string)$p['max_weddings'])) ?>
          <?= $featurePill('Galeri', (string)$p['max_gallery']) ?>
          <?= $featurePill('Storage', (string)$p['max_storage_mb'] . ' MB') ?>
          <?= $featurePill('Upload', (string)$p['max_upload_mb'] . ' MB') ?>
          <?= $featurePill('Masa Aktif', package_duration_label($p)) ?>
        </div>
        <ul class="package-feature-list"><?php foreach ($featureList($p) as $feat): ?><li><?= e($feat) ?></li><?php endforeach; ?></ul>
        <p class="package-summary-desc"><?= e($p['description'] ?: 'Belum ada deskripsi paket.') ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel" id="edit-package-list">
  <div class="panel-head"><div><h2>Edit Paket, Harga & Masa Aktif</h2><p>Atur promo dan model masa aktif per paket. Invoice akan menyimpan snapshot durasi agar perubahan berikutnya tidak mengubah transaksi lama.</p></div></div>
  <div class="package-editor-grid package-editor-grid-v5">
    <?php foreach ($packages as $p): ?>
      <?php $discount = package_discount_details($p); ?>
      <details class="package-editor-card" <?= $p === reset($packages) ? 'open' : '' ?>>
        <summary>
          <div class="package-editor-summary-main"><strong><?= e($p['name']) ?></strong><small><?= e($p['slug']) ?> · urutan <?= e($p['sort_order']) ?></small></div>
          <div class="package-editor-summary-side">
            <?php if ($discount['active']): ?><span class="badge badge-discount"><?= e($discount['badge']) ?></span><?php endif; ?>
            <span class="badge <?= $p['status'] === 'active' ? 'badge-active' : 'badge-archived' ?>"><?= e($p['status']) ?></span>
            <span class="package-editor-price"><?= $discount['final_price'] <= 0 ? 'Gratis' : e(format_rupiah($discount['final_price'])) ?></span>
          </div>
        </summary>
        <div class="package-editor-body">
          <div class="package-editor-overview">
            <span><?= ((int)$p['max_weddings'] < 0 ? 'Unlimited' : e($p['max_weddings'])) ?> undangan</span><span><?= e($p['max_gallery']) ?> galeri</span><span><?= e($p['max_storage_mb']) ?> MB storage</span><span><?= e($p['max_upload_mb']) ?> MB/file</span><span><?= e(package_duration_label($p)) ?></span>
          </div>
          <form method="post" class="package-form package-form-editor">
            <?= app_csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($p['id']) ?>">

            <div class="package-form-section"><h3>Informasi Paket</h3><div class="package-form-grid package-form-grid-4">
              <label>Nama Paket<input type="text" name="name" value="<?= e($p['name']) ?>" required></label>
              <label>Slug<input type="text" name="slug" value="<?= e($p['slug']) ?>" required></label>
              <label>Harga Normal<input type="number" name="price" value="<?= e($p['price']) ?>" min="0"></label>
              <label>Urutan<input type="number" name="sort_order" value="<?= e($p['sort_order']) ?>"></label>
            </div></div>

            <div class="package-form-section package-discount-section">
              <div class="package-section-title-row"><div><h3>Diskon & Promo</h3><p><?= $discount['configured'] ? e(package_discount_period_label($discount)) : 'Belum ada promo pada paket ini.' ?></p></div><span class="promo-chip <?= $discount['active'] ? 'is-active' : '' ?>"><?= e(ucfirst($discount['status'])) ?></span></div>
              <div class="package-form-grid package-form-grid-4">
                <label>Jenis Diskon<select name="discount_type"><option value="none" <?= ($p['discount_type'] ?? 'none') === 'none' ? 'selected' : '' ?>>Tanpa Diskon</option><option value="percent" <?= ($p['discount_type'] ?? '') === 'percent' ? 'selected' : '' ?>>Persentase (%)</option><option value="fixed" <?= ($p['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Potongan Nominal (Rp)</option></select></label>
                <label>Nilai Diskon<input type="number" name="discount_value" value="<?= e($p['discount_value'] ?? 0) ?>" min="0"></label>
                <label>Badge Promo<input type="text" name="discount_label" maxlength="80" value="<?= e($p['discount_label'] ?? '') ?>" placeholder="Promo Launching"></label>
                <label>Status<select name="status"><option value="active" <?= $p['status'] === 'active' ? 'selected' : '' ?>>active</option><option value="inactive" <?= $p['status'] === 'inactive' ? 'selected' : '' ?>>inactive</option></select></label>
                <label class="package-date-field">Mulai Promo<input type="datetime-local" name="discount_start_at" value="<?= e($datetimeValue($p['discount_start_at'] ?? null)) ?>"></label>
                <label class="package-date-field">Selesai Promo<input type="datetime-local" name="discount_end_at" value="<?= e($datetimeValue($p['discount_end_at'] ?? null)) ?>"></label>
              </div>
              <?php if ($discount['active']): ?><div class="package-promo-preview"><span>Preview harga promo</span><del><?= e(format_rupiah($discount['normal_price'])) ?></del><strong><?= $discount['final_price'] <= 0 ? 'Gratis' : e(format_rupiah($discount['final_price'])) ?></strong><small>Hemat <?= e(format_rupiah($discount['discount_amount'])) ?></small></div><?php endif; ?>
            </div>

            <div class="package-form-section"><h3>Limit & Kuota</h3><div class="package-form-grid package-form-grid-4">
              <label>Max Undangan<input type="number" name="max_weddings" value="<?= e($p['max_weddings']) ?>"></label><label>Max Galeri<input type="number" name="max_gallery" value="<?= e($p['max_gallery']) ?>"></label><label>Storage (MB)<input type="number" name="max_storage_mb" value="<?= e($p['max_storage_mb']) ?>" min="1"></label><label>Max Upload/File (MB)<input type="number" name="max_upload_mb" value="<?= e($p['max_upload_mb']) ?>" min="1"></label>
            </div></div>

            <div class="package-form-section package-duration-section">
              <div class="package-section-title-row"><div><h3>Model Masa Aktif</h3><p><?= e(package_duration_label($p)) ?></p></div><span class="promo-chip">Billing</span></div>
              <div class="package-form-grid package-form-grid-3">
                <label>Model Masa Aktif<select name="duration_type" data-duration-type><option value="fixed_days" <?= normalize_duration_type($p['duration_type'] ?? 'fixed_days') === 'fixed_days' ? 'selected' : '' ?>>Periode Tetap</option><option value="wedding_date" <?= normalize_duration_type($p['duration_type'] ?? '') === 'wedding_date' ? 'selected' : '' ?>>Sampai Tanggal Acara</option><option value="lifetime" <?= normalize_duration_type($p['duration_type'] ?? '') === 'lifetime' ? 'selected' : '' ?>>Lifetime</option></select></label>
                <label class="duration-fixed-field">Jumlah Hari<input type="number" name="duration_days" value="<?= e($p['duration_days'] ?? 365) ?>" min="0"><small>Digunakan untuk paket bulanan, 3 bulanan, 6 bulanan, atau tahunan.</small></label>
                <label class="duration-wedding-field">Masa Tenggang Setelah Acara<input type="number" name="grace_days" value="<?= e($p['grace_days'] ?? 30) ?>" min="0" max="365"><small>Digunakan hanya untuk model tanggal acara.</small></label>
              </div>
              <div class="duration-preset-row" data-duration-presets><button type="button" data-duration-days="30">1 Bulan</button><button type="button" data-duration-days="90">3 Bulan</button><button type="button" data-duration-days="180">6 Bulan</button><button type="button" data-duration-days="365">1 Tahun</button></div>
            </div>

            <div class="package-form-section"><h3>Fitur</h3><div class="package-form-grid package-form-grid-4">
              <label>Musik<select name="allow_music"><option value="0" <?= !$p['allow_music'] ? 'selected' : '' ?>>Tidak</option><option value="1" <?= $p['allow_music'] ? 'selected' : '' ?>>Ya</option></select></label><label>Amplop<select name="allow_gift"><option value="0" <?= !$p['allow_gift'] ? 'selected' : '' ?>>Tidak</option><option value="1" <?= $p['allow_gift'] ? 'selected' : '' ?>>Ya</option></select></label><label>Custom Slug<select name="allow_custom_slug"><option value="0" <?= !$p['allow_custom_slug'] ? 'selected' : '' ?>>Tidak</option><option value="1" <?= $p['allow_custom_slug'] ? 'selected' : '' ?>>Ya</option></select></label><label>Tema/Template Premium<select name="allow_premium_assets"><option value="0" <?= empty($p['allow_premium_assets']) ? 'selected' : '' ?>>Tidak</option><option value="1" <?= !empty($p['allow_premium_assets']) ? 'selected' : '' ?>>Ya</option></select></label>
            </div></div>

            <div class="package-form-section"><h3>Deskripsi</h3><div class="package-form-grid package-form-grid-1"><label>Deskripsi Paket<textarea name="description" rows="5"><?= e($p['description']) ?></textarea></label></div></div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Harga & Paket</button></div>
          </form>
        </div>
      </details>
    <?php endforeach; ?>
  </div>
</section>
<?php dashboard_footer(); ?>
