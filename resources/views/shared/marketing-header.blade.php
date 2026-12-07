<?php $homeAnchor = !empty($isCatalogPage) ? base_url('index.php') : ''; ?>
<header class="ih-header" data-brand-header>
  <div class="ih-header-inner">
    <a class="ih-wordmark" href="<?= e(base_url('index.php')) ?>"><img src="<?= e(base_url('assets/brand/invite-hub-mark.svg')) ?>" width="38" height="44" alt=""><span><?= e(brand_name()) ?></span></a>
    <button class="ih-menu-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="ih-menu" data-brand-toggle><x-marketing-icon name="menu" /></button>
    <div class="ih-menu" id="ih-menu" data-brand-menu>
      <div class="ih-menu-head"><span><?= e(brand_name()) ?></span><button type="button" aria-label="Tutup menu navigasi" data-brand-close><x-marketing-icon name="close" /></button></div>
      <nav aria-label="Navigasi utama">
        <a href="<?= e($homeAnchor.'#template') ?>"<?= !empty($isCatalogPage) ? ' aria-current="page"' : '' ?>>Koleksi desain</a>
        <a href="<?= e($homeAnchor.'#fitur') ?>">Fitur</a>
        <a href="<?= e($homeAnchor.'#cara-kerja') ?>">Cara membuat</a>
        <a href="<?= e($homeAnchor.'#harga') ?>">Paket</a>
        <a href="<?= e($homeAnchor.'#faq') ?>">FAQ</a>
      </nav>
      <div class="ih-nav-actions"><a href="<?= e(base_url('auth/login.php')) ?>">Masuk</a><a class="ih-button ih-button-primary ih-button-small" href="<?= e(base_url('auth/register.php')) ?>">Buat undangan<x-marketing-icon name="arrow" /></a></div>
    </div>
  </div>
</header>
<button type="button" class="ih-menu-backdrop" aria-label="Tutup menu navigasi" tabindex="-1" data-brand-backdrop hidden></button>
