<?php
dashboard_header('Iklan & Promosi');
?>
<section class="panel ad-admin-hero">
  <div class="panel-head">
    <div>
      <p class="eyebrow">Internal Promotion Manager v<?= e(APP_VERSION) ?></p>
      <h2>Promosikan produk dan brand Anda</h2>
      <p>Iklan ini merupakan promosi internal milik Anda, bukan iklan pihak ketiga. Atur banner, periode tampil, tombol CTA, warna, gambar, dan posisi landing page.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(base_url('index.php')) ?>" target="_blank">Lihat Landing Page</a>
  </div>
  <div class="ad-admin-stats">
    <article><span>Total Iklan</span><strong><?= e(count($ads)) ?></strong><p>Semua banner dan promosi.</p></article>
    <article><span>Sedang Aktif</span><strong><?= e($activeCount) ?></strong><p>Tampil di landing page sekarang.</p></article>
    <article><span>Terjadwal</span><strong><?= e($scheduledCount) ?></strong><p>Akan aktif sesuai tanggal mulai.</p></article>
    <article><span>Placement</span><strong><?= e(count($placements)) ?></strong><p>Top bar, banner, konten, harga, floating.</p></article>
  </div>
</section>

<section class="panel" id="create-ad">
  <div class="panel-head"><div><h2>Tambah Iklan / Banner</h2><p>Buat promosi untuk produk, layanan, partner, atau brand internal milik Anda.</p></div></div>
  <form method="post" enctype="multipart/form-data" class="ad-admin-form">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
    <div class="ad-form-section">
      <h3>Konten Promosi</h3>
      <div class="ad-form-grid ad-form-grid-3">
        <label>Placement<select name="placement"><?php foreach ($placements as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
        <label>Badge<input type="text" name="badge" maxlength="100" placeholder="Promo Produk"></label>
        <label>Urutan<input type="number" name="sort_order" value="0"></label>
        <label class="span-3">Judul<input type="text" name="title" maxlength="220" required placeholder="Promo layanan atau produk terbaru"></label>
        <label class="span-3">Deskripsi<textarea name="description" rows="3" maxlength="2500" placeholder="Jelaskan manfaat promosi secara singkat."></textarea></label>
        <label>Teks Tombol<input type="text" name="button_text" maxlength="100" placeholder="Pelajari Sekarang"></label>
        <label class="span-2">URL Tujuan<input type="text" name="target_url" placeholder="https://example.com"></label>
      </div>
    </div>
    <div class="ad-form-section">
      <h3>Visual & Jadwal</h3>
      <div class="ad-form-grid ad-form-grid-3">
        <label>Upload Gambar<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"><small>Maksimal 5 MB.</small></label>
        <label class="span-2">Atau URL Gambar<input type="text" name="image_url" placeholder="https://..."></label>
        <label>Warna Background<input type="color" name="background_color" value="#2b1b12"></label>
        <label>Warna Teks<input type="color" name="text_color" value="#ffffff"></label>
        <label>Mulai Tayang<input type="datetime-local" name="start_at"></label>
        <label>Selesai Tayang<input type="datetime-local" name="end_at"></label>
        <label class="ad-check"><input type="checkbox" name="is_active" value="1" checked><span>Aktifkan iklan</span></label>
        <label class="ad-check"><input type="checkbox" name="is_dismissible" value="1"><span>Boleh ditutup pengunjung</span></label>
      </div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Iklan Baru</button></div>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Daftar Iklan</h2><p>Edit, jadwalkan, nonaktifkan, atau hapus promosi internal.</p></div></div>
  <?php if (!$ads): ?>
    <div class="empty">Belum ada iklan. Buat banner pertama dari form di atas.</div>
  <?php else: ?>
    <div class="ad-admin-list">
      <?php foreach ($ads as $ad): ?>
        <?php [$statusKey, $statusLabel] = landing_ad_status($ad); ?>
        <details class="ad-admin-card">
          <summary>
            <div class="ad-admin-card-title">
              <span class="ad-placement-chip"><?= e($placements[$ad['placement']] ?? $ad['placement']) ?></span>
              <strong><?= e($ad['title']) ?></strong>
              <small><?= e($ad['badge'] ?: 'Tanpa badge') ?></small>
            </div>
            <div class="ad-admin-card-meta"><span class="badge badge-<?= e($statusKey) ?>"><?= e($statusLabel) ?></span><span>Urutan <?= e($ad['sort_order']) ?></span></div>
          </summary>
          <div class="ad-admin-card-body">
            <div class="ad-admin-preview" style="--ad-bg:<?= e(landing_ad_safe_color($ad['background_color'], '#2b1b12')) ?>;--ad-text:<?= e(landing_ad_safe_color($ad['text_color'], '#ffffff')) ?>">
              <?php if (!empty($ad['image_url'])): ?><img src="<?= e(landing_ad_safe_url($ad['image_url'], true)) ?>" alt="" loading="lazy"><?php endif; ?>
              <div><?php if ($ad['badge']): ?><span><?= e($ad['badge']) ?></span><?php endif; ?><strong><?= e($ad['title']) ?></strong><p><?= e($ad['description']) ?></p></div>
              <?php if ($ad['button_text']): ?><em><?= e($ad['button_text']) ?></em><?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data" class="ad-admin-form">
              <?= app_csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($ad['id']) ?>">
              <div class="ad-form-section"><h3>Konten Promosi</h3><div class="ad-form-grid ad-form-grid-3">
                <label>Placement<select name="placement"><?php foreach ($placements as $key => $label): ?><option value="<?= e($key) ?>" <?= $ad['placement'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                <label>Badge<input type="text" name="badge" maxlength="100" value="<?= e($ad['badge']) ?>"></label>
                <label>Urutan<input type="number" name="sort_order" value="<?= e($ad['sort_order']) ?>"></label>
                <label class="span-3">Judul<input type="text" name="title" maxlength="220" required value="<?= e($ad['title']) ?>"></label>
                <label class="span-3">Deskripsi<textarea name="description" rows="3" maxlength="2500"><?= e($ad['description']) ?></textarea></label>
                <label>Teks Tombol<input type="text" name="button_text" maxlength="100" value="<?= e($ad['button_text']) ?>"></label>
                <label class="span-2">URL Tujuan<input type="text" name="target_url" value="<?= e($ad['target_url']) ?>"></label>
              </div></div>
              <div class="ad-form-section"><h3>Visual & Jadwal</h3><div class="ad-form-grid ad-form-grid-3">
                <label>Ganti Gambar<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></label>
                <label class="span-2">URL Gambar<input type="text" name="image_url" value="<?= e($ad['image_url']) ?>"></label>
                <label>Warna Background<input type="color" name="background_color" value="<?= e(landing_ad_safe_color($ad['background_color'], '#2b1b12')) ?>"></label>
                <label>Warna Teks<input type="color" name="text_color" value="<?= e(landing_ad_safe_color($ad['text_color'], '#ffffff')) ?>"></label>
                <label>Mulai Tayang<input type="datetime-local" name="start_at" value="<?= e($ad['start_at'] ? date('Y-m-d\TH:i', strtotime($ad['start_at'])) : '') ?>"></label>
                <label>Selesai Tayang<input type="datetime-local" name="end_at" value="<?= e($ad['end_at'] ? date('Y-m-d\TH:i', strtotime($ad['end_at'])) : '') ?>"></label>
                <label class="ad-check"><input type="checkbox" name="is_active" value="1" <?= $ad['is_active'] ? 'checked' : '' ?>><span>Aktifkan iklan</span></label>
                <label class="ad-check"><input type="checkbox" name="is_dismissible" value="1" <?= $ad['is_dismissible'] ? 'checked' : '' ?>><span>Boleh ditutup</span></label>
              </div></div>
              <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Perubahan</button></div>
            </form>
            <div class="ad-admin-danger-actions">
              <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= e($ad['id']) ?>"><button class="btn btn-outline" type="submit"><?= $ad['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
              <form method="post" onsubmit="return confirm('Hapus iklan ini?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($ad['id']) ?>"><button class="btn btn-danger" type="submit">Hapus Iklan</button></form>
            </div>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php dashboard_footer(); ?>
