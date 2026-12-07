<?php
dashboard_header($title);
if (!$isAdmin) {
    echo view('workspace.home', get_defined_vars())->render();
    dashboard_footer();
    return;
}
?>
<?php if ($isAdmin): ?>
<section class="scope-switcher panel compact-panel">
  <div>
    <p class="eyebrow">Cakupan Data</p>
    <h2><?= $isAllScope ? 'Mode Platform' : 'Mode Milik Saya' ?></h2>
    <p><?= $isAllScope ? 'Menampilkan undangan dari seluruh user. Hanya Super Admin yang memiliki akses ini.' : 'Menampilkan undangan yang dibuat oleh akun Super Admin ini sendiri.' ?></p>
  </div>
  <div class="scope-switch-actions">
    <a class="btn <?= !$isAllScope ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('dashboard/weddings/index.php?scope=mine')) ?>">Undangan Saya</a>
    <a class="btn <?= $isAllScope ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('dashboard/weddings/index.php?scope=all')) ?>">Semua Undangan</a>
  </div>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <div><h2><?= e($title) ?></h2><p><?= $isAllScope ? 'Kelola undangan dari seluruh tenant sebagai Super Admin.' : 'Buat, edit, dan bagikan undangan milik akun Anda.' ?></p></div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Undangan</th><th>Tema</th><th>Status</th><?php if ($isAllScope): ?><th>Pemilik</th><?php endif; ?><th>Statistik</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php $columnCount = $isAllScope ? 6 : 5; ?>
      <?php if (!$rows): ?><tr><td colspan="<?= e($columnCount) ?>" class="empty">Belum ada undangan pada cakupan ini.</td></tr><?php endif; ?>
      <?php foreach ($rows as $w): ?>
        <tr>
          <?php $invitationProfile = invitation_profile($w); ?><td><strong><?= e($w['title']) ?></strong><br><small><?= e($invitationProfile['display_names'] ?: $invitationProfile['primary_name']) ?></small></td>
          <td><?= e($w['theme_name'] ?? '-') ?></td>
          <td><span class="badge badge-<?= e($w['status']) ?>"><?= e($w['status']) ?></span></td>
          <?php if ($isAllScope): ?><td><strong><?= e($w['owner_name']) ?></strong><?php if ((int)$w['user_id'] === (int)$user['id']): ?><br><small class="scope-own-label">Milik Anda</small><?php endif; ?></td><?php endif; ?>
          <td><small><?= e($w['visitor_count']) ?> views • <?= e($w['guest_count']) ?> tamu • <?= e($w['viewed_guests']) ?> buka • <?= e($w['rsvp_count']) ?> RSVP</small></td>
          <td class="actions">
            <a class="btn btn-small" href="<?= e(base_url('dashboard/weddings/edit.php?id=' . $w['id'])) ?>">Edit</a>
            <a class="btn btn-small" href="<?= e(base_url('dashboard/templates.php?wedding_id=' . $w['id'])) ?>">Template</a>
            <a class="btn btn-small" href="<?= e(base_url('dashboard/weddings/media.php?id=' . $w['id'])) ?>">Media</a>
            <a class="btn btn-small" href="<?= e(base_url('dashboard/guests.php?wedding_id=' . $w['id'])) ?>">Guest Pro</a>
            <a class="btn btn-small" href="<?= e(base_url('dashboard/responses.php?wedding_id=' . $w['id'])) ?>">Responses</a>
            <a class="btn btn-small" href="<?= e(base_url('dashboard/weddings/share.php?id=' . $w['id'])) ?>">Publish & Share</a>
            <?php if ($w['status'] === 'published'): ?><a class="btn btn-small" target="_blank" rel="noopener" href="<?= e(public_wedding_url($w['slug'])) ?>">Buka Publik</a><?php endif; ?>
            <a class="btn btn-small btn-outline" href="<?= e(preview_wedding_url($w['slug'])) ?>" target="_blank" rel="noopener noreferrer" data-catalog-preview-open data-preview-title="<?= e($w['title']) ?>" data-preview-url="<?= e(preview_wedding_url($w['slug'])) ?>" data-preview-full-url="<?= e(preview_wedding_url($w['slug'])) ?>">Preview</a>
            <form method="post" action="<?= e(base_url('dashboard/weddings/delete.php')) ?>" onsubmit="return confirm('Hapus undangan ini?')" class="inline-form">
              <?= app_csrf_field() ?><input type="hidden" name="id" value="<?= e($w['id']) ?>"><input type="hidden" name="return_scope" value="<?= e($scope) ?>"><button class="btn btn-small btn-danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php dashboard_footer(); ?>
