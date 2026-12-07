<?php
$sourceDocument = \App\Support\SourceTemplatePreview::fromBlocks($blocks);
$mediaContext = $sourceDocument ? \App\Support\InvitationThemeMedia::forDocument($sourceDocument) : [];
if ($mediaContext !== []) $mediaContext['preview'] = false;
foreach (['cover_photo','bride_photo','groom_photo','social_image'] as $field) $wedding[$field] = \App\Support\InvitationDocumentAssets::rebase((string)($wedding[$field] ?? ''));
foreach ($gallery as &$image) $image['image_url'] = \App\Support\InvitationDocumentAssets::rebase((string)($image['image_url'] ?? ''));
unset($image);
$wedding = \App\Support\InvitationIllustrations::wedding($wedding, $mediaContext);
$cover = $wedding['cover_photo'];
$socialMeta['image'] = safe_public_url((string) ($wedding['social_image'] ?? ''), true) ?: $wedding['cover_photo'];
$gallery = \App\Support\InvitationIllustrations::media($gallery, $wedding['invitation_type'] ?? 'wedding', $mediaContext);
$blocks = \App\Support\InvitationIllustrations::blocks($blocks, $wedding['invitation_type'] ?? 'wedding', $mediaContext);
if ($sourceDocument) {
    $sourceDocument = \App\Support\SourceTemplatePreview::compose($sourceDocument, $blocks, $isBuilder);
    $sourceDocument = \App\Support\SourceTemplatePreview::personalize($sourceDocument, compact('wedding','guest','events','gallery','gifts','comments','runtimeCaps','isPreview','blocks') + ['guestRsvp' => $guestRsvp ?? null]);
    $sourceDocument = \App\Support\InvitationSectionComposer::apply($sourceDocument, $blocks, compact('wedding','guest','events','gallery','gifts','comments','runtimeCaps','isPreview','blocks') + ['guestRsvp' => $guestRsvp ?? null]);
    echo view('public.source-template-preview', compact('sourceDocument','isBuilder','isPreview') + ['socialMeta' => $socialMeta ?? null])->render();
    return;
}
public_header((string)$socialMeta['og_title'], $socialMeta);
echo view('shared.invitation-visual-assets')->render();
$experienceStyle = [];
foreach ($blocks as $experienceBlock) { if (($experienceBlock['block_type'] ?? '') === 'cover') { $experienceStyle = (array)($experienceBlock['style'] ?? []); break; } }
$experienceJson = json_encode(normalize_builder_experience($experienceStyle), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$eventClass = preg_replace('/[^a-z0-9_-]/', '', strtolower(normalize_invitation_type((string)($wedding['invitation_type'] ?? 'general')))) ?: 'general';
?>
<main class="invite-page invite-type-<?= e($eventClass) ?><?= $isEmbed ? ' invite-embed-mode' : '' ?><?= $isBuilder ? ' invite-builder-mode' : '' ?> theme-<?= e($wedding['theme_slug'] ?? 'classic-gold') ?>" data-invite-preview-root data-builder-renderer="<?= $isBuilder ? '1' : '0' ?>" data-invite-event-type="<?= e($eventClass) ?>" data-invite-experience="<?= e((string)$experienceJson) ?>" style="--invite-primary: <?= e($wedding['primary_color'] ?? '#b68b2d') ?>; --invite-secondary: <?= e($wedding['secondary_color'] ?? '#fff7e6') ?>;">
  <?php if ($isPreview && !$isEmbed): ?>
    <aside class="preview-mode-bar">
      <div><strong>Mode Preview</strong><span>Status undangan: <?= e(ucfirst((string)$wedding['status'])) ?>. Tampilan ini hanya bisa dibuka oleh pemilik atau Super Admin.</span></div>
      <div class="preview-mode-actions">
        <a class="btn btn-small btn-light" href="<?= e(base_url('dashboard/weddings/edit.php?id=' . $wedding['id'])) ?>">Kembali Edit</a>
        <?php if ($wedding['status'] === 'published'): ?><a class="btn btn-small btn-light" href="<?= e(public_wedding_url($wedding['slug'], $guest['personal_slug'] ?? null)) ?>">Buka Publik</a><?php endif; ?>
      </div>
    </aside>
  <?php endif; ?>

  <?php $safeMusicUrl = $runtimeCaps['music'] ? safe_public_url((string)$wedding['music_url'], true) : ''; ?>
  <?php if ($safeMusicUrl !== ''): ?>
    <audio id="inviteMusic" loop><source src="<?= e($safeMusicUrl) ?>"></audio>
    <button class="music-toggle" data-music-toggle type="button" aria-label="Putar atau hentikan musik">♪</button>
  <?php endif; ?>

  <?php foreach ($blocks as $block): ?>
    <?php
      $type = (string)$block['block_type'];
      if (!isset($definitions[$type])) continue;
      $definition = $definitions[$type];
      $content = array_merge($definition['content'], $block['content'] ?? []);
      $style = array_merge($definition['style'], $block['style'] ?? []);
      $visible = !empty($block['is_visible']);
      $hidden = !$visible ? ' hidden' : '';
      $uid = (string)$block['block_uid'];
      $baseStyle = wedding_block_inline_style($style);
      $animationClass = wedding_block_animation_class($style);
      $borderClass = wedding_block_border_classes($style);
      $renderer = (string)($definition['renderer'] ?? 'content');
      $decorationJson = json_encode(normalize_builder_decorations($style['decorations'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $elementLayoutJson = json_encode(normalize_builder_elements($style['elements'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $frameJson = json_encode(normalize_builder_frame($style['frame'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $openingJson = json_encode(normalize_builder_opening($style['opening'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $cinematicJson = json_encode(array_merge(
          normalize_builder_section_motion($style),
          normalize_builder_slide_transition($style)
      ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $regionalAttrs = ' data-regional-scene="' . e($style['regionalScene'] ?? '') . '" data-regional-motion="' . e($style['regionalMotion'] ?? 'cinematic') . '"';
      $commonAttrs = $regionalAttrs . ' data-block-uid="' . e($uid) . '" data-block-type="' . e($type) . '" data-section-key="' . e($type) . '" data-decoration-json="' . e($decorationJson) . '" data-element-layout-json="' . e($elementLayoutJson) . '" data-frame-json="' . e($frameJson) . '" data-opening-json="' . e($openingJson) . '" data-cinematic-json="' . e($cinematicJson) . '"' . $hidden;
      $commonAttrs .= \App\Support\InvitationSectionComposer::attributes($block);
      if (!empty($style['importedSource'])) $commonAttrs .= ' data-imported-source="'.e($style['importedSource']).'"';
      $commonStyle = $baseStyle !== '' ? ' style="' . e($baseStyle) . '"' : '';
      $title = trim((string)($content['title'] ?? $definition['title'])) ?: $definition['title'];
      $subtitle = trim((string)($content['subtitle'] ?? ''));
      $body = trim((string)($content['body'] ?? ''));
    ?>

    <?php if (!empty($style['sectionPreset'])): ?>
      <?php
        try { $sectionCatalog ??= \App\Support\InvitationSectionCatalog::load(); $sectionPreset = $sectionCatalog->resolve($style['sectionPreset']); }
        catch (\Illuminate\Validation\ValidationException) { $sectionPreset = null; }
      ?>
      <?php if ($sectionPreset): ?>
      <section<?= $type === 'cover' ? '' : $inviteContentId($firstContent, $visible) ?> class="wedding-block invitation-section-slot block-type-<?= e($type) ?>"<?= $commonAttrs ?>>
        <?= \App\Support\InvitationSectionComposer::embed($sectionPreset, $block, compact('wedding','guest','events','gallery','gifts','comments','runtimeCaps','isPreview')) ?>
      </section>
      <?php continue; endif; ?>
    <?php endif; ?>

    <?php if (!empty($style['sourceComposition']) && in_array($type, ['cover', 'intro', 'couple', 'footer'], true)): ?>
      <section<?= $type === 'cover' ? '' : $inviteContentId($firstContent, $visible) ?> class="wedding-block ii-section block-type-<?= e($type) ?> <?= $type === 'cover' ? 'invite-cover' : 'invite-section' ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <?= view('shared.imported-composition', compact('style', 'type', 'content', 'subtitle', 'body', 'invitationProfile', 'isBuilder') + ['iiCover' => $cover, 'iiInvitation' => $wedding, 'iiDate' => $mainDate, 'iiGuestName' => $guest['guest_name'] ?? 'Bapak/Ibu/Saudara/i', 'iiInteractive' => !$isBuilder && !$isEmbed])->render() ?>
      </section>
      <?php continue; ?>
    <?php endif; ?>

    <?php if ($type === 'cover'): ?>
      <?php
        $coverStyle = $baseStyle;
        $coverMedia = normalize_builder_cover_media($style);
        $coverPhoto = safe_public_url((string)($style['backgroundImage'] ?? ''), true)
            ?: (($style['backgroundFallback'] ?? '') === 'none' ? '' : $cover);
        $coverSafe = str_replace(["'", '"', ')', '('], '', $coverPhoto);
        if (stripos($coverStyle, 'background-image:') === false) {
            $coverStyle .= ($coverStyle ? ';' : '') . "background-image:linear-gradient(180deg,rgba(0,0,0,.25),rgba(0,0,0,.72)),url('{$coverSafe}');background-size:cover;background-position:{$coverMedia['backgroundPositionX']}% {$coverMedia['backgroundPositionY']}%";
        }
        $coverPhotoStyle = "background-image:url('{$coverSafe}')";
      ?>
      <section class="invite-cover wedding-block block-type-cover cover-media-<?= e($coverMedia['coverMediaMode']) ?> <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?> style="<?= e($coverStyle) ?>">
        <div class="invite-cover-photo" aria-hidden="true"><i style="<?= e($coverPhotoStyle) ?>"></i></div>
        <div class="invite-cover-content">
          <p data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></p>
          <?php if (!empty($style['mediaItems'])): ?><?= builder_media_stage_html($style, [], $isBuilder) ?><?php endif; ?>
          <?php if ($subtitle): ?><small class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></small><?php endif; ?>
          <h1 data-inline-field="headline"><?= e($invitationProfile['display_names']) ?></h1>
          <span data-inline-field="date"><?= e(date('d F Y', strtotime($mainDate))) ?></span>
          <div class="guest-box" data-inline-field="guest">Kepada Yth.<strong><?= e($guest['guest_name'] ?? 'Bapak/Ibu/Saudara/i') ?></strong></div>
          <a class="btn btn-light" href="#content" data-open-invite<?= $builderEditableAttr($isBuilder, 'button_label') ?>><?= e($content['button_label'] ?: 'Buka Undangan') ?></a>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'intro'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-intro <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="script" data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></p>
        <?php if ($subtitle): ?><h2 class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></h2><?php endif; ?>
        <?php if ($body): ?><p class="block-body"<?= $builderEditableAttr($isBuilder, 'body') ?>><?= nl2br(e($body)) ?></p><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($type === 'adab'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-adab <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <div class="adab-card">
          <span class="adab-symbol" aria-hidden="true">۞</span>
          <p class="eyebrow">Catatan Acara</p>
          <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
          <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
          <?php if ($body): ?><p class="block-body"<?= $builderEditableAttr($isBuilder, 'body') ?>><?= nl2br(e($body)) ?></p><?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'couple'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-couple <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow"><?= e($invitationProfile['label']) ?></p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <div class="couple-grid invitation-profile-grid<?= $invitationProfile['secondary_name'] === '' ? ' is-single' : '' ?>">
          <article><small><?= e($invitationProfile['primary_label']) ?></small><h3><?= e($invitationProfile['primary_name']) ?></h3><p><?= e($wedding['bride_parent']) ?></p></article>
          <?php if ($invitationProfile['secondary_name'] !== ''): ?><article><small><?= e($invitationProfile['secondary_label']) ?></small><h3><?= e($invitationProfile['secondary_name']) ?></h3><p><?= e($wedding['groom_parent']) ?></p></article><?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'quote'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-quote <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Quote</p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <blockquote<?= $builderEditableAttr($isBuilder, 'body') ?>><?= nl2br(e($body ?: ($wedding['quote'] ?: 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup.'))) ?></blockquote>
      </section>
    <?php endif; ?>

    <?php if ($type === 'countdown'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block countdown-section block-type-countdown <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Countdown</p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <div class="countdown" data-countdown="<?= e($mainDate . 'T00:00:00') ?>"><span><strong>0</strong><small>Hari</small></span><span><strong>0</strong><small>Jam</small></span><span><strong>0</strong><small>Menit</small></span><span><strong>0</strong><small>Detik</small></span></div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'events'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block event-section block-type-events <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Detail Acara</p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <?php if ($events): ?>
          <div class="event-grid">
            <?php foreach ($events as $ev): ?>
              <article class="event-card">
                <h3><?= e($ev['title']) ?></h3>
                <strong><?= e(date('d F Y', strtotime($ev['event_date']))) ?></strong>
                <p><?= e($ev['event_time']) ?></p><p><?= e($ev['venue']) ?></p><small><?= nl2br(e($ev['address'])) ?></small>
                <?php $safeEventMap = safe_public_url((string)$ev['map_url'], true); if ($safeEventMap): ?><a class="btn btn-outline" target="_blank" rel="noopener noreferrer" href="<?= e($safeEventMap) ?>">Buka Maps</a><?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php elseif ($isPreview): ?><div class="builder-placeholder">Detail acara belum diisi. Lengkapi pada panel Data Acara.</div><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($type === 'save-date'): ?>
      <?php
        $calendarEvent = $events[0] ?? [];
        $calendarDate = (string)($calendarEvent['event_date'] ?? $mainDate);
        $calendarStart = date('Ymd', strtotime($calendarDate));
        $calendarEnd = date('Ymd', strtotime($calendarDate . ' +1 day'));
        $calendarLocation = trim((string)(($calendarEvent['venue'] ?? '') . ' ' . ($calendarEvent['address'] ?? '')));
        $calendarDetails = $subtitle ?: ('Undangan ' . $wedding['title']);
        $googleCalendarUrl = 'https://calendar.google.com/calendar/render?' . http_build_query(['action' => 'TEMPLATE', 'text' => $wedding['title'], 'dates' => $calendarStart . '/' . $calendarEnd, 'details' => $calendarDetails, 'location' => $calendarLocation]);
      ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block calendar-section block-type-save-date <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Save The Date</p><h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <div class="calendar-date-card"><span><?= e(date('M', strtotime($calendarDate))) ?></span><strong><?= e(date('d', strtotime($calendarDate))) ?></strong><small><?= e(date('Y', strtotime($calendarDate))) ?></small></div>
        <div class="calendar-actions"><a class="btn btn-primary" target="_blank" rel="noopener" href="<?= e($googleCalendarUrl) ?>">Google Calendar</a><button class="btn btn-outline" type="button" data-download-calendar data-calendar-title="<?= e($wedding['title']) ?>" data-calendar-date="<?= e($calendarDate) ?>" data-calendar-location="<?= e($calendarLocation) ?>" data-calendar-description="<?= e($calendarDetails) ?>"><?= e($content['button_label'] ?: 'Simpan di Kalender') ?></button></div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'guest-qr'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block guest-qr-section block-type-guest-qr <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Guest Pass</p><h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <div class="guest-qr-card"><div data-invite-qr data-qr-value="<?= e($publicShareUrl) ?>"></div><strong><?= e($guest['guest_name'] ?? 'Tamu Undangan') ?></strong><small><?= e($guest['personal_slug'] ?? $wedding['slug']) ?></small><?php if ($body): ?><p<?= $builderEditableAttr($isBuilder, 'body') ?>><?= e($body) ?></p><?php endif; ?><button class="btn btn-primary" type="button" data-download-qr><?= e($content['button_label'] ?: 'Download QR') ?></button></div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'event-video'): ?>
      <?php $videoUrl = safe_public_url((string)($content['button_url'] ?? ''), true); $videoEmbed = invitation_video_embed_url($videoUrl); ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block video-section block-type-event-video <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Video</p><h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <?php if ($videoEmbed): ?><div class="invite-video-frame"><iframe src="<?= e($videoEmbed) ?>" title="<?= e($title) ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div><?php elseif ($videoUrl): ?><a class="video-link-card btn btn-primary" target="_blank" rel="noopener" href="<?= e($videoUrl) ?>"><?= e($content['button_label'] ?: 'Putar Video') ?></a><?php elseif ($isPreview): ?><div class="builder-placeholder">Masukkan URL YouTube atau Vimeo melalui inspector.</div><?php endif; ?>
        <?php if ($body): ?><p class="block-body"<?= $builderEditableAttr($isBuilder, 'body') ?>><?= nl2br(e($body)) ?></p><?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if (in_array($type, ['gallery', 'photo-showcase', 'photo-collage', 'photo-carousel', 'photo-stack'], true) || $renderer === 'gallery'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-<?= e($type) ?> <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow"><?= e($definition['label'] ?? 'Galeri') ?></p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <?= $isBuilder ? builder_media_stage_html($style, $type === 'gallery' ? $gallery : [], true) : \App\Support\InvitationSections::gallery(($style['mediaItems'] ?? []) ?: ($type === 'gallery' ? $gallery : []), $wedding['invitation_type'] ?? 'wedding', false, $mediaContext) ?>
      </section>
    <?php endif; ?>

    <?php if ($type === 'story'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-story <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Cerita</p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <?= \App\Support\InvitationSections::story($body, $wedding['invitation_type'] ?? 'wedding', $mediaContext) ?>
      </section>
    <?php endif; ?>

    <?php if ($type === 'map'): ?>
      <?php $firstEvent = $events[0] ?? []; $mapUrl = trim((string)($content['button_url'] ?: ($content['map_url'] ?? '') ?: ($firstEvent['map_url'] ?? ''))); ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-map <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Location</p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <div class="map-card"><strong><?= e($firstEvent['venue'] ?? 'Lokasi Acara') ?></strong><p><?= nl2br(e($firstEvent['address'] ?? 'Alamat acara akan tampil di sini.')) ?></p><?php $safeMapUrl = safe_public_url((string)$mapUrl, true); if ($safeMapUrl): ?><a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="<?= e($safeMapUrl) ?>"<?= $builderEditableAttr($isBuilder, 'button_label') ?>><?= e($content['button_label'] ?: 'Buka Google Maps') ?></a><?php endif; ?></div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'rsvp'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block rsvp-section block-type-rsvp <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">RSVP</p><h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <form id="rsvp-done" method="post" action="<?= $isPreview ? '#' : e(base_url('api/rsvp.php')) ?>" class="invite-form<?= $isPreview ? ' preview-disabled-form' : '' ?>" <?= $isPreview ? 'onsubmit="return false;"' : '' ?>>
          <?php if ($isPreview): ?><p class="preview-form-notice">RSVP dinonaktifkan dalam mode preview.</p><?php endif; ?>
          <?php if (!$isPreview && getv('rsvp') === 'success'): ?><p class="public-form-success">✓ Konfirmasi kehadiran berhasil disimpan. Anda masih dapat memperbaruinya kembali.</p><?php endif; ?>
          <?php if ($guestRsvp): ?><p class="rsvp-existing-note">Konfirmasi terakhir: <strong><?= e(str_replace('_', ' ', ucwords($guestRsvp['attendance'], '_'))) ?></strong> • <?= e($guestRsvp['pax']) ?> pax.</p><?php endif; ?>
          <?= app_csrf_field() ?><input type="hidden" name="wedding_id" value="<?= e($wedding['id']) ?>"><input type="hidden" name="guest_id" value="<?= e($guest['id'] ?? '') ?>"><input type="hidden" name="guest_token" value="<?= e($guest['personal_slug'] ?? '') ?>">
          <label>Nama<input type="text" name="guest_name" value="<?= e($guest['guest_name'] ?? ($guestRsvp['guest_name'] ?? '')) ?>" <?= $guest ? 'readonly' : '' ?> required></label>
          <label>Kehadiran<select name="attendance"><option value="hadir" <?= ($guestRsvp['attendance'] ?? '')==='hadir'?'selected':'' ?>>Hadir</option><option value="tidak_hadir" <?= ($guestRsvp['attendance'] ?? '')==='tidak_hadir'?'selected':'' ?>>Tidak Hadir</option><option value="ragu" <?= ($guestRsvp['attendance'] ?? '')==='ragu'?'selected':'' ?>>Masih Ragu</option></select></label>
          <label>Jumlah Tamu<input type="number" name="pax" min="1" max="<?= e($guest['max_pax'] ?? 10) ?>" value="<?= e(max(1, (int)($guestRsvp['pax'] ?? 1))) ?>"><small>Maksimal <?= e($guest['max_pax'] ?? 10) ?> orang.</small></label>
          <label>Pesan<textarea name="message" rows="3" placeholder="Pesan singkat..."><?= e($guestRsvp['message'] ?? '') ?></textarea></label><button class="btn btn-primary full" type="submit"<?= $builderEditableAttr($isBuilder, 'button_label') ?> <?= $isPreview ? 'disabled' : '' ?>><?= e($guestRsvp ? 'Perbarui RSVP' : ($content['button_label'] ?: 'Kirim RSVP')) ?></button>
        </form>
      </section>
    <?php endif; ?>

    <?php if ($type === 'gifts'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block gift-section block-type-gifts <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Gift & Hadiah</p><h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <?php if (!$isPreview && getv('gift') === 'success'): ?><p class="public-form-success">Konfirmasi hadiah berhasil dikirim. Terima kasih atas perhatian baik Anda.</p><?php endif; ?>
        <?php if ($gifts): ?>
          <div class="gift-list public-gifts gift-destination-grid">
            <?php foreach ($gifts as $gift): ?><?php $giftType = (string)($gift['gift_type'] ?? 'bank'); ?>
              <article class="gift-destination-card gift-type-<?= e($giftType) ?>">
                <header><span><?= e(strtoupper($giftType)) ?></span><strong><?= e($gift['bank_name']) ?></strong></header>
                <?php if (!empty($gift['qr_image'])): ?><img class="gift-qr-image" src="<?= e($gift['qr_image']) ?>" alt="QR <?= e($gift['bank_name']) ?>" loading="lazy"><?php endif; ?>
                <?php if (($gift['account_number'] ?? '-') !== '-'): ?><p class="gift-account-number"><?= e($gift['account_number']) ?></p><?php endif; ?>
                <?php if (($gift['account_name'] ?? '-') !== '-'): ?><small>Atas nama <?= e($gift['account_name']) ?></small><?php endif; ?>
                <?php if (!empty($gift['delivery_address'])): ?><address><?= nl2br(e($gift['delivery_address'])) ?></address><?php endif; ?>
                <?php if (!empty($gift['instructions'])): ?><p class="gift-instructions"><?= nl2br(e($gift['instructions'])) ?></p><?php endif; ?>
                <div class="gift-card-actions">
                  <?php if (($gift['account_number'] ?? '-') !== '-'): ?><button class="btn btn-small btn-primary" type="button" data-copy-text="<?= e($gift['account_number']) ?>">Salin Nomor</button><?php endif; ?>
                  <?php if (!empty($gift['delivery_address'])): ?><button class="btn btn-small btn-outline" type="button" data-copy-text="<?= e($gift['delivery_address']) ?>">Salin Alamat</button><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <details class="gift-confirmation-panel" id="gifts-confirmation" data-gift-confirmation-panel>
            <summary>Konfirmasi hadiah</summary>
            <form method="post" action="<?= $isPreview ? '#' : e(base_url('api/gift-confirmation.php')) ?>" class="invite-form gift-confirmation-form<?= $isPreview ? ' preview-disabled-form' : '' ?>" <?= $isPreview ? 'onsubmit="return false;"' : '' ?>>
              <?php if ($isPreview): ?><p class="preview-form-notice">Pengiriman konfirmasi dinonaktifkan dalam mode preview.</p><?php endif; ?>
              <?= app_csrf_field() ?><input type="hidden" name="wedding_id" value="<?= e($wedding['id']) ?>"><input type="hidden" name="guest_id" value="<?= e($guest['id'] ?? '') ?>"><input type="hidden" name="guest_token" value="<?= e($guest['personal_slug'] ?? '') ?>">
              <label>Nama pengirim<input type="text" name="guest_name" value="<?= e($guest['guest_name'] ?? '') ?>" <?= $guest ? 'readonly' : '' ?> required></label>
              <label>Jenis konfirmasi<select name="confirmation_type" data-gift-confirmation-type><option value="transfer">Transfer bank</option><option value="ewallet">E-wallet</option><option value="qris">QRIS</option><option value="physical">Hadiah fisik</option></select></label>
              <label>Tujuan<select name="wedding_gift_id"><option value="">Pilih tujuan</option><?php foreach ($gifts as $gift): ?><option value="<?= e($gift['id']) ?>"><?= e($gift['bank_name']) ?><?= ($gift['account_number'] ?? '-') !== '-' ? ' - ' . e($gift['account_number']) : '' ?></option><?php endforeach; ?></select></label>
              <div data-gift-transfer-fields>
                <label>Nama pengirim dana<input type="text" name="sender_name"></label>
                <label>Nomor / rekening pengirim<input type="text" name="sender_account"></label>
                <label>Nominal<input type="text" inputmode="numeric" name="amount" placeholder="Contoh: 250000"></label>
              </div>
              <div data-gift-physical-fields hidden>
                <label>Kurir / layanan<input type="text" name="delivery_service" placeholder="JNE, GoSend, atau lainnya"></label>
                <label>Hadiah / nomor resi<textarea name="gift_description" rows="3"></textarea></label>
              </div>
              <label>Link bukti atau resi<input type="url" name="proof_url" placeholder="https://..."></label>
              <label>Catatan<textarea name="notes" rows="3" placeholder="Pesan opsional untuk penerima"></textarea></label>
              <button class="btn btn-primary full" type="submit" <?= $isPreview ? 'disabled' : '' ?>>Kirim Konfirmasi</button>
            </form>
          </details>
        <?php elseif ($isPreview): ?><div class="builder-placeholder">Tambahkan rekening, e-wallet, QRIS, atau alamat hadiah dari pengaturan undangan.</div><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($type === 'comments'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block comment-section block-type-comments <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Ucapan</p><h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <form id="comments" method="post" action="<?= $isPreview ? '#' : e(base_url('api/comment.php')) ?>" class="invite-form<?= $isPreview ? ' preview-disabled-form' : '' ?>" <?= $isPreview ? 'onsubmit="return false;"' : '' ?>>
          <?php if ($isPreview): ?><p class="preview-form-notice">Ucapan dinonaktifkan dalam mode preview.</p><?php endif; ?>
          <?php if (!$isPreview && getv('comment') === 'success'): ?><p class="public-form-success">✓ Terima kasih. Doa dan ucapan Anda berhasil dikirim.</p><?php endif; ?>
          <?= app_csrf_field() ?><input type="hidden" name="wedding_id" value="<?= e($wedding['id']) ?>"><input type="hidden" name="guest_id" value="<?= e($guest['id'] ?? '') ?>"><input type="hidden" name="guest_token" value="<?= e($guest['personal_slug'] ?? '') ?>">
          <label>Nama<input type="text" name="guest_name" value="<?= e($guest['guest_name'] ?? '') ?>" <?= $guest ? 'readonly' : '' ?> required></label><label>Ucapan<textarea name="comment" rows="4" maxlength="1500" required placeholder="Tulis doa terbaik..."></textarea></label><button class="btn btn-primary full" type="submit"<?= $builderEditableAttr($isBuilder, 'button_label') ?> <?= $isPreview ? 'disabled' : '' ?>><?= e($content['button_label'] ?: 'Kirim Ucapan') ?></button>
        </form>
        <div class="comment-list"><?php foreach ($comments as $c): ?><article><strong><?= e($c['guest_name']) ?></strong><p><?= nl2br(e($c['comment'])) ?></p><small><?= e($c['created_at']) ?></small></article><?php endforeach; ?></div>
      </section>
    <?php endif; ?>

    <?php if ($type === 'livestream'): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-livestream <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow">Live Streaming</p><h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <?php if ($body): ?><p class="block-body"<?= $builderEditableAttr($isBuilder, 'body') ?>><?= nl2br(e($body)) ?></p><?php endif; ?>
        <?php $safeLiveUrl = safe_public_url((string)($content['button_url'] ?? ''), true); if ($safeLiveUrl): ?><a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="<?= e($safeLiveUrl) ?>"<?= $builderEditableAttr($isBuilder, 'button_label') ?>><?= e($content['button_label'] ?: 'Tonton Live Streaming') ?></a><?php elseif ($isPreview): ?><div class="builder-placeholder">Masukkan link live streaming melalui inspector.</div><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if (!in_array($type, ['cover','intro','adab','couple','quote','countdown','events','gallery','photo-showcase','photo-collage','photo-carousel','photo-stack','story','map','rsvp','gifts','comments','livestream','save-date','guest-qr','event-video','footer'], true)): ?>
      <section<?= $inviteContentId($firstContent, $visible) ?> class="invite-section wedding-block block-type-custom custom-renderer-<?= e($renderer) ?> <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>>
        <p class="eyebrow"><?= e($definition['label']) ?></p>
        <h2 data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></h2>
        <?php if ($subtitle): ?><p class="block-subtitle"<?= $builderEditableAttr($isBuilder, 'subtitle') ?>><?= e($subtitle) ?></p><?php endif; ?>
        <?php if ($body): ?>
          <?php if (in_array($renderer, ['agenda','badges','contacts'], true)): ?><div class="custom-component-list"><?php foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line): if (trim($line) === '') continue; [$itemTitle,$itemText] = array_pad(explode('|', $line, 2), 2, ''); ?><article><strong><?= e(trim($itemTitle)) ?></strong><?php if (trim($itemText) !== ''): ?><span><?= e(trim($itemText)) ?></span><?php endif; ?></article><?php endforeach; ?></div>
          <?php else: ?><p class="block-body"<?= $builderEditableAttr($isBuilder, 'body') ?>><?= nl2br(e($body)) ?></p><?php endif; ?>
        <?php endif; ?>
        <?php $safeCustomButton = safe_public_url((string)($content['button_url'] ?? ''), true); if ($safeCustomButton && trim((string)($content['button_label'] ?? '')) !== ''): ?><a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="<?= e($safeCustomButton) ?>"<?= $builderEditableAttr($isBuilder, 'button_label') ?>><?= e($content['button_label']) ?></a><?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if ($type === 'footer'): ?>
      <footer class="invite-footer wedding-block block-type-footer <?= e($animationClass . $borderClass) ?>"<?= $commonAttrs ?><?= $commonStyle ?>><p data-section-title<?= $builderEditableAttr($isBuilder, 'title') ?>><?= e($title) ?></p><?php if ($body): ?><small<?= $builderEditableAttr($isBuilder, 'body') ?>><?= e($body) ?></small><?php endif; ?><strong><?= e($invitationProfile['display_names']) ?></strong></footer>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php if (!$isPreview && !$isEmbed): ?>
    <button class="invite-share-toggle" type="button" data-invite-share-toggle aria-expanded="false" aria-controls="inviteShareSheet">Bagikan</button>
    <aside class="invite-share-sheet" id="inviteShareSheet" data-invite-share-sheet hidden>
      <div class="invite-share-sheet-head">
        <div><strong>Bagikan Undangan</strong><small>Bagikan informasi acara kepada keluarga dan sahabat.</small></div>
        <button type="button" data-invite-share-close aria-label="Tutup">×</button>
      </div>
      <div class="invite-share-actions">
        <a target="_blank" rel="noopener" href="<?= e('https://wa.me/?text=' . rawurlencode($publicShareMessage)) ?>" data-share-action="whatsapp" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($wedding['id']) ?>" data-guest-id="<?= e($guest['id'] ?? '') ?>"><span>WA</span><strong>WhatsApp</strong></a>
        <a target="_blank" rel="noopener" href="<?= e('https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($publicShareUrl)) ?>" data-share-action="facebook" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($wedding['id']) ?>" data-guest-id="<?= e($guest['id'] ?? '') ?>"><span>f</span><strong>Facebook</strong></a>
        <a target="_blank" rel="noopener" href="<?= e('https://t.me/share/url?url=' . rawurlencode($publicShareUrl) . '&text=' . rawurlencode($publicShareMessage)) ?>" data-share-action="telegram" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($wedding['id']) ?>" data-guest-id="<?= e($guest['id'] ?? '') ?>"><span>✈</span><strong>Telegram</strong></a>
        <button type="button" data-share-action="copy" data-share-url="<?= e($publicShareUrl) ?>" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($wedding['id']) ?>" data-guest-id="<?= e($guest['id'] ?? '') ?>"><span>⧉</span><strong>Copy Link</strong></button>
        <button type="button" data-native-share data-share-title="<?= e($socialMeta['og_title']) ?>" data-share-text="<?= e($publicShareMessage) ?>" data-share-url="<?= e($publicShareUrl) ?>" data-track-url="<?= e(base_url('api/share-track.php')) ?>" data-wedding-id="<?= e($wedding['id']) ?>" data-guest-id="<?= e($guest['id'] ?? '') ?>"><span>↗</span><strong>Share HP</strong></button>
      </div>
    </aside>
    <button class="invite-share-backdrop" type="button" data-invite-share-backdrop hidden aria-label="Tutup menu bagikan"></button>
  <?php endif; ?>
</main>
<?php public_footer(); ?>
