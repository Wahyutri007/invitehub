<?php

namespace Tests\Feature;

use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class BatchTwoWeddingTemplateCatalogTest extends TestCase
{
    public function test_batch_two_contains_twenty_unique_wedding_sources_instead_of_child_events(): void
    {
        $path = resource_path('catalog/indoinvite/batch-002.json');
        $designs = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $ids = array_column($designs, 'source_id');
        $this->assertCount(20, $ids);
        $this->assertCount(20, array_unique($ids));
        $this->assertSame(['wedding' => 20], array_count_values(array_column($designs, 'event_type')));
        foreach (glob(resource_path('catalog/indoinvite/batch-*.json')) as $otherPath) {
            if ($otherPath === $path) {
                continue;
            }
            $other = json_decode(file_get_contents($otherPath), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([], array_values(array_intersect($ids, array_column($other, 'source_id'))));
        }
        foreach ($designs as $design) {
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$design['source_id']]);
            $this->assertNotNull($source);
            $this->assertSame('wedding', $source['event_type']);
            $this->assertSame($design['source_url'], $source['source_url']);
            $this->assertStringContainsString('/s/1952/undangan/', $source['source_url']);
            $this->assertFileExists(public_path($design['preview_image']));
        }
    }
}
