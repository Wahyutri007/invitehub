<?php

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (($argv[1] ?? '') !== '--apply') {
    throw new RuntimeException('Use --apply to refresh only batch002 source defaults.');
}

$directory = storage_path('app/private/family-template-20261203');
if (! is_file($directory.'/installed.json') || is_file($directory.'/region-v2-installed.json')) {
    throw new RuntimeException('Batch002 must be installed and not already refreshed.');
}
$baseline = json_decode(file_get_contents($directory.'/baseline.json'), true, flags: JSON_THROW_ON_ERROR);
$designs = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-002.json')), true, flags: JSON_THROW_ON_ERROR);
if (count($designs) !== 20 || count(array_unique(array_column($designs, 'source_id'))) !== 20) {
    throw new RuntimeException('Expected20 distinct batch002 designs.');
}
foreach ($designs as &$design) {
    $design['source_preview'] = true;
    if ((SourceTemplatePreview::document(['slug' => 'indoinvite-'.$design['source_id']])['source_region_version'] ?? 1) !== 2) {
        throw new RuntimeException('All refreshed source documents must use region version2.');
    }
}
unset($design);
$templates = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
$slugs = array_column($templates, 'slug');
$connection = DB::connection();
$fingerprints = static function () use ($connection): array {
    $result = [];
    foreach (array_keys(json_decode(file_get_contents(storage_path('app/private/family-template-20261203/baseline.json')), true)['preserved']) as $name) {
        $rows = $connection->table($name)->orderBy('id')->get();
        $result[$name] = ['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())];
    }

    return $result;
};
$connection->transaction(function () use ($connection, $templates, $slugs, $baseline, $directory, $fingerprints): void {
    $before = $connection->table('wedding_templates')->orderBy('id')->lockForUpdate()->get();
    $own = $before->whereIn('slug', $slugs);
    if ($own->count() !== 20 || $fingerprints() !== $baseline['preserved']) {
        throw new RuntimeException('Installed batch/invitation preservation preflight failed.');
    }
    if (! is_file($directory.'/rows-before-region-v2.json')) {
        file_put_contents($directory.'/rows-before-region-v2.json', $own->values()->toJson(JSON_PRETTY_PRINT));
    }
    foreach ($templates as $template) {
        $blocks = normalize_visual_blocks($template['blocks']);
        $connection->table('wedding_templates')->where('slug', $template['slug'])->update(['blocks_json' => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]);
    }
    $otherRows = $connection->table('wedding_templates')->whereNotIn('slug', $slugs)->orderBy('id')->get();
    if ($otherRows->toJson() !== $before->whereNotIn('slug', $slugs)->values()->toJson() || $fingerprints() !== $baseline['preserved']) {
        throw new RuntimeException('Other catalog rows or invitation data changed; rolled back.');
    }
    if ($connection->table('wedding_templates')->count() !== $before->count()) {
        throw new RuntimeException('Unexpected catalog count change; rolled back.');
    }
});
$receipt = ['refreshed' => 20, 'region_version' => 2, 'total' => $connection->table('wedding_templates')->count(), 'other_templates_unchanged' => true, 'invitation_tables_unchanged' => true];
file_put_contents($directory.'/region-v2-installed.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo json_encode($receipt, JSON_PRETTY_PRINT).PHP_EOL;
