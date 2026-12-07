<?php $invitations = $rows ?? $recent ?? []; ?>
<section class="uw-page-heading"><div><p class="uw-eyebrow">Ruang undanganmu</p><h1>Undangan saya</h1><p>Pilih desain yang kamu suka, lalu isi dengan ceritamu.</p></div><a class="uw-button uw-primary" href="{{ base_url('dashboard/templates.php') }}">Buat undangan <span aria-hidden="true">＋</span></a></section>
@if(!$invitations)
  <section class="uw-empty"><span class="uw-envelope" aria-hidden="true">✉</span><h2>Undangan pertamamu dimulai dari sini.</h2><p>Desainnya sudah siap. Kamu tinggal mengisi nama, jadwal acara, dan daftar tamu.</p><a class="uw-button uw-primary" href="{{ base_url('dashboard/templates.php') }}">Pilih desain undangan</a></section>
@else
  <div class="uw-invitation-list">
    @foreach($invitations as $invitation)
    <article class="uw-invitation">
      <a class="uw-invitation-photo" href="{{ base_url('dashboard/weddings/edit.php?id='.(int)$invitation['id']) }}"><img src="{{ safe_public_url($invitation['cover_photo'] ?? '', true) ?: fallback_cover($invitation['invitation_type'] ?? 'wedding') }}" alt="Cover {{ $invitation['title'] }}" loading="lazy"></a>
      <div class="uw-invitation-info"><span class="uw-status {{ $invitation['status'] === 'published' ? 'is-live' : '' }}">{{ $invitation['status'] === 'published' ? 'Sudah terbit' : ($invitation['status'] === 'archived' ? 'Diarsipkan' : 'Draf') }}</span><h2>{{ $invitation['title'] }}</h2><p>{{ $invitation['bride_name'] }}{{ !empty($invitation['groom_name']) && $invitation['groom_name'] !== $invitation['bride_name'] ? ' & '.$invitation['groom_name'] : '' }}</p><small>{{ $invitation['theme_name'] ?? 'Desain pilihanmu' }}</small></div>
      <div class="uw-invitation-actions"><a class="uw-button uw-primary" href="{{ base_url('dashboard/weddings/edit.php?id='.(int)$invitation['id']) }}">Edit undangan</a><a href="{{ base_url('dashboard/weddings/edit.php?id='.(int)$invitation['id'].'&tab=guests') }}">Kelola tamu</a><a href="{{ preview_wedding_url($invitation['slug']) }}" target="_blank" rel="noopener">Lihat hasil ↗</a></div>
    </article>
    @endforeach
  </div>
  @if(count($invitations) >= 8 && !isset($rows))<a class="uw-button" href="{{ base_url('dashboard/weddings/index.php?scope=mine') }}">Lihat semua undangan</a>@endif
@endif
