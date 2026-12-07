<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class AqiqahSourceTemplateTest extends TestCase
{
    public function test_import_preserves_the_aqiqah_event_type(): void
    {
        $design = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-001.json')), true)[0];
        $design['event_type'] = 'aqiqah';
        $rows = ImportedTemplateCatalog::build([$design], default_wedding_blocks(), base_url(), public_path());
        $this->assertSame('aqiqah', $rows[0]['event_type']);
    }

    public function test_source_child_and_family_fields_use_escaped_owner_values(): void
    {
        $source = ['source_id' => 393, 'head' => '', 'body' => '<main><h1 data-source-owner-field="bride_name">Contoh Anak</h1><p data-source-owner-field="bride_parent">Keluarga Contoh</p><p data-source-demo-only>Turut mengundang: Kerabat Contoh</p></main>', 'music' => '', 'demo_photos' => []];
        $document = SourceTemplatePreview::personalize($source, $this->ownerData());
        $this->assertStringContainsString('Anak &lt;Test&gt;', $document['body']);
        $this->assertStringContainsString('Ayah dan Ibu Test', $document['body']);
        foreach (['Contoh Anak', 'Keluarga Contoh', 'Kerabat Contoh', '<Test>'] as $sample) {
            $this->assertStringNotContainsString($sample, $document['body']);
        }
    }

    public function test_twenty_distinct_aqiqah_sources_keep_owner_data_and_local_assets(): void
    {
        $designs = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-aqiqah-003.json')), true);
        $this->assertCount(20, $designs);
        $this->assertCount(20, array_unique(array_column($designs, 'source_id')));
        foreach ($designs as &$design) {
            $design['source_preview'] = true;
        }
        unset($design);
        $rows = ImportedTemplateCatalog::build($designs, default_wedding_blocks(), base_url(), public_path());
        foreach ($rows as $row) {
            $this->assertSame('aqiqah', $row['event_type']);
            $source = SourceTemplatePreview::document($row);
            $this->assertNotNull($source);
            $this->assertSame(array_keys(SourceTemplatePreview::defaults($source)), array_column($row['blocks'], 'type'));
            $document = SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, normalize_visual_blocks($row['blocks'])), $this->ownerData());
            $this->assertStringContainsString('Anak', $document['body'], $row['slug']);
            $this->assertStringContainsString('Ayah dan Ibu Test', $document['body'], $row['slug']);
            foreach (['Andi Nurul', 'Karim Jamir', 'Mardiana Darwis', 'Fajerin Hidayat', 'Leanning Fatmadika'] as $sample) {
                $this->assertStringNotContainsString($sample, $document['body'], $row['slug']);
            }
            foreach ($source['demo_photos'] as $photo) {
                $this->assertStringNotContainsString($photo, $document['head'].$document['body'], $row['slug']);
            }
            $this->assertDoesNotMatchRegularExpression('/<script|\\son[a-z]+\\s*=|<form[^>]+action=/i', $source['body']);
            preg_match_all('~/assets/templates/indoinvite/[a-f0-9]+\\.[a-z0-9]+~', $source['head'].$source['body'].$source['music'], $assets);
            foreach (array_unique($assets[0]) as $asset) {
                $this->assertFileExists(public_path(ltrim($asset, '/')));
            }
        }
        foreach (glob(resource_path('catalog/indoinvite/batch-*.json')) as $file) {
            if (basename($file) === 'batch-aqiqah-003.json') {
                continue;
            }
            $other = json_decode(file_get_contents($file), true);
            $this->assertSame([], array_values(array_intersect(array_column($designs, 'source_id'), array_column($other, 'source_id'))));
        }
    }

    public function test_personalization_replaces_event_facts_in_every_reserved_source(): void
    {
        $manifest = json_decode(file_get_contents(base_path('docs/references/indoinvite-aqiqah-20-2026-12-03.json')), true);
        foreach ($manifest['templates'] as $entry) {
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$entry['source_id']]);
            $document = SourceTemplatePreview::personalize($source, $this->ownerData());
            foreach (['Acara Anak Test', 'Gedung Test Jalan Baru', '2030', 'Ayah dan Ibu Test'] as $owner) {
                $this->assertStringContainsString($owner, $document['body'], (string) $entry['source_id']);
            }
            foreach (['Andi Nurul', 'Karim Jamir', 'Mardiana Darwis', 'Fajerin Hidayat', 'Leanning Fatmadika', 'Jl. Manggis', 'Kabupaten Bone', '03/12', 'The Wedding Of', 'Si pria?', 'Si Wanita?'] as $sample) {
                $this->assertStringNotContainsString($sample, $document['body'], (string) $entry['source_id']);
            }
        }
    }

    public function test_standalone_event_dates_follow_the_owner_or_clear_when_no_event_exists(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'indoinvite-108']);
        foreach ([true, false] as $hasEvent) {
            $data = $this->ownerData();
            if (! $hasEvent) {
                $data['events'] = [];
            }
            $result = SourceTemplatePreview::personalize($source, $data);
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$result['body']);
            $xpath = new \DOMXPath($dom);
            $this->assertSame($hasEvent ? 'Senin' : '', trim($xpath->query('//*[@id="detail-h3-id1"]')->item(0)->textContent));
            $this->assertSame($hasEvent ? '17.06.2030' : '', trim($xpath->query('//*[@id="detail-h1-id1"]')->item(0)->textContent));
        }
    }

    private function ownerData(): array
    {
        return [
            'wedding' => ['id' => 8, 'invitation_type' => 'aqiqah', 'title' => 'Aqiqah Anak Test', 'bride_name' => 'Anak <Test>', 'bride_parent' => 'Ayah dan Ibu Test', 'groom_name' => '', 'cover_photo' => base_url('assets/images/category-covers/aqiqah.jpg')],
            'guest' => null, 'events' => [['event_type' => 'aqiqah', 'title' => 'Acara Anak Test', 'event_date' => '2030-06-17', 'event_time' => '09:15', 'venue' => 'Gedung Test', 'address' => 'Jalan Baru']], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => [], 'isPreview' => false,
        ];
    }
}
