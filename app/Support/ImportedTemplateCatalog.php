<?php

namespace App\Support;

use Illuminate\Database\Connection;
use RuntimeException;

final class ImportedTemplateCatalog
{
    public const PROVIDERS = ['indoinvite', 'akaddigitech', 'ourwedding', 'adat'];

    private const TYPES = ['cover', 'intro', 'couple', 'quote', 'countdown', 'events', 'map', 'story', 'gallery', 'rsvp', 'gifts', 'comments', 'footer'];

    public static function load(array $definitions, string $baseUrl): array
    {
        $designs = [];
        $files = [];
        foreach (self::PROVIDERS as $provider) {
            $files = array_merge($files, glob(resource_path('catalog/'.$provider.'/batch-*.json')) ?: []);
        }
        foreach ($files as $file) {
            $batch = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            foreach ($batch as &$design) {
                $design['source_preview'] = true;
            }
            unset($design);
            $designs = array_merge($designs, $batch);
        }

        return array_merge(self::build($designs, $definitions, $baseUrl, public_path()), AdatTemplateCatalog::templates());
    }

    public static function build(array $designs, array $definitions, string $baseUrl, string $publicRoot): array
    {
        $rows = [];
        $seen = [];
        foreach ($designs as $design) {
            $id = (int) ($design['source_id'] ?? 0);
            $provider = $design['provider'] ?? 'indoinvite';
            $slug = $provider.'-'.$id;
            if (! in_array($provider, self::PROVIDERS, true) || $id < 1 || isset($seen[$slug]) || empty($design['name']) || empty($design['sections']['cover'])) {
                throw new RuntimeException('Identitas atau desain template impor tidak valid/duplikat.');
            }
            $seen[$slug] = true;
            $cover = $design['sections']['cover'];
            $sourceDocument = ! empty($design['source_preview']) ? SourceTemplatePreview::document(['slug' => $slug]) : null;
            if (! empty($design['source_preview']) && (! $sourceDocument || ($sourceDocument['event_type'] ?? 'wedding') !== ($design['event_type'] ?? 'wedding'))) {
                throw new RuntimeException('Dokumen sumber tidak tersedia atau jenis acaranya berbeda.');
            }
            $sourceContent = $sourceDocument ? SourceTemplatePreview::defaults($sourceDocument) : [];
            $blocks = [];
            $types = $sourceContent !== [] ? array_keys($sourceContent) : ($design['section_order'] ?? self::TYPES);
            if (! is_array($types) || ($types[0] ?? '') !== 'cover' || count($types) !== count(array_unique($types))) {
                throw new RuntimeException('Urutan bagian sumber tidak valid.');
            }
            foreach ($types as $index => $type) {
                if (! isset($definitions[$type])) {
                    throw new RuntimeException("Komponen {$type} belum tersedia.");
                }
                $section = $design['sections'][$type] ?? $design['sections'][match ($type) {
                    'intro', 'quote' => 'couple',
                    'countdown', 'map' => 'events',
                    'comments' => 'rsvp',
                    default => 'cover',
                }] ?? $cover;
                // Unstyled nested sections inherit the design's paper/scenery, never demo photos.
                $background = isset($design['section_order']) ? $section['background_image'] : ($section['background_image'] ?: (! empty($cover['photo_background']) ? '' : $cover['background_image']));
                $titleFont = self::fontKey($section['title_font_key'], $publicRoot);
                $bodyFont = self::fontKey($section['body_font_key'], $publicRoot);
                $style = array_merge($definitions[$type]['style'], [
                    'regionalScene' => '', 'regionalMotion' => 'none',
                    'backgroundColor' => $section['background_color'],
                    'textColor' => $section['text_color'], 'headingColor' => $section['heading_color'],
                    'accentColor' => $design['accent_color'],
                    'backgroundImage' => $background === '' ? '' : self::assetUrl($background, $baseUrl, $publicRoot),
                    'backgroundFallback' => 'none',
                    'overlay' => ! empty($section['photo_background']) ? .35 : 0,
                    'canvasWidth' => 480,
                    'fontFamily' => $bodyFont, 'bodyFontFamily' => $bodyFont,
                    'titleFontFamily' => $titleFont, 'subtitleFontFamily' => $bodyFont,
                    'titleSize' => max(28, min(64, (float) $section['title_size'])),
                    'subtitleSize' => 14, 'bodySize' => 14,
                    'titleWeight' => 400, 'titleLineHeight' => 1.25, 'bodyLineHeight' => 1.8,
                    'paddingTop' => $type === 'cover' ? 100 : 88,
                    'paddingBottom' => $type === 'cover' ? 100 : 88,
                    'minHeight' => $type === 'cover' ? 844 : 0,
                    'alignment' => 'center', 'titleAlignment' => 'center', 'bodyAlignment' => 'center',
                    'coverMediaMode' => 'full', 'frame' => ['preset' => 'none'],
                    'borderStyle' => 'none', 'loaderStyle' => 'none', 'navigationStyle' => 'dock',
                    'cinematicMotion' => 'section-motion-002', 'animation' => 'fade-up',
                    'decorations' => [], 'mediaItems' => [],
                ]);
                if (isset($section['composition'])) {
                    $composition = $section['composition'];
                    if (! empty($section['portrait_frame']['src'])) {
                        $composition['portrait_frame'] = $section['portrait_frame'];
                        $composition['portrait_frame']['src'] = self::assetUrl($section['portrait_frame']['src'], $baseUrl, $publicRoot);
                    }
                    $composition['profiles'] = $section['profiles'] ?? [];
                    foreach ($composition['profiles'] as &$profile) {
                        if (! empty($profile['frame']['src'])) {
                            $profile['frame']['src'] = self::assetUrl($profile['frame']['src'], $baseUrl, $publicRoot);
                        }
                    }
                    unset($profile);
                    $style['importedSource'] = $id;
                    $style['sourceComposition'] = self::normalizeComposition($composition);
                    $style['canvasWidth'] = 390;
                    $style['paddingTop'] = $type === 'cover' ? 0 : 70;
                    $style['paddingBottom'] = $type === 'cover' ? 0 : 70;
                }
                foreach ($section['layers'] ?? [] as $layerIndex => $layer) {
                    $layer['src'] = self::assetUrl($layer['src'], $baseUrl, $publicRoot);
                    $style['decorations'][] = array_merge($layer, [
                        'id' => "imported-{$id}-{$type}-{$layerIndex}", 'name' => 'Ornamen '.($layerIndex + 1),
                    ]);
                }
                if (in_array($type, ['cover', 'intro', 'couple', 'footer'], true) && ! empty($section['photo'])) {
                    $photo = $section['photo'];
                    $style['mediaLayout'] = 'free';
                    $style['mediaHeight'] = 260;
                    $style['mediaItems'] = [[
                        'id' => "portrait-{$id}", 'name' => 'Foto sampul',
                        'src' => self::assetUrl('assets/images/category-covers/wedding.jpg', $baseUrl, $publicRoot),
                        'x' => 50, 'y' => 50, 'width' => min(70, max(40, $photo['width'] / 390 * 100)),
                        'height' => min(95, max(65, $photo['height'] / 260 * 100)),
                        'radius' => $photo['radius'] === '0px' ? 3 : 50,
                        'framePreset' => 'photo-frame-001', 'animation' => 'photo-animation-001',
                        'borderColor' => $design['accent_color'], 'borderWidth' => 2, 'shadow' => 0,
                    ]];
                    if ($type === 'couple' && ! empty($section['profiles'])) {
                        $style['mediaItems'] = array_map(static fn (array $profile): array => array_merge($style['mediaItems'][0], [
                            'id' => "portrait-{$id}-".$profile['role'], 'name' => $profile['role'] === 'bride' ? 'Foto mempelai wanita' : 'Foto mempelai pria',
                        ]), $section['profiles']);
                    }
                }
                $content = $definitions[$type]['content'];
                if (isset($design['section_order'])) {
                    $content['title'] = $section['source_title'] ?? $content['title'];
                    if ($type === 'cover') {
                        $content['button_label'] = 'Buka Sampul';
                    }
                    if ($type === 'intro') {
                        $content['title'] = 'The Wedding of';
                        $content['subtitle'] = '';
                        $content['body'] = 'Dan di antara tanda-tanda kebesaran-Nya ialah Dia menciptakan pasangan-pasangan untukmu dari jenismu sendiri, agar kamu cenderung dan merasa tenteram kepadanya, dan Dia menjadikan di antaramu rasa kasih dan sayang. (QS. Ar-Rum: 21)';
                    }
                    if ($type === 'couple') {
                        $content['title'] = 'Assalamualaikum Wr. Wb.';
                        $content['subtitle'] = 'Dengan memohon rahmat dan ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i untuk hadir pada pernikahan kami.';
                    }
                }
                $blocks[] = [
                    'uid' => "imported-{$id}-{$type}", 'type' => $type, 'position' => ($index + 1) * 10,
                    'visible' => true, 'content' => $content, 'style' => $style,
                ];
                if ($sourceDocument) {
                    $last = array_key_last($blocks);
                    $blocks[$last]['style']['sourceTemplate'] = $id;
                    if ($provider !== 'indoinvite') {
                        $blocks[$last]['style']['sourceProvider'] = $provider;
                    }
                    if (isset($sourceContent[$type])) {
                        $blocks[$last]['content'] = $sourceContent[$type];
                    }
                }
            }
            $rows[] = [
                'name' => $design['name'], 'slug' => $slug,
                'category' => $design['category'], 'event_type' => $design['event_type'] ?? 'wedding',
                'description' => (['akaddigitech' => 'Akad Digitech — ', 'ourwedding' => 'Our Wedding Link — '][$provider] ?? '').$design['name'].' — undangan dengan ornamen, tipografi, galeri, RSVP, dan hadiah digital yang dapat disesuaikan.',
                'preview_image' => self::assetUrl($design['preview_image'], $baseUrl, $publicRoot),
                'primary_color' => $design['accent_color'], 'secondary_color' => $cover['background_color'],
                'blocks' => $blocks, 'is_premium' => 0, 'status' => 'active', 'sort_order' => count($rows) + 1,
            ];
        }

        return $rows;
    }

