<?php
public_header('Preview Presisi — ' . (string)$wedding['title']);
?>
<main class="v461-exact-preview">
  <header class="v461-preview-toolbar">
    <div>
      <p class="eyebrow">Preview Presisi v<?= e(APP_VERSION) ?></p>
      <h1><?= e($wedding['title']) ?></h1>
      <small>Viewport ini memakai ukuran canvas yang sama dengan editor.</small>
    </div>
    <nav class="v461-preview-actions" aria-label="Perangkat preview">
      <?php foreach (['desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Mobile'] as $key => $label): ?>
        <a class="btn btn-small <?= $device === $key ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('wedding/preview.php?slug=' . rawurlencode($slug) . '&device=' . $key)) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="btn btn-small btn-outline" href="<?= e($responsiveUrl) ?>" target="_blank" rel="noopener">Preview Responsif</a>
      <a class="btn btn-small btn-light" href="<?= e($editUrl) ?>">Kembali Edit</a>
    </nav>
  </header>

  <section class="v461-preview-workspace device-<?= e($device) ?>">
    <div class="v44-browser-frame">
      <div class="v44-browser-bar"><span></span><span></span><span></span><em><?= e($wedding['slug']) ?></em></div>
      <iframe src="<?= e($frameUrl) ?>" title="Preview presisi <?= e($wedding['title']) ?>"></iframe>
    </div>
  </section>

  <p class="v461-preview-note">Preview Presisi menyamakan viewport dengan canvas editor. Preview Responsif tetap mengikuti ukuran browser tamu sebenarnya.</p>
</main>
<?php public_footer(); ?>
