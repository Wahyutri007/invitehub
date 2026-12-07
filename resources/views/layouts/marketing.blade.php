<?php send_public_security_headers(); ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', brand_name().' — Undangan untuk cerita istimewa')</title>
  <meta name="description" content="Undangan digital untuk pernikahan dan momen berharga. Temukan desain pilihan, hadirkan cerita Anda, dan bagikan kabar bahagia bersama <?= e(brand_name()) ?>.">
  <meta name="theme-color" content="#4B2A3D">
  <meta property="og:title" content="<?= e(brand_name()) ?> — Undangan untuk cerita istimewa">
  <meta property="og:description" content="Desain pilihan, cerita personal, dan setiap detail untuk hari istimewa Anda.">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="id_ID">
  <link rel="canonical" href="<?= e(base_url(!empty($isCatalogPage) ? 'design' : '')) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/brand/invite-hub-mark.svg')) ?>">
  <link rel="preload" href="<?= e(base_url('assets/fonts/indoinvite/5ae86d38cfa3525e92c4.ttf')) ?>" as="font" type="font/ttf" crossorigin>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/design-catalog.css?v=4')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invite-brand.css?v=3')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-responsive.css?v=2')) ?>">
  <script src="<?= e(base_url('assets/js/invitation-responsive.js?v=2')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/landing-brand.js?v=1')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/design-catalog.js?v=1')) ?>" defer></script>
</head>
<body class="ih-site">
  <a class="ih-skip" href="#main-content">Langsung ke isi halaman</a>
  @yield('top-ad')
  @include('shared.marketing-header')
  <main id="main-content">@yield('content')</main>
  @include('shared.marketing-footer')
</body>
</html>
