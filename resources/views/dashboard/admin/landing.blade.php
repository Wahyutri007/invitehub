<?php
dashboard_header('Pengaturan Landing Page');
?>
<section class="panel landing-settings-hero">
  <div class="panel-head">
    <div><p class="eyebrow">Landing Page v<?= e(APP_VERSION) ?></p><h2>Pesan Undangan Syar’i</h2><p>Atur pesan promosi utama tentang undangan yang santun dan menjaga adab. Hindari klaim keagamaan yang berlebihan.</p></div>
    <a class="btn btn-outline" href="<?= e(base_url('index.php#syari')) ?>" target="_blank">Lihat Landing Page</a>
  </div>
  <form method="post" class="form-grid landing-settings-form">
    <?= app_csrf_field() ?>
    <label class="span-2 setting-switch"><input type="checkbox" name="landing_syari_enabled" value="1" <?= !empty($settings['enabled']) ? 'checked' : '' ?>> <span>Tampilkan section undangan syar’i di landing page</span></label>
    <label>Label kecil<input type="text" name="landing_syari_eyebrow" maxlength="120" value="<?= e($settings['landing_syari_eyebrow']) ?>" required></label>
    <label>Teks tombol CTA<input type="text" name="landing_syari_cta" maxlength="120" value="<?= e($settings['landing_syari_cta']) ?>" required></label>
    <label class="span-2">Judul utama<input type="text" name="landing_syari_title" maxlength="300" value="<?= e($settings['landing_syari_title']) ?>" required></label>
    <label class="span-2">Deskripsi<textarea name="landing_syari_description" rows="5" maxlength="2500" required><?= e($settings['landing_syari_description']) ?></textarea></label>
    <label class="span-2">Catatan / disclaimer<textarea name="landing_syari_note" rows="4" maxlength="2500" required><?= e($settings['landing_syari_note']) ?></textarea><small class="field-help">Pertahankan penjelasan bahwa platform adalah alat bantu desain, bukan fatwa.</small></label>
    <div class="form-actions span-2"><button class="btn btn-primary" type="submit">Simpan Pengaturan Landing</button></div>
  </form>
</section>
<section class="panel">
  <div class="panel-head"><div><h2>Panduan redaksi</h2><p>Gunakan bahasa inklusif, santun, dan tidak menghakimi pilihan pengguna lain.</p></div></div>
  <div class="landing-guidance-grid">
    <article><strong>Gunakan</strong><p>“Membantu membuat undangan yang syar’i, santun, dan sesuai nilai yang ingin dijaga.”</p></article>
    <article><strong>Hindari</strong><p>Klaim seperti “pasti paling syar’i”, “dijamin sesuai seluruh hukum”, atau penetapan hukum agama tanpa sumber dan otoritas.</p></article>
  </div>
</section>
<?php dashboard_footer(); ?>
