<footer class="ih-footer ih-container">
  <div class="ih-footer-main"><div><a class="ih-wordmark" href="<?= e(base_url('index.php')) ?>"><img src="<?= e(base_url('assets/brand/invite-hub-mark.svg')) ?>" width="38" height="44" alt=""><span><?= e(brand_name()) ?></span></a><p>Undangan pernikahan,<br>aqiqah, dan khitanan.</p></div>
    <nav aria-label="Navigasi footer"><a href="<?= e(base_url('index.php#template')) ?>">Koleksi desain</a><a href="<?= e(base_url('index.php#harga')) ?>">Paket undangan</a><a href="<?= e(base_url('index.php#faq')) ?>">Pertanyaan umum</a></nav>
    <div class="ih-footer-account"><span>Akun Anda</span><a href="<?= e(base_url('auth/register.php')) ?>">Buat akun<x-marketing-icon name="arrow" /></a><a href="<?= e(base_url('auth/login.php')) ?>">Masuk ke akun</a></div>
  </div>
  <?php $configuredFooter = runtime_brand_settings()['brand_footer_text'] ?? ''; ?>
  <div class="ih-footer-bottom"><span><?= $configuredFooter !== '' ? e($configuredFooter) : '&copy; '.date('Y').' '.e(brand_name()) ?></span></div>
</footer>
