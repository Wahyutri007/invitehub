@php($sourceDocument = \App\Support\InvitationSections::source($sourceDocument, !empty($isBuilder)))
@php($sourceDocument = \App\Support\InvitationDocumentAssets::localize($sourceDocument))
<!doctype html>
<html lang="id" class="{{ !empty($isBuilder) ? 'source-preview-builder' : 'source-preview-closed' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="{{ !empty($isPreview) || !empty($isBuilder) ? 'noindex,nofollow' : ($socialMeta['robots'] ?? 'noindex,nofollow') }}">
  @if(!empty($socialMeta))
  <meta name="description" content="{{ $socialMeta['description'] ?? '' }}">
  <meta property="og:locale" content="id_ID">
  <meta property="og:type" content="{{ $socialMeta['og_type'] ?? 'website' }}">
  <meta property="og:title" content="{{ $socialMeta['og_title'] ?? $sourceDocument['title'] }}">
  <meta property="og:description" content="{{ $socialMeta['og_description'] ?? $socialMeta['description'] ?? '' }}">
  @if($canonical = safe_public_url((string)($socialMeta['canonical'] ?? ''), true))
  <link rel="canonical" href="{{ $canonical }}">
  <meta property="og:url" content="{{ $canonical }}">
  @endif
  @if($shareImage = safe_public_url((string)($socialMeta['image'] ?? ''), true))
  <meta property="og:image" content="{{ $shareImage }}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="{{ $shareImage }}">
  @endif
  @endif
  <meta http-equiv="Content-Security-Policy" content="default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; font-src 'self' data:; media-src 'self' https:; script-src 'self'; connect-src 'self'; frame-src 'self' about:; object-src 'none'; base-uri 'none'; form-action 'self'">
  <title>{{ $sourceDocument['title'] }}</title>
  {!! $sourceDocument['head'] !!}
  <link rel="stylesheet" href="{{ base_url('assets/css/'.(($sourceDocument['provider'] ?? '') === 'akaddigitech' ? 'akaddigitech-preview' : 'source-template-preview').'.css') }}">
  <link rel="stylesheet" href="{{ base_url('assets/css/invitation-responsive.css?v=4') }}">
  @foreach($sourceDocument['vendor_scripts'] ?? [] as $vendorScript)
  <script src="{{ $vendorScript }}" defer></script>
  @endforeach
  <script src="{{ base_url('assets/js/'.(($sourceDocument['provider'] ?? '') === 'akaddigitech' ? 'akaddigitech-preview' : 'source-template-preview').'.js') }}" defer></script>
  <script src="{{ base_url('assets/js/invitation-responsive.js?v=2') }}" defer></script>
  <link rel="stylesheet" href="{{ base_url('assets/css/invitation-component-runtime.css?v=1') }}">
  <script src="{{ base_url('assets/js/invitation-component-runtime.js?v=1') }}" defer></script>
</head>
<body class="{{ $sourceDocument['body_class'] ?? '' }}" data-source-provider="{{ $sourceDocument['provider'] ?? 'indoinvite' }}" data-source-personalized="{{ !empty($sourceDocument['personalized']) ? '1' : '0' }}" data-source-template="{{ $sourceDocument['source_id'] }}" data-source-countdown="{{ $sourceDocument['countdown'] ?? '' }}" data-source-builder="{{ !empty($isBuilder) ? '1' : '0' }}">
{!! $sourceDocument['body'] !!}
<div class="source-preview-notice" role="status" hidden></div>
<dialog class="source-gallery-dialog"><button type="button" aria-label="Tutup foto">&times;</button><img alt="Foto galeri"></dialog>
</body>
</html>
