<?php

use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$id = (int) ($argv[1] ?? 0);
$sourceDocument = SourceTemplatePreview::document(['slug' => 'ourwedding-'.$id]);
if (! $sourceDocument) {
    throw new RuntimeException('Missing Our-Wedding source document.');
}
$isBuilder = false;
if (in_array('--personalized', $argv, true)) {
    $data = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    if (isset($data['blocks'])) {
        $sourceDocument = SourceTemplatePreview::compose($sourceDocument, $data['blocks']);
    }
    $sourceDocument = SourceTemplatePreview::personalize($sourceDocument, $data);
}
echo json_encode(['base' => rtrim(base_url(), '/'), 'html' => view('public.source-template-preview', compact('sourceDocument', 'isBuilder'))->render(), 'types' => array_keys(SourceTemplatePreview::defaults($sourceDocument))], JSON_THROW_ON_ERROR);
