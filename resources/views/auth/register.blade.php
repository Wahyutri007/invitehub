<?php
public_header('Register - ' . APP_NAME);
$flashes = get_flashes();
?>
<main class="auth-page">
  <section class="auth-card">
    <a class="brand center auth-brand-logo" href="<?= e(base_url('index.php')) ?>"><img src="<?= e(brand_logo_url()) ?>" alt="<?= e(brand_name()) ?>" class="auth-brand-image"></a>
    <h1>Daftar Akun Gratis</h1>
    <p>Buat akun untuk mulai membuat undangan digital untuk acara Anda.</p>
    <?php if ($requestedPackage): ?><div class="auth-package-choice"><small>Paket pilihan</small><strong><?= e($requestedPackage['name']) ?></strong><span><?= e(format_rupiah(package_discount_details($requestedPackage)['final_price'])) ?></span></div><?php endif; ?>
    <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid single">
      <?= app_csrf_field() ?>
      <input type="hidden" name="package_slug" value="<?= e($requestedPackageSlug) ?>">
      <label>Nama Lengkap<input type="text" name="name" required autocomplete="name" value="<?= e(post('name')) ?>"></label>
      <label>Email<input type="email" name="email" required autocomplete="email" value="<?= e(post('email')) ?>"></label>
      <label>No. WhatsApp<input type="text" name="phone" placeholder="08xxxxxxxxxx" autocomplete="tel" value="<?= e(post('phone')) ?>"></label>
      <label>Password<input type="password" name="password" minlength="10" autocomplete="new-password" required><small>Minimal 10 karakter, huruf besar, huruf kecil, dan angka.</small></label>
      <label>Konfirmasi Password<input type="password" name="password_confirm" minlength="10" autocomplete="new-password" required></label>
      <button class="btn btn-primary full" type="submit" <?= DEMO_MODE ? 'disabled' : '' ?>><?= DEMO_MODE ? 'Pendaftaran Dinonaktifkan di Demo' : 'Daftar Sekarang' ?></button>
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="<?= e(base_url('auth/login.php')) ?>">Login di sini</a></p>
  </section>
</main>
<?php public_footer(); ?>
