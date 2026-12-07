<?php
use App\Support\ImportedTemplatePresentation;
$composition = $style['sourceComposition'];
$sourceWidth = max(240, (float) ($composition['width'] ?? 390));
$sourceHeight = max(0, (float) ($composition['height'] ?? 844));
$sourcePhoto = $style['mediaItems'][0]['src'] ?? $iiCover;
$editable = static fn (string $field): string => ' data-inline-field="'.e($field).'"'.($isBuilder ? ' contenteditable="true" spellcheck="false"' : '');
$sourceItems = ImportedTemplatePresentation::items($composition, $type);
?>
<div class="ii-composition ii-composition-<?= e($type) ?>" style="--ii-source-height:<?= e($sourceHeight) ?>px;--ii-source-width:<?= e($sourceWidth) ?>px;">
  <?php if ($type === 'couple'): ?>
    <div class="ii-couple-intro"><h2<?= $editable('title') ?>><?= e($content['title'] ?? '') ?></h2><p<?= $editable('subtitle') ?>><?= e($subtitle) ?></p></div>
    <?php foreach ($composition['profiles'] ?: [['role' => 'groom'], ['role' => 'bride']] as $profileIndex => $sourceProfile):
        $role = $sourceProfile['role'];
        $profilePhoto = $sourceProfile['photo'] ?? ['width' => 200, 'height' => 240, 'x' => 95, 'y' => 0];
        $profileName = $iiInvitation[$role.'_name'] ?? '';
        $profilePhotoSrc = $style['mediaItems'][$profileIndex]['src'] ?? $iiCover;
        $sideBySide = isset($sourceProfile['name'], $sourceProfile['photo']) && abs($sourceProfile['name']['y'] - $profilePhoto['y']) < $profilePhoto['height'];
    ?>
      <article class="ii-profile<?= $sideBySide ? ' ii-profile-side' : '' ?>" data-profile-role="<?= e($role) ?>" style="<?= $sideBySide && $profilePhoto['x'] > $sourceWidth / 3 ? '--ii-photo-order:2;' : '' ?>">
        <div class="ii-profile-photo" style="<?= e('width:'.min(100, $profilePhoto['width'] / $sourceWidth * 100).'%;') ?>">
          <?= view('shared.imported-portrait', ['type' => $type, 'portraitBox' => $profilePhoto, 'portraitFrame' => $sourceProfile['frame'] ?? [], 'portraitSrc' => $profilePhotoSrc, 'portraitAlt' => $profileName, 'portraitItemId' => $style['mediaItems'][$profileIndex]['id'] ?? null])->render() ?>
        </div>
        <div class="ii-profile-copy"><h3 style="<?= e(isset($sourceProfile['name']) ? ImportedTemplatePresentation::geometryStyle(array_merge($sourceProfile['name'], ['x' => 0, 'width' => $sourceWidth]), $sourceWidth) : '') ?>"><?= e($profileName) ?></h3><p><?= nl2br(e($iiInvitation[$role.'_parent'] ?? ($role === 'groom' ? 'Putra dari Bapak dan Ibu' : 'Putri dari Bapak dan Ibu'))) ?></p></div>
      </article>
    <?php endforeach; ?>
  <?php else: ?>
    <?php foreach ($sourceItems as $sourceItem):
        $key = $sourceItem['key']; $box = $sourceItem['box'];
        $itemCss = ImportedTemplatePresentation::geometryStyle($box, $sourceWidth).'margin-top:'.$sourceItem['gap'].'px;';
    ?>
      <div class="ii-composition-item ii-item-<?= e($key) ?>" style="<?= e($itemCss) ?>">
        <?php if ($key === 'photo'): ?>
          <?= view('shared.imported-portrait', ['type' => $type, 'portraitBox' => $box, 'portraitFrame' => $composition['portrait_frame'] ?? [], 'portraitSrc' => $sourcePhoto, 'portraitAlt' => $invitationProfile['display_names'], 'portraitItemId' => $style['mediaItems'][0]['id'] ?? null])->render() ?>
        <?php elseif ($key === 'names'): ?><h1 data-inline-field="headline"><?= e($invitationProfile['display_names']) ?></h1>
        <?php elseif ($key === 'eyebrow'): ?><p<?= $editable('title') ?>><?= e($content['title'] ?? '') ?></p>
        <?php elseif ($key === 'description'): ?><p<?= $editable('subtitle') ?>><?= e($subtitle) ?></p>
        <?php elseif ($key === 'guest'): ?><p>Kepada Yth.</p><strong><?= e($iiGuestName) ?></strong>
        <?php elseif ($key === 'button'): ?>
          <button type="button" class="ii-open"<?= $iiInteractive ? ' data-open-invite' : '' ?><?= $editable('button_label') ?> style="<?= e('background:'.($box['background'] ?? $style['accentColor']).';color:'.($box['color'] ?? '#fff').';border-radius:'.($box['radius'] ?? '3px').';min-height:'.max(32, $box['height'] ?? 32).'px;') ?>"><?= e($content['button_label'] ?: 'Buka Sampul') ?></button>
        <?php elseif ($key === 'quote'): ?><p<?= $editable('body') ?>><?= nl2br(e($body)) ?></p>
        <?php elseif ($key === 'thanks'): ?><p<?= $editable('title') ?>><?= e($content['title'] ?: 'Terima kasih') ?></p>
        <?php elseif ($key === 'countdown'): ?><div class="countdown" data-countdown="<?= e($iiDate.'T09:00:00+07:00') ?>"><?php foreach (['Hari', 'Jam', 'Menit', 'Detik'] as $unit): ?><span><strong>00</strong><small><?= e($unit) ?></small></span><?php endforeach; ?></div>
        <?php elseif ($key === 'calendar'): ?><button type="button" class="ii-calendar" data-download-calendar data-calendar-title="<?= e($iiInvitation['title'] ?? $invitationProfile['display_names']) ?>" data-calendar-date="<?= e($iiDate) ?>" data-calendar-location="" data-calendar-description="">Save To Calendar</button>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
