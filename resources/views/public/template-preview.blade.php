<?php
$mediaContext = \App\Support\InvitationThemeMedia::forTemplate($template) + ['preview' => true];
$sampleInvitation = \App\Support\InvitationIllustrations::wedding($sampleInvitation, $mediaContext);
$blocks = \App\Support\InvitationIllustrations::blocks($blocks, $eventType ?? 'wedding', $mediaContext);
$previewImage = \App\Support\InvitationIllustrations::url('cover', $eventType ?? 'wedding', 0, $mediaContext);
$sourceDocument = \App\Support\SourceTemplatePreview::document($template);
if ($sourceDocument) {
    $sourceDocument['media_context'] = $mediaContext;
    $isBuilder = !empty($isBuilder);
    $sourceDocument = \App\Support\SourceTemplatePreview::compose($sourceDocument, $blocks, $isBuilder);
    echo view('public.source-template-preview', compact('sourceDocument', 'isBuilder'))->render();
    return;
}
public_header('Preview Template - ' . (string)$template['name'], [
    'robots' => 'noindex,nofollow',
    'allow_frame' => true,
    'description' => 'Preview template undangan dengan data sampel.',
]);
echo view('shared.invitation-visual-assets')->render();
$isBuilder = isset($isBuilder) ? (bool)$isBuilder : false;
$isThumbnail = isset($isThumbnail) ? (bool)$isThumbnail : ((string)getv('thumbnail') === '1');
$isInteractive = !$isBuilder && !$isThumbnail;
if ($eventType === 'wedding') {
    $sampleInvitation['bride_name'] = $sampleInvitation['bride_nickname'] = 'Alya';
    $sampleInvitation['groom_name'] = $sampleInvitation['groom_nickname'] = 'Raka';
    $sampleInvitation['invitation_meta'] = json_encode(['primary_name' => 'Alya', 'secondary_name' => 'Raka']);
    $invitationProfile = invitation_profile($sampleInvitation);
}
$eventLabel = (string)($typeConfig['label'] ?? 'Undangan Umum');
$eventClass = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)$eventType)) ?: 'general';
$categoryClass = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)($template['category'] ?? 'editorial'))) ?: 'editorial';
$themeClass = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)($template['theme_slug'] ?? 'classic-gold'))) ?: 'classic-gold';
$sampleDateLabel = date('d F Y', strtotime($previewDate));
$previewExperienceStyle = [];
foreach ($blocks as $previewBlock) { if (($previewBlock['type'] ?? '') === 'cover') { $previewExperienceStyle = (array)($previewBlock['style'] ?? []); break; } }
$previewExperienceJson = json_encode(normalize_builder_experience($previewExperienceStyle), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<main class="invite-page<?= $isInteractive ? ' interactive-template-preview is-preview-closed' : ' invite-embed-mode' ?> catalog-template-sample invite-type-<?= e($eventClass) ?> invite-category-<?= e($categoryClass) ?> theme-<?= e($themeClass) ?><?= $isBuilder ? ' invite-builder-mode' : '' ?><?= $isThumbnail ? ' catalog-template-thumbnail' : '' ?>"<?= $isInteractive ? ' data-interactive-preview' : '' ?> data-invite-preview-root data-builder-renderer="<?= $isBuilder ? '1' : '0' ?>" data-invite-event-type="<?= e($eventClass) ?>" data-invite-experience="<?= e((string)$previewExperienceJson) ?>" style="--invite-primary:<?= e($template['primary_color'] ?: '#b68b2d') ?>;--invite-secondary:<?= e($template['secondary_color'] ?: '#fff7e6') ?>;">
  <?php if ($isInteractive): ?>
    <audio id="inviteMusic" loop preload="none" src="<?= e(base_url('assets/audio/preview-piano.mp3')) ?>"></audio>
    <button class="music-toggle preview-music-toggle" data-music-toggle type="button" aria-label="Putar musik" aria-pressed="false">♪</button>
    <span class="preview-music-status" data-music-status role="status"></span>
  <?php endif; ?>
  <?php foreach ($blocks as $block): ?>
    <?php
      $type = (string)($block['type'] ?? 'intro');
      if (!isset($definitions[$type])) continue;
      $definition = $definitions[$type];
      $content = hydrate_template_content(array_merge($definition['content'], $block['content'] ?? []), $sampleInvitation);
      $style = array_merge($definition['style'], $block['style'] ?? []);
      $title = trim((string)($content['title'] ?? $definition['title'])) ?: (string)$definition['title'];
      $subtitle = trim((string)($content['subtitle'] ?? ''));
      $body = trim((string)($content['body'] ?? ''));
      $inlineStyle = wedding_block_inline_style($style);
      $animationClass = wedding_block_animation_class($style);
      $borderClass = wedding_block_border_classes($style);
      $renderer = (string)($definition['renderer'] ?? 'content');
      $uid = (string)($block['uid'] ?? $type);
      $decorationJson = json_encode(normalize_builder_decorations($style['decorations'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $elementLayoutJson = json_encode(normalize_builder_elements($style['elements'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $frameJson = json_encode(normalize_builder_frame($style['frame'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $openingJson = json_encode(normalize_builder_opening($style['opening'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $cinematicJson = json_encode(array_merge(
          normalize_builder_section_motion($style),
          normalize_builder_slide_transition($style)
      ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $hiddenAttribute = empty($block['visible']) ? ' hidden' : '';
    ?>

    <?php if (!empty($style['sourceComposition']) && in_array($type, ['cover', 'intro', 'couple', 'footer'], true)): ?>
      <section class="wedding-block ii-section block-type-<?= e($type) ?> <?= $type === 'cover' ? 'invite-cover' : 'invite-section' ?>" data-block-uid="<?= e($uid) ?>" data-block-type="<?= e($type) ?>" data-imported-source="<?= e($style['importedSource']) ?>" data-decoration-json="<?= e($decorationJson) ?>"<?= $hiddenAttribute ?> style="<?= e($inlineStyle) ?>">
        <?= view('shared.imported-composition', compact('style', 'type', 'content', 'subtitle', 'body', 'invitationProfile', 'isBuilder') + ['iiCover' => $previewImage, 'iiInvitation' => $sampleInvitation, 'iiDate' => $previewDate, 'iiGuestName' => 'Bapak/Ibu/Saudara/i', 'iiInteractive' => $isInteractive])->render() ?>
      </section>
      <?php continue; ?>
    <?php endif; ?>

    <?php if ($type === 'cover'): ?>
      <?php
        $coverStyle = $inlineStyle;
        $coverMedia = normalize_builder_cover_media($style);
        $coverPhoto = safe_public_url((string)($style['backgroundImage'] ?? ''), true)
            ?: (($style['backgroundFallback'] ?? '') === 'none' ? '' : $previewImage);
        $safeCover = str_replace(["'", '"', ')', '('], '', $coverPhoto);
        if (stripos($coverStyle, 'background-image:') === false) {
            $coverStyle .= ($coverStyle !== '' ? ';' : '') . "background-image:linear-gradient(180deg,rgba(0,0,0,.22),rgba(0,0,0,.68)),url('{$safeCover}');background-size:cover;background-position:{$coverMedia['backgroundPositionX']}% {$coverMedia['backgroundPositionY']}%";
        }
        $coverPhotoStyle = "background-image:url('{$safeCover}')";
      ?>
      <section class="invite-cover wedding-block block-type-cover cover-media-<?= e($coverMedia['coverMediaMode']) ?> <?= e($animationClass . $borderClass) ?>" data-block-uid="<?= e($uid) ?>" data-block-type="<?= e($type) ?>" <?= !empty($style['importedSource']) ? 'data-imported-source="'.e($style['importedSource']).'"' : '' ?> data-regional-scene="<?= e($style['regionalScene'] ?? '') ?>" data-regional-motion="<?= e($style['regionalMotion'] ?? 'cinematic') ?>" data-decoration-json="<?= e($decorationJson) ?>" data-element-layout-json="<?= e($elementLayoutJson) ?>" data-frame-json="<?= e($frameJson) ?>" data-opening-json="<?= e($openingJson) ?>" data-cinematic-json="<?= e($cinematicJson) ?>"<?= $hiddenAttribute ?> style="<?= e($coverStyle) ?>">
        <div class="invite-cover-photo" aria-hidden="true"><i style="<?= e($coverPhotoStyle) ?>"></i></div>
        <div class="invite-cover-content">
          <p data-inline-field="title"<?= $isBuilder ? ' contenteditable="true" spellcheck="false"' : '' ?>><?= e($title ?: ($typeConfig['cover_title'] ?? 'Anda Diundang')) ?></p>
          <?php if (!empty($style['mediaItems'])): ?><?= builder_media_stage_html($style, [], $isBuilder) ?><?php endif; ?>
          <?php if ($subtitle): ?><small class="block-subtitle" data-inline-field="subtitle"<?= $isBuilder ? ' contenteditable="true" spellcheck="false"' : '' ?>><?= e($subtitle) ?></small><?php endif; ?>
          <h1 data-inline-field="headline"><?= e($invitationProfile['display_names']) ?></h1>
          <span data-inline-field="date"><?= e($sampleDateLabel) ?></span>
          <div class="guest-box" data-inline-field="guest">Kepada Yth.<strong>Bapak/Ibu/Saudara/i</strong></div>
          <?php if ($isInteractive): ?>
            <button class="btn btn-light" type="button" data-open-invite data-inline-field="button_label"><?= e($content['button_label'] ?: 'Buka Undangan') ?></button>
          <?php else: ?>
            <span class="btn btn-light" data-inline-field="button_label"<?= $isBuilder ? ' contenteditable="true" spellcheck="false"' : '' ?>><?= e($content['button_label'] ?: 'Buka Undangan') ?></span>
          <?php endif; ?>
        </div>
      </section>
      <?php continue; ?>
    <?php endif; ?>

    <?php if ($type === 'footer'): ?>
      <footer class="invite-footer wedding-block block-type-footer <?= e($animationClass . $borderClass) ?>" data-block-uid="<?= e($uid) ?>" data-block-type="<?= e($type) ?>" <?= !empty($style['importedSource']) ? 'data-imported-source="'.e($style['importedSource']).'"' : '' ?> data-regional-scene="<?= e($style['regionalScene'] ?? '') ?>" data-regional-motion="<?= e($style['regionalMotion'] ?? 'cinematic') ?>" data-decoration-json="<?= e($decorationJson) ?>" data-element-layout-json="<?= e($elementLayoutJson) ?>" data-frame-json="<?= e($frameJson) ?>" data-opening-json="<?= e($openingJson) ?>" data-cinematic-json="<?= e($cinematicJson) ?>"<?= $hiddenAttribute ?> style="<?= e($inlineStyle) ?>">
        <p data-inline-field="title"<?= $isBuilder ? ' contenteditable="true" spellcheck="false"' : '' ?>><?= e($title) ?></p><?php if ($body): ?><small data-inline-field="body"<?= $isBuilder ? ' contenteditable="true" spellcheck="true"' : '' ?>><?= e($body) ?></small><?php endif; ?><strong><?= e($invitationProfile['display_names']) ?></strong>
      </footer>
      <?php continue; ?>
    <?php endif; ?>

    <section class="invite-section wedding-block block-type-<?= e($type) ?> <?= e($animationClass . $borderClass) ?>" data-block-uid="<?= e($uid) ?>" data-block-type="<?= e($type) ?>" <?= !empty($style['importedSource']) ? 'data-imported-source="'.e($style['importedSource']).'"' : '' ?> data-regional-scene="<?= e($style['regionalScene'] ?? '') ?>" data-regional-motion="<?= e($style['regionalMotion'] ?? 'cinematic') ?>" data-decoration-json="<?= e($decorationJson) ?>" data-element-layout-json="<?= e($elementLayoutJson) ?>" data-frame-json="<?= e($frameJson) ?>" data-opening-json="<?= e($openingJson) ?>" data-cinematic-json="<?= e($cinematicJson) ?>"<?= $hiddenAttribute ?> style="<?= e($inlineStyle) ?>">
      <p class="eyebrow"><?= e($definition['label'] ?? $eventLabel) ?></p>
      <h2 data-inline-field="title"<?= $isBuilder ? ' contenteditable="true" spellcheck="false"' : '' ?>><?= e($title) ?></h2>
      <?php if ($subtitle): ?><p class="block-subtitle" data-inline-field="subtitle"<?= $isBuilder ? ' contenteditable="true" spellcheck="true"' : '' ?>><?= e($subtitle) ?></p><?php endif; ?>

      <?php if ($type === 'couple'): ?>
        <div class="couple-grid invitation-profile-grid<?= $invitationProfile['secondary_name'] === '' ? ' is-single' : '' ?>">
          <article><small><?= e($invitationProfile['primary_label']) ?></small><h3><?= e($invitationProfile['primary_name']) ?></h3><p>Data profil dapat diubah oleh pengguna.</p></article>
          <?php if ($invitationProfile['secondary_name'] !== ''): ?><article><small><?= e($invitationProfile['secondary_label']) ?></small><h3><?= e($invitationProfile['secondary_name']) ?></h3><p>Data pendamping atau instansi.</p></article><?php endif; ?>
        </div>
      <?php elseif ($type === 'events'): ?>
        <div class="event-grid"><article class="event-card"><h3><?= e($eventLabel) ?></h3><strong><?= e($sampleDateLabel) ?></strong><p>09:00 - selesai</p><p>Lokasi Acara</p><small>Alamat acara akan tampil di bagian ini.</small><span class="btn btn-outline">Buka Maps</span></article></div>
      <?php elseif ($type === 'countdown'): ?>
        <div class="countdown"<?= $isInteractive ? ' data-countdown="' . e($previewDate . 'T09:00:00+07:00') . '"' : '' ?>><span><strong>60</strong><small>Hari</small></span><span><strong>08</strong><small>Jam</small></span><span><strong>24</strong><small>Menit</small></span><span><strong>16</strong><small>Detik</small></span></div>
      <?php elseif (in_array($type, ['gallery', 'photo-showcase', 'photo-collage', 'photo-carousel', 'photo-stack'], true) || $renderer === 'gallery'): ?>
        <?= $isBuilder ? builder_media_stage_html($style, [['src' => $previewImage, 'caption' => 'Contoh foto acara']], true) : \App\Support\InvitationSections::gallery(($style['mediaItems'] ?? []) ?: [['src' => $previewImage, 'caption' => 'Kenangan bersama']], $eventType, false, $mediaContext) ?>
      <?php elseif ($type === 'map'): ?>
        <div class="map-card"><strong>Lokasi Acara</strong><p>Alamat lengkap acara akan tampil di sini.</p><span class="btn btn-primary" data-inline-field="button_label"<?= $isBuilder ? ' contenteditable="true" spellcheck="false"' : '' ?>><?= e($content['button_label'] ?: 'Buka Google Maps') ?></span></div>
      <?php elseif ($type === 'rsvp'): ?>
        <form class="invite-form preview-disabled-form" onsubmit="return false;"><p class="preview-form-notice">Form contoh - tidak menyimpan data.</p><label>Nama<input type="text" value="Nama Tamu" disabled></label><label>Kehadiran<select disabled><option>Hadir</option></select></label><button class="btn btn-primary full" type="button" data-inline-field="button_label"<?= $isBuilder ? ' contenteditable="true" spellcheck="false"' : '' ?> disabled><?= e($content['button_label'] ?: 'Kirim RSVP') ?></button></form>
      <?php elseif ($type === 'save-date'): ?>
        <div class="calendar-date-card"><span><?= e(date('M', strtotime($previewDate))) ?></span><strong><?= e(date('d', strtotime($previewDate))) ?></strong><small><?= e(date('Y', strtotime($previewDate))) ?></small></div><span class="btn btn-primary">Simpan di Kalender</span>
      <?php elseif ($type === 'guest-qr'): ?>
        <div class="guest-qr-card"><div class="guest-qr-placeholder"><i></i><i></i><i></i></div><strong>Tamu Undangan</strong><small>QR check-in personal</small><span class="btn btn-primary">Download QR</span></div>
      <?php elseif ($type === 'event-video'): ?>
        <div class="invite-video-frame video-preview-placeholder"><span>Putar Video</span></div>
      <?php elseif ($type === 'gifts'): ?>
        <div class="gift-list public-gifts gift-destination-grid">
          <article class="gift-destination-card gift-type-bank"><header><span>BANK</span><strong>Bank Nusantara</strong></header><p class="gift-account-number">1234 5678 9012</p><small>Atas nama Penyelenggara Acara</small><div class="gift-card-actions"><span class="btn btn-small btn-primary">Salin Nomor</span></div></article>
          <article class="gift-destination-card gift-type-qris"><header><span>QRIS</span><strong>Hadiah Digital</strong></header><div class="guest-qr-placeholder"><i></i><i></i><i></i></div><small>Pindai kode untuk mengirim hadiah</small></article>
        </div>
        <details class="gift-confirmation-panel"><summary>Konfirmasi hadiah</summary><form class="invite-form preview-disabled-form" onsubmit="return false;"><label>Nama pengirim<input value="Nama Tamu" disabled></label><label>Jenis hadiah<select disabled><option>Transfer bank</option></select></label><button class="btn btn-primary full" type="button" disabled>Kirim Konfirmasi</button></form></details>
      <?php elseif ($type === 'comments'): ?>
        <div class="comment-list"><article><strong>Rahma & Keluarga</strong><p>Selamat atas hari istimewanya. Semoga acara berjalan lancar dan penuh kebahagiaan.</p><small>Baru saja</small></article></div>
        <form class="invite-form preview-disabled-form" onsubmit="return false;"><label>Nama<input value="Nama Tamu" disabled></label><label>Ucapan<textarea rows="3" disabled>Tulis doa dan ucapan...</textarea></label><button class="btn btn-primary full" type="button" disabled>Kirim Ucapan</button></form>
      <?php elseif ($type === 'livestream'): ?>
        <div class="invite-video-frame livestream-preview-stage"><span class="livestream-live-badge">LIVE</span><div><strong>Siaran Langsung Acara</strong><small>YouTube, Zoom, atau platform lainnya</small><span class="btn btn-light">Tonton Live</span></div></div>
      <?php elseif ($type === 'quote'): ?>
        <blockquote><?= nl2br(e($body ?: 'Pesan atau kutipan acara akan tampil di sini.')) ?></blockquote>
      <?php elseif ($type === 'story'): ?>
        <?= \App\Support\InvitationSections::story($body, $eventType, $mediaContext) ?>
      <?php elseif (in_array($renderer, ['agenda', 'badges', 'contacts'], true)): ?>
        <div class="custom-component-list">
          <?php foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line): if (trim($line) === '') continue; [$itemTitle, $itemText] = array_pad(explode('|', $line, 2), 2, ''); ?>
            <article><strong><?= e(trim($itemTitle)) ?></strong><?php if (trim($itemText) !== ''): ?><span><?= e(trim($itemText)) ?></span><?php endif; ?></article>
          <?php endforeach; ?>
        </div>
      <?php elseif ($body): ?>
        <p class="block-body" data-inline-field="body"<?= $isBuilder ? ' contenteditable="true" spellcheck="true"' : '' ?>><?= nl2br(e($body)) ?></p>
      <?php else: ?>
        <p class="block-body">Konten komponen ini dapat disesuaikan oleh pengguna.</p>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</main>
<?php public_footer(); ?>
