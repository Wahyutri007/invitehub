<?php
dashboard_header('Media Manager');
render_admin_assist_notice($wedding, $user);
?>
<section class="panel media-hero-panel">
  <div class="panel-head">
    <div><p class="eyebrow"><?= e(brand_name()) ?> Builder v<?= e(APP_VERSION) ?></p><h2>Media Manager — <?= e($wedding['title']) ?></h2><p>Upload gambar dan musik langsung ke server, lalu gunakan untuk cover, galeri, background block, atau musik undangan.</p></div>
    <div class="media-head-actions"><a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/edit.php?id=' . $id)) ?>">← Kembali ke Builder</a><a class="btn btn-primary" target="_blank" href="<?= e(preview_wedding_url($wedding['slug'])) ?>">Preview</a></div>
  </div>
  <div class="media-quota-grid">
    <article><span>Penyimpanan</span><strong><?= e(format_bytes($usage)) ?> / <?= $limit === PHP_INT_MAX ? 'Unlimited' : e(format_bytes($limit)) ?></strong><div class="quota-track"><i style="width:<?= e((string)$percent) ?>%"></i></div></article>
    <article><span>Batas per file</span><strong><?= e(format_bytes(media_upload_limit($policyUser))) ?></strong><small>Validasi berdasarkan MIME asli, bukan hanya ekstensi.</small></article>
    <article><span>Galeri</span><strong><?= count($gallery) ?> / <?= e($galleryLimit) ?></strong><small>Foto yang masuk ke galeri publik.</small></article>
  </div>
</section>

