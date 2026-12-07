<?php

namespace Tests\Feature;

use App\Support\AdatTemplateCatalog;
use App\Support\DesignCatalog;
use App\Support\ImportedTemplateCatalog;
use App\Support\InvitationIllustrations;
use App\Support\InvitationSections;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class AdatTemplateCatalogTest extends TestCase
{
    public function test_every_province_has_a_distinct_editable_adat_template_with_local_art(): void
    {
        $rows = AdatTemplateCatalog::templates();
        $this->assertCount(38, array_unique(array_column(AdatTemplateCatalog::regions(), 'province')));
        $this->assertGreaterThanOrEqual(38, count($rows));
        $this->assertCount(count($rows), array_unique(array_column($rows, 'slug')));
        foreach ($rows as $row) {
            $this->assertSame('adat', $row['category']);
            $this->assertSame('wedding', $row['event_type']);
            $this->assertContains('adat', DesignCatalog::tags($row));
            $document = SourceTemplatePreview::document($row);
            $this->assertNotNull($document, $row['slug']);
            $blocks = normalize_visual_blocks($row['blocks']);
            $this->assertSame($document['source_id'], SourceTemplatePreview::fromBlocks($blocks)['source_id']);
            $this->assertSame('adat', $blocks[0]['style']['sourceProvider']);
            foreach (['cover', 'intro', 'couple', 'events', 'gallery', 'rsvp', 'gifts', 'footer'] as $type) {
                $this->assertContains($type, array_column($blocks, 'type'));
            }
            preg_match_all('~(?:src|href)="(/assets/[^"?]+)~', $document['head'].$document['body'], $matches);
            foreach (array_unique($matches[1]) as $asset) {
                $this->assertFileExists(public_path(ltrim($asset, '/')), $row['slug'].': '.$asset);
            }
            $this->assertDoesNotMatchRegularExpression('/<script|\son[a-z]+\s*=|<form[^>]+action=/i', $document['body']);
        }
        $catalog = DesignCatalog::build($rows, ['category' => 'adat', 'q' => 'Minangkabau'], null);
        $this->assertGreaterThan(0, $catalog['total']);
        $this->assertContains('adat', ImportedTemplateCatalog::PROVIDERS);
        $this->assertNotSame('available', InvitationIllustrations::thumbnail(['slug' => 'adat-3', 'preview_image' => 'available']));
    }

    public function test_applied_adat_template_uses_customer_details_and_local_response_forms(): void
    {
        $row = AdatTemplateCatalog::templates()[2];
        $source = SourceTemplatePreview::document($row);
        $blocks = normalize_visual_blocks($row['blocks']);
        $data = [
            'wedding' => ['id' => 8, 'title' => 'Pernikahan Rani dan Dimas', 'bride_name' => 'Rani Test', 'bride_nickname' => 'Rani', 'bride_parent' => 'Orang Tua Rani', 'groom_name' => 'Dimas Test', 'groom_nickname' => 'Dimas', 'groom_parent' => 'Orang Tua Dimas', 'cover_photo' => base_url('uploads/pasangan-test.webp'), 'bride_photo' => base_url('uploads/rani-test.webp'), 'groom_photo' => base_url('uploads/dimas-test.webp')],
            'blocks' => $blocks, 'guest' => ['guest_name' => 'Keluarga Test'],
            'events' => [['event_type' => 'akad', 'title' => 'Akad Kami', 'event_date' => '2027-05-20', 'event_time' => '09:30 WIB', 'venue' => 'Gedung Test', 'address' => 'Alamat Test', 'map_url' => 'https://maps.google.com/?q=test']],
            'gallery' => [['image_url' => base_url('uploads/galeri-test.webp'), 'caption' => 'Kenangan']],
            'gifts' => [['bank_name' => 'Bank Test', 'account_name' => 'Rani Test', 'account_number' => '123009988']],
            'comments' => [], 'runtimeCaps' => ['music' => true], 'isPreview' => false,
        ];
        $document = SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, $blocks), $data);
        foreach (['Rani Test', 'Dimas Test', 'Orang Tua Rani', 'Orang Tua Dimas', 'Keluarga Test', 'Gedung Test', '2027', '123009988', 'api/rsvp.php', 'uploads/galeri-test.webp'] as $expected) {
            $this->assertStringContainsString($expected, $document['body']);
        }
        foreach (['Alya Contoh', 'Raka Contoh', 'Chania', 'Roni Sandra'] as $sample) {
            $this->assertStringNotContainsString($sample, $document['body']);
        }
        $this->assertStringContainsString('sumatera-barat', $document['body']);
        $this->assertStringContainsString('Rumah Gadang', $document['body']);
    }

    public function test_adat_art_and_edited_sections_survive_the_public_rendering_pipeline(): void
    {
        $row = AdatTemplateCatalog::templates()[2];
        $source = SourceTemplatePreview::document($row);
        $blocks = normalize_visual_blocks($row['blocks']);
        foreach ($blocks as &$block) {
            if ($block['type'] === 'gallery') {
                $block['visible'] = false;
            }
            if ($block['type'] === 'events') {
                $block['content']['title'] = 'Acara Keluarga Kami';
            }
        }
        unset($block);
        $document = SourceTemplatePreview::compose($source, $blocks);
        $html = view('public.source-template-preview', ['sourceDocument' => $document, 'isBuilder' => false])->render();
        $this->assertStringContainsString('/assets/images/adat/shared/couple-portrait-v2.png', $html);
        $this->assertStringContainsString('/assets/images/adat/scenic-v4/sumatera-barat.png', $html);
        $this->assertStringNotContainsString('/invitation-theme-packs/heritage/', $html);
        $this->assertStringContainsString('Acara Keluarga Kami', $html);
        $this->assertStringNotContainsString('class="galery_cli', $html);
        $this->assertStringNotContainsString('href="#adat-gallery"', $html);
        $this->assertStringNotContainsString('font-size:36px!important', $html);
        $galleryDocument = InvitationSections::source($source);
        $this->assertStringContainsString('data-invitation-gallery', $galleryDocument['body']);
        $this->assertStringContainsString('/assets/images/adat/shared/couple-portrait-v2.png', $galleryDocument['body']);
        $this->assertStringNotContainsString('/invitation-theme-packs/heritage/', $galleryDocument['body']);
    }
}
