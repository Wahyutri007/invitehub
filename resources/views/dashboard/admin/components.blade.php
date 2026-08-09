<?php
dashboard_header('Studio Komponen');
$editingContent = $editing['content'] ?? [];
$editingStyle = $editing['style'] ?? [];
?>
<section class="component-studio" data-component-studio>
  <header class="component-studio-head">
    <div><p class="eyebrow">Super Admin</p><h2>Studio Komponen</h2><p>Buat komponen reusable sebagai sampel. Nama dan isi personal tetap diisi oleh user saat komponen dipakai.</p></div>
    <?php if ($editing): ?><a class="btn btn-outline" href="<?= e(base_url('dashboard/admin/components.php')) ?>">Komponen Baru</a><?php endif; ?>
  </header>

  <div class="component-studio-grid">
    <form method="post" class="component-studio-form" data-component-studio-form>
      <?= app_csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= e($editing['id'] ?? 0) ?>">
      <section>
        <h3>Identitas</h3>
        <label>Nama komponen<input type="text" name="name" required value="<?= e($editing['name'] ?? '') ?>" placeholder="Contoh: Rundown Seminar"></label>
        <?php if ($editing): ?><label>Key komponen<input type="text" value="<?= e($editing['component_key']) ?>" readonly></label><?php endif; ?>
        <div class="field-pair">
          <label>Kategori<select name="category" data-studio-category><?php foreach ($invitationTypes as $typeKey => $type): ?><option value="<?= e($typeKey) ?>" <?= (($editing['category'] ?? 'general') === $typeKey) ? 'selected' : '' ?>><?= e($type['label']) ?></option><?php endforeach; ?></select></label>
          <label>Layout<select name="renderer" data-studio-renderer><?php foreach ($componentRenderers as $rendererKey => $rendererLabel): ?><option value="<?= e($rendererKey) ?>" <?= (($editing['renderer'] ?? 'content') === $rendererKey) ? 'selected' : '' ?>><?= e($rendererLabel) ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="field-pair">
          <label>Ikon singkat<input type="text" name="icon" maxlength="8" value="<?= e($editing['icon'] ?? 'EL') ?>"></label>
          <label>Urutan<input type="number" name="sort_order" value="<?= e($editing['sort_order'] ?? 100) ?>"></label>
        </div>
        <label>Deskripsi<textarea name="description" rows="2" data-studio-description><?= e($editing['description'] ?? '') ?></textarea></label>
      </section>

      <section>
        <h3>Konten Sampel</h3>
        <label>Judul<input type="text" name="content_title" value="<?= e($editingContent['title'] ?? 'Judul Komponen') ?>" data-studio-content="title"></label>
        <label>Subjudul<input type="text" name="content_subtitle" value="<?= e($editingContent['subtitle'] ?? 'Subjudul dapat diganti user') ?>" data-studio-content="subtitle"></label>
        <label>Isi<textarea name="content_body" rows="5" data-studio-content="body"><?= e($editingContent['body'] ?? 'Tulis contoh isi komponen. Gunakan data sampel, bukan nama pelanggan.') ?></textarea></label>
        <div class="field-pair"><label>Teks tombol<input type="text" name="button_label" value="<?= e($editingContent['button_label'] ?? '') ?>"></label><label>URL sampel<input type="url" name="button_url" value="<?= e($editingContent['button_url'] ?? '') ?>"></label></div>
      </section>

      <section>
        <h3>Desain & Animasi</h3>
        <div class="studio-color-grid"><label>Background<input type="color" name="background_color" value="<?= e($editingStyle['backgroundColor'] ?? '#ffffff') ?>" data-studio-style="backgroundColor"></label><label>Teks<input type="color" name="text_color" value="<?= e($editingStyle['textColor'] ?? '#2f251d') ?>" data-studio-style="textColor"></label><label>Aksen<input type="color" name="accent_color" value="<?= e($editingStyle['accentColor'] ?? '#b68b2d') ?>" data-studio-style="accentColor"></label><label>Border<input type="color" name="border_color" value="<?= e($editingStyle['borderColor'] ?? '#b68b2d') ?>" data-studio-style="borderColor"></label></div>
        <div class="field-pair"><label>Animasi masuk<select name="animation"><?php foreach ($entryAnimations as $key => $label): ?><option value="<?= e($key) ?>" <?= (($editingStyle['animation'] ?? 'fade-up') === $key) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><label>Gaya border<select name="border_style" data-studio-style="borderStyle"><?php foreach ($borderStyles as $key => $label): ?><option value="<?= e($key) ?>" <?= (($editingStyle['borderStyle'] ?? 'none') === $key) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
        <div class="field-pair"><label>Animasi border<select name="border_animation" data-studio-style="borderAnimation"><?php foreach ($borderAnimations as $key => $label): ?><option value="<?= e($key) ?>" <?= (($editingStyle['borderAnimation'] ?? 'none') === $key) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><label>Ketebalan<input type="number" min="1" max="12" name="border_width" value="<?= e($editingStyle['borderWidth'] ?? 2) ?>" data-studio-style="borderWidth"></label></div>
        <div class="field-pair"><label>Radius<input type="number" min="0" max="80" name="border_radius" value="<?= e($editingStyle['borderRadius'] ?? 0) ?>" data-studio-style="borderRadius"></label><label>Jarak border<input type="number" min="0" max="60" name="border_inset" value="<?= e($editingStyle['borderInset'] ?? 18) ?>" data-studio-style="borderInset"></label></div>
        <div class="field-pair"><label>Akses<select name="is_premium"><option value="0" <?= empty($editing['is_premium']) ? 'selected' : '' ?>>Semua user</option><option value="1" <?= !empty($editing['is_premium']) ? 'selected' : '' ?>>Premium</option></select></label><label>Status<select name="status"><option value="active" <?= (($editing['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= (($editing['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Arsip</option></select></label></div>
      </section>
      <button class="btn btn-primary full" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Buat Komponen' ?></button>
    </form>

    <aside class="component-studio-preview-pane">
      <div class="component-studio-preview-head"><strong>Preview langsung</strong><span>Mobile</span></div>
      <div class="component-studio-device">
        <section class="studio-live-component block-border-none block-border-animation-none" data-component-studio-preview>
          <small data-studio-preview-category><?= e($invitationTypes[$editing['category'] ?? 'general']['label'] ?? 'Undangan Umum') ?></small>
          <h3 data-studio-preview-title><?= e($editingContent['title'] ?? 'Judul Komponen') ?></h3>
          <strong data-studio-preview-subtitle><?= e($editingContent['subtitle'] ?? 'Subjudul dapat diganti user') ?></strong>
          <p data-studio-preview-body><?= nl2br(e($editingContent['body'] ?? 'Tulis contoh isi komponen. Gunakan data sampel, bukan nama pelanggan.')) ?></p>
        </section>
      </div>
    </aside>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Katalog Komponen</h2><p>Komponen aktif langsung muncul di palette create dan editor semua user.</p></div></div>
  <div class="component-admin-grid">
    <?php foreach ($components as $component): ?>
      <article class="component-admin-card">
        <div class="component-admin-icon"><?= e($component['icon']) ?></div>
        <div><small><?= e($invitationTypes[$component['category']]['label'] ?? ucfirst($component['category'])) ?></small><h3><?= e($component['name']) ?></h3><p><?= e($component['description']) ?></p><span class="badge"><?= e($component['status']) ?></span> <?php if ($component['is_premium']): ?><span class="badge">Premium</span><?php endif; ?></div>
        <div class="component-admin-actions"><a class="btn btn-small btn-outline" href="<?= e(base_url('dashboard/admin/components.php?edit=' . $component['id'])) ?>">Edit</a><form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= e($component['id']) ?>"><button class="btn btn-small" type="submit"><?= $component['status'] === 'active' ? 'Arsipkan' : 'Aktifkan' ?></button></form></div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php dashboard_footer(); ?>
