<?php
dashboard_header('Publish & Share Center');
render_admin_assist_notice($wedding, $user);
?>
<section class="panel share-hero-panel">
  <div class="share-hero-copy">
    <p class="eyebrow"><?= e(brand_name()) ?> Builder v<?= e(APP_VERSION) ?></p>
    <h2>Siapkan, publikasikan, lalu bagikan undangan</h2>
    <p>Atur preview sosial, pesan WhatsApp, privasi undangan, PIN, visibilitas mesin pencari, dan pantau kanal berbagi dari satu halaman.</p>
    <div class="share-hero-actions">
      <a class="btn btn-outline" target="_blank" rel="noopener" href="<?= e($previewUrl) ?>">Preview Undangan</a>
      <?php if ($wedding['status'] === 'published'): ?>
        <a class="btn btn-primary" target="_blank" rel="noopener" href="<?= e($publicUrl) ?>">Buka Link Publik</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="publish-score-card <?= $checklist['ready'] ? 'is-ready' : '' ?>">
    <span>Kesiapan Publikasi</span>
    <strong><?= e($checklist['passed']) ?>/<?= e($checklist['total']) ?></strong>
    <p><?= $checklist['ready'] ? 'Undangan siap dibagikan.' : 'Masih ada bagian yang perlu dilengkapi.' ?></p>
  </div>
</section>

