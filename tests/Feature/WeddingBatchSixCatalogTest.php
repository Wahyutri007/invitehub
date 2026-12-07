<?php

namespace Tests\Feature;

use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class WeddingBatchSixCatalogTest extends TestCase
{
    public function test_sixth_batch_adds_twenty_different_wedding_sources(): void
    {
        $file = resource_path('catalog/indoinvite/batch-wedding-006.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $ids = array_column($designs, 'source_id');
        $names = array_column($designs, 'name');
        $this->assertCount(20, $ids);
        $this->assertCount(20, array_unique($ids));
        $this->assertCount(20, array_unique($names));
        $this->assertSame(['wedding' => 20], array_count_values(array_column($designs, 'event_type')));
        $manifest = json_decode(file_get_contents(base_path('docs/references/indoinvite-wedding-batch006-2026-12-03.json')), true);
        $this->assertSame(array_column($manifest['templates'], 'source_id'), $ids);
        foreach (glob(resource_path('catalog/indoinvite/batch-*.json')) as $other) {
            if ($other === $file) {
                continue;
            }
            $rows = json_decode(file_get_contents($other), true);
            $this->assertSame([], array_values(array_intersect($ids, array_column($rows, 'source_id'))));
            $this->assertSame([], array_values(array_intersect($names, array_column($rows, 'name'))));
        }
        foreach ($designs as $design) {
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$design['source_id']]);
            $this->assertNotNull($source);
            $this->assertSame('wedding', $source['event_type']);
            $this->assertSame($design['source_url'], $source['source_url']);
            $this->assertStringContainsString('/s/1952/undangan/', $source['source_url']);
            $this->assertSame('local-source-browser-render', $design['preview_origin']);
            $this->assertFileExists(public_path($design['preview_image']));
        }
    }
}
