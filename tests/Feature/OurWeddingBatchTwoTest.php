<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class OurWeddingBatchTwoTest extends TestCase
{
    public function test_twenty_sources_are_disjoint_from_every_other_batch_and_have_local_previews(): void
    {
        $file = resource_path('catalog/ourwedding/batch-002.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $manifest = json_decode(file_get_contents(base_path('docs/references/ourwedding-batch002-2026-12-03.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(20, $designs);
        $this->assertCount(20, array_unique(array_column($designs, 'source_id')));
        $this->assertSame(array_column($manifest['templates'], 'source_id'), array_column($designs, 'source_id'));
        foreach (glob(base_path('docs/references/ourwedding*.json')) as $reservation) {
            if (basename($reservation) === 'ourwedding-batch002-2026-12-03.json') {
                continue;
            }
            $reserved = json_decode(file_get_contents($reservation), true, flags: JSON_THROW_ON_ERROR)['templates'];
            foreach (['source_id', 'remote_id', 'source_slug', 'name'] as $key) {
                $this->assertSame([], array_values(array_intersect(array_column($designs, $key), array_column($reserved, $key))), 'Reservation conflict: '.$key);
            }
        }
        foreach (glob(resource_path('catalog/*/batch-*.json')) as $other) {
            if ($other === $file) {
                continue;
            }
            $previous = json_decode(file_get_contents($other), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([], array_values(array_intersect(array_column($designs, 'name'), array_column($previous, 'name'))));
            if (str_contains($other, 'ourwedding')) {
                $this->assertSame([], array_values(array_intersect(array_column($designs, 'source_id'), array_column($previous, 'source_id'))));
            }
        }
        foreach ($designs as $design) {
            $this->assertSame('wedding', $design['event_type']);
            $source = SourceTemplatePreview::document(['slug' => 'ourwedding-'.$design['source_id']]);
            $this->assertNotNull($source, $design['name']);
            $this->assertSame($design['source_url'], $source['source_url']);
            $this->assertFileExists(public_path($design['preview_image']));
            $this->assertStringNotContainsString('<script', $source['body']);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $source['body']);
        }
    }

    public function test_all_twenty_survive_editor_normalization_and_use_customer_names(): void
    {
        $file = resource_path('catalog/ourwedding/batch-002.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        foreach ($designs as &$design) {
            $design['source_preview'] = true;
        }
        unset($design);
        $rows = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
        $this->assertCount(20, $rows);
        foreach ($rows as $row) {
            $blocks = normalize_visual_blocks($row['blocks']);
            $source = SourceTemplatePreview::fromBlocks($blocks);
            $this->assertSame('ourwedding', $source['provider'], $row['name']);
            $composed = SourceTemplatePreview::compose($source, $blocks);
            $result = SourceTemplatePreview::personalize($composed, [
                'wedding' => ['id' => 99, 'title' => 'Pernikahan Mira Bayu', 'invitation_type' => 'wedding', 'bride_name' => 'Mira Pemilik', 'bride_nickname' => 'Mira', 'bride_parent' => 'Ibu Mira', 'groom_name' => 'Bayu Pemilik', 'groom_nickname' => 'Bayu', 'groom_parent' => 'Ayah Bayu', 'cover_photo' => base_url('assets/images/category-covers/wedding.jpg'), 'music_url' => ''],
                'blocks' => $blocks, 'events' => [['title' => 'Akad Pemilik', 'event_date' => '2027-08-19', 'event_time' => '09:30', 'venue' => 'Gedung Pemilik', 'address' => 'Jalan Pemilik']],
                'gallery' => [], 'gifts' => [], 'guest' => null, 'runtimeCaps' => [], 'isPreview' => true,
            ]);
            $this->assertStringContainsString('Mira', $result['body'], $row['name']);
            $this->assertStringContainsString('Bayu', $result['body'], $row['name']);
            $this->assertStringNotContainsString('api.our-wedding.link', $result['body'], $row['name']);
        }
    }
}
