<?php
$musicAssets = array_values(array_filter((array)($mediaAudio ?? []), static fn(array $asset): bool => !empty($asset['url'])));
$activeMusicUrl = trim((string)($wedding['music_url'] ?? ''));
?>
<section class="builder-music-library" data-music-library>
  <div class="builder-music-library-head">
    <div><strong>Pustaka musik</strong><small>File lokal, tanpa iklan dan siap dipakai.</small></div>
    <span data-music-active-label><?= $activeMusicUrl !== '' ? 'Musik aktif' : 'Belum dipilih' ?></span>
  </div>
  <label class="builder-music-search">Cari musik<input type="search" placeholder="Cari judul file..." autocomplete="off" data-music-search></label>
  <?php if (!$musicAssets): ?>
    <div class="builder-music-empty"><strong>Belum ada musik</strong><small>Upload MP3, M4A, atau OGG melalui Media Manager.</small></div>
  <?php else: ?>
    <div class="builder-music-results">
      <?php foreach ($musicAssets as $asset): ?>
        <?php $trackName = pathinfo((string)$asset['original_name'], PATHINFO_FILENAME) ?: 'Musik undangan'; ?>
        <article data-music-item data-music-search-value="<?= e(strtolower($trackName . ' ' . (string)$asset['original_name'])) ?>">
          <div><strong title="<?= e($asset['original_name']) ?>"><?= e($trackName) ?></strong><small><?= e(format_bytes((int)$asset['file_size'])) ?></small></div>
          <audio controls preload="none" src="<?= e($asset['url']) ?>"></audio>
          <button class="btn btn-small btn-primary" type="button" data-music-use data-music-url="<?= e($asset['url']) ?>" data-music-name="<?= e($trackName) ?>">Pakai</button>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="builder-music-actions">
    <button class="btn btn-small btn-outline" type="button" data-music-clear>Lepas musik</button>
    <a class="btn btn-small btn-outline" href="<?= e(base_url('dashboard/weddings/media.php?id=' . $id)) ?>">Upload musik</a>
  </div>
</section>