<div class="share-center-grid">
  <div class="share-center-main">
    <section class="panel">
      <div class="panel-head">
        <div><h2>Checklist Publikasi</h2><p>Checklist ini membantu memastikan link yang dibagikan tidak terlihat setengah jadi.</p></div>
        <span class="badge <?= $wedding['status'] === 'published' ? 'badge-active' : 'badge-draft' ?>"><?= e($wedding['status']) ?></span>
      </div>
      <div class="publish-checklist">
        <?php foreach ($checklist['checks'] as $item): ?>
          <article class="<?= $item['ok'] ? 'is-complete' : 'is-pending' ?>">
            <span><?= $item['ok'] ? '✓' : '!' ?></span>
            <strong><?= e($item['label']) ?></strong>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="publish-actions">
        <?php if ($wedding['status'] !== 'published'): ?>
          <form method="post">
            <?= app_csrf_field() ?><input type="hidden" name="action" value="publish">
            <button class="btn btn-primary" type="submit" <?= !$checklist['ready'] ? 'disabled' : '' ?>>Publikasikan Undangan</button>
          </form>
        <?php else: ?>
          <form method="post" onsubmit="return confirm('Kembalikan undangan menjadi Draft? Link tamu akan berhenti aktif.')">
            <?= app_csrf_field() ?><input type="hidden" name="action" value="unpublish">
            <button class="btn btn-outline" type="submit">Kembalikan ke Draft</button>
          </form>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/edit.php?id=' . $id)) ?>">Lengkapi Data Undangan</a>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head"><div><h2>SEO & Preview Sosial</h2><p>Data ini digunakan saat link dibagikan ke WhatsApp, Facebook, Telegram, dan mesin pencari.</p></div></div>
      <form method="post" class="share-settings-form">
        <?= app_csrf_field() ?><input type="hidden" name="action" value="save_share">
        <div class="share-form-grid">
          <label>Judul SEO / Social
            <input type="text" name="seo_title" maxlength="180" value="<?= e($wedding['seo_title'] ?: $wedding['title']) ?>" required>
            <small>Maksimal 180 karakter.</small>
          </label>
          <label>Social Image URL
            <input type="url" name="social_image" value="<?= e($wedding['social_image'] ?: $wedding['cover_photo']) ?>" placeholder="https://...">
            <small>Kosongkan untuk menggunakan foto cover.</small>
          </label>
          <label class="span-2">Deskripsi SEO / Social
            <textarea name="seo_description" rows="4" maxlength="320" required><?= e($wedding['seo_description']) ?></textarea>
            <small>Gunakan ringkasan singkat dan santun. Maksimal 320 karakter.</small>
          </label>
          <label class="span-2">Pesan Berbagi
            <textarea name="share_message" rows="7" maxlength="1000" placeholder="Assalamu’alaikum... {url}"><?= e($wedding['share_message']) ?></textarea>
            <small>Placeholder: <code>{couple}</code>, <code>{bride}</code>, <code>{groom}</code>, <code>{title}</code>, <code>{url}</code>.</small>
          </label>
          <div class="span-2 privacy-settings-card">
            <div><strong>Privasi Link Undangan</strong><small>Pilih siapa yang dapat membuka undangan setelah dipublikasikan.</small></div>
            <div class="privacy-mode-grid">
              <label><input type="radio" name="access_mode" value="public" <?= ($wedding['access_mode'] ?? 'public') === 'public' ? 'checked' : '' ?>><span><strong>Publik</strong><small>Siapa pun yang memiliki link dapat membuka.</small></span></label>
              <label><input type="radio" name="access_mode" value="guest_only" <?= ($wedding['access_mode'] ?? '') === 'guest_only' ? 'checked' : '' ?>><span><strong>Link Tamu Saja</strong><small>Wajib memakai link personal dari Guest Manager.</small></span></label>
              <label><input type="radio" name="access_mode" value="pin" <?= ($wedding['access_mode'] ?? '') === 'pin' ? 'checked' : '' ?>><span><strong>Gunakan PIN</strong><small>Tamu memasukkan PIN sebelum membuka undangan.</small></span></label>
            </div>
            <label class="privacy-pin-field">PIN Baru (4–8 digit)
              <input type="password" inputmode="numeric" pattern="[0-9]{4,8}" maxlength="8" name="access_pin" placeholder="Kosongkan untuk mempertahankan PIN lama">
              <small><?= !empty($wedding['access_pin_hash']) ? 'PIN sudah tersimpan. Isi hanya jika ingin menggantinya.' : 'Wajib diisi saat pertama mengaktifkan mode PIN.' ?></small>
            </label>
          </div>
          <label class="share-indexing-toggle span-2">
            <input type="checkbox" name="allow_indexing" value="1" <?= !empty($wedding['allow_indexing']) ? 'checked' : '' ?>>
            <span><strong>Izinkan mesin pencari mengindeks undangan</strong><small>Hanya berlaku pada mode Publik. Mode Link Tamu dan PIN selalu noindex.</small></span>
          </label>
        </div>
        <?php if ($images): ?>
          <div class="share-image-library">
            <strong>Pilih dari Media Library</strong>
            <div class="share-image-options">
              <?php foreach ($images as $image): $imageUrl = base_url($image['relative_path']); ?>
                <button type="button" data-share-image-value="<?= e($imageUrl) ?>" title="<?= e($image['original_name']) ?>"><img src="<?= e($imageUrl) ?>" alt=""></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Pengaturan Share</button></div>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head"><div><h2>Bagikan Undangan</h2><p>Tombol di bawah menggunakan pesan yang sudah disimpan. Share dihitung ketika link dibuka melalui tombol ini.</p></div></div>
      <div class="share-url-box">
        <input type="text" readonly value="<?= e($publicUrl) ?>" data-share-url-input>
        <button class="btn btn-primary" type="button" data-share-action="copy" data-share-url="<?= e($publicUrl) ?>" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($id) ?>">Copy Link</button>
      </div>
      <div class="share-channel-grid">
        <a class="share-channel-card whatsapp" target="_blank" rel="noopener" href="<?= e($whatsappUrl) ?>" data-share-action="whatsapp" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($id) ?>"><span>WA</span><strong>WhatsApp</strong><small><?= e($counts['channels']['whatsapp'] ?? 0) ?> share</small></a>
        <a class="share-channel-card facebook" target="_blank" rel="noopener" href="<?= e($facebookUrl) ?>" data-share-action="facebook" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($id) ?>"><span>f</span><strong>Facebook</strong><small><?= e($counts['channels']['facebook'] ?? 0) ?> share</small></a>
        <a class="share-channel-card telegram" target="_blank" rel="noopener" href="<?= e($telegramUrl) ?>" data-share-action="telegram" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($id) ?>"><span>✈</span><strong>Telegram</strong><small><?= e($counts['channels']['telegram'] ?? 0) ?> share</small></a>
        <a class="share-channel-card email" href="<?= e($emailUrl) ?>" data-share-action="email" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($id) ?>"><span>@</span><strong>Email</strong><small><?= e($counts['channels']['email'] ?? 0) ?> share</small></a>
        <button class="share-channel-card native" type="button" data-native-share data-share-title="<?= e($meta['og_title']) ?>" data-share-text="<?= e($message) ?>" data-share-url="<?= e($publicUrl) ?>" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($id) ?>"><span>↗</span><strong>Share HP</strong><small><?= e($counts['channels']['native'] ?? 0) ?> share</small></button>
      </div>
    </section>
  </div>

  <aside class="share-center-side">
    <section class="panel share-preview-panel">
      <div class="panel-head"><div><h2>Preview Link</h2><p>Simulasi kartu saat link dibagikan.</p></div></div>
      <article class="social-preview-card">
        <div class="social-preview-image" style="background-image:url('<?= e($meta['image']) ?>')"></div>
        <div class="social-preview-copy">
          <small><?= e(parse_url(BASE_URL, PHP_URL_HOST) ?: 'adana-wedding') ?></small>
          <strong><?= e($meta['og_title']) ?></strong>
          <p><?= e($meta['og_description']) ?></p>
        </div>
      </article>
    </section>

    <section class="panel share-stats-panel">
      <div class="panel-head"><div><h2>Statistik Share</h2><p>Jumlah interaksi melalui tombol share platform.</p></div></div>
      <strong class="share-total-number"><?= e($counts['total']) ?></strong>
      <span>Total share tercatat</span>
      <div class="share-stats-list">
        <?php foreach (['whatsapp'=>'WhatsApp','facebook'=>'Facebook','telegram'=>'Telegram','email'=>'Email','copy'=>'Copy Link','native'=>'Share HP'] as $key=>$label): ?>
          <div><span><?= e($label) ?></span><strong><?= e($counts['channels'][$key] ?? 0) ?></strong></div>
        <?php endforeach; ?>
      </div>
    </section>
  </aside>
</div>
<?php dashboard_footer(); ?>
