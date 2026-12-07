<?php

use App\Support\InvitationIllustrations;
use App\Support\InvitationSections;
use App\Support\InvitationThemeMedia;
use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$affected = [];
$total = 0;
$decoration = new ReflectionMethod(InvitationSections::class, 'decoration');
$photoUrl = new ReflectionMethod(InvitationSections::class, 'isPhotoUrl');
foreach (db()->query("SELECT id,name,slug,event_type,blocks_json FROM wedding_templates WHERE status='active' ORDER BY id")->fetchAll() as $template) {
    $source = SourceTemplatePreview::document($template);
    if (! $source) {
        continue;
    }
    $total++;
    $context = InvitationThemeMedia::forTemplate($template) + ['preview' => true];
    $source = SourceTemplatePreview::compose($source, InvitationIllustrations::blocks(decode_builder_json($template['blocks_json']), $template['event_type'], $context));
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$source['body']);
    $xpath = new DOMXPath($dom);
    $current = InvitationSections::photoSources($xpath, $source['demo_photos'] ?? []);
    $previous = [];
    foreach ($xpath->query('//*[@data-ow-photo or @data-ow-gallery or @data-source-kind="gallery" or @data-source-region="gallery" or contains(concat(" ",normalize-space(@class)," ")," galery_cli ") or contains(concat(" ",normalize-space(@class)," ")," foto_cli ") or contains(concat(" ",normalize-space(@class)," ")," data_foto_cli ") or contains(concat(" ",normalize-space(@class)," ")," cover-background ") or contains(concat(" ",normalize-space(@class)," ")," image-separator-background ")]') as $region) {
        foreach ($xpath->query('descendant-or-self::*[@src or @data-bg or @data-img or @data-src or @data-foto-asli or @style]', $region) as $node) {
            if ($decoration->invoke(null, $node)) {
                continue;
            }
            $urls = array_map(fn ($key) => $node->getAttribute($key), ['src', 'data-bg', 'data-img', 'data-src', 'data-foto-asli']);
            preg_match_all('/url\(\s*["\']?(.*?)["\']?\s*\)/i', $node->getAttribute('style'), $matches);
            foreach (array_merge($urls, $matches[1]) as $url) {
                $url = trim($url, '"\' ');
                if ($photoUrl->invoke(null, $url)) {
                    $previous[] = $url;
                }
            }
        }
    }
    $ornaments = array_values(array_diff(array_unique($previous), $current));
    if ($ornaments) {
        $affected[] = ['id' => $template['id'], 'name' => $template['name'], 'slug' => $template['slug'], 'preserved_artwork' => $ornaments];
    }
}
echo json_encode(['source_templates' => $total, 'affected' => $affected], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
