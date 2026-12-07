<?php dashboard_header('Undangan saya', 'uw-editor-page'); ?>
<link rel="stylesheet" href="{{ base_url('assets/css/user-section-editor.css?v=1') }}">
<script src="{{ base_url('assets/js/user-section-editor.js?v=1') }}" defer></script>
@php
  $value = fn ($key, $default = '') => $input[$key] ?? $wedding[$key] ?? $default;
  $url = fn ($section) => base_url('dashboard/weddings/edit.php?id='.$id.'&tab='.$section);
  $sideLabels = \App\Support\InvitationWorkspace::SIDES;
@endphp
@if(is_super_admin($user))<?php render_admin_assist_notice($wedding, $user); ?>@endif
<a class="uw-back" href="{{ base_url('dashboard/index.php') }}">← Undangan saya</a>
<section class="uw-page-heading uw-editor-heading"><div><div class="uw-title-meta"><span class="uw-status {{ $wedding['status'] === 'published' ? 'is-live' : '' }}">{{ $wedding['status'] === 'published' ? 'Sudah terbit' : 'Draf' }}</span><span>{{ $template['name'] ?? $wedding['theme_name'] ?? 'Desain pilihanmu' }}</span></div><h1>{{ $wedding['title'] }}</h1><p>Atur isi undanganmu. Desain yang kamu pilih tetap terjaga.</p></div><div class="uw-heading-actions"><a class="uw-button" href="{{ base_url('dashboard/templates.php?wedding_id='.$id) }}">Ganti desain</a><a class="uw-button uw-primary" href="{{ $previewUrl }}" target="_blank" rel="noopener">Lihat hasil ↗</a></div></section>
<nav class="uw-tabs" aria-label="Bagian undangan">@foreach($tabs as $key => $label)<a href="{{ $url($key) }}" @if($key === $tab) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
@unless(in_array($tab, ['guests','share']))<button class="uw-button uw-mobile-preview" type="button" data-uw-preview-open>Preview undangan</button>@endunless
@if($errors)<div class="uw-alert uw-alert-error" role="alert"><strong>Perubahan belum disimpan.</strong><ul>@foreach($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="uw-editor-grid {{ in_array($tab, ['guests','share']) ? 'uw-editor-wide' : '' }}">
  <div class="uw-editor-content">
    @include('workspace.tabs.'.$tab)
  </div>
  @unless(in_array($tab, ['guests','share']))
  @include('shared.workspace-preview')
  @endunless
</div>
<?php dashboard_footer(); ?>
