<?php

use App\Support\ImportedTemplateCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$directory = storage_path('app/private/wedding-batch002-20261203');
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
$file = $directory.'/baseline.json';
$connection = DB::connection();
$manifest = json_decode(file_get_contents(base_path('docs/references/indoinvite-wedding-batch002-2026-12-03.json')), true, flags: JSON_THROW_ON_ERROR);
$fingerprints = static function () use ($connection): array {
    $result = [];
    foreach ($connection->getSchemaBuilder()->getTables() as $table) {
        $name = $table['name'];
        if ($name === 'wedding_templates' || (! str_starts_with($name, 'wedding_') && ! in_array($name, ['weddings', 'media_assets', 'gift_confirmations'], true))) {
            continue;
        }
        $records = $connection->table($name)->orderBy('id')->get();
        $result[$name] = ['count' => $records->count(), 'sha256' => hash('sha256', $records->toJson())];
    }
    ksort($result);

    return $result;
};
if (($argv[1] ?? '') === '--snapshot') {
    if (is_file($file)) {
        throw new RuntimeException('Preserve the existing replacement baseline.');
    }
    $catalog = $connection->table('wedding_templates')->orderBy('id')->get();
    $newSlugs = array_map(static fn ($entry) => 'indoinvite-'.$entry['source_id'], $manifest['templates']);
    if ($catalog->whereIn('slug', $newSlugs)->isNotEmpty()) {
        throw new RuntimeException('A replacement source ID is already installed.');
    }
    $sourceHashes = [];
    foreach ($catalog as $row) {
        if (preg_match('/^indoinvite-(\d+)$/', $row->slug, $match)) {
            $sourceHashes[$match[1]] = hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$match[1].'.json'));
        }
    }
    $baseline = ['catalog' => $catalog, 'preserved' => $fingerprints(), 'source_hashes' => $sourceHashes, 'active' => $catalog->where('status', 'active')->count()];
    file_put_contents($file, json_encode($baseline, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    copy(resource_path('catalog/indoinvite/batch-002.json'), $directory.'/former-batch-002.json');
    echo $catalog->count().' catalog rows and '.count($baseline['preserved'])." invitation tables backed up.\n";
    exit;
}
if (($argv[1] ?? '') !== '--install' || ! is_file($file) || is_file($directory.'/installed.json')) {
    throw new RuntimeException('Use --snapshot once, then --install once after validation.');
}
$baseline = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
$designs = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-002.json')), true, flags: JSON_THROW_ON_ERROR);
$ids = array_column($designs, 'source_id');
if (count($ids) !== 20 || count(array_unique($ids)) !== 20 || $ids !== array_column($manifest['templates'], 'source_id')) {
    throw new RuntimeException('Replacement must match exactly20 reserved wedding sources.');
}
foreach ($designs as &$design) {
    if ($design['event_type'] !== 'wedding' || ! str_contains($design['source_url'], '/s/1952/undangan/')) {
        throw new RuntimeException('Wedding source account required.');
    }
    $design['source_preview'] = true;
}
unset($design);
$rows = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
foreach ($rows as $index => &$row) {
    $row['blocks'] = normalize_visual_blocks($row['blocks']);
    $row['sort_order'] = max(array_column($baseline['catalog'], 'sort_order')) + $index + 1;
}
unset($row);
$oldSlugs = array_map(static fn ($id) => 'indoinvite-'.$id, $manifest['replaces_source_ids']);
if (count($oldSlugs) !== 20 || array_intersect($oldSlugs, array_column($rows, 'slug')) !== []) {
    throw new RuntimeException('Invalid former002 identities.');
}
$connection->transaction(function () use ($connection, $baseline, $rows, $oldSlugs, $fingerprints): void {
    $before = $connection->table('wedding_templates')->orderBy('id')->lockForUpdate()->get();
    if (json_decode($before->toJson(), true) !== $baseline['catalog'] || $fingerprints() !== $baseline['preserved']) {
        throw new RuntimeException('Catalog/data changed since snapshot; reconcile before installing.');
    }
    foreach ($baseline['source_hashes'] as $id => $hash) {
        if (hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$id.'.json')) !== $hash) {
            throw new RuntimeException('An existing source document changed.');
        }
    }
    ImportedTemplateCatalog::sync($connection, $rows, false);
    $connection->table('wedding_templates')->whereIn('slug', $oldSlugs)->update(['status' => 'inactive', 'updated_at' => now()]);
    $others = $connection->table('wedding_templates')->whereIn('id', $before->whereNotIn('slug', $oldSlugs)->pluck('id'))->orderBy('id')->get();
    if ($others->toJson() !== $before->whereNotIn('slug', $oldSlugs)->values()->toJson()) {
        throw new RuntimeException('Unrelated catalog rows changed; rolled back.');
    }
    if ($fingerprints() !== $baseline['preserved'] || $connection->table('wedding_templates')->where('status', 'active')->count() !== $baseline['active']) {
        throw new RuntimeException('Invitation/active-count preservation failed; rolled back.');
    }
    if ($connection->table('wedding_templates')->whereIn('slug', $oldSlugs)->where('status', 'inactive')->count() !== 20) {
        throw new RuntimeException('Former002 rows were not fully retired; rolled back.');
    }
});
$receipt = ['wedding_added' => 20, 'former002_inactive' => 20, 'active' => $connection->table('wedding_templates')->where('status', 'active')->count(), 'stored' => $connection->table('wedding_templates')->count(), 'other_catalog_unchanged' => true, 'invitation_tables_unchanged' => count($baseline['preserved'])];
file_put_contents($directory.'/installed.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo json_encode($receipt, JSON_PRETTY_PRINT).PHP_EOL;
