<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class AdditionalWeddingBatchTest extends TestCase
{
    public function test_batch_seven_adds_twenty_distinct_wedding_sources(): void
    {
        $file = resource_path('catalog/indoinvite/batch-wedding-extra-007.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $ids = array_column($designs, 'source_id');
        $this->assertCount(20, $ids);
        $this->assertCount(20, array_unique($ids));

        foreach (glob(resource_path('catalog/indoinvite/batch-*.json')) as $otherFile) {
            if ($otherFile === $file) {
                continue;
            }
            $other = json_decode(file_get_contents($otherFile), true, flags: JSON_THROW_ON_ERROR);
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

        $rows = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url());
        $this->assertGreaterThanOrEqual(120, count($rows));
        $this->assertCount(count($rows), array_unique(array_column($rows, 'slug')));
    }
}
