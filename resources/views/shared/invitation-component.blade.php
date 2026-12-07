@php
  $wedding = $context['wedding'];
  $content = hydrate_template_content(array_merge(default_wedding_blocks()[$type]['content'], $block['content'] ?? []), $wedding);
  $style = $preset['block']['style'] ?? [];
  $profile = invitation_profile($wedding);
  $events = $context['events'] ?? [];
  $gallery = $context['gallery'] ?? [];
  $caps = $context['runtimeCaps'] ?? [];
@endphp
<section class="component-section component-{{ $type }}" data-section-root style="{{ wedding_block_inline_style($style) }}">
  @if($type === 'cover')
  <img class="component-cover-image" src="{{ $wedding['cover_photo'] }}" alt="Ilustrasi undangan">
  <p>{{ $content['title'] }}</p><h1>{{ $profile['display_names'] }}</h1><p>Kepada Yth.<br><strong>{{ $context['guest']['guest_name'] ?? 'Bapak/Ibu/Saudara/i' }}</strong></p><button type="button" data-open-invite>{{ $content['button_label'] ?: 'Buka undangan' }}</button>
  @else
  @if($content['title'])<h2>{{ $content['title'] }}</h2>@endif
  @if($content['subtitle'])<p class="component-subtitle">{{ $content['subtitle'] }}</p>@endif
  @if($type === 'couple')
  <div class="component-profiles"><article><img src="{{ $wedding['bride_photo'] }}" alt="Ilustrasi profil"><h3>{{ $profile['primary_name'] }}</h3><p>{{ $wedding['bride_parent'] ?? '' }}</p></article>@if($profile['secondary_name'])<article><img src="{{ $wedding['groom_photo'] }}" alt="Ilustrasi profil"><h3>{{ $profile['secondary_name'] }}</h3><p>{{ $wedding['groom_parent'] ?? '' }}</p></article>@endif</div>
  @elseif(in_array($type,['gallery','photo-showcase','photo-carousel','photo-collage','photo-stack']))
    {!! \App\Support\InvitationSections::gallery($gallery, $wedding['invitation_type'] ?? 'wedding') !!}
    @if(!$gallery)<p>Tambahkan foto melalui Foto & musik.</p>@endif
  @elseif($type === 'story')
    {!! \App\Support\InvitationSections::story($content['body'], $wedding['invitation_type'] ?? 'wedding') !!}
  @elseif($type === 'guest-qr')
    <div class="component-qr" data-component-qr data-qr-value="{{ public_wedding_url($wedding['slug'], $context['guest']['personal_slug'] ?? null) }}"></div><p><strong>{{ $context['guest']['guest_name'] ?? 'Tamu undangan' }}</strong></p><button type="button" data-component-download-qr>Unduh QR</button>
  @elseif($type === 'schedule' && trim($content['body']) !== '')
    <div class="component-agenda">@foreach(preg_split('/\R/u',$content['body']) as $line)@php([$time,$detail]=array_pad(explode('|',$line,2),2,''))@if(trim($line) !== '')<article><strong>{{ trim($time) }}</strong><p>{{ trim($detail) }}</p></article>@endif @endforeach</div>
  @elseif(in_array($type,['events','map','schedule','save-date','countdown']))
    @foreach($events as $event)<article class="component-event"><h3>{{ $event['title'] }}</h3><p>{{ date('d M Y',strtotime($event['event_date'])) }}<br>{{ $event['event_time'] }}</p><p><strong>{{ $event['venue'] }}</strong><br>{{ $event['address'] ?? '' }}</p>@if($map=safe_public_url($event['map_url'] ?? '',true))<a class="component-button" href="{{ $map }}" target="_blank" rel="noopener">Buka lokasi</a>@endif</article>@endforeach
    @if($type === 'countdown' && $events)<div class="component-countdown" data-component-countdown="{{ \App\Support\InvitationWorkspace::eventStart($events[0])->toIso8601String() }}"></div>@endif
    @if($type === 'save-date' && $events)<button type="button" data-component-calendar data-calendar-start="{{ \App\Support\InvitationWorkspace::eventStart($events[0])->toIso8601String() }}" data-calendar-title="{{ $wedding['title'] }}" data-calendar-location="{{ $events[0]['venue'].' '.($events[0]['address'] ?? '') }}">{{ $content['button_label'] ?: 'Simpan tanggal' }}</button>@endif
  @elseif($type === 'gifts')
    @if(!empty($caps['gift']))@foreach($context['gifts'] ?? [] as $gift)<article class="component-event"><h3>{{ $gift['bank_name'] }}</h3><p><span>{{ $gift['account_number'] }}</span><br>{{ $gift['account_name'] }}</p><button type="button" data-component-copy="{{ $gift['account_number'] }}">Salin rekening</button></article>@endforeach @endif
  @elseif(in_array($type,['rsvp','comments']))
    <form class="component-form" method="post" action="{{ base_url($type === 'rsvp' ? 'api/rsvp.php' : 'api/comment.php') }}" target="_top" data-component-form>
      {!! app_csrf_field() !!}<input type="hidden" name="wedding_id" value="{{ $wedding['id'] ?? '' }}"><input type="hidden" name="guest_id" value="{{ $context['guest']['id'] ?? '' }}"><input type="hidden" name="guest_token" value="{{ $context['guest']['personal_slug'] ?? '' }}">
      <label>Nama<input name="guest_name" value="{{ $context['guest']['guest_name'] ?? '' }}" required></label>
      @if($type === 'rsvp')<label>Kehadiran<select name="attendance"><option value="hadir">Hadir</option><option value="tidak_hadir">Tidak hadir</option><option value="ragu">Masih ragu</option></select></label><label>Jumlah tamu<input name="pax" type="number" min="1" max="20" value="1" required></label>@else<label>Ucapan<textarea name="comment" rows="3" maxlength="1500" required></textarea></label>@endif
      <button type="submit">{{ $content['button_label'] ?: 'Kirim' }}</button><p data-component-notice role="status" hidden></p>
    </form>
  @else
    @if(in_array(default_wedding_blocks()[$type]['renderer'] ?? '',['agenda','contacts','badges']))<div class="component-agenda">@foreach(preg_split('/\R/u',$content['body']) as $line)@php([$itemTitle,$itemText]=array_pad(explode('|',$line,2),2,''))@if(trim($line) !== '')<article><strong>{{ trim($itemTitle) }}</strong><p>{{ trim($itemText) }}</p></article>@endif @endforeach</div>@elseif($content['body'])<div class="component-copy">{!! nl2br(e($content['body'])) !!}</div>@endif
    @if($url=safe_public_url($content['button_url'] ?? '',true))<a class="component-button" href="{{ $url }}" target="_blank" rel="noopener">{{ $content['button_label'] ?: 'Selengkapnya' }}</a>@endif
  @endif
  @endif
</section>
