<section class="ih-hero ih-container" aria-labelledby="ih-hero-title">
  <div class="ih-hero-copy">
    <h1 id="ih-hero-title">Undangan untuk<br>hari bahagia Anda.</h1>
    <p>Pilih desain, tambahkan foto dan detail acara, lalu bagikan undangannya ke keluarga dan teman.</p>
    <div class="ih-hero-actions"><a class="ih-button ih-button-primary" href="#template">Lihat desain</a><a class="ih-text-link" href="<?= e(base_url('auth/register.php')) ?>">Buat undangan<x-marketing-icon name="arrow" /></a></div>
  </div>
  <div class="ih-hero-visual">
    <figure class="ih-editorial-photo"><img src="<?= e(\App\Support\InvitationIllustrations::url('cover')) ?>" alt="Ilustrasi pasangan untuk undangan pernikahan" width="640" height="1048" fetchpriority="high" decoding="async"></figure>
    <?php if ($heroTemplate): ?>
      <a class="ih-preview-paper" href="<?= e(base_url('templates/preview.php?id='.(int) $heroTemplate['id'])) ?>" target="_blank" rel="noopener noreferrer" aria-label="Buka contoh desain <?= e($heroTemplate['name']) ?> di tab baru">
        <span>Contoh desain</span><img src="<?= e(\App\Support\InvitationIllustrations::thumbnail($heroTemplate)) ?>" alt="Preview <?= e($heroTemplate['name']) ?>" width="220" height="220" decoding="async"><strong><?= e($heroTemplate['name']) ?></strong><span class="ih-preview-link">Buka preview<x-marketing-icon name="arrow" /></span>
      </a>
    <?php endif; ?>
  </div>
</section>
<div class="ih-occasions ih-container" aria-label="Pilihan acara"><span>Jenis acara</span><a href="#template">Pernikahan</a><a href="<?= e(base_url('index.php?event=other&type=aqiqah#desain')) ?>">Aqiqah</a><a href="<?= e(base_url('index.php?event=other&type=khitanan#desain')) ?>">Khitanan</a><a href="<?= e(base_url('index.php?event=other#desain')) ?>">Acara lainnya<x-marketing-icon name="arrow" /></a></div>
