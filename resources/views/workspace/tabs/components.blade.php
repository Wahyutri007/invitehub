<form method="post" class="uw-form" data-uw-edit-form>
  {!! app_csrf_field() !!}<input type="hidden" name="action" value="components">
  <section class="uw-panel"><header><h2>Komponen undangan</h2><p>Edit tulisan atau hapus bagian yang tidak kamu perlukan. Matikan “Tampilkan” untuk menyembunyikannya sementara.</p></header><p class="uw-note">Nama mempelai, jadwal, foto, dan rekening diatur di tab masing-masing. Sampul pembuka tetap digunakan agar undangan dapat dibuka.</p></section>
  @foreach($blocks as $index => $block)
  @php
    $uid = $block['block_uid'];
    $content = $input['components'][$uid] ?? $block['content'];
    $visible = isset($input['components'][$uid]) ? !empty($input['components'][$uid]['visible']) : !empty($block['is_visible']);
    $type = $block['block_type'];
    $componentFields = ['title' => 'Judul', 'subtitle' => 'Subjudul', 'body' => 'Isi tulisan'];
    if (empty($block['style']['sourceTemplate'])) {
        $componentFields += ['button_label' => 'Tulisan tombol', 'button_url' => 'Link tombol'];
    } elseif ($type === 'cover') {
        $componentFields['button_label'] = 'Tulisan tombol pembuka';
    }
  @endphp
  <details class="uw-panel uw-component" @if($index === 0) open @endif><summary><span class="uw-component-number">{{ str_pad((string)($index + 1),2,'0',STR_PAD_LEFT) }}</span><span><strong>{{ $definitions[$type]['label'] ?? ucfirst($type) }}</strong><small>{{ $block['content']['title'] ?? '' }}</small></span><span aria-hidden="true">＋</span></summary>
    <div class="uw-component-fields">
      <label class="uw-checkbox"><input type="checkbox" name="components[{{ $uid }}][visible]" value="1" @checked($visible || $type === 'cover') @disabled($type === 'cover')>Tampilkan komponen</label>
      @foreach($componentFields as $field => $label)
      <label>{{ $label }}@if($field === 'body')<textarea name="components[{{ $uid }}][{{ $field }}]" rows="4" maxlength="6000">{{ $content[$field] ?? '' }}</textarea>@else<input name="components[{{ $uid }}][{{ $field }}]" value="{{ $content[$field] ?? '' }}" @if($field === 'button_url') inputmode="url" @endif maxlength="6000">@endif</label>
      @endforeach
      @if($type !== 'cover')<button class="uw-text-danger" type="submit" name="components[{{ $uid }}][remove]" value="1" data-uw-confirm="Hapus komponen ini? Isi komponen ini akan dihapus dari undangan.">Hapus komponen</button>@endif
    </div>
  </details>
  @endforeach
  <div class="uw-save-bar"><span data-uw-save-state>Desain dan hiasan template tetap terjaga.</span><button class="uw-button uw-primary" type="submit">Simpan komponen</button></div>
</form>
