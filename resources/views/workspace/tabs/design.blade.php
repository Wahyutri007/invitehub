@php
  $sectionDefinitions = [];
  foreach($definitions as $type => $definition) $sectionDefinitions[$type] = ['label' => \App\Support\InvitationSectionEditor::LABELS[$type] ?? $definition['label'], 'content' => $definition['content'], 'fields' => $definition['fields']];
  $itemsByKey = array_column($sectionItems, null, 'key');
@endphp
<script src="{{ base_url('assets/js/section-library.js?v=1') }}" defer></script>
<form method="post" class="uw-form uw-section-form" data-uw-edit-form data-section-editor data-wedding-id="{{ $id }}" data-preview-endpoint="{{ base_url('dashboard/weddings/section-preview.php') }}">
  {!! app_csrf_field() !!}<input type="hidden" name="action" value="section_design"><input type="hidden" name="section_revision" value="{{ $input['section_revision'] ?? \App\Support\InvitationSectionEditor::revision($blocks) }}">
  <section class="uw-panel uw-section-intro"><div><h2>Bagian undanganmu</h2><p>Ganti desain beberapa bagian, atur urutannya, dan pilih gerakannya.</p></div><button class="uw-button uw-primary" type="button" data-section-add>＋ Tambah bagian</button></section>
  <div class="uw-section-guide"><span>Susun dari atas ke bawah seperti urutan undangan.</span><span><strong data-section-count>{{ count($blocks) }}</strong> bagian</span></div>
  <div class="uw-section-list" data-section-list>
  @foreach($blocks as $index => $block)
    @include('workspace.partials.section-row', ['rowIndex' => $index])
  @endforeach
  </div>
  <div class="uw-section-removed" data-section-removed hidden><strong>Bagian yang akan dihapus</strong><div data-section-restore-list></div></div>
  <div class="uw-save-bar"><span data-uw-save-state>Isi undangan tetap tersimpan saat mengganti desain bagian.</span><button class="uw-button uw-primary" type="submit">Simpan susunan</button></div>
</form>
<template data-section-row-template>
  @include('workspace.partials.section-row', ['rowIndex' => 0, 'block' => ['block_uid' => 'new-template', 'block_type' => 'intro', 'is_visible' => true, 'content' => [], 'style' => []]])
</template>
<dialog class="uw-section-library" data-section-library aria-labelledby="section-library-title">
  <header class="uw-library-heading"><div><h2 id="section-library-title">Pilih bagian undangan</h2><p data-section-library-help>Variasi dari seluruh desain, dikelompokkan berdasarkan komponennya.</p></div><button type="button" class="uw-dialog-close" data-section-library-close aria-label="Tutup pustaka bagian">×</button></header>
  <div class="uw-library-layout">
    <nav class="uw-library-groups" aria-label="Jenis komponen">@foreach($sectionGroups as $type => $group)<button type="button" data-section-group="{{ $type }}"><span>{{ $group['label'] }}</span><small>{{ $group['count'] }}</small></button>@endforeach</nav>
    <div class="uw-library-main"><div class="uw-library-filters"><label class="uw-library-search"><span>Cari nama desain</span><input type="search" data-section-search placeholder="Contoh: taman, Jawa, minimalis" autocomplete="off"></label><label><span>Jenis acara</span><select data-section-event><option value="same">Sesuai undangan ini</option><option value="all">Semua acara</option></select></label></div><div class="uw-library-results" data-section-results></div><footer class="uw-library-pagination"><span data-section-page-label></span><div><button type="button" class="uw-button" data-section-page-prev aria-label="Halaman sebelumnya">←</button><button type="button" class="uw-button" data-section-page-next aria-label="Halaman berikutnya">→</button></div></footer></div>
  </div>
</dialog>
<dialog class="uw-section-demo" data-section-demo aria-labelledby="section-demo-title"><header class="uw-library-heading"><div><h2 id="section-demo-title">Preview bagian</h2><p>Ditampilkan dengan isi undangan yang sudah tersimpan.</p></div><button type="button" class="uw-dialog-close" data-section-demo-close aria-label="Tutup preview bagian">×</button></header><div class="uw-section-demo-stage"><iframe title="Preview bagian pilihan" data-section-demo-frame></iframe></div></dialog>
<script type="application/json" data-section-data>{!! json_encode(['items' => $sectionItems, 'definitions' => $sectionDefinitions, 'event' => $wedding['invitation_type'] ?? 'wedding'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
<p class="uw-section-announcement uw-sr-only" role="status" aria-live="polite" data-section-announcement></p>
