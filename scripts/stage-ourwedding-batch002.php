<?php

use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$manifest = json_decode(file_get_contents(base_path('docs/references/ourwedding-batch002-2026-12-03.json')), true, flags: JSON_THROW_ON_ERROR);
$result = [];
foreach ($manifest['templates'] as $entry) {
    $sourceDocument = SourceTemplatePreview::document(['slug' => 'ourwedding-'.$entry['source_id']]);
    if (! $sourceDocument) {
        if (in_array('--available', $argv, true)) {
            continue;
        }
        throw new RuntimeException('Missing source '.$entry['name']);
    }
    $isBuilder = false;
    $result[] = ['id' => $entry['source_id'], 'name' => $entry['name'], 'music' => $sourceDocument['music'] ?? '', 'text' => $sourceDocument['text'] ?? [], 'html' => view('public.source-template-preview', compact('sourceDocument', 'isBuilder'))->render(), 'types' => array_keys(SourceTemplatePreview::defaults($sourceDocument))];
}
echo json_encode(['base' => rtrim(base_url(), '/'), 'pages' => $result], JSON_THROW_ON_ERROR);
