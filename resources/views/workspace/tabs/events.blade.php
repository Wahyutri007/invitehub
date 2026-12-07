<?php $receptionMode = $input['reception_mode'] ?? $meta['reception_mode'] ?? 'together'; ?>
<form method="post" class="uw-form" data-uw-edit-form>
  {!! app_csrf_field() !!}<input type="hidden" name="action" value="events">
  <section class="uw-panel"><header><h2>Rangkaian acara</h2><p>Resepsi di tempat perempuan dan laki-laki bisa memakai tanggal serta lokasi yang berbeda.</p></header>
    <fieldset class="uw-mode"><legend>Resepsi diadakan</legend><label><input type="radio" name="reception_mode" value="together" @checked($receptionMode === 'together')><span><strong>Bersama</strong><small>Satu resepsi untuk kedua pihak.</small></span></label><label><input type="radio" name="reception_mode" value="separate" @checked($receptionMode === 'separate')><span><strong>Terpisah</strong><small>Resepsi perempuan dan laki-laki masing-masing.</small></span></label></fieldset>
    <p class="uw-note">Acara yang dinonaktifkan tidak tampil di undangan. Detail yang sudah disimpan tetap tersedia.</p>
  </section>
  @foreach(['akad' => 'Akad / pemberkatan', 'resepsi' => 'Resepsi bersama / pihak perempuan', 'lainnya' => 'Resepsi pihak laki-laki'] as $type => $label)
  @php
    $event = $input['events'][$type] ?? $eventsByType[$type] ?? [];
    $enabled = isset($input['events']) ? !empty($event['enabled']) : (isset($eventsByType[$type]) && !in_array($type, $meta['disabled_event_types'] ?? [], true));
  @endphp
  <section class="uw-panel uw-event-panel" @if($type === 'lainnya') data-uw-separate @endif>
    <header class="uw-inline-heading"><h2>{{ $label }}</h2><label class="uw-checkbox"><input type="checkbox" name="events[{{ $type }}][enabled]" value="1" @checked($enabled) data-uw-event-toggle> Tampilkan acara</label></header>
    <div class="uw-event-fields">
      <label>Nama acara<input name="events[{{ $type }}][title]" value="{{ $event['title'] ?? ($type === 'akad' ? 'Akad Nikah' : ($type === 'resepsi' ? 'Resepsi' : 'Resepsi pihak laki-laki')) }}" maxlength="120"></label>
      <div class="uw-fields"><label>Tanggal<input type="date" name="events[{{ $type }}][event_date]" value="{{ $event['event_date'] ?? '' }}"></label><label>Waktu & zona waktu<input name="events[{{ $type }}][event_time]" value="{{ $event['event_time'] ?? '' }}" placeholder="10.00–13.00 WIB" maxlength="60"></label></div>
      <label>Nama tempat<input name="events[{{ $type }}][venue]" value="{{ $event['venue'] ?? '' }}" maxlength="180" placeholder="Nama gedung atau kediaman"></label>
      <label>Alamat lengkap<textarea name="events[{{ $type }}][address]" rows="3" maxlength="3000">{{ $event['address'] ?? '' }}</textarea></label>
      <label>Link Google Maps<input type="url" name="events[{{ $type }}][map_url]" value="{{ $event['map_url'] ?? '' }}" placeholder="https://maps.google.com/..." maxlength="2000"></label>
    </div>
  </section>
  @endforeach
  <div class="uw-save-bar"><span data-uw-save-state>Link khusus kedua pihak tersedia di tab Bagikan.</span><button class="uw-button uw-primary" type="submit">Simpan acara</button></div>
</form>
