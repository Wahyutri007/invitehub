<?php

use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$directory = storage_path('app/responsive-audit');
$fixture = json_decode(file_get_contents(storage_path('app/user-workspace-research/fixture.json')), true);
$query = db()->prepare('SELECT * FROM weddings WHERE id=? AND user_id=?');
$query->execute([$fixture['weddings']['owner'], $fixture['users']['owner']]);
$wedding = $query->fetch();
if (!$wedding) {
    throw new RuntimeException('Responsive test invitation is missing.');
}
$query = db()->prepare('SELECT * FROM wedding_galleries WHERE wedding_id=? ORDER BY id DESC LIMIT 2');
$query->execute([$wedding['id']]);
$gallery = array_reverse($query->fetchAll());
$wedding['bride_name'] = 'Naya Responsif';
$wedding['groom_name'] = 'Arga Responsif';
$wedding['bride_nickname'] = 'Naya';
$wedding['groom_nickname'] = 'Arga';
$wedding['title'] = 'Pernikahan Naya & Arga';
$guest = ['id' => 0, 'guest_name' => 'Bapak/Ibu Tamu Responsif', 'personal_slug' => '', 'max_pax' => 2];
$events = [['event_type' => 'akad', 'title' => 'Akad Nikah', 'event_date' => '2027-04-12', 'event_time' => '10.00 WIB', 'venue' => 'Gedung Bersama', 'address' => 'Jalan Kenangan 12', 'map_url' => 'https://maps.google.com/?q=Jakarta']];
$gifts = $comments = [];
$runtimeCaps = ['music' => false, 'gift' => false];
$isPreview = true;
$isBuilder = false;
$templates = get_wedding_templates(true);
$documents = [];
foreach (['indoinvite', 'akaddigitech', 'ourwedding'] as $provider) {
    $template = collect($templates)->first(fn ($row) => str_starts_with($row['slug'], $provider.'-') && $row['event_type'] === 'wedding');
    $blocks = $template['blocks'];
    $sourceDocument = SourceTemplatePreview::compose(SourceTemplatePreview::document($template), $blocks);
    $sourceDocument = SourceTemplatePreview::personalize($sourceDocument, compact('wedding', 'guest', 'events', 'gallery', 'gifts', 'comments', 'runtimeCaps', 'isPreview', 'blocks'));
    $html = view('public.source-template-preview', compact('sourceDocument', 'isBuilder', 'isPreview'))->render();
    file_put_contents($directory.'/personalized-'.$provider.'.html', $html);
    $documents[] = ['provider' => $provider, 'id' => $template['id'], 'file' => 'personalized-'.$provider.'.html'];
}
$query = db()->prepare('SELECT relative_path,width,height FROM media_assets WHERE user_id=? AND wedding_id=? ORDER BY id DESC LIMIT 3');
$query->execute([$fixture['users']['owner'], $wedding['id']]);
$uploads = array_reverse($query->fetchAll());
$invitation = ['id' => $wedding['id'], 'slug' => $wedding['slug']];
file_put_contents($directory.'/personalized.json', json_encode(compact('documents', 'uploads', 'invitation'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode(['documents' => count($documents), 'ratios' => array_map(fn ($upload) => $upload['width'].'x'.$upload['height'], $uploads)]);
