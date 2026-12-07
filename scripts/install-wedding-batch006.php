<?php

use App\Support\ImportedTemplateCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    $message = $error->getPrevious()?->getMessage() ?? $error->getMessage();
    fwrite(STDERR, substr($message, 0, 1000).PHP_EOL);
    exit(1);
});
set_schema_write_allowed(false);
$directory = storage_path('app/private/wedding-batch006-20261203');
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
$originalFile = $directory.'/baseline.json';
$reconciledFile = $directory.'/baseline-reconciled.json';
$file = is_file($reconciledFile) ? $reconciledFile : $originalFile;
$connection = DB::connection();
$manifest = json_decode(file_get_contents(base_path('docs/references/indoinvite-wedding-batch006-2026-12-03.json')), true, flags: JSON_THROW_ON_ERROR);
$fingerprints = static function () use ($connection, $file): array {
    $result = [];
    // Installation checks the exact tables already frozen by the snapshot.
    $tables = is_file($file)
        ? array_map(static fn ($name) => ['name' => $name], array_keys(json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['preserved']))
        : $connection->getSchemaBuilder()->getTables();
    foreach ($tables as $table) {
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
if (($argv[1] ?? '') === '--reconcile') {
    if (! is_file($originalFile) || is_file($reconciledFile) || is_file($directory.'/installed.json')) {
        throw new RuntimeException('Reconcile only once before installation; retain the original snapshot.');
    }
    $original = json_decode(file_get_contents($originalFile), true, flags: JSON_THROW_ON_ERROR);
    $current = $connection->table('wedding_templates')->orderBy('id')->get();
    $previous = $current->whereIn('id', array_column($original['catalog'], 'id'))->values();
    if (json_decode($previous->toJson(), true) !== $original['catalog'] || $fingerprints() !== $original['preserved']) {
        throw new RuntimeException('Original rows or invitation data changed; reconciliation refused.');
    }
    foreach ($original['source_hashes'] as $id => $hash) {
        if (hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$id.'.json')) !== $hash) {
            throw new RuntimeException('An original source changed; reconciliation refused.');
        }
    }
    $newSlugs = array_map(static fn ($entry) => 'indoinvite-'.$entry['source_id'], $manifest['templates']);
    if ($current->whereIn('slug', $newSlugs)->isNotEmpty()) {
        throw new RuntimeException('Our append IDs are already installed.');
    }
    $hashes = [];
    foreach ($current as $row) {
        if (preg_match('/^indoinvite-(\d+)$/', $row->slug, $match)) {
            $hashes[$match[1]] = hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$match[1].'.json'));
        }
    }
    file_put_contents($reconciledFile, json_encode(['catalog' => $current, 'preserved' => $original['preserved'], 'source_hashes' => $hashes, 'active' => $current->where('status', 'active')->count(), 'original_catalog_unchanged' => count($original['catalog'])], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo 'Original'.count($original['catalog']).' rows unchanged; effective baseline includes '.$current->count()." rows.\n";
    exit;
}
if (($argv[1] ?? '') === '--snapshot') {
    if (is_file($file)) {
        throw new RuntimeException('Preserve the existing append baseline.');
    }
    $catalog = $connection->table('wedding_templates')->orderBy('id')->get();
    $newSlugs = array_map(static fn ($entry) => 'indoinvite-'.$entry['source_id'], $manifest['templates']);
    if ($catalog->whereIn('slug', $newSlugs)->isNotEmpty()) {
        throw new RuntimeException('A source ID is already installed.');
    }
    $hashes = [];
    foreach ($catalog as $row) {
        if (preg_match('/^indoinvite-(\d+)$/', $row->slug, $match)) {
            $hashes[$match[1]] = hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$match[1].'.json'));
        }
    }
    file_put_contents($file, json_encode(['catalog' => $catalog, 'preserved' => $fingerprints(), 'source_hashes' => $hashes, 'active' => $catalog->where('status', 'active')->count()], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo $catalog->count()." catalog rows and12 invitation tables backed up.\n";
    exit;
}
if (($argv[1] ?? '') !== '--install' || ! is_file($file) || is_file($directory.'/installed.json')) {
    throw new RuntimeException('Snapshot once, validate the batch, then install once.');
}
$baseline = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
$designs = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-wedding-006.json')), true, flags: JSON_THROW_ON_ERROR);
$ids = array_column($designs, 'source_id');
if (count($ids) !== 20 || count(array_unique($ids)) !== 20 || $ids !== array_column($manifest['templates'], 'source_id')) {
    throw new RuntimeException('Expected the20 reserved unique sources.');
}
foreach ($designs as &$design) {
    if ($design['event_type'] !== 'wedding' || ! str_contains($design['source_url'], '/s/1952/undangan/')) {
        throw new RuntimeException('Only wedding sources from the selected public account are allowed.');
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
$connection->transaction(function () use ($connection, $baseline, $rows, $fingerprints): void {
    $before = $connection->table('wedding_templates')->orderBy('id')->lockForUpdate()->get();
    if (json_decode($before->toJson(), true) !== $baseline['catalog'] || $fingerprints() !== $baseline['preserved']) {
        throw new RuntimeException('State changed since snapshot; reconcile before appending.');
    }
    foreach ($rows as $row) {
        if ($before->contains('slug', $row['slug']) || $before->contains('name', $row['name'])) {
            throw new RuntimeException('A source or design name is already installed.');
        }
    }
    foreach ($baseline['source_hashes'] as $id => $hash) {
        if (hash_file('sha256', resource_path('catalog/indoinvite/previews/'.$id.'.json')) !== $hash) {
            throw new RuntimeException('An existing source document changed.');
        }
    }
    ImportedTemplateCatalog::sync($connection, $rows, false);
    $preserved = $connection->table('wedding_templates')->whereIn('id', $before->pluck('id'))->orderBy('id')->get();
    if ($preserved->toJson() !== $before->toJson() || $fingerprints() !== $baseline['preserved']) {
        throw new RuntimeException('Existing catalog or invitation data changed; rolled back.');
    }
    if ($connection->table('wedding_templates')->count() !== $before->count() + 20 || $connection->table('wedding_templates')->where('status', 'active')->count() !== $baseline['active'] + 20) {
        throw new RuntimeException('Append counts failed; rolled back.');
    }
});
$receipt = ['added_wedding' => 20, 'active' => $connection->table('wedding_templates')->where('status', 'active')->count(), 'stored' => $connection->table('wedding_templates')->count(), 'previous_catalog_unchanged' => count($baseline['catalog']), 'invitation_tables_unchanged' => count($baseline['preserved'])];
file_put_contents($directory.'/installed.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo json_encode($receipt, JSON_PRETTY_PRINT).PHP_EOL;
