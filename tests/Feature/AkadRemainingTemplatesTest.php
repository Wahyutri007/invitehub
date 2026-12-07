<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class AkadRemainingTemplatesTest extends TestCase
{
    public function test_remaining_twelve_wedding_sources_are_distinct_and_local(): void
    {
        $file = resource_path('catalog/akaddigitech/batch-002.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $previous = json_decode(file_get_contents(resource_path('catalog/akaddigitech/batch-001.json')), true, flags: JSON_THROW_ON_ERROR);
        $ids = array_column($designs, 'source_id');
        $this->assertCount(12, $designs);
        $this->assertCount(12, array_unique($ids));
        $this->assertSame([], array_values(array_intersect($ids, array_column($previous, 'source_id'))));
        foreach ($designs as $design) {
            $this->assertSame('akaddigitech', $design['provider']);
            $this->assertSame('wedding', $design['event_type']);
            $source = SourceTemplatePreview::document(['slug' => 'akaddigitech-'.$design['source_id']]);
            $this->assertSame($design['source_url'], $source['source_url']);
            $this->assertDoesNotMatchRegularExpression('/<(?:script|iframe)\b|<link[^>]+https?:/i', $source['body']);
            $this->assertArrayHasKey('sample_names', $source);
            $this->assertContains('events', $source['region_types']);
            $this->assertSame(hash_file('sha256', public_path(ltrim($source['thumbnail'], '/'))), hash_file('sha256', public_path($design['preview_image'])));
        }
    }

    public function test_owner_names_two_separate_events_and_story_replace_all_demo_details(): void
    {
        $designs = json_decode(file_get_contents(resource_path('catalog/akaddigitech/batch-002.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($designs as $design) {
            $source = SourceTemplatePreview::document(['slug' => 'akaddigitech-'.$design['source_id']]);
            $row = ImportedTemplateCatalog::build([$design + ['source_preview' => true]], default_wedding_blocks(), base_url(), public_path())[0];
            $source = SourceTemplatePreview::compose($source, $row['blocks']);
            $document = SourceTemplatePreview::personalize($source, [
                'wedding' => ['id' => 1, 'title' => 'Pernikahan Mira dan Bayu', 'bride_name' => 'Mira Pemilik', 'bride_nickname' => 'Mira', 'bride_parent' => 'Ibu Mira', 'groom_name' => 'Bayu Pemilik', 'groom_nickname' => 'Bayu', 'groom_parent' => 'Ayah Bayu', 'cover_photo' => base_url('assets/images/category-covers/aqiqah.jpg')],
                'events' => [
                    ['title' => 'Acara Perempuan', 'event_date' => '2027-05-15', 'event_time' => '09:30', 'venue' => 'Rumah Mira', 'address' => 'Jalan Mawar', 'map_url' => 'https://maps.google.com/?q=Mira'],
                    ['title' => 'Acara Lelaki', 'event_date' => '2028-06-16', 'event_time' => '14:45', 'venue' => 'Rumah Bayu', 'address' => 'Jalan Melati', 'map_url' => 'https://maps.google.com/?q=Bayu'],
                ],
                'guest' => ['guest_name' => 'Tamu Pemilik'], 'gallery' => [], 'gifts' => [], 'runtimeCaps' => [],
            ]);
            $dom = new \DOMDocument;
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="UTF-8">'.$document['body']);
            $xpath = new \DOMXPath($dom);
            $cover = $xpath->query('//*[@data-source-cover]')->item(0)->textContent;
            foreach (['Mira', 'Bayu'] as $name) {
                $this->assertStringContainsString($name, $cover, $design['name'].': cover');
            }
            $this->assertStringNotContainsString('Ayah Bayu', $cover, $design['name']);
            $initials = $xpath->query('//*[@data-source-owner-field="bride_initial" or @data-source-owner-field="groom_initial"]');
            if ($initials->length >= 2) {
                $this->assertContains('M', array_map(static fn ($node) => $node->textContent, iterator_to_array($initials)), $design['name']);
                $this->assertContains('B', array_map(static fn ($node) => $node->textContent, iterator_to_array($initials)), $design['name']);
            }
            $cards = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," data_acara_cli ")]');
            $this->assertCount(2, $cards, $design['name']);
            foreach ([['Acara Perempuan', '2027', '09:30', 'Rumah Mira Jalan Mawar'], ['Acara Lelaki', '2028', '14:45', 'Rumah Bayu Jalan Melati']] as $index => $expected) {
                foreach ($expected as $value) {
                    $this->assertStringContainsString($value, $cards->item($index)->textContent, $design['name'].': event '.$index);
                }
            }
            foreach (['Islamic Center', 'Auditorium Masjid', '09 : 00', '10 : 00', 'Syahril', 'ditempat kerja', 'Lorem ipsum', 'IPhone tilde'] as $demo) {
                $this->assertStringNotContainsString($demo, $dom->textContent, $design['name']);
            }
            foreach ($xpath->query('//a[@data-source-calendar]') as $calendar) {
                parse_str(parse_url($calendar->getAttribute('href'), PHP_URL_QUERY), $query);
                $this->assertSame('Pernikahan Mira dan Bayu', $query['text'] ?? null, $design['name']);
                $this->assertStringStartsWith('20270515T023000Z/', $query['dates'] ?? '', $design['name']);
                $this->assertSame('Rumah Mira Jalan Mawar', $query['location'] ?? null, $design['name']);
            }
        }
    }
}
