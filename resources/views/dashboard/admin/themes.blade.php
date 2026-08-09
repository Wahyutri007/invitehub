<?php
dashboard_header('Tema Warna');
?>
<section class="panel">
  <div class="panel-head"><div><h2>Tambah Tema Warna</h2><p>Tema mengatur identitas warna global. Untuk menyimpan susunan block lengkap, gunakan menu Kelola Template Layout.</p></div></div>
  <form method="post" class="form-grid compact">
    <?= app_csrf_field() ?>
    <label>Nama Tema<input type="text" name="name" required></label>
    <label>Slug<input type="text" name="slug" placeholder="tema-baru"></label>
    <label>Primary Color<input type="text" name="primary_color" value="#b68b2d"></label>
    <label>Secondary Color<input type="text" name="secondary_color" value="#fff7e6"></label>
    <label>Premium<select name="is_premium"><option value="0">Tidak</option><option value="1">Ya</option></select></label>
    <label>Status<select name="status"><option value="active">active</option><option value="inactive">inactive</option></select></label>
    <label class="span-2">Preview Image URL<input type="url" name="preview_image"></label>
    <label class="span-2">Deskripsi<textarea name="description" rows="2"></textarea></label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Tambah Tema</button></div>
  </form>
</section>
<section class="panel">
  <div class="template-grid admin-template-grid">
    <?php foreach ($themes as $t): ?>
      <article class="template-card" style="--primary: <?= e($t['primary_color']) ?>; --secondary: <?= e($t['secondary_color']) ?>;"><div class="template-art"><span></span></div><h3><?= e($t['name']) ?> <?= $t['is_premium']?'<small>Premium</small>':'' ?></h3><p><?= e($t['description']) ?></p><span class="badge"><?= e($t['status']) ?></span></article>
    <?php endforeach; ?>
  </div>
</section>
<?php dashboard_footer(); ?>
