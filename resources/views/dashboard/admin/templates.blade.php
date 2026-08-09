<?php dashboard_header('Template Studio'); ?>
<section class="template-admin-header">
  <div><p class="eyebrow">Super Admin</p><h1>Template Studio</h1><p>Kelola draft, komponen, tampilan katalog, dan publikasi template.</p></div>
  <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="create"><button class="btn btn-primary" type="submit">Template Baru</button></form>
</section>

<section class="template-admin-workflow" aria-label="Alur template">
  <span><b>1</b>Draft</span><i></i><span><b>2</b>Susun</span><i></i><span><b>3</b>Preview</span><i></i><span><b>4</b>Terbit</span>
</section>

<?php $templateCatalogAction = base_url('dashboard/admin/templates.php'); ?>
@include('shared.template-catalog-filter')
<section class="template-admin-grid">
  <?php foreach ($templates as $template): ?>
    <?php $typeLabel = $invitationTypes[normalize_invitation_type((string)($template['event_type'] ?? 'general'))]['label'] ?? 'Undangan Umum'; $thumbnailUrl = safe_public_url((string)($template['preview_image'] ?? ''), true); ?>
    <article class="template-admin-item">
      <div class="template-admin-live-preview" style="--template-primary:<?= e($template['primary_color']) ?>;--template-secondary:<?= e($template['secondary_color']) ?>;">
        <?php if ($thumbnailUrl !== ''): ?><img class="catalog-static-thumbnail" src="<?= e($thumbnailUrl) ?>" alt="Preview <?= e($template['name']) ?>" width="390" height="760" loading="lazy" decoding="async" fetchpriority="low"><?php else: ?><iframe src="<?= e(base_url('dashboard/admin/template-preview.php?id=' . $template['id'] . '&thumbnail=1')) ?>" title="Preview <?= e($template['name']) ?>" loading="lazy" tabindex="-1"></iframe><?php endif; ?>
        <span class="template-admin-state <?= $template['status'] === 'active' ? 'is-active' : '' ?>"><?= $template['status'] === 'active' ? 'Terbit' : 'Draft' ?></span>
      </div>
      <div class="template-admin-body">
        <div class="template-admin-title"><div><small><?= e($typeLabel) ?></small><h2><?= e($template['name']) ?></h2></div><?php if (!empty($template['is_premium'])): ?><b>Premium</b><?php endif; ?></div>
        <p><?= e($template['description'] ?: 'Belum ada deskripsi katalog.') ?></p>
        <dl><div><dt>Komponen</dt><dd><?= e($template['block_count']) ?></dd></div><div><dt>Kategori</dt><dd><?= e($template['category']) ?></dd></div></dl>
        <div class="template-admin-actions">
          <a class="btn btn-primary" href="<?= e(base_url('dashboard/admin/template-studio.php?id=' . $template['id'])) ?>">Buka Studio</a>
          <button class="btn btn-outline" type="button" data-catalog-preview-open data-preview-title="<?= e($template['name']) ?>" data-preview-url="<?= e(base_url('dashboard/admin/template-preview.php?id=' . $template['id'])) ?>" data-preview-full-url="<?= e(base_url('dashboard/admin/template-preview.php?id=' . $template['id'])) ?>">Preview</button>
          <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= e($template['id']) ?>"><button class="btn btn-outline" type="submit"><?= $template['status'] === 'active' ? 'Tarik' : 'Terbitkan' ?></button></form>
          <details><summary title="Aksi lainnya">Lainnya</summary><div><form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="duplicate"><input type="hidden" name="id" value="<?= e($template['id']) ?>"><button type="submit">Duplikat</button></form><form method="post" onsubmit="return confirm('Hapus template ini?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($template['id']) ?>"><button class="danger" type="submit">Hapus</button></form></div></details>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$templates): ?><div class="template-admin-empty"><strong>Belum ada template</strong><span>Buat draft pertama untuk membuka Studio Template.</span></div><?php endif; ?>
</section>
@include('shared.template-catalog-pagination')
@include('shared.invitation-preview-modal')
<?php dashboard_footer(); ?>