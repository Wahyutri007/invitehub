<?php
dashboard_header('Kelola User');
?>
<section class="panel">
  <div class="panel-head"><div><h2>Manajemen User Login</h2><p>Super Admin dapat mengatur role, status, dan paket tiap user.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>User</th><th>Kontak</th><th>Role</th><th>Status</th><th>Paket</th><th>Undangan</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><strong><?= e($u['name']) ?></strong><br><small><?= e($u['created_at']) ?></small></td>
        <td><?= e($u['email']) ?><br><small><?= e($u['phone']) ?></small></td>
        <td><span class="badge"><?= e($u['role']) ?></span></td>
        <td><span class="badge badge-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
        <td><?= e($u['package_name'] ?? '-') ?><?php if (!empty($u['package_expires_at'])): ?><br><small>s.d. <?= e(date('d M Y', strtotime((string)$u['package_expires_at']))) ?></small><?php endif; ?></td>
        <td><?= e($u['wedding_count']) ?></td>
        <td>
          <form method="post" class="row-form">
            <?= app_csrf_field() ?><input type="hidden" name="action" value="update_user"><input type="hidden" name="id" value="<?= e($u['id']) ?>">
            <select name="role"><option value="user" <?= $u['role']==='user'?'selected':'' ?>>user</option><option value="super_admin" <?= $u['role']==='super_admin'?'selected':'' ?>>super_admin</option></select>
            <select name="status"><option value="active" <?= $u['status']==='active'?'selected':'' ?>>active</option><option value="pending" <?= $u['status']==='pending'?'selected':'' ?>>pending</option><option value="suspended" <?= $u['status']==='suspended'?'selected':'' ?>>suspended</option></select>
            <select name="package_id"><?php foreach ($packages as $p): ?><option value="<?= e($p['id']) ?>" <?= (int)$u['package_id']===(int)$p['id']?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
            <button class="btn btn-small btn-primary" type="submit">Simpan</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>
<?php dashboard_footer(); ?>