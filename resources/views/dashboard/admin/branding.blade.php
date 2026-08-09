<?php
dashboard_header('White-Label Center');
?>
<section class="panel brand-admin-hero" style="--brand-preview:<?= e($brand['brand_theme_color']) ?>">
  <div class="brand-admin-preview"><img src="<?= e(brand_logo_url()) ?>" alt="<?= e(brand_name()) ?>" class="brand-admin-logo"></div>
  <div><p class="eyebrow">One-Click White-Label v<?= e(APP_VERSION) ?></p><h2><?= e(brand_name()) ?></h2><p><?= e(brand_tagline()) ?></p><span class="brand-color-dot" style="background:<?= e(brand_theme_color()) ?>"></span></div>
</section>
<?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
<section class="panel">
 <div class="panel-head"><div><h2>Identitas Brand</h2><p>Perubahan tersimpan di database dan tidak memerlukan edit source code.</p></div></div>
 <form method="post" enctype="multipart/form-data" class="form-grid two-col" id="whiteLabelForm">
  <?= app_csrf_field() ?><input type="hidden" name="action" value="save">
  <label>Nama Brand<input name="brand_name" maxlength="80" required value="<?= e($brand['brand_name']) ?>"></label>
  <label>Warna Utama<input type="color" name="brand_theme_color" value="<?= e($brand['brand_theme_color']) ?>"></label>
  <label class="span-2">Tagline<input name="brand_tagline" maxlength="180" value="<?= e($brand['brand_tagline']) ?>"></label>
  <label>WhatsApp Dukungan<input name="brand_support_whatsapp" placeholder="08xxxxxxxxxx" value="<?= e($brand['brand_support_whatsapp']) ?>"></label>
  <label>Teks Footer<input name="brand_footer_text" maxlength="300" value="<?= e($brand['brand_footer_text']) ?>"></label>
  <label>Logo Utama<input type="file" name="brand_logo" accept="image/png,image/jpeg,image/webp"><small>PNG/JPG/WebP, maksimal 3 MB.</small></label>
  <label>Logo Mark/Favicon<input type="file" name="brand_mark" accept="image/png,image/jpeg,image/webp"></label>
  <label>Social Preview<input type="file" name="brand_social_image" accept="image/png,image/jpeg,image/webp"></label>
  <label>Logo Email<input type="file" name="brand_email_logo" accept="image/png,image/jpeg,image/webp"></label>
  <div class="span-2"><button class="btn btn-primary" type="submit">Simpan & Terapkan Branding</button></div>
 </form>
</section>
<section class="panel"><div class="panel-head"><div><h2>Buyer Setup Wizard</h2><p>Ikuti urutan ini sebelum website diumumkan.</p></div></div>
 <div class="brand-check-grid"><?php foreach($checks as [$label,$ok,$detail]): ?><article class="brand-check-card <?= $ok?'is-ready':'is-warning' ?>"><span><?= $ok?'✓':'!' ?></span><div><strong><?= e($label) ?></strong><small><?= e($detail) ?></small></div></article><?php endforeach; ?></div>
 <ol class="setup-wizard-list"><li>Atur identitas dan upload empat aset brand.</li><li>Periksa BASE_URL, HTTPS, session path, dan encryption key.</li><li>Atur email, paket, pembayaran, landing page, lalu jalankan System Check.</li><li>Uji register, login, buat undangan, publish, RSVP, dan upload dari mode incognito.</li></ol>
 <div class="button-row"><a class="btn btn-outline" href="<?= e(base_url('dashboard/admin/packages.php')) ?>">Paket Harga</a><a class="btn btn-outline" href="<?= e(base_url('dashboard/admin/system-check.php')) ?>">System Check</a></div>
</section>
<section class="panel"><form method="post" onsubmit="return confirm('Kembalikan seluruh branding ke bawaan?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="reset"><button class="btn btn-danger" type="submit">Reset Branding</button></form></section>
<?php dashboard_footer(); ?>
