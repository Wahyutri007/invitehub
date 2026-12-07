<div class="uw-guests-grid">
  <section class="uw-panel"><header><h2>{{ $editGuest ? 'Edit tamu' : 'Tambahkan tamu' }}</h2><p>Setiap tamu mendapat link dengan namanya sendiri.</p></header>
    <?php $guestValue = fn($key,$default='') => $input[$key] ?? $editGuest[$key] ?? $default; ?>
    <form method="post" class="uw-form">{!! app_csrf_field() !!}<input type="hidden" name="action" value="guest"><input type="hidden" name="guest_id" value="{{ $editGuest['id'] ?? 0 }}">
      <label>Nama tamu<input name="guest_name" required maxlength="160" value="{{ $guestValue('guest_name') }}" placeholder="Bapak/Ibu ... & Keluarga"></label>
      <label>Nomor WhatsApp<input name="guest_phone" type="tel" maxlength="40" value="{{ $guestValue('guest_phone') }}" placeholder="Opsional"></label>
      <label>Kelompok<input name="guest_group" maxlength="80" value="{{ $guestValue('guest_group') }}" placeholder="Keluarga, teman, rekan kerja..."></label>
      <div class="uw-fields"><label>Diundang ke<select name="side">@foreach($sideLabels as $key => $label)<option value="{{ $key }}" @selected(($input['side'] ?? $meta['guest_sides'][(string)($editGuest['id'] ?? 0)] ?? 'both') === $key)>{{ $label }}</option>@endforeach</select></label><label>Jumlah orang<input type="number" name="max_pax" min="1" max="20" required value="{{ $guestValue('max_pax',2) }}"></label></div>
      <button class="uw-button uw-primary" type="submit">{{ $editGuest ? 'Simpan tamu' : 'Tambahkan tamu' }}</button>@if($editGuest)<a href="{{ $url('guests') }}">Batal mengedit</a>@endif
    </form>
  </section>
  <section class="uw-panel uw-guests-list"><header><h2>Daftar tamu <span class="uw-count">{{ count($guests) }}</span></h2><p>Salin link personal untuk dibagikan sendiri ke tamu. <a href="{{ base_url('dashboard/responses.php?wedding_id='.$id) }}">Lihat konfirmasi kehadiran</a></p></header>
    <form method="get" class="uw-search"><input type="hidden" name="id" value="{{ $id }}"><input type="hidden" name="tab" value="guests"><label class="uw-sr-only" for="guest-search">Cari nama / kelompok tamu</label><input type="search" id="guest-search" name="q" value="{{ $guestSearch }}" placeholder="Cari nama atau kelompok tamu"><button class="uw-button" type="submit">Cari</button></form>
    @if($wedding['status'] !== 'published')<p class="uw-note">Link tamu aktif setelah undangan diterbitkan. Gunakan “Preview” untuk memeriksa nama dan acaranya sekarang.</p>@endif
    @forelse($guests as $guest)
    <?php $side = \App\Support\InvitationWorkspace::resolveSide($meta,$guest,'both'); ?>
    <article class="uw-guest"><div><h3>{{ $guest['guest_name'] }}</h3><p>{{ $sideLabels[$side] }} · {{ $guest['max_pax'] }} orang{{ !empty($guest['guest_group']) ? ' · '.$guest['guest_group'] : '' }}</p><small>{{ $guest['guest_phone'] }}</small></div><div class="uw-guest-actions"><button class="uw-button" type="button" data-uw-copy="{{ \App\Support\InvitationWorkspace::sideUrl(public_wedding_url($wedding['slug'],$guest['personal_slug']), $side) }}">Salin link</button><a href="{{ \App\Support\InvitationWorkspace::sideUrl(preview_wedding_url($wedding['slug'],$guest['personal_slug']), $side) }}" target="_blank" rel="noopener">Preview ↗</a><a href="{{ $url('guests').'&guest='.$guest['id'] }}">Edit</a><form method="post">{!! app_csrf_field() !!}<input type="hidden" name="action" value="delete_guest"><input type="hidden" name="guest_id" value="{{ $guest['id'] }}"><button class="uw-text-danger" type="submit" data-uw-confirm="Hapus tamu ini? Link personalnya tidak akan aktif lagi.">Hapus</button></form></div></article>
    @empty<div class="uw-small-empty">{{ $guestSearch ? 'Nama tamu belum ditemukan.' : 'Belum ada tamu. Tambahkan nama pertamamu di formulir.' }}</div>@endforelse
  </section>
</div>
