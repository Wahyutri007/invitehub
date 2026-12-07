<?php

namespace App\Support;

final class ImportedTemplatePresentation
{
    public static function geometryStyle(array $box, float $width): string
    {
        $style = 'width:'.max(1, min(100, ($box['width'] ?? $width) / $width * 100)).'%;margin-left:'.max(0, ($box['x'] ?? 0) / $width * 100).'%;';
        if (isset($box['font_size'])) $style .= 'font-size:'.max(8, min(100, $box['font_size'])).'px;';
        if (isset($box['line_height'])) $style .= 'line-height:'.max(10, min(140, $box['line_height'])).'px;';
        if (isset($box['color'])) $style .= 'color:'.$box['color'].';';
        $font = config('invitation-builder.font_families.'.($box['font_key'] ?? '').'.stack');
        if ($font) $style .= 'font-family:'.$font.';';

        return $style;
    }

    public static function items(array $composition, string $type): array
    {
        $keys = $type === 'cover'
            ? ['eyebrow', 'photo', 'names', 'description', 'guest', 'button']
            : ($type === 'footer' ? ['photo', 'names', 'thanks'] : ['eyebrow', 'photo', 'names', 'quote', 'countdown', 'calendar']);
        $items = [];
        foreach ($keys as $key) {
            if (empty($composition[$key])) continue;
            $items[] = ['key' => $key, 'box' => $composition[$key]];
        }
        usort($items, static fn (array $a, array $b): int => ($a['box']['y'] ?? 0) <=> ($b['box']['y'] ?? 0));
        $bottom = 0;
        foreach ($items as &$item) {
            $item['gap'] = max(0, ($item['box']['y'] ?? 0) - $bottom);
            $bottom = ($item['box']['y'] ?? 0) + ($item['box']['height'] ?? 0);
        }
        unset($item);

        return $items;
    }
}
