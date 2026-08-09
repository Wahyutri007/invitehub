<?php
public_header('Login - ' . APP_NAME);
$flashes = get_flashes();
?>
<main class="auth-page">
  <section class="auth-card">
    <a class="brand center auth-brand-logo" href="<?= e(base_url('index.php')) ?>"><img src="<?= e(brand_logo_url()) ?>" alt="<?= e(brand_name()) ?>" class="auth-brand-image"></a>
    <h1>Login Dashboard</h1>
    <p>Masuk untuk mengelola undangan digital Anda.</p>
    <?php if (DEMO_MODE && DEMO_CONFIG_READY): ?>
      <div class="demo-login-panel" role="note">
        <strong>Akun Demo</strong>
        <p>Pilih akun untuk mengisi form login secara otomatis.</p>
        <div class="demo-login-grid">
          <button type="button" class="btn btn-outline demo-login-fill" data-email="<?= e(DEMO_USER_EMAIL) ?>" data-password="<?= e(DEMO_USER_PASSWORD) ?>"><b>User Demo</b><span><?= e(DEMO_USER_EMAIL) ?></span></button>
          <button type="button" class="btn btn-outline demo-login-fill" data-email="<?= e(DEMO_ADMIN_EMAIL) ?>" data-password="<?= e(DEMO_ADMIN_PASSWORD) ?>"><b>Admin Demo</b><span><?= e(DEMO_ADMIN_EMAIL) ?></span></button>
        </div>
        <small>Pengaturan sensitif Super Admin dikunci selama mode demo.</small>
      </div>
    <?php endif; ?>
    <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid single" autocomplete="on">
      <?= app_csrf_field() ?>
      <label>Email<input type="email" name="email" autocomplete="email" required value="<?= e(post('email')) ?>"></label>
      <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
      <div class="auth-inline-links"><a href="<?= e(base_url('auth/forgot-password.php')) ?>">Lupa password?</a></div>
      <button class="btn btn-primary full" type="submit">Login</button>
    </form>
    <?php if (DEMO_MODE && DEMO_CONFIG_READY): ?><script>
    document.querySelectorAll('.demo-login-fill').forEach(function(button){button.addEventListener('click',function(){
      document.querySelector('input[name="email"]').value=button.dataset.email||'';
      document.querySelector('input[name="password"]').value=button.dataset.password||'';
      document.querySelector('input[name="password"]').focus();
    });});
    </script><?php endif; ?>
    <p class="auth-switch">Belum punya akun? <a href="<?= e(base_url('auth/register.php')) ?>">Daftar gratis</a></p>
  </section>
</main>
<?php public_footer(); ?>