<section class="media-manager-grid">
  <article class="panel media-upload-card">
    <div class="panel-head"><div><h2>Upload Gambar</h2><p>JPG, PNG, atau WebP. Maksimal 10 file sekali upload. Gambar besar otomatis diperkecil maksimal 2200px.</p></div></div>
    <form method="post" enctype="multipart/form-data" class="media-drop-form" data-media-drop>
      <?= app_csrf_field() ?><input type="hidden" name="action" value="upload_images">
      <label class="media-drop-zone"><input type="file" name="media_files[]" accept="image/jpeg,image/png,image/webp" multiple required><strong>Tarik gambar ke sini atau klik untuk memilih</strong><span data-media-file-label>Belum ada file dipilih</span></label>
      <button class="btn btn-primary" type="submit">Upload & Optimalkan</button>
    </form>
  </article>
  <article class="panel media-upload-card">
    <div class="panel-head"><div><h2>Upload Musik</h2><p>MP3, M4A, atau OGG. Musik hanya tersedia bila paket mengizinkan fitur musik.</p></div></div>
    <form method="post" enctype="multipart/form-data" class="media-drop-form">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="upload_audio">
      <label>File musik<input type="file" name="audio_file" accept="audio/mpeg,audio/mp4,audio/ogg,.mp3,.m4a,.ogg" required></label>
      <label class="check-row"><input type="checkbox" name="set_active" value="1" checked> Langsung pasang sebagai musik undangan</label>
      <button class="btn btn-primary" type="submit">Upload Musik</button>
    </form>
  </article>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Image Library</h2><p><?= count($images) ?> gambar tersimpan. Gunakan tombol salin URL untuk memasangnya sebagai background block dari Inspector.</p></div></div>
  <?php if (!$images): ?><div class="empty media-empty">Belum ada gambar yang diupload.</div><?php else: ?>
  <div class="media-library-grid">
    <?php foreach ($images as $asset): ?>
      <article class="media-card">
        <div class="media-thumb"><img src="<?= e($asset['url']) ?>" alt="<?= e($asset['original_name']) ?>"></div>
        <div class="media-card-body"><strong title="<?= e($asset['original_name']) ?>"><?= e($asset['original_name']) ?></strong><small><?= e(format_bytes((int)$asset['file_size'])) ?><?= $asset['width'] ? ' • ' . e($asset['width']) . '×' . e($asset['height']) : '' ?></small></div>
        <div class="media-card-actions">
          <button type="button" class="btn btn-small" data-copy-text="<?= e($asset['url']) ?>">Salin URL</button>
          <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="set_cover"><input type="hidden" name="asset_id" value="<?= e($asset['id']) ?>"><button class="btn btn-small" type="submit">Jadikan Cover</button></form>
          <form method="post" class="media-gallery-add"><?= app_csrf_field() ?><input type="hidden" name="action" value="add_gallery"><input type="hidden" name="asset_id" value="<?= e($asset['id']) ?>"><input type="text" name="caption" placeholder="Caption opsional"><button class="btn btn-small btn-outline" type="submit">+ Galeri</button></form>
          <form method="post" onsubmit="return confirm('Hapus file ini permanen dari server?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete_asset"><input type="hidden" name="asset_id" value="<?= e($asset['id']) ?>"><button class="btn btn-small btn-danger" type="submit">Hapus File</button></form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section class="panel" data-media-audio-library>
  <div class="panel-head"><div><h2>Audio Library</h2><p><?= count($audio) ?> file musik tersimpan.</p></div><?php if (!empty($wedding['music_url'])): ?><form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="remove_music"><button class="btn btn-small btn-outline" type="submit">Lepas Musik Aktif</button></form><?php endif; ?></div>
  <div class="music-library-toolbar"><label>Cari musik<input type="search" placeholder="Cari judul file..." autocomplete="off" data-media-music-search></label><small>Semua musik diputar langsung dari penyimpanan Anda tanpa iklan.</small></div>
  <?php if (!$audio): ?><div class="empty media-empty">Belum ada musik yang diupload.</div><?php else: ?>
  <div class="audio-library-list">
    <?php foreach ($audio as $asset): ?>
      <article data-media-music-item data-music-search-value="<?= e(strtolower((string)$asset['original_name'])) ?>"><div><strong><?= e($asset['original_name']) ?></strong><small><?= e(format_bytes((int)$asset['file_size'])) ?></small><audio controls preload="none" src="<?= e($asset['url']) ?>"></audio></div><div class="actions"><button type="button" class="btn btn-small" data-copy-text="<?= e($asset['url']) ?>">Salin URL</button><form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="set_music"><input type="hidden" name="asset_id" value="<?= e($asset['id']) ?>"><button class="btn btn-small btn-primary" type="submit">Aktifkan</button></form><form method="post" onsubmit="return confirm('Hapus file musik permanen?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete_asset"><input type="hidden" name="asset_id" value="<?= e($asset['id']) ?>"><button class="btn btn-small btn-danger" type="submit">Hapus</button></form></div></article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Urutan Galeri Publik</h2><p>Tarik kartu untuk mengubah urutan, edit caption, atau keluarkan foto tanpa menghapus file aslinya.</p></div></div>
  <?php if (!$gallery): ?><div class="empty media-empty">Belum ada foto di galeri publik.</div><?php else: ?>
    <form method="post" data-gallery-sort-form>
      <?= app_csrf_field() ?><input type="hidden" name="action" value="save_gallery_order">
      <div class="gallery-sort-grid" data-gallery-sort>
        <?php foreach ($gallery as $item): ?>
          <article draggable="true" data-gallery-sort-item><input type="hidden" name="gallery_order[]" value="<?= e($item['id']) ?>"><span class="gallery-drag-handle">⋮⋮</span><img src="<?= e($item['image_url']) ?>" alt=""><div><strong><?= e($item['caption'] ?: 'Tanpa caption') ?></strong><small>Tarik untuk memindahkan</small></div><div class="gallery-sort-actions"><button class="btn btn-small" type="button" data-gallery-move="up">↑</button><button class="btn btn-small" type="button" data-gallery-move="down">↓</button><button class="btn btn-small" type="button" data-gallery-caption-toggle>Edit Caption</button></div><div class="gallery-caption-editor" hidden><input type="text" value="<?= e($item['caption']) ?>" data-caption-value><button type="button" class="btn btn-small btn-primary" data-caption-submit data-gallery-id="<?= e($item['id']) ?>">Simpan Caption</button></div><button type="submit" class="gallery-remove-button" form="remove-gallery-<?= e($item['id']) ?>" title="Keluarkan dari galeri">×</button></article>
        <?php endforeach; ?>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Urutan Galeri</button></div>
    </form>
    <?php foreach ($gallery as $item): ?><form id="remove-gallery-<?= e($item['id']) ?>" method="post" hidden><?= app_csrf_field() ?><input type="hidden" name="action" value="remove_gallery"><input type="hidden" name="gallery_id" value="<?= e($item['id']) ?>"></form><?php endforeach; ?>
    <form method="post" hidden data-caption-form><?= app_csrf_field() ?><input type="hidden" name="action" value="update_caption"><input type="hidden" name="gallery_id"><input type="hidden" name="caption"></form>
  <?php endif; ?>
</section>
<?php dashboard_footer(); ?>
