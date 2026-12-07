<?php

use App\Support\OurWeddingSource;
use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$entries = json_decode(file_get_contents(__DIR__.'/../docs/references/ourwedding-batch002-2026-12-03.json'), true, flags: JSON_THROW_ON_ERROR)['templates'];
$reports = [];
foreach ($entries as $entry) {
    $source = SourceTemplatePreview::document(['slug' => 'ourwedding-'.$entry['source_id']]);
    if (! $source) {
        throw new RuntimeException('Missing '.$entry['name']);
    }
    $blocks = [];
    foreach (SourceTemplatePreview::defaults($source) as $type => $content) {
        $blocks[] = ['type' => $type, 'visible' => true, 'content' => $content, 'style' => []];
    }
    $source = SourceTemplatePreview::compose($source, $blocks);
    $document = OurWeddingSource::personalize($source, [
        'wedding' => ['id' => 13, 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira Pemilik', 'bride_nickname' => 'Mira', 'bride_parent' => 'Ibu Mira', 'groom_name' => 'Bayu Pemilik', 'groom_nickname' => 'Bayu', 'groom_parent' => 'Ayah Bayu', 'cover_photo' => base_url('assets/images/category-covers/religious.jpg'), 'bride_photo' => base_url('assets/images/category-covers/aqiqah.jpg'), 'groom_photo' => base_url('assets/images/category-covers/birthday.jpg'), 'music_url' => ''],
        'events' => [
            ['title' => 'Acara Mira', 'event_date' => '2029-05-15', 'event_time' => '09:30', 'venue' => 'Rumah Mira', 'address' => 'Mawar', 'map_url' => 'https://maps.google.com/?q=Mira'],
            ['title' => 'Acara Bayu', 'event_date' => '2030-06-16', 'event_time' => '14:45', 'venue' => 'Rumah Bayu', 'address' => 'Melati', 'map_url' => 'https://maps.google.com/?q=Bayu'],
        ],
        'guest' => ['guest_name' => 'Tamu Pemilik'], 'gallery' => [['image_url' => base_url('assets/images/category-covers/general.jpg'), 'caption' => 'Galeri Pemilik']],
        'gifts' => [['bank_name' => 'Bank Pemilik', 'account_number' => '1122334455', 'account_name' => 'Mira Pemilik']],
        'comments' => [], 'runtimeCaps' => [],
    ]);
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.$document['body']);
    $xpath = new DOMXPath($dom);
    $failures = [];
    foreach (['Mira Pemilik', 'Bayu Pemilik'] as $value) {
        if (! str_contains($dom->textContent, $value)) {
            $failures[] = 'Missing '.$value;
        }
    }
    foreach (['Adinda Mawaria', 'John Doe', 'Lorem ipsum'] as $value) {
        if (str_contains($dom->textContent, $value)) {
            $failures[] = 'Demo retained: '.$value;
        }
    }
    $cards = $xpath->query('//*[@data-ow-event-index or @data-ow-event-slot]');
    if ($cards->length !== 2) {
        $failures[] = 'Two independent event cards required';
    }
    foreach ([['Acara Mira', '2029', '09:30', 'Rumah Mira', 'Mawar'], ['Acara Bayu', '2030', '14:45', 'Rumah Bayu', 'Melati']] as $index => $values) {
        foreach ($values as $value) {
            if (! str_contains($cards->item($index)?->textContent ?? '', $value)) {
                $failures[] = 'Event'.$index.' missing '.$value;
            }
        }
    }
    $cover = $xpath->query('//*[@data-source-cover]')->item(0);
    foreach (['Mira', 'Bayu'] as $value) {
        if (! str_contains($cover?->textContent ?? '', $value)) {
            $failures[] = 'Cover missing '.$value;
        }
    }
    foreach (['bride' => 'aqiqah', 'groom' => 'birthday'] as $role => $photo) {
        $portrait = $xpath->query('//*[@data-ow-photo="'.$role.'"]//img')->item(0);
        if ($portrait && ! str_contains($portrait->getAttribute('src'), '/'.$photo.'.jpg')) {
            $failures[] = 'Owner '.$role.' portrait missing';
        }
    }
    foreach ($source['demo_photos'] ?? [] as $photo) {
        if (str_contains($document['body'], $photo)) {
            $failures[] = 'Demo photo retained';
        }
    }
    if (str_contains($source['body'], 'data-ow-gallery') && ! $xpath->query('//*[@data-ow-gallery]//img[@alt="Galeri Pemilik"]')->length) {
        $failures[] = 'Owner gallery missing';
    }
    if (str_contains($document['body'], 'Mary ') || str_contains($document['body'], 'Presets ')) {
        $failures[] = 'Demo cover name retained';
    }
    foreach ($xpath->query('//form') as $form) {
        if (preg_match('~https?://(?:[^/]*owlink|[^/]*our-wedding)~i', $form->getAttribute('action'))) {
            $failures[] = 'External form retained';
        }
    }
    $reports[] = ['source_id' => $source['source_id'], 'name' => $entry['name'], 'passed' => ! $failures, 'errors' => $failures];
}
file_put_contents(storage_path('app/ourwedding-research/batch-002/owner-report.json'), json_encode($reports, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo json_encode($reports, JSON_PRETTY_PRINT).PHP_EOL;
exit(count(array_filter($reports, static fn ($row) => ! $row['passed'])) ? 1 : 0);
