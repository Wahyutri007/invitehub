<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>{{ $title }} — {{ brand_name() }}</title>
  <link rel="icon" href="{{ base_url('assets/brand/invite-hub-mark.svg') }}">
  <link rel="stylesheet" href="{{ base_url('assets/css/style.css?v='.rawurlencode(APP_VERSION)) }}">
  <link rel="stylesheet" href="{{ base_url('assets/css/user-workspace.css?v=1') }}">
  <link rel="stylesheet" href="{{ base_url('assets/css/invitation-responsive.css?v=2') }}">
  <script src="{{ base_url('assets/js/invitation-responsive.js?v=2') }}" defer></script>
</head>
<body class="uw-app">
  <a class="uw-skip" href="#workspace-main">Langsung ke isi</a>
  <header class="uw-header">
    <a class="uw-brand" href="{{ base_url('dashboard/index.php') }}"><img src="{{ base_url('assets/brand/invite-hub-mark.svg') }}" width="30" height="38" alt=""><span>{{ brand_name() }}</span></a>
    <nav aria-label="Menu akun">
      @if(is_super_admin($user))
      <a href="{{ base_url('dashboard/index.php') }}">Panel admin</a>
      <a href="{{ base_url('dashboard/weddings/index.php?scope=all') }}">Semua undangan</a>
      <a href="{{ base_url('dashboard/admin/templates.php') }}">Koleksi desain</a>
      @else
      <a href="{{ base_url('dashboard/index.php') }}" @if(str_contains(request()->path(), 'index.php') || str_contains(request()->path(), 'edit.php')) aria-current="page" @endif>Undangan saya</a>
      <a href="{{ base_url('dashboard/templates.php') }}" @if(str_contains(request()->path(), 'templates')) aria-current="page" @endif>Pilih desain</a>
      <a href="{{ base_url('dashboard/billing.php') }}">Paket saya</a>
      @endif
    </nav>
    <details class="uw-account"><summary><span class="uw-avatar">{{ mb_strtoupper(mb_substr($user['name'] ?? 'U',0,1)) }}</span><span>{{ $user['name'] ?? 'Akun saya' }}</span><span aria-hidden="true">⌄</span></summary><div>
      <small>{{ $user['package_name'] ?? 'Akun saya' }}</small>
      <a href="{{ base_url('dashboard/notifications.php') }}">Notifikasi</a>
      <a href="{{ base_url('dashboard/payouts.php') }}">Hadiah & pencairan</a>
      <a href="{{ base_url('index.php') }}">Ke halaman depan</a>
      <form method="post" action="{{ base_url('auth/logout.php') }}">{!! app_csrf_field() !!}<button type="submit">Keluar</button></form>
    </div></details>
  </header>
  <main id="workspace-main" class="uw-main {{ $pageClass ?? '' }}">
  @foreach($flashes as $flash)
    <div class="uw-alert {{ $flash['type'] === 'danger' ? 'uw-alert-error' : '' }}" role="status">{{ $flash['message'] }}</div>
  @endforeach
