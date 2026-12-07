<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Integration check against the installed local catalog. Every data edit is rolled back.
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(1);
});
set_schema_write_allowed(false);

$connection = DB::connection();
$fingerprint = static function () use ($connection): array {
    $result = [];
    foreach (['weddings', 'wedding_blocks', 'wedding_sections'] as $table) {
        $result[$table] = hash('sha256', $connection->table($table)->orderBy('id')->get()->toJson());
    }

    return $result;
};
$before = $fingerprint();
$pdo = db();
$designs = json_decode(file_get_contents(resource_path('catalog/ourwedding/batch-001.json')), true, flags: JSON_THROW_ON_ERROR);
$slugs = array_map(static fn ($design) => 'ourwedding-'.$design['source_id'], $designs);
$templates = $connection->table('wedding_templates')->whereIn('slug', $slugs)->get();
if ($templates->count() !== 20) {
    throw new RuntimeException('Expected twenty installed Our-Wedding templates.');
}
$weddingId = (int) $connection->table('wedding_blocks')->orderBy('wedding_id')->value('wedding_id');
if (! $weddingId || $templates->isEmpty()) {
    throw new RuntimeException('A local invitation and installed template batch are required.');
}

$pdo->beginTransaction();
try {
    foreach ($templates as $template) {
        $expected = normalize_visual_blocks(decode_builder_json($template->blocks_json));
        apply_wedding_template($weddingId, (array) $template, 'full');
        $saved = get_wedding_blocks($weddingId);
        if (count($saved) !== count($expected)) {
            throw new RuntimeException($template->slug.': incorrect component count after apply');
        }
        foreach ($saved as $index => $block) {
            if (json_encode($block['style']) !== json_encode($expected[$index]['style'])) {
                throw new RuntimeException($template->slug.': style changed when applied');
            }
        }
        $expected[0]['content']['subtitle'] = 'Verifikasi penyimpanan editor';
        save_wedding_blocks($weddingId, $expected);
        $edited = get_wedding_blocks($weddingId);
        if ($edited[0]['content']['subtitle'] !== 'Verifikasi penyimpanan editor'
            || json_encode($edited[0]['style']) !== json_encode($expected[0]['style'])) {
            throw new RuntimeException($template->slug.': edited content/style did not persist');
        }
    }
} finally {
    if (! $pdo->inTransaction()) {
        throw new RuntimeException('Verification transaction ended unexpectedly.');
    }
    $pdo->rollBack();
}
if ($before !== $fingerprint()) {
    throw new RuntimeException('Invitation fingerprints differ after rollback.');
}
echo $templates->count()." templates: apply, style parity, edit/save passed; rollback verified.\n";
