<?php

use App\Support\InvitationSections;
use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$base = rtrim(base_url(), '/');
$gallery = InvitationSections::gallery([['src' => '/old-one.jpg', 'caption' => 'Kenangan pertama'], ['src' => '/old-two.jpg', 'caption' => 'Kenangan kedua'], ['src' => '/old-three.jpg', 'caption' => 'Kenangan ketiga']]);
$single = InvitationSections::gallery([['src' => '/old-single.jpg', 'caption' => 'Satu kenangan']]);
$story = InvitationSections::story("12 Juni 2022|Awal Pertemuan|Kami berkenalan dan mulai berbagi cerita.\n15 Agustus 2024|Lamaran|Dua keluarga bertemu dalam suasana hangat.\n20 Desember 2026|Hari Bahagia|Kami memulai perjalanan baru bersama.");
$fixture = '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="'.$base.'/assets/css/invitation-sections.css"><script src="'.$base.'/assets/js/invitation-sections.js" defer></script><style>body{margin:0;background:#fcfcf8;color:#30493c;font:16px Georgia,serif}main{padding:28px 22px;box-sizing:border-box}h1,h2{text-align:center}section{max-width:820px;margin:auto}</style></head><body><main class="invite-page"><section id="gallery"><h2>Galeri Kenangan</h2>'.$gallery.'</section><section id="single">'.$single.'</section><section id="story"><h1>Our Story</h1>'.$story.'</section></main></body></html>';
$templates = [];
foreach (DB::table('wedding_templates')->where('status', 'active')->orderBy('id')->get(['id', 'slug', 'name', 'event_type']) as $row) {
    $source = SourceTemplatePreview::document((array) $row);
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    if ($source) {
        $dom->loadHTML('<?xml encoding="UTF-8">'.$source['body']);
    }
    $xpath = new DOMXPath($dom);
    $hasGallery = $source && $xpath->query('//*[@data-ow-gallery or @data-source-kind="gallery" or @data-source-region="gallery" or contains(concat(" ",normalize-space(@class)," ")," galery_cli ")]//*[self::img or @data-bg or @data-img or @data-foto-asli or (@style and contains(@style,"url("))]')->length > 0;
    $templates[] = (array) $row + ['borrowed' => $source ? InvitationSections::photoSources($xpath, $source['demo_photos'] ?? []) : [], 'has_gallery' => $hasGallery];
}
echo json_encode(compact('base', 'fixture', 'templates'), JSON_THROW_ON_ERROR);
