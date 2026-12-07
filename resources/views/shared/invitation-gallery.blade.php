<div class="invitation-gallery" data-invitation-gallery data-gallery-builder="{{ $isBuilder ? '1' : '0' }}" role="region" aria-roledescription="carousel" aria-label="Galeri kenangan">
  <div class="invitation-gallery-stage" data-gallery-stage>
    @foreach($images as $index => $image)
    <figure class="invitation-gallery-slide" data-gallery-slide data-position="{{ $index === 0 ? 'active' : ($index === 1 ? 'next' : 'hidden') }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
      <button type="button" data-gallery-open aria-label="Perbesar ilustrasi {{ $index + 1 }}" tabindex="{{ $index === 0 ? '0' : '-1' }}">
        <img src="{{ $image['image_url'] }}" alt="{{ $image['caption'] ?? 'Kenangan bersama' }}" loading="lazy" decoding="async" draggable="false">
      </button>
      @if(!empty($image['caption']))<figcaption>{{ $image['caption'] }}</figcaption>@endif
    </figure>
    @endforeach
  </div>
  @if(count($images) > 1)
  <div class="invitation-gallery-controls">
    <button type="button" data-gallery-prev aria-label="Sebelumnya"><span aria-hidden="true">&#8592;</span></button>
    <span data-gallery-status aria-live="off">1 / {{ count($images) }}</span>
    <button type="button" data-gallery-next aria-label="Berikutnya"><span aria-hidden="true">&#8594;</span></button>
    <button type="button" data-gallery-play aria-label="Jeda pergantian foto" aria-pressed="false">Jeda</button>
  </div>
  @endif
</div>
