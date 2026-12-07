<!doctype html>
<html lang="id" class="source-preview-open invitation-section-frame {{ ($document['provider'] ?? '') === 'ourwedding' ? 'ow-preview' : '' }} {{ str_contains($document['body'],'ow-legacy') ? 'ow-legacy-preview' : '' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta http-equiv="Content-Security-Policy" content="default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; font-src 'self' data:; script-src 'self'; connect-src 'self'; frame-src 'none'; object-src 'none'; base-uri 'none'; form-action 'self'">
  <title>{{ default_wedding_blocks()[$type]['label'] }}</title>
  {!! $document['head'] !!}
  <link rel="stylesheet" href="{{ base_url('assets/css/invitation-sections.css?v=3') }}">
  <link rel="stylesheet" href="{{ base_url('assets/css/invitation-responsive.css?v=4') }}">
  <link rel="stylesheet" href="{{ base_url('assets/css/invitation-component-frame.css?v=1') }}">
  <script src="{{ base_url('assets/js/invitation-sections.js?v=1') }}" defer></script>
  @if($type === 'guest-qr')<script src="{{ base_url('assets/js/vendor/qrcode.min.js?v=1.0.0') }}" defer></script>@endif
  <script src="{{ base_url('assets/js/invitation-component-frame.js?v=1') }}" defer></script>
</head>
<body class="{{ $document['body_class'] ?? '' }}" data-source-provider="{{ $document['provider'] ?? 'indoinvite' }}" data-source-countdown="{{ $document['countdown'] ?? '' }}" data-section-uid="{{ $uid }}" data-section-type="{{ $type }}" data-section-preview="{{ !empty($context['isPreview']) ? '1' : '0' }}" data-section-motion="{{ $block['style']['sectionAnimation'] ?? 'original' }}">
@if(($document['provider'] ?? '') === 'ourwedding')<div data-section-canvas>{!! $document['body'] !!}</div>@else{!! $document['body'] !!}@endif
</body>
</html>
