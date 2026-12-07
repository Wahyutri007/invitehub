<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class SourceTemplatePreviewTest extends TestCase
{
    public function test_legacy_wedding_catalog_without_an_intro_block_retains_its_source_greeting(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'indoinvite-521']);
        $blocks = [];
        foreach (SourceTemplatePreview::defaults($source) as $type => $content) {
            if ($type !== 'intro') {
                $blocks[] = ['type' => $type, 'uid' => 'legacy-'.$type, 'visible' => true, 'content' => $content, 'style' => ['sourceTemplate' => 521]];
            }
        }
        $document = SourceTemplatePreview::compose($source, $blocks);
        $this->assertStringContainsString('Atas Rahmat Tuhan Yang Maha Esa', $document['body']);
    }

    public function test_catalog_preserves_original_and_second_wedding_batches_with_distinct_source_documents(): void
    {
        $rows = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url());
        $original = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-001.json')), true);
        $second = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-002.json')), true);
        $this->assertCount(20, $original);
        $this->assertCount(20, $second);
        $this->assertSame(['wedding' => 20], array_count_values(array_column($second, 'event_type')));
        $this->assertSame([], array_values(array_intersect(array_column($original, 'source_id'), array_column($second, 'source_id'))));
        $this->assertGreaterThanOrEqual(40, count($rows));
        $this->assertCount(count($rows), array_unique(array_column($rows, 'slug')));
        foreach ($rows as $row) {
            $document = SourceTemplatePreview::document($row);
            $this->assertNotNull($document, $row['slug']);
            $this->assertSame($row['event_type'], $document['event_type'] ?? 'wedding', $row['slug']);
            $blocks = normalize_visual_blocks($row['blocks']);
            $this->assertSame($document['source_id'], $blocks[0]['style']['sourceTemplate']);
            $this->assertSame($document['source_id'], SourceTemplatePreview::fromBlocks($blocks)['source_id']);
            $this->assertSame(array_keys(SourceTemplatePreview::defaults($document)), array_column($blocks, 'type'));
            $this->assertFalse(str_contains($document['body'], '<script'), $row['slug'].': script retained');
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $document['body']);
            $this->assertDoesNotMatchRegularExpression('/<form[^>]+action=/i', $document['body']);
        }
    }

    public function test_personalized_templates_use_owner_data_and_local_form_contracts(): void
    {
        foreach (ImportedTemplateCatalog::load(default_wedding_blocks(), base_url()) as $row) {
            $source = SourceTemplatePreview::document($row);
            $document = SourceTemplatePreview::compose($source, $row['blocks']);
            $childEvent = in_array($row['event_type'], ['khitanan', 'aqiqah'], true);
            $wedding = ['id' => 8, 'invitation_type' => $row['event_type'], 'title' => $childEvent ? 'Syukuran Mira Test' : 'Pernikahan Mira dan Bayu', 'bride_name' => 'Mira Test', 'bride_nickname' => 'Mira', 'bride_parent' => 'Ibu Mira', 'groom_name' => $childEvent ? '' : 'Bayu Test', 'groom_nickname' => $childEvent ? '' : 'Bayu', 'groom_parent' => $childEvent ? '' : 'Ayah Bayu', 'cover_photo' => base_url('uploads/test-owner-mira.jpg'), 'music_url' => ''];
            $document = SourceTemplatePreview::personalize($document, [
                'wedding' => $wedding, 'guest' => null, 'events' => [['event_type' => 'akad', 'title' => 'Akad Kami', 'event_date' => '2027-03-20', 'event_time' => '10:30', 'venue' => 'Gedung Test', 'address' => 'Jalan Test', 'map_url' => 'https://maps.google.com/?q=Test']],
                'gallery' => [['image_url' => base_url('uploads/test-owner-mira-gallery.jpg'), 'caption' => 'Foto kami']],
                'gifts' => [['bank_name' => 'Bank Test', 'account_name' => 'Mira Test', 'account_number' => '1122334455']],
                'comments' => [], 'runtimeCaps' => ['music' => true], 'isPreview' => false,
            ]);
            $this->assertStringContainsString('Mira', $document['body'], $row['slug']);
            $this->assertStringContainsString($childEvent ? 'Ibu Mira' : 'Bayu', $document['body'], $row['slug']);
            file_put_contents(storage_path('app/indoinvite-research/source-validation/personalized-'.$source['source_id'].'.html'), $document['body']);
            $this->assertFalse(str_contains($document['body'], 'Tobias Justin'), $row['slug'].': demo name');
            foreach ($source['demo_photos'] as $photo) {
                $this->assertStringNotContainsString($photo, $document['head'].$document['body'], $row['slug']);
            }
            $this->assertFalse(str_contains($document['body'], '12345678'), $row['slug'].': demo bank account');
            $this->assertStringNotContainsString('https://indoinvite.com/ucapan', $document['body']);
            if (str_contains($source['body'], 'kehadiran_cli')) {
                $this->assertStringContainsString('api/rsvp.php', $document['body'], $row['slug']);
                $this->assertStringContainsString('name="attendance"', $document['body']);
                $this->assertStringContainsString('name="pax"', $document['body']);
            }
        }
    }

    public function test_editor_content_escapes_markup_and_historical_blocks_keep_native_renderer(): void
    {
        $this->assertNull(SourceTemplatePreview::fromBlocks([['type' => 'cover', 'style' => ['importedSource' => 161]]]));
        $doc = SourceTemplatePreview::document(['slug' => 'indoinvite-161']);
        $blocks = [['type' => 'cover', 'uid' => 'safe-cover', 'visible' => true, 'content' => ['title' => '<img src=x onerror=alert(1)>']]];
        $edited = SourceTemplatePreview::compose($doc, $blocks, true);
        $this->assertStringContainsString('&lt;img', $edited['body']);
        $this->assertStringNotContainsString('<img src=x', $edited['body']);
        $this->assertStringContainsString('contenteditable="true"', $edited['body']);
    }

    public function test_owner_event_facts_and_parents_replace_every_source_layout(): void
    {
        foreach (ImportedTemplateCatalog::load(default_wedding_blocks(), base_url()) as $row) {
            $document = SourceTemplatePreview::personalize(SourceTemplatePreview::compose(SourceTemplatePreview::document($row), $row['blocks']), $this->ownerData() + ['blocks' => $row['blocks']]);
            [, $xpath] = $this->parse($document['body']);
            $cards = $xpath->query('//*[@data-source-kind="events" or contains(concat(" ",normalize-space(@class)," ")," data_acara_cli ")]');
            $this->assertGreaterThan(0, $cards->length, $row['slug']);
            foreach (['Akad Kami', '2027', '10:30', 'Gedung Test', 'Jalan Test'] as $fact) {
                $this->assertTrue(str_contains($xpath->document->textContent, $fact), $row['slug'].': missing owner fact '.$fact);
            }
            foreach ($cards as $card) {
                if (str_contains(' '.$card->getAttribute('class').' ', ' data_acara_cli ')) {
                    foreach (['Akad Kami', '2027', '10:30', 'Gedung Test', 'Jalan Test'] as $fact) {
                        $this->assertTrue(str_contains($card->textContent, $fact), $row['slug'].': missing owner fact '.$fact);
                    }
                }
                $this->assertFalse(str_contains($card->textContent, '2025'), $row['slug'].': demo date remains');
                $this->assertFalse(str_contains($card->textContent, 'Samai Jauh'), $row['slug'].': demo time remains');
                $this->assertFalse(str_contains($card->textContent, 'Jakarta'), $row['slug'].': demo venue remains');
            }
            foreach (['pria' => 'Ayah Bayu', 'wanita' => 'Ibu Mira'] as $role => $parent) {
                foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," data_'.$role.'_cli ")]') as $profile) {
                    $this->assertTrue(str_contains($profile->textContent, $parent), $row['slug'].': owner parent missing');
                    $this->assertFalse(str_contains($profile->textContent, 'Jakarta'), $row['slug'].': demo profile address remains');
                }
            }
            $this->assertFalse(str_contains($xpath->query('//body')->item(0)->textContent, '2025'), $row['slug'].': demo date remains outside event cards');
        }
    }

    public function test_absent_and_hidden_source_sections_stay_hidden(): void
    {
        $row = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url())[0];
        foreach ([false, true] as $delete) {
            $blocks = $row['blocks'];
            foreach ($blocks as &$block) {
                if ($block['type'] === 'gifts') {
                    $block['visible'] = false;
                }
            }
            unset($block);
            if ($delete) {
                $blocks = array_values(array_filter($blocks, fn ($block) => $block['type'] !== 'gifts'));
            }
            $document = SourceTemplatePreview::compose(SourceTemplatePreview::document($row), $blocks);
            [, $xpath] = $this->parse($document['body']);
            foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," titip_hadiah_cli ")]') as $region) {
                $this->assertGreaterThan(0, $xpath->query('ancestor-or-self::*[@hidden]', $region)->length, 'Hidden gift data must not reappear publicly.');
            }
        }
        $withoutCover = array_values(array_filter($row['blocks'], fn ($block) => $block['type'] !== 'cover'));
        $this->assertSame(161, SourceTemplatePreview::fromBlocks($withoutCover)['source_id']);
    }

    public function test_saved_source_reordering_styles_and_body_are_rendered(): void
    {
        $row = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url())[0];
        $byType = array_column($row['blocks'], null, 'type');
        $byType['cover']['style']['backgroundColor'] = '#123abc';
        $byType['cover']['style']['headingColor'] = '#cd12ef';
        $byType['cover']['style']['titleSize'] = 54;
        $byType['cover']['style']['alignment'] = 'left';
        $byType['story']['content']['body'] = 'Cerita kami yang ditulis pemilik';
        $blocks = [$byType['cover'], $byType['gallery'], $byType['events'], $byType['story']];
        $document = SourceTemplatePreview::compose(SourceTemplatePreview::document($row), $blocks);
        [, $xpath] = $this->parse($document['body']);
        $gallery = $xpath->query('//*[@data-block-type="gallery"]')->item(0);
        $events = $xpath->query('//*[@data-block-type="events"]')->item(0);
        $this->assertNotNull($gallery);
        $this->assertNotNull($events);
        $this->assertLessThan($xpath->evaluate('count(preceding::*)', $events), $xpath->evaluate('count(preceding::*)', $gallery));
        $this->assertStringContainsString('#123abc', $document['body']);
        $this->assertStringContainsString('#cd12ef', $document['body']);
        $this->assertStringContainsString('font-size:54px', $document['body']);
        $this->assertStringContainsString('text-align:left', $document['body']);
        $personalized = SourceTemplatePreview::personalize($document, $this->ownerData() + ['blocks' => $blocks]);
        $this->assertTrue(str_contains($personalized['body'], 'Cerita kami yang ditulis pemilik'));
    }

    public function test_hidden_gift_block_does_not_publish_owner_bank_data(): void
    {
        $row = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url())[0];
        $blocks = array_values(array_filter($row['blocks'], fn ($block) => $block['type'] !== 'gifts'));
        $data = $this->ownerData();
        $data['gifts'] = [['bank_name' => 'Private bank', 'account_number' => '887766554433', 'account_name' => 'Private owner']];
        $document = SourceTemplatePreview::personalize(SourceTemplatePreview::compose(SourceTemplatePreview::document($row), $blocks), $data + ['blocks' => $blocks]);
        $this->assertFalse(str_contains($document['body'], '887766554433'));
    }

    public function test_empty_owner_story_does_not_publish_the_demo_couples_story(): void
    {
        $row = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url())[0];
        $document = SourceTemplatePreview::personalize(SourceTemplatePreview::compose(SourceTemplatePreview::document($row), $row['blocks']), $this->ownerData() + ['blocks' => $row['blocks']]);
        $this->assertFalse(str_contains($document['body'], 'Pertemuan Di Kereta Api'));
    }

    public function test_saved_database_block_shape_keeps_requested_order(): void
    {
        $row = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url())[0];
        $byType = array_column($row['blocks'], null, 'type');
        $blocks = [];
        foreach (['cover', 'gallery', 'events', 'story'] as $type) {
            $block = $byType[$type];
            $block['block_type'] = $block['type'];
            $block['block_uid'] = $block['uid'];
            $block['is_visible'] = $block['visible'];
            unset($block['type'], $block['uid'], $block['visible']);
            $blocks[] = $block;
        }
        $document = SourceTemplatePreview::compose(SourceTemplatePreview::document($row), $blocks);
        [, $xpath] = $this->parse($document['body']);
        $gallery = $xpath->query('//*[@data-block-type="gallery"]')->item(0);
        $events = $xpath->query('//*[@data-block-type="events"]')->item(0);
        $this->assertNotNull($gallery);
        $this->assertNotNull($events);
        $this->assertLessThan($xpath->evaluate('count(preceding::*)', $events), $xpath->evaluate('count(preceding::*)', $gallery));
    }

    private function ownerData(): array
    {
        return [
            'wedding' => ['id' => 8, 'title' => 'Pernikahan Mira dan Bayu', 'bride_name' => 'Mira Test', 'bride_nickname' => 'Mira', 'bride_parent' => 'Ibu Mira', 'groom_name' => 'Bayu Test', 'groom_nickname' => 'Bayu', 'groom_parent' => 'Ayah Bayu', 'cover_photo' => base_url('assets/images/category-covers/wedding.jpg'), 'music_url' => ''],
            'guest' => null, 'events' => [['event_type' => 'akad', 'title' => 'Akad Kami', 'event_date' => '2027-03-20', 'event_time' => '10:30', 'venue' => 'Gedung Test', 'address' => 'Jalan Test', 'map_url' => 'https://maps.google.com/?q=Test']],
            'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => ['music' => true], 'isPreview' => false,
        ];
    }

    private function parse(string $html): array
    {
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return [$document, new \DOMXPath($document)];
    }
}
