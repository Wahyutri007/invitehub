<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class ExtraWeddingTemplateCatalogTest extends TestCase
{
    public function test_wedding_addition_keeps_the_previous_twenty_templates_available(): void
    {
        $restoredPath = resource_path('catalog/indoinvite/batch-extra-family-005.json');
        $this->assertFileExists($restoredPath);
        $restored = json_decode(file_get_contents($restoredPath), true, flags: JSON_THROW_ON_ERROR);
        $original = json_decode(file_get_contents(resource_path('catalog/indoinvite/archive/batch-extra-004-family-2026-12-03.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($original, $restored);
        $this->assertCount(20, $restored);
        $rows = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url());
        $slugs = array_column($rows, 'slug');
        $this->assertGreaterThanOrEqual(100, count($rows));
        $this->assertCount(count($rows), array_unique($slugs));
        foreach ($restored as $design) {
            $this->assertContains('indoinvite-'.$design['source_id'], $slugs);
        }
    }

    public function test_extra_batch_uses_twenty_distinct_wedding_sources(): void
    {
        $path = resource_path('catalog/indoinvite/batch-extra-004.json');
        $designs = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $ids = array_column($designs, 'source_id');
        $this->assertCount(20, $ids);
        $this->assertCount(20, array_unique($ids));

        foreach (glob(resource_path('catalog/indoinvite/batch-*.json')) as $otherPath) {
            if ($otherPath === $path) {
                continue;
            }
            $other = json_decode(file_get_contents($otherPath), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([], array_values(array_intersect($ids, array_column($other, 'source_id'))));
        }

        foreach ($designs as $design) {
            $this->assertSame('wedding', $design['event_type'], $design['name']);
            $this->assertStringContainsString('/s/1952/undangan/', $design['source_url']);
            $document = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$design['source_id']]);
            $this->assertNotNull($document);
            $this->assertSame('wedding', $document['event_type']);
            $this->assertStringContainsString('/s/1952/undangan/', $document['source_url']);
            $this->assertFileExists(public_path($design['preview_image']));
        }
    }
}