    /** Keep only measured layout data; editor payloads cannot inject markup or arbitrary CSS. */
    public static function normalizeComposition(array $input): array
    {
        $geometry = static function (array $item): array {
            $clean = [];
            foreach (['x', 'y', 'width', 'height', 'font_size', 'line_height'] as $key) {
                if (isset($item[$key]) && is_numeric($item[$key])) {
                    $clean[$key] = max(-12000, min(12000, (float) $item[$key]));
                }
            }
            foreach (['radius', 'border'] as $key) {
                if (isset($item[$key]) && preg_match('/^[\w\s.,%()#\/-]{1,150}$/', $item[$key])) {
                    $clean[$key] = $item[$key];
                }
            }
            foreach (['color', 'background'] as $key) {
                if (isset($item[$key]) && preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9., %]+\))$/', $item[$key])) {
                    $clean[$key] = $item[$key];
                }
            }
            if (isset($item['font_key']) && config('invitation-builder.font_families.'.$item['font_key'])) {
                $clean['font_key'] = $item['font_key'];
            }
            if (isset($item['src'])) {
                $url = safe_public_url((string) $item['src'], true);
                if ($url !== '') {
                    $clean['src'] = $url;
                }
            }

            return $clean;
        };
        $out = ['width' => max(240, min(1200, (float) ($input['width'] ?? 390))), 'height' => max(0, min(6000, (float) ($input['height'] ?? 844)))];
        foreach (['names', 'photo', 'eyebrow', 'button', 'description', 'guest', 'countdown', 'calendar', 'quote', 'thanks', 'portrait_frame'] as $key) {
            if (is_array($input[$key] ?? null)) {
                $out[$key] = $geometry($input[$key]);
            }
        }
        $out['profiles'] = [];
        foreach (array_slice((array) ($input['profiles'] ?? []), 0, 2) as $profile) {
            if (! in_array($profile['role'] ?? '', ['bride', 'groom'], true)) {
                continue;
            }
            $entry = ['role' => $profile['role']];
            foreach (['name', 'photo', 'frame'] as $key) {
                if (is_array($profile[$key] ?? null)) {
                    $entry[$key] = $geometry($profile[$key]);
                }
            }
            $out['profiles'][] = $entry;
        }

        return $out;
    }

    private static function fontKey(string $key, string $publicRoot): string
    {
        $font = config('invitation-builder.font_families.'.$key);
        if (! is_array($font)) {
            throw new RuntimeException("Font template tidak terdaftar: {$key}");
        }
        if (! str_starts_with($key, 'ii-')) {
            return $key;
        }
        $relative = (string) ($font['asset'] ?? '');
        if (! preg_match('~^assets/fonts/indoinvite/[a-zA-Z0-9_-]+\.(ttf|otf|woff2?)$~', $relative)) {
            throw new RuntimeException("Font impor harus berupa berkas lokal: {$key}");
        }
        $root = realpath($publicRoot);
        $file = realpath($publicRoot.DIRECTORY_SEPARATOR.$relative);
        if (! $root || ! $file || ! is_file($file) || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR)
            || ! in_array(file_get_contents($file, false, null, 0, 4), ['wOFF', 'wOF2', 'OTTO', "\x00\x01\x00\x00", 'ttcf'], true)) {
            throw new RuntimeException("Font impor tidak tersedia atau tidak valid: {$relative}");
        }

        return $key;
    }

    private static function assetUrl(string $relative, string $baseUrl, string $publicRoot): string
    {
        if (! preg_match('~^assets/images/(?:indoinvite/|akaddigitech/|ourwedding/|category-covers/)[a-zA-Z0-9/_.-]+$~', $relative) || str_contains($relative, '..')) {
            throw new RuntimeException('Aset impor harus berupa berkas gambar lokal.');
        }
        $root = realpath($publicRoot);
        $file = realpath($publicRoot.DIRECTORY_SEPARATOR.$relative);
        if (! $root || ! $file || ! is_file($file) || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || @getimagesize($file) === false) {
            throw new RuntimeException("Aset impor tidak tersedia atau bukan gambar: {$relative}");
        }

        return rtrim($baseUrl, '/').'/'.$relative;
    }

    /** Replacement never changes invitation records or deletes their media files. */
    public static function sync(Connection $connection, array $templates, bool $replace = false): void
    {
        if ($templates === []) {
            throw new RuntimeException('Katalog kosong tidak boleh menggantikan template yang ada.');
        }
        $rows = [];
        $persistedFields = array_fill_keys([
            'name', 'slug', 'category', 'event_type', 'description', 'preview_image',
            'primary_color', 'secondary_color', 'is_premium', 'status', 'sort_order',
        ], null);
        foreach ($templates as $template) {
            $blocks = $template['blocks'];
            $rows[] = array_replace($persistedFields, array_intersect_key($template, $persistedFields), [
                'theme_id' => null, 'created_by' => null,
                'blocks_json' => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $connection->transaction(function () use ($connection, $rows, $replace): void {
            foreach (array_chunk($rows, 20) as $chunk) {
                $connection->table('wedding_templates')->upsert($chunk, ['slug'], [
                    'name', 'category', 'event_type', 'description', 'preview_image', 'primary_color',
                    'secondary_color', 'blocks_json', 'is_premium', 'status', 'sort_order', 'updated_at',
                ]);
            }
            if ($replace) {
                $connection->table('wedding_templates')->whereNotIn('slug', array_column($rows, 'slug'))->delete();
            }
        });
    }
}
