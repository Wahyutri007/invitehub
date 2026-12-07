<?php

use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;

// Read-only rendering for source validation before catalog installation.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$id = (int) ($argv[1] ?? 0);
$sourceDocument = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$id]);
if (! $sourceDocument) {
    throw new RuntimeException('Missing source document.');
}
$isBuilder = false;
echo json_encode([
    'base' => rtrim(base_url(), '/'),
    'html' => view('public.source-template-preview', compact('sourceDocument', 'isBuilder'))->render(),
    'types' => array_keys(SourceTemplatePreview::defaults($sourceDocument)),
], JSON_THROW_ON_ERROR);
