<?php dashboard_header('Koleksi Desain'); ?>
<section class="template-admin-header">
  <div><p class="eyebrow">Super Admin</p><h1>Koleksi Desain</h1><p>Kelola desain yang tersedia untuk dipilih pengguna.</p></div>
</section>


<?php $templateCatalogAction = base_url('dashboard/admin/templates.php'); ?>
@include('shared.template-catalog-filter')
<section class="template-admin-grid">
  <?php foreach ($templates as $template): ?>
    <?php $typeLabel = $invitationTypes[normalize_invitation_type((string)($template['event_type'] ?? 'general'))]['label'] ?? 'Undangan Umum'; $thumbnailUrl = safe_public_url((string)($template['preview_image'] ?? ''), true); ?>
    <article class="template-admin-item<?= str_starts_with((string)($template['slug'] ?? ''), 'akaddigitech-') ? ' is-akaddigitech' : '' ?>">
      <div class="template-admin-live-preview<?= str_starts_with((string)($template['slug'] ?? ''), 'akaddigitech-') ? ' akad-catalog-art' : '' ?>" style="--template-primary:<?= e($template['primary_color']) ?>;--template-secondary:<?= e($template['secondary_color']) ?>;">
        <?php if ($thumbnailUrl !== ''): ?><img class="catalog-static-thumbnail" src="<?= e($thumbnailUrl) ?>" alt="Preview <?= e($template['name']) ?>" width="390" height="760" loading="lazy" decoding="async" fetchpriority="low"><?php else: ?><iframe src="<?= e(base_url('dashboard/admin/template-preview.php?id=' . $template['id'] . '&thumbnail=1')) ?>" title="Preview <?= e($template['name']) ?>" loading="lazy" tabindex="-1"></iframe><?php endif; ?>
        <span class="template-admin-state <?= $template['status'] === 'active' ? 'is-active' : '' ?>"><?= $template['status'] === 'active' ? 'Terbit' : 'Draft' ?></span>
      </div>
      <div class="template-admin-body">
        <div class="template-admin-title"><div><small><?= e($typeLabel) ?></small><h2><?= e($template['name']) ?></h2></div><?php if (!empty($template['is_premium'])): ?><b>Premium</b><?php endif; ?></div>
        <p><?= e($template['description'] ?: 'Belum ada deskripsi katalog.') ?></p>
        <dl><div><dt>Komponen</dt><dd><?= e($template['block_count']) ?></dd></div><div><dt>Kategori</dt><dd><?= e($template['category']) ?></dd></div></dl>
        <div class="template-admin-actions">
          <a class="btn btn-outline" href="<?= e(base_url('dashboard/admin/template-preview.php?id=' . $template['id'])) ?>" target="_blank" rel="noopener noreferrer" data-catalog-preview-open data-preview-title="<?= e($template['name']) ?>" data-preview-url="<?= e(base_url('dashboard/admin/template-preview.php?id=' . $template['id'])) ?>" data-preview-full-url="<?= e(base_url('dashboard/admin/template-preview.php?id=' . $template['id'])) ?>">Preview</a>
          <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= e($template['id']) ?>"><button class="btn btn-outline" type="submit"><?= $template['status'] === 'active' ? 'Tarik' : 'Terbitkan' ?></button></form>
          <form method="post" onsubmit="return confirm('Hapus template ini?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($template['id']) ?>"><button class="btn btn-outline danger" type="submit">Hapus</button></form>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$templates): ?><div class="template-admin-empty"><strong>Belum ada template</strong><span>Buat draft pertama untuk membuka Studio Template.</span></div><?php endif; ?>
</section>
@include('shared.template-catalog-pagination')

<?php dashboard_footer(); ?>
