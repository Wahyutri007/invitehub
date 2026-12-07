<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
use App\Support\ImportedTemplateCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$directory = storage_path('app/private/family-template-20261203');
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
$file = $directory.'/baseline.json';
$connection = DB::connection();
$fingerprints = static function () use ($connection): array {
    $result = [];
    foreach ($connection->getSchemaBuilder()->getTables() as $table) {
        $name = $table['name'];
        if ((! in_array($name, ['weddings', 'media_assets', 'gift_confirmations'], true) && ! str_starts_with($name, 'wedding_')) || $name === 'wedding_templates') {
            continue;
        }
        $rows = $connection->table($name)->orderBy('id')->get();
        $result[$name] = ['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())];
    }
    ksort($result);

    return $result;
};

if (($argv[1] ?? '') === '--snapshot') {
    if (is_file($file)) {
        throw new RuntimeException('A baseline already exists; do not replace the original evidence.');
    }
    $catalog = $connection->table('wedding_templates')->orderBy('id')->get();
    if ($catalog->count() !== 20) {
        throw new RuntimeException('Expected the original20 installed templates.');
    }
    $hashes = [];
    foreach ($catalog as $row) {
        if (! preg_match('/^indoinvite-(\d+)$/', $row->slug, $match)) {
            throw new RuntimeException('Unexpected original template identity.');
        }
        $hashes[$match[1]] = hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$match[1].'.json'));
    }
    file_put_contents($file, json_encode(['catalog' => $catalog, 'preserved' => $fingerprints(), 'source_hashes' => $hashes], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo "Original20 catalog rows and invitation fingerprints backed up.\n";
    exit;
}
if (($argv[1] ?? '') !== '--install' || ! is_file($file)) {
    throw new RuntimeException('Run --snapshot before --install.');
}
if (is_file($directory.'/installed.json')) {
    throw new RuntimeException('This batch is already recorded as installed; inspect the receipt instead of reinstalling.');
}
$baseline = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
$designs = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-002.json')), true, flags: JSON_THROW_ON_ERROR);
if (count($designs) !== 20 || count(array_unique(array_column($designs, 'source_id'))) !== 20) {
    throw new RuntimeException('Expected20 unique new source designs.');
}
$types = array_count_values(array_column($designs, 'event_type'));
if (($types['khitanan'] ?? 0) !== 10 || ($types['aqiqah'] ?? 0) !== 10) {
    throw new RuntimeException('Expected10 Khitanan and10 Aqiqah themes.');
}
$oldSlugs = array_column($baseline['catalog'], 'slug');
foreach ($designs as &$design) {
    if (in_array('indoinvite-'.$design['source_id'], $oldSlugs, true)) {
        throw new RuntimeException('New batch overlaps an original template.');
    }
    $design['source_preview'] = true;
}
unset($design);
$templates = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
foreach ($templates as &$template) {
    $template['blocks'] = normalize_visual_blocks($template['blocks']);
}
unset($template);
$connection->transaction(function () use ($connection, $templates, $baseline, $fingerprints, $oldSlugs): void {
    $previousCatalog = $connection->table('wedding_templates')->orderBy('id')->lockForUpdate()->get();
    foreach ($templates as $template) {
        if ($previousCatalog->contains('slug', $template['slug'])) {
            throw new RuntimeException('A new batch slug is already installed; inspect before retrying.');
        }
    }
    if ($fingerprints() !== $baseline['preserved']) {
        throw new RuntimeException('Invitation data changed since baseline; reconcile before installing.');
    }
    foreach ($baseline['source_hashes'] as $id => $hash) {
        if (hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$id.'.json')) !== $hash) {
            throw new RuntimeException('An original source document changed.');
        }
    }
    ImportedTemplateCatalog::sync($connection, $templates);
    $oldRows = $connection->table('wedding_templates')->whereIn('slug', $oldSlugs)->orderBy('id')->get();
    if (json_decode($oldRows->toJson(), true) !== $baseline['catalog']) {
        throw new RuntimeException('Original catalog rows changed; rolled back.');
    }
    $preservedCatalog = $connection->table('wedding_templates')->whereIn('id', $previousCatalog->pluck('id'))->orderBy('id')->get();
    if ($preservedCatalog->toJson() !== $previousCatalog->toJson()) {
        throw new RuntimeException('Another session\'s catalog rows changed; rolled back.');
    }
    if ($connection->table('wedding_templates')->count() !== $previousCatalog->count() + 20 || $fingerprints() !== $baseline['preserved']) {
        throw new RuntimeException('Post-install preservation check failed; rolled back.');
    }
});
$receipt = ['installed_at' => date('c'), 'added' => 20, 'total' => $connection->table('wedding_templates')->count(), 'kinds' => $types, 'previous20_unchanged' => true, 'other_session_templates_unchanged' => true, 'invitations_unchanged' => true];
file_put_contents($directory.'/installed.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo json_encode($receipt, JSON_PRETTY_PRINT).PHP_EOL;
