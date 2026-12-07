<?php

use App\Support\ImportedTemplateCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$connection = DB::connection();
$directory = storage_path('app/private/ourwedding-batch002-20261203');
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
$fingerprints = static function () use ($connection): array {
    $result = [];
    foreach ($connection->getSchemaBuilder()->getTables() as $table) {
        $name = $table['name'];
        if ($name !== 'wedding_templates' && (str_starts_with($name, 'wedding_') || in_array($name, ['weddings', 'media_assets', 'gift_confirmations'], true))) {
            $records = $connection->table($name)->orderBy('id')->get();
            $result[$name] = ['count' => $records->count(), 'sha256' => hash('sha256', $records->toJson())];
        }
    }
    ksort($result);

    return $result;
};
$sources = static function (): array {
    $result = [];
    foreach (glob(resource_path('catalog/*/previews/*.json')) as $file) {
        $result[str_replace('\\', '/', $file)] = hash_file('sha256', $file);
    }

    return $result;
};
$baselineFile = $directory.'/baseline.json';
$action = $argv[1] ?? '';
if ($action === '--snapshot') {
    if (is_file($baselineFile)) {
        throw new RuntimeException('Baseline already exists; preserve it.');
    }
    $baseline = ['catalog' => $connection->table('wedding_templates')->orderBy('id')->get(), 'invitations' => $fingerprints(), 'sources' => $sources()];
    file_put_contents($baselineFile, json_encode($baseline, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo 'Snapshot saved: '.count($baseline['catalog']).' templates, '.count($baseline['invitations'])." invitation tables.\n";
    exit;
}
if (! in_array($action, ['--install', '--verify'], true) || ! is_file($baselineFile)) {
    throw new RuntimeException('Use --snapshot, then --install or --verify.');
}
$baseline = json_decode(file_get_contents($baselineFile), true, flags: JSON_THROW_ON_ERROR);
$preserve = static function () use ($connection, $baseline, $fingerprints): void {
    $previous = $connection->table('wedding_templates')->whereIn('id', array_column($baseline['catalog'], 'id'))->orderBy('id')->get();
    if (json_decode($previous->toJson(), true) !== $baseline['catalog'] || $fingerprints() !== $baseline['invitations']) {
        throw new RuntimeException('An original catalog row or invitation changed; stop for reconciliation.');
    }
    foreach ($baseline['sources'] as $file => $hash) {
        if (! is_file($file) || hash_file('sha256', $file) !== $hash) {
            throw new RuntimeException('An original source document changed.');
        }
    }
};
$preserve();
if ($action === '--verify') {
    echo 'Preserved '.count($baseline['catalog']).' original catalog rows, '.count($baseline['sources']).' source documents and '.count($baseline['invitations'])." invitation tables.\n";
    exit;
}
if (is_file($directory.'/installed.json')) {
    throw new RuntimeException('Batch002 was already installed.');
}
$manifest = json_decode(file_get_contents(base_path('docs/references/ourwedding-batch002-2026-12-03.json')), true, flags: JSON_THROW_ON_ERROR);
$designs = json_decode(file_get_contents(resource_path('catalog/ourwedding/batch-002.json')), true, flags: JSON_THROW_ON_ERROR);
if (count($designs) !== 20 || array_column($designs, 'source_id') !== array_column($manifest['templates'], 'source_id')) {
    throw new RuntimeException('Expected exactly the20 reserved source IDs.');
}
foreach ($designs as &$design) {
    if ($design['provider'] !== 'ourwedding' || $design['event_type'] !== 'wedding') {
        throw new RuntimeException('Expected OurWedding wedding sources.');
    }
    $design['source_preview'] = true;
}
unset($design);
$rows = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
$receipt = $connection->transaction(function () use ($connection, $rows, $preserve, $fingerprints, $directory): array {
    $before = $connection->table('wedding_templates')->orderBy('id')->lockForUpdate()->get();
    $preserve();
    $invitations = $fingerprints();
    $effectiveSources = [];
    foreach (glob(resource_path('catalog/*/previews/*.json')) as $file) {
        if (! preg_match('/[\\\\\/]\d+\.json$/', $file)) {
            continue;
        }
        $effectiveSources[$file] = hash_file('sha256', $file);
    }
    file_put_contents($directory.'/before-install.json', json_encode(['catalog' => $before, 'invitations' => $invitations, 'sources' => $effectiveSources], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    foreach ($rows as $index => &$row) {
        if ($before->contains('slug', $row['slug']) || $before->contains('name', $row['name'])) {
            throw new RuntimeException('A source ID or design name is already present.');
        }
        $row['blocks'] = normalize_visual_blocks($row['blocks']);
        $row['sort_order'] = (int) $before->max('sort_order') + $index + 1;
    }
    unset($row);
    ImportedTemplateCatalog::sync($connection, $rows, false);
    if ($connection->table('wedding_templates')->whereIn('id', $before->pluck('id'))->orderBy('id')->get()->toJson() !== $before->toJson() || $fingerprints() !== $invitations) {
        throw new RuntimeException('Existing rows or invitation data changed; rollback.');
    }
    foreach ($effectiveSources as $file => $hash) {
        if (hash_file('sha256', $file) !== $hash) {
            throw new RuntimeException('A source changed during install; rollback.');
        }
    }
    $added = $connection->table('wedding_templates')->whereIn('slug', array_column($rows, 'slug'))->get();
    if ($added->count() !== 20 || $connection->table('wedding_templates')->count() !== $before->count() + 20) {
        throw new RuntimeException('Expected an append of exactly20 rows; rollback.');
    }

    return ['added' => 20, 'ids' => $added->pluck('id'), 'slugs' => $added->pluck('slug'), 'stored' => $connection->table('wedding_templates')->count(), 'active' => $connection->table('wedding_templates')->where('status', 'active')->count(), 'previous_rows_unchanged' => $before->count(), 'invitation_tables_unchanged' => count($invitations)];
});
file_put_contents($directory.'/installed.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo json_encode($receipt, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
