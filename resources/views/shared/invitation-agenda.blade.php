<ol data-invitation-agenda>
  @foreach($items as $item)
  <li><article>
    @if($item['time'] !== '')<p class="invitation-agenda-time">{{ $item['time'] }}</p>@endif
    <div class="invitation-agenda-copy">
      <h3 class="invitation-agenda-title">{{ $item['title'] }}</h3>
      @if($item['description'] !== '')<p class="invitation-agenda-description">{{ $item['description'] }}</p>@endif
    </div>
  </article></li>
  @endforeach
</ol>
