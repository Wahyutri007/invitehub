<?php

// Every catalog application and edit below is rolled back.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$connection = Illuminate\Support\Facades\DB::connection();
$fingerprint = static function () use ($connection): array {
    $result = [];
    foreach (['weddings', 'wedding_blocks', 'wedding_sections'] as $table) {
        $result[$table] = hash('sha256', $connection->table($table)->orderBy('id')->get()->toJson());
    }

    return $result;
};
$before = $fingerprint();
$templates = $connection->table('wedding_templates')->where('slug', 'like', 'adat-%')->get();
if ($templates->count() < 38) throw new RuntimeException('Install the verified Adat collection first.');
$weddingId = (int) $connection->table('wedding_blocks')->orderBy('wedding_id')->value('wedding_id');
if (! $weddingId) throw new RuntimeException('A local invitation is required for rollback verification.');
$pdo = db();
$pdo->beginTransaction();
try {
    foreach ($templates as $template) {
        $expected = normalize_visual_blocks(decode_builder_json($template->blocks_json));
        apply_wedding_template($weddingId, (array) $template, 'full');
        $saved = get_wedding_blocks($weddingId);
        if (count($saved) !== count($expected) || json_encode(array_column($saved, 'style')) !== json_encode(array_column($expected, 'style'))) {
            throw new RuntimeException($template->slug.': applied blocks/styles differ');
        }
        $expected[0]['content']['subtitle'] = 'Undangan keluarga yang diedit';
        save_wedding_blocks($weddingId, $expected);
        $edited = get_wedding_blocks($weddingId);
        $source = App\Support\SourceTemplatePreview::fromBlocks($edited);
        if ($edited[0]['content']['subtitle'] !== 'Undangan keluarga yang diedit' || ($source['provider'] ?? '') !== 'adat') {
            throw new RuntimeException($template->slug.': content or provincial source identity lost after save');
        }
    }
} finally {
    if (! $pdo->inTransaction()) throw new RuntimeException('Verification transaction ended unexpectedly.');
    $pdo->rollBack();
}
if ($before !== $fingerprint()) throw new RuntimeException('Invitation fingerprints differ after rollback.');
echo $templates->count()." Adat templates: apply, edit/save and source identity passed; rollback verified.\n";
