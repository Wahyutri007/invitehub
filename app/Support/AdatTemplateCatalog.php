<?php

namespace App\Support;

final class AdatTemplateCatalog
{
    public static function regions(): array
    {
        static $regions;
        if ($regions !== null) {
            return $regions;
        }
        $scenes = NusantaraScenes::manifest();
        $regions = [];
        foreach (config('adat') as $index => [$province, $tradition, $motif, $pattern, $ink, $paper, $accent]) {
            $identity = config('adat-identities.'.$scenes[$index]['id']);
            $regions[] = compact('province', 'tradition', 'motif', 'pattern', 'ink', 'paper', 'accent') + [
                'id' => $index + 1, 'scene' => $scenes[$index],
                'artwork' => '/assets/images/adat/scenic-v4/'.$scenes[$index]['id'].'.png',
                'identity' => $identity,
                'other_traditions' => config('nusantara')[$index][1],
            ];
        }

        return $regions;
    }

    public static function document(int $id): ?array
    {
        static $documents = [];
        if (isset($documents[$id])) {
            return $documents[$id];
        }
        $region = self::regions()[$id - 1] ?? null;
        if (! $region) {
            return null;
        }
        $body = view('shared.adat-invitation', compact('region'))->render();
        $music = '/assets/templates/indoinvite/8313b068def2a5d0127a5d5e.mp3';
        $head = '<link rel="stylesheet" href="/assets/css/imported-template-fonts.css">'
            .'<link rel="stylesheet" href="/assets/css/adat-invitation.css?v=4">'
            .'<style>:root{--adat-ink:'.$region['ink'].';--adat-paper:'.$region['paper'].';--adat-accent:'.$region['accent'].'}</style>';

        return $documents[$id] = [
            'provider' => 'adat', 'source_id' => $id, 'source_region_version' => 4,
            'name' => 'Adat '.$region['tradition'].' — '.$region['province'],
            'title' => 'Pernikahan Alya & Raka', 'event_type' => 'wedding',
            'province' => $region['province'], 'tradition' => $region['tradition'],
            'source_url' => 'https://weddingniadanroni.my.id/',
            'couple_order' => 'bride-first',
            'sample_names' => ['Alya Contoh' => 'bride_name', 'Raka Contoh' => 'groom_name', 'Alya' => 'bride_nickname', 'Raka' => 'groom_nickname'],
            'demo_photos' => [
                '/assets/images/nusantara/'.$region['scene']['id'].'/poster.png',
                '/assets/images/adat/shared/couple-portrait-v2.png',
                '/assets/images/adat/shared/bride-portrait-v2.png',
                '/assets/images/adat/shared/groom-portrait-v2.png',
            ],
            'music' => $music, 'countdown' => '2027-06-20T09:00:00+07:00',
            'head' => $head, 'body' => $body,
        ];
    }

    public static function templates(): array
    {
        $rows = [];
        foreach (self::regions() as $region) {
            $document = self::document($region['id']);
            $blocks = [];
            $styles = self::styles($region['id']);
            foreach (SourceTemplatePreview::defaults($document) as $type => $content) {
                $blocks[] = [
                    'uid' => 'adat-'.$region['id'].'-'.$type, 'type' => $type, 'visible' => true,
                    'content' => $content,
                    'style' => $styles[$type],
                ];
            }
            $thumb = 'assets/images/adat/thumbnails/adat-'.$region['id'].'.jpg';
            $rows[] = self::describe([
                'name' => $document['name'], 'slug' => 'adat-'.$region['id'],
                'category' => 'adat', 'event_type' => 'wedding',
                'preview_image' => base_url(is_file(public_path($thumb)) ? $thumb : 'assets/images/nusantara/'.$region['scene']['id'].'/poster.png'),
                'primary_color' => $region['ink'], 'secondary_color' => $region['paper'],
                'blocks' => $blocks, 'is_premium' => 0, 'status' => 'active', 'sort_order' => 10000 + $region['id'],
            ]);
        }

        return $rows;
    }

    public static function describe(array $template): array
    {
        if (! preg_match('/^adat-([1-9][0-9]*)$/', (string) ($template['slug'] ?? ''), $match)) {
            return $template;
        }
        $region = self::regions()[(int) $match[1] - 1] ?? null;
        if ($region === null) {
            return $template;
        }
        $identity = $region['identity'];

        return array_replace($template, [
            'name' => 'Adat '.$region['tradition'].' — '.$region['province'],
            'primary_color' => $region['ink'], 'secondary_color' => $region['paper'],
            'description' => $identity['summary'].' Ornamen: '.implode(', ', $identity['ornaments']).'. Gaya '.$identity['label'].'. '.implode(', ', $identity['aliases']),
            'adat' => $identity + ['province' => $region['province'], 'tradition' => $region['tradition']],
        ]);
    }

    public static function styles(int $id): array
    {
        static $styles = [];
        if (isset($styles[$id])) {
            return $styles[$id];
        }
        $region = self::regions()[$id - 1] ?? null;
        if (! $region) {
            return [];
        }
        $blocks = [];
        foreach (default_wedding_blocks() as $type => $definition) {
            $blocks[] = [
                'uid' => 'baseline-'.$type, 'type' => $type, 'visible' => true,
                'content' => $definition['content'],
                'style' => array_replace($definition['style'], [
                    'sourceTemplate' => $id, 'sourceProvider' => 'adat',
                    'backgroundColor' => $region['paper'], 'textColor' => $region['ink'],
                    'headingColor' => $region['ink'], 'accentColor' => $region['accent'],
                    'titleFontFamily' => 'serif', 'bodyFontFamily' => 'serif',
                    'backgroundImage' => '', 'regionalScene' => '', 'animation' => 'none',
                ]),
            ];
        }

        return $styles[$id] = array_column(normalize_visual_blocks($blocks), 'style', 'type');
    }
}
