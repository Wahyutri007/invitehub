<?php

namespace App\Support;

final class NusantaraScenes
{
    public static function manifest(): array
    {
        static $manifest;
        return $manifest ??= json_decode(file_get_contents(public_path('assets/images/nusantara/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function all(): array
    {
        $themes = [];
        foreach (self::manifest() as $index => $scene) {
            [$province, $traditions] = config('nusantara')[$index];
            $base = asset('assets/images/nusantara/' . $scene['id']);
            $water = in_array($scene['terrain'], ['sea', 'river', 'lake'], true);
            $layers = [];
            foreach (['clouds', 'landmark', 'foreground'] as $layer) {
                $layers[] = [
                    'id' => 'regional-' . $layer, 'name' => $layer === 'landmark' ? $scene['label'] : ($layer === 'clouds' ? 'Awan bergerak' : 'Daun di depan'),
                    'src' => $base . '/' . $layer . '.png', 'x' => 50,
                    'y' => $layer === 'clouds' ? 12 : ($layer === 'landmark' ? 81 : 88),
                    'width' => $layer === 'foreground' ? 110 : 100,
                    'opacity' => 1, 'rotation' => 0, 'flipX' => false,
                    'animation' => 'none', 'duration' => 16, 'zIndex' => 2,
                ];
            }
            foreach ([0, 1] as $corner) {
                $layers[] = [
                    'id' => 'regional-blossom-' . $corner, 'name' => 'Bunga taman ' . ($corner ? 'kanan' : 'kiri'),
                    'src' => asset('assets/images/ornaments-v2/' . ($water ? 'lotus-water' : 'jasmine-sprig') . '.webp'),
                    'x' => $corner ? 95 : 5, 'y' => 95, 'width' => 36, 'opacity' => .9,
                    'rotation' => $corner ? -12 : 12, 'flipX' => (bool)$corner, 'animation' => 'none', 'zIndex' => 2,
                ];
            }
            $themes[] = [
                'id' => 'nusantara-' . ($index + 1), 'province' => $province, 'traditions' => $traditions,
                'scene' => $scene, 'poster' => $base . '/poster.png', 'layers' => $layers,
                'style' => [
                    'regionalScene' => $scene['id'], 'regionalMotion' => 'cinematic',
                    'backgroundColor' => $scene['paper'], 'backgroundImage' => '', 'textColor' => '#493a30', 'accentColor' => $scene['accent'],
                    'overlay' => 0, 'fontFamily' => 'garamond', 'titleFontFamily' => 'garamond', 'bodyFontFamily' => 'humanist',
                    'titleSize' => 38, 'titleWeight' => 500, 'titleLineHeight' => 1.25,
                    'titleLetterSpacing' => .2, 'bodySize' => 16, 'bodyLineHeight' => 1.9,
                    'alignment' => 'center', 'titleAlignment' => 'center', 'subtitleAlignment' => 'center', 'bodyAlignment' => 'center',
                    'cinematicMotion' => 'none', 'cinematicParallax' => 0, 'animation' => 'none',
                    'slideTransition' => 'none', 'borderStyle' => 'none', 'frame' => ['preset' => 'none'],
                    'paddingTop' => 94, 'paddingBottom' => 94,
                    'decorations' => [[
                        'id' => 'regional-section-mark', 'name' => 'Siluet ' . $scene['label'],
                        'src' => $base . '/landmark.png', 'x' => 50, 'y' => 104,
                        'width' => 75, 'opacity' => .12, 'rotation' => 0, 'animation' => 'none', 'zIndex' => 2,
                    ]],
                ],
                'cover' => [
                    'backgroundImage' => $base . '/sky.png', 'backgroundPositionX' => 50, 'backgroundPositionY' => 50,
                    'backgroundScale' => 100, 'minHeight' => 880, 'coverMediaMode' => 'full',
                    'paddingTop' => 135, 'paddingBottom' => 300, 'titleSize' => 52,
                    'elements' => [], 'decorations' => $layers,
                    'loaderStyle' => 'shimmer', 'loaderText' => $province, 'loaderDuration' => 1.1,
                    'ambientEffect' => 'none', 'navigationStyle' => 'minimal', 'musicStyle' => 'pill',
                    'frame' => ['preset' => 'frame-01', 'color' => $scene['accent'], 'width' => 1, 'inset' => 18, 'opacity' => .28, 'animation' => 'none'],
                    // Scene reveal is handled by regional runtime; avoid stacking two cover animations.
                    'opening' => ['preset' => 'none'],
                ],
                'ending' => [
                    'backgroundImage' => $base . '/sky.png', 'minHeight' => 680,
                    'paddingTop' => 100, 'paddingBottom' => 300, 'decorations' => $layers,
                ],
            ];
        }
        return $themes;
    }

    public static function apply(array $blocks, array $theme): array
    {
        foreach ($blocks as &$block) {
            $previous = $block['style'] ?? [];
            $block['style'] = array_replace($previous, $theme['style']);
            $type = $block['type'] ?? '';
            if ($type === 'cover') $block['style'] = array_replace($block['style'], $theme['cover']);
            if ($type === 'footer') $block['style'] = array_replace($block['style'], $theme['ending']);
        }
        return $blocks;
    }
}
