<?php
$portraitBox = $portraitBox ?? ['width' => 200, 'height' => 240, 'x' => 95, 'y' => 0];
$portraitWidth = max(1, (float) ($portraitBox['width'] ?? 200));
$portraitHeight = max(1, (float) ($portraitBox['height'] ?? 240));
$portraitFrame = $portraitFrame ?? [];
$portraitSrc = safe_public_url((string) ($portraitSrc ?? ''), true);
$portraitCss = 'width:100%;aspect-ratio:'.$portraitWidth.'/'.$portraitHeight.';border-radius:'.($portraitBox['radius'] ?? '0px').';border:'.($portraitBox['border'] ?? '0px solid transparent').';';
?>
<div class="ii-portrait" style="aspect-ratio:<?= e($portraitWidth.'/'.$portraitHeight) ?>">
  <img class="ii-portrait-photo" src="<?= e($portraitSrc) ?>" alt="<?= e($portraitAlt ?? '') ?>" style="<?= e($portraitCss) ?>" loading="<?= $type === 'cover' ? 'eager' : 'lazy' ?>"<?= isset($portraitItemId) ? ' data-photo-item-id="'.e($portraitItemId).'"' : '' ?>>
  <?php if (!empty($portraitFrame['src'])):
      $frameCss = 'width:'.(($portraitFrame['width'] ?? $portraitWidth) / $portraitWidth * 100).'%;left:'.((($portraitFrame['x'] ?? $portraitBox['x']) - ($portraitBox['x'] ?? 0)) / $portraitWidth * 100).'%;top:'.((($portraitFrame['y'] ?? $portraitBox['y']) - ($portraitBox['y'] ?? 0)) / $portraitHeight * 100).'%;';
  ?><img class="ii-portrait-frame" src="<?= e($portraitFrame['src']) ?>" alt="" aria-hidden="true" style="<?= e($frameCss) ?>"><?php endif; ?>
</div>
