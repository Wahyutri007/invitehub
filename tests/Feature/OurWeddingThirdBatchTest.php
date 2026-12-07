<?php

namespace Tests\Feature;

use App\Support\SourceTemplatePreview;
use App\Support\ImportedTemplateCatalog;
use Tests\TestCase;

class OurWeddingThirdBatchTest extends TestCase
{
    public function test_catalog_builds_twenty_rows_with_original_local_mockups(): void
    {
        $designs = json_decode(file_get_contents(resource_path('catalog/ourwedding/batch-003.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($designs as &$design) $design['source_preview'] = true;
        unset($design);
        $rows = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
        $this->assertCount(20, $rows);
        foreach ($rows as $row) $this->assertSame('ourwedding', $row['blocks'][0]['style']['sourceProvider']);
    }
    public function test_twenty_additional_wedding_themes_do_not_overlap_other_sessions(): void
    {
        $file = resource_path('catalog/ourwedding/batch-003.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(20, $designs);
        foreach (['source_id', 'remote_id', 'source_slug', 'name'] as $field) {
            $this->assertCount(20, array_unique(array_column($designs, $field)));
        }
        foreach (glob(base_path('docs/references/ourwedding*.json')) as $otherFile) {
            if (str_contains($otherFile, 'batch003-')) {
                continue;
            }
            $other = json_decode(file_get_contents($otherFile), true, flags: JSON_THROW_ON_ERROR)['templates'];
            foreach (['source_id', 'remote_id', 'source_slug'] as $field) {
                $this->assertSame([], array_values(array_intersect(array_column($designs, $field), array_column($other, $field))));
            }
        }
        foreach ($designs as $design) {
            $this->assertSame('ourwedding', $design['provider']);
            $this->assertSame('wedding', $design['event_type']);
            $source = SourceTemplatePreview::document(['slug' => 'ourwedding-'.$design['source_id']]);
            $this->assertNotNull($source);
            $this->assertSame($design['remote_id'], $source['remote_id']);
            $this->assertStringContainsString('data-open-invite', $source['body']);
            $this->assertDoesNotMatchRegularExpression('/<(?:script|iframe)\b|\son[a-z]+\s*=/i', $source['body']);
            $this->assertFileExists(public_path($design['preview_image']));
            $this->assertDoesNotMatchRegularExpression('~(?:src|poster)=["\']https?://|url\(["\']?https?://~i', $source['body']);
            preg_match_all('~(?:src|href)=["\'](/assets/[^"\']+)~', $source['head'].$source['body'], $assets);
            foreach (array_unique($assets[1]) as $asset) {
                $this->assertFileExists(public_path(ltrim(html_entity_decode($asset), '/')));
            }
        }
    }

    public function test_all_twenty_themes_replace_cover_and_separate_event_data(): void
    {
        $designs = json_decode(file_get_contents(resource_path('catalog/ourwedding/batch-003.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($designs as &$design) $design['source_preview'] = true;
        unset($design);
        $rows = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
        foreach ($designs as $index => $design) {
            $source = SourceTemplatePreview::compose(SourceTemplatePreview::document(['slug' => 'ourwedding-'.$design['source_id']]), $rows[$index]['blocks']);
            $document = SourceTemplatePreview::personalize($source, [
                'wedding' => ['id' => 13, 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira Pemilik', 'bride_nickname' => 'Mira', 'bride_parent' => 'Ibu Mira', 'groom_name' => 'Bayu Pemilik', 'groom_nickname' => 'Bayu', 'groom_parent' => 'Ayah Bayu', 'cover_photo' => '/owner-cover.jpg', 'music_url' => ''],
                'events' => [
                    ['title' => 'Acara Mira', 'event_date' => '2029-05-15', 'event_time' => '09:30', 'venue' => 'Rumah Mira', 'address' => 'Mawar', 'map_url' => 'https://maps.google.com/?q=Mira'],
                    ['title' => 'Acara Bayu', 'event_date' => '2030-06-16', 'event_time' => '14:45', 'venue' => 'Rumah Bayu', 'address' => 'Melati', 'map_url' => 'https://maps.google.com/?q=Bayu'],
                ],
                'guest' => ['guest_name' => 'Tamu Pemilik'], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => [], 'blocks' => $rows[$index]['blocks'],
            ]);
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$document['body']);
            $xpath = new \DOMXPath($dom);
            $cover = $xpath->query('//*[@data-source-cover]')->item(0)->textContent;
            foreach (['Mira', 'Bayu', '2029', 'Tamu Pemilik'] as $value) {
                $this->assertStringContainsString($value, $cover, $design['name']);
            }
            $events = $xpath->query('//*[@data-ow-event-index]');
            $this->assertSame(2, $events->length, $design['name']);
            $this->assertSame(2, $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," data_acara_cli ")]')->length, $design['name']);
            foreach ([['2029', '09:30', 'Rumah Mira Mawar'], ['2030', '14:45', 'Rumah Bayu Melati']] as $index => $values) {
                foreach ($values as $value) {
                    $this->assertStringContainsString($value, $events->item($index)->textContent, $design['name']);
                }
            }
        }
    }
}
