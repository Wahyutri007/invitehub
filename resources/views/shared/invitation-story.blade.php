@php($narrativeStyle = \App\Support\InvitationSections::narrativeStyle($mediaContext ?? []))
<ol class="invitation-story" data-invitation-story data-narrative-theme="{{ $narrativeStyle['theme'] }}" data-narrative-variant="{{ $narrativeStyle['variant'] }}">
  @foreach($items as $index => $item)
  <li class="invitation-story-entry">
    <span class="invitation-story-marker" aria-hidden="true"></span>
    <article>
      <figure><img src="{{ $item['imageUrl'] ?? '' ?: \App\Support\InvitationIllustrations::url('story', $eventType, $index, $mediaContext ?? []) }}" alt="{{ !empty($item['imageUrl']) ? 'Foto' : 'Ilustrasi' }} {{ $item['title'] ?: 'perjalanan bersama' }}" loading="lazy" decoding="async"></figure>
      <div class="invitation-story-copy">
        @if($item['date'] !== '')<p class="invitation-story-date">{{ $item['date'] }}</p>@endif
        @if($item['title'] !== '')<h3>{{ $item['title'] }}</h3>@endif
        @if($item['description'] !== '')<p>{{ $item['description'] }}</p>@endif
      </div>
    </article>
  </li>
  @endforeach
</ol>
