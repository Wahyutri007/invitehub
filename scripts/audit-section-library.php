<?php

use App\Support\InvitationSectionCatalog;
use App\Support\InvitationSectionComposer;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$catalog = InvitationSectionCatalog::load();
$items = $catalog->items(['allow_premium_assets' => 1]);
$previous = [];
$typeFilter = null;
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--type=')) {
        $typeFilter = substr($argument, 7);
    }
}
if ($typeFilter !== null || in_array('--builtin', $argv, true)) {
    $previousFile = storage_path('app/section-editor/catalog-render-final.json');
    if (! is_file($previousFile)) {
        $previousFile = storage_path('app/section-editor/catalog-render-results.json');
    }
    $previous = json_decode(file_get_contents($previousFile), true, flags: JSON_THROW_ON_ERROR);
    $items = array_values(array_filter($items, static fn ($item) => $typeFilter !== null ? $item['type'] === $typeFilter : $item['template_id'] === null));
}
if (in_array('--failed', $argv, true)) {
    $previous = json_decode(file_get_contents(storage_path('app/section-editor/catalog-render-results.json')), true, flags: JSON_THROW_ON_ERROR);
    $failedKeys = array_column(array_filter($previous, static fn ($row) => $row['status'] !== 'passed'), 'key');
    $items = array_values(array_filter($items, static fn ($item) => in_array($item['key'], $failedKeys, true)));
}
$sample = template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1, 'slug' => 'audit-bagian-undangan'];
$sample['title'] = 'Pengujian bagian undangan';
$sample['bride_name'] = $sample['bride_nickname'] = 'Naya Uji';
$sample['groom_name'] = $sample['groom_nickname'] = 'Arga Uji';
$context = [
    'wedding' => $sample, 'guest' => null, 'guestRsvp' => null, 'isPreview' => true,
    'events' => [['event_type' => 'akad', 'title' => 'Akad Uji', 'event_date' => '2027-01-12', 'event_time' => '10.00 WIB', 'venue' => 'Gedung Uji', 'address' => 'Jalan Uji', 'map_url' => 'https://maps.google.com/?q=Bandung']],
    'gallery' => [['image_url' => base_url('assets/images/illustrated-invitations/couple-garden.webp'), 'caption' => 'Kenangan']],
    'gifts' => [['bank_name' => 'Bank Contoh', 'account_number' => '000000', 'account_name' => 'Naya Uji']],
    'comments' => [], 'runtimeCaps' => ['gift' => true, 'music' => false],
];
$results = [];
foreach ($items as $index => $item) {
    try {
        $preset = $catalog->resolve($item['key']);
        $block = ['block_uid' => 'audit-'.$index, 'block_type' => $item['type'], 'content' => $preset['block']['content'], 'style' => []];
        $html = InvitationSectionComposer::frame($preset, $block, $context);
        if (! str_contains($html, 'data-section-root')) {
            throw new RuntimeException('Selected section did not survive extraction.');
        }
        if ($item['type'] === 'cover' && ! str_contains($html, 'data-open-invite')) {
            throw new RuntimeException('Opening cover has no working opener.');
        }
        $results[] = ['key' => $item['key'], 'type' => $item['type'], 'status' => 'passed'];
    } catch (Throwable $error) {
        $results[] = ['key' => $item['key'], 'type' => $item['type'], 'status' => 'failed', 'error' => $error->getMessage()];
        echo $item['key'].': '.$error->getMessage().PHP_EOL;
    }
    if (($index + 1) % 100 === 0) {
        echo ($index + 1).'/'.count($items).PHP_EOL;
    }
}
if ($previous) {
    $updated = array_column($results, null, 'key');
    $merged = array_map(static fn ($row) => $updated[$row['key']] ?? $row, $previous);
    file_put_contents(storage_path('app/section-editor/catalog-render-final.json'), json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
} else {
    file_put_contents(storage_path('app/section-editor/catalog-render-results.json'), json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}
$failed = array_filter($results, static fn ($result) => $result['status'] !== 'passed');
echo json_encode(['total' => count($results), 'passed' => count($results) - count($failed), 'failed' => count($failed)]);
exit($failed ? 1 : 0);
