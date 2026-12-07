<?php

use App\Support\ImportedTemplateCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
if (($argv[1] ?? '') !== '--install') {
    throw new RuntimeException('Use --install after source, browser and application checks.');
}
$designs = json_decode(file_get_contents(resource_path('catalog/ourwedding/batch-001.json')), true, flags: JSON_THROW_ON_ERROR);
if (count($designs) !== 20 || count(array_unique(array_column($designs, 'source_id'))) !== 20 || array_unique(array_column($designs, 'provider')) !== ['ourwedding']) {
    throw new RuntimeException('Expected twenty distinct Our-Wedding designs.');
}
foreach ($designs as &$design) {
    $design['source_preview'] = true;
}
unset($design);
$rows = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
foreach ($rows as &$row) {
    $row['blocks'] = normalize_visual_blocks($row['blocks']);
}
unset($row);
$slugs = array_column($rows, 'slug');
$db = DB::connection();
$fingerprint = static function () use ($db): array {
    $result = [];
    foreach ($db->getSchemaBuilder()->getTables() as $table) {
        $name = $table['name'];
        if ((! in_array($name, ['weddings', 'media_assets', 'gift_confirmations'], true) && ! str_starts_with($name, 'wedding_')) || $name === 'wedding_templates') {
            continue;
        }
        $data = $db->table($name)->orderBy('id')->get();
        $result[$name] = ['count' => $data->count(), 'sha256' => hash('sha256', $data->toJson())];
    }
    ksort($result);

    return $result;
};
$directory = storage_path('app/private/ourwedding-batch-001');
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
if (is_file($directory.'/installed.json')) {
    throw new RuntimeException('Batch already installed; inspect its receipt rather than importing again.');
}
$receipt = $db->transaction(function () use ($db, $rows, $slugs, $fingerprint, $directory): array {
    $before = $db->table('wedding_templates')->orderBy('id')->lockForUpdate()->get();
    if ($before->whereIn('slug', $slugs)->isNotEmpty()) {
        throw new RuntimeException('Reserved source identity is already installed.');
    }
    $preserved = $fingerprint();
    $sourceHashes = [];
    foreach ($before as $row) {
        if (preg_match('/^(indoinvite|akaddigitech|ourwedding)-(\d+)$/', $row->slug, $identity)) {
            $path = resource_path('catalog/'.$identity[1].'/previews/'.$identity[2].'.json');
            if (! is_file($path)) {
                continue;
            }
            $sourceHashes[$path] = hash_file('sha256', $path);
        }
    }
    $backup = $directory.'/before-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
    $json = json_encode(['wedding_templates' => $before, 'preserved' => $preserved, 'source_hashes' => $sourceHashes], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (file_put_contents($backup, $json, LOCK_EX) !== strlen($json) || hash_file('sha256', $backup) !== hash('sha256', $json)) {
        throw new RuntimeException('Backup verification failed; no catalog changes.');
    }
    $offset = (int) $before->max('sort_order');
    foreach ($rows as $index => &$row) {
        $row['sort_order'] = $offset + $index + 1;
    }
    unset($row);
    ImportedTemplateCatalog::sync($db, $rows, false);
    if ($before->toJson() !== $db->table('wedding_templates')->whereNotIn('slug', $slugs)->orderBy('id')->get()->toJson() || $preserved !== $fingerprint()) {
        throw new RuntimeException('Existing catalog or invitation data changed; rolled back.');
    }
    foreach ($sourceHashes as $path => $hash) {
        if (hash_file('sha256', $path) !== $hash) {
            throw new RuntimeException('Another source document changed during import; rolled back.');
        }
    }
    $installed = $db->table('wedding_templates')->whereIn('slug', $slugs)->select('id', 'slug', 'name', 'event_type')->orderBy('id')->get();
    if ($installed->count() !== 20) {
        throw new RuntimeException('Incorrect installed batch size; rolled back.');
    }

    return ['installed' => $installed, 'before_catalog_rows' => $before->count(), 'other_source_documents_unchanged' => count($sourceHashes), 'preserved' => $preserved, 'backup' => $backup];
});
file_put_contents($directory.'/installed.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
echo '20 Our-Wedding templates installed; '.$receipt['before_catalog_rows']." previous rows and all invitation checksums unchanged.\n";
echo 'Backup: '.$receipt['backup'].PHP_EOL;
