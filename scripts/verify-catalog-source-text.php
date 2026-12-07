<?php

use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$mismatches = [];
$query = DB::table('wedding_templates')->orderBy('id');
if (in_array('--active', $argv, true)) {
    $query->where('status', 'active');
}
$catalog = $query->get();
$checked = 0;
foreach ($catalog as $template) {
    $source = SourceTemplatePreview::document((array) $template);
    if (! $source) {
        continue;
    }
    $checked++;
    $blocks = normalize_visual_blocks(decode_builder_json($template->blocks_json));
    $composed = SourceTemplatePreview::compose($source, $blocks);
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$composed['body'], LIBXML_NONET);
    $xpath = new DOMXPath($dom);
    $text = [];
    foreach ($xpath->query('//*[@data-source-content]//h1 | //*[@data-source-content]//h2 | //*[@data-source-content]//h3 | //*[@data-source-content]//p') as $node) {
        $value = preg_replace('/^[\s\x{00a0}]+|[\s\x{00a0}]+$/u', '', $node->textContent);
        if ($value !== '') {
            $text[] = $value;
        }
    }
    if ($text !== $source['text']) {
        $mismatches[] = ['id' => $source['source_id'], 'kind' => $source['event_type'] ?? 'wedding', 'missing' => array_values(array_diff($source['text'], $text)), 'extra' => array_values(array_diff($text, $source['text']))];
    }
}
$baseline = json_decode(file_get_contents(storage_path('app/private/family-template-20261203/baseline.json')), true, flags: JSON_THROW_ON_ERROR);
$originalRows = $catalog->whereIn('slug', array_column($baseline['catalog'], 'slug'))->values();
if (json_decode($originalRows->toJson(), true) !== $baseline['catalog']) {
    throw new RuntimeException('Original20 catalog rows changed.');
}
foreach ($baseline['source_hashes'] as $id => $hash) {
    if (hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$id.'.json')) !== $hash) {
        throw new RuntimeException('An original source document changed.');
    }
}
foreach ($baseline['preserved'] as $name => $expected) {
    $rows = DB::table($name)->orderBy('id')->get();
    if (['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())] !== $expected) {
        throw new RuntimeException('Invitation preservation mismatch: '.$name);
    }
}
echo json_encode(['catalog_checked' => $checked, 'kinds' => $catalog->countBy('event_type'), 'original20_catalog_and_sources_unchanged' => true, 'invitation_tables_unchanged' => count($baseline['preserved']), 'mismatches' => $mismatches], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
exit($mismatches ? 1 : 0);
