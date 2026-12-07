<form method="post" class="uw-form" data-uw-edit-form>
  {!! app_csrf_field() !!}<input type="hidden" name="action" value="details">
  <section class="uw-panel"><header><h2>Isi undangan</h2><p>Nama dan sapaan ini akan muncul di desain yang kamu pilih.</p></header>
    <label>Judul undangan<input name="title" value="{{ $value('title') }}" required maxlength="180" autocomplete="off"><small>Misalnya: Pernikahan Naya & Arga</small></label>
    <div class="uw-person-columns">
      <fieldset><legend>{{ ($wedding['invitation_type'] ?? 'wedding') === 'wedding' ? 'Mempelai perempuan' : 'Nama utama' }}</legend>
        <label>Nama lengkap<input name="bride_name" value="{{ $value('bride_name') }}" required maxlength="160"></label>
        <label>Nama panggilan<input name="bride_nickname" value="{{ $value('bride_nickname') }}" maxlength="80"></label>
        <label>Orang tua / keluarga<textarea name="bride_parent" rows="3" maxlength="220">{{ $value('bride_parent') }}</textarea><small>Misalnya: Putri dari Bapak ... & Ibu ...</small></label>
      </fieldset>
      <fieldset><legend>{{ ($wedding['invitation_type'] ?? 'wedding') === 'wedding' ? 'Mempelai laki-laki' : 'Nama pendamping' }}</legend>
        <label>Nama lengkap<input name="groom_name" value="{{ $value('groom_name') }}" @if(($wedding['invitation_type'] ?? 'wedding') === 'wedding') required @endif maxlength="160"></label>
        <label>Nama panggilan<input name="groom_nickname" value="{{ $value('groom_nickname') }}" maxlength="80"></label>
        <label>Orang tua / keluarga<textarea name="groom_parent" rows="3" maxlength="220">{{ $value('groom_parent') }}</textarea><small>Misalnya: Putra dari Bapak ... & Ibu ...</small></label>
      </fieldset>
    </div>
    <p class="uw-note">Tulisan pembuka, doa, dan cerita dapat diubah melalui tab <a href="{{ $url('components') }}">Komponen</a>.</p>
  </section>
  <div class="uw-save-bar"><span data-uw-save-state>Belum ada perubahan baru</span><button class="uw-button uw-primary" type="submit">Simpan isi undangan</button></div>
</form>
