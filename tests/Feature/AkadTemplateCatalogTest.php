<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use RuntimeException;
use Tests\TestCase;

class AkadTemplateCatalogTest extends TestCase
{
    private string $sourceFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sourceFile = resource_path('catalog/akaddigitech/previews/521.json');
        if (is_file($this->sourceFile)) {
            throw new RuntimeException('Test fixture would overwrite an existing source.');
        }
        if (! is_dir(dirname($this->sourceFile))) {
            mkdir(dirname($this->sourceFile), 0777, true);
        }
        file_put_contents($this->sourceFile, json_encode([
            'provider' => 'akaddigitech', 'source_id' => 521, 'event_type' => 'wedding', 'source_region_version' => 2,
            'title' => 'Akad fixture', 'head' => '', 'music' => '', 'demo_photos' => [],
            'sample_names' => ['Agus & Yuli' => 'couple_names', 'Agus' => 'groom_nickname', 'Yuli' => 'bride_nickname'],
            'body' => '<main><section data-source-cover><h2>Agus &amp; Yuli</h2><a data-open-invite>Buka</a></section><div data-source-content><section data-source-kind="intro"><h2>Undangan</h2><p>Agus &amp; Yuli</p></section><section data-source-kind="couple"><h2 data-source-owner-field="bride_name">Yuli</h2><h3 data-source-owner-field="groom_name">Agus</h3></section><section data-source-kind="events" class="data_acara_cli"><h2 data-source-event-field="title">Akad</h2><p data-source-event-date="full">1 Januari 2025</p><p data-source-event-field="time">08:00</p><p data-source-event-field="location">Tempat contoh</p></section></div></main>',
        ], JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        if (isset($this->sourceFile) && is_file($this->sourceFile)) {
            unlink($this->sourceFile);
        }
        parent::tearDown();
    }

    private function design(string $provider): array
    {
        return [
            'provider' => $provider, 'source_id' => 521, 'source_preview' => true, 'event_type' => 'wedding',
            'name' => 'Fixture '.$provider, 'category' => 'elegant', 'accent_color' => '#005c7d',
            'preview_image' => 'assets/images/category-covers/wedding.jpg',
            'sections' => ['cover' => ['background_image' => '', 'background_color' => '#ffffff', 'text_color' => '#222222', 'heading_color' => '#222222', 'title_font_key' => 'serif', 'body_font_key' => 'sans', 'title_size' => 36]],
        ];
    }

    public function test_provider_namespace_separates_identical_source_ids_and_survives_editor_save(): void
    {
        $rows = ImportedTemplateCatalog::build([$this->design('indoinvite'), $this->design('akaddigitech')], default_wedding_blocks(), base_url(), public_path());
        $this->assertSame(['indoinvite-521', 'akaddigitech-521'], array_column($rows, 'slug'));
        $blocks = normalize_visual_blocks($rows[1]['blocks']);
        $this->assertSame('akaddigitech', $blocks[0]['style']['sourceProvider']);
        $document = SourceTemplatePreview::fromBlocks($blocks);
        $this->assertSame('akaddigitech', $document['provider']);
        $this->assertSame(['cover', 'intro', 'couple', 'events'], array_keys(SourceTemplatePreview::defaults($document)));
        $composed = SourceTemplatePreview::compose($document, $blocks);
        $this->assertStringContainsString('Agus &amp; Yuli', $composed['body']);
    }

    public function test_unknown_provider_and_path_traversal_are_rejected(): void
    {
        $this->assertNull(SourceTemplatePreview::document(['slug' => '../../akaddigitech-521']));
        $this->expectException(RuntimeException::class);
        ImportedTemplateCatalog::build([$this->design('../unexpected')], default_wedding_blocks(), base_url(), public_path());
    }

    public function test_mockup_images_use_validated_local_provider_paths(): void
    {
        $temporaryRoot = sys_get_temp_dir().'/akad-catalog-'.bin2hex(random_bytes(6));
        $directory = $temporaryRoot.'/assets/images/akaddigitech';
        mkdir($directory, 0777, true);
        copy(public_path('assets/images/category-covers/wedding.jpg'), $directory.'/mockup.jpg');
        try {
            $design = $this->design('akaddigitech');
            $design['preview_image'] = 'assets/images/akaddigitech/mockup.jpg';
            $rows = ImportedTemplateCatalog::build([$design], default_wedding_blocks(), 'https://invites.test', $temporaryRoot);
            $this->assertSame('https://invites.test/assets/images/akaddigitech/mockup.jpg', $rows[0]['preview_image']);
        } finally {
            unlink($directory.'/mockup.jpg');
            rmdir($directory);
            rmdir(dirname($directory));
            rmdir($temporaryRoot.'/assets');
            rmdir($temporaryRoot);
        }
    }

    public function test_provider_demo_names_and_event_details_are_personalized(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'akaddigitech-521']);
        $this->assertNotNull($source);
        $document = SourceTemplatePreview::personalize($source, [
            'wedding' => ['id' => 1, 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira Pemilik', 'bride_nickname' => 'Mira', 'groom_name' => 'Bayu Pemilik', 'groom_nickname' => 'Bayu'],
            'events' => [['title' => 'Akad Kami', 'event_date' => '2027-05-15', 'event_time' => '09:30', 'venue' => 'Rumah Pemilik', 'address' => 'Jalan Pemilik']],
            'gallery' => [], 'gifts' => [], 'guest' => null, 'runtimeCaps' => [],
        ]);
        foreach (['Mira Pemilik', 'Bayu Pemilik', 'Akad Kami', '2027', '09:30', 'Rumah Pemilik Jalan Pemilik'] as $text) {
            $this->assertStringContainsString($text, $document['body']);
        }
        $this->assertStringNotContainsString('Agus', $document['body']);
        $this->assertStringNotContainsString('Yuli', $document['body']);
    }

    public function test_personalization_preserves_the_source_couple_order_and_initial_fields(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'akaddigitech-521']);
        $source['couple_order'] = 'bride-first';
        $source['body'] .= '<div data-source-owner-field="groom_initial">A</div>';
        $document = SourceTemplatePreview::personalize($source, [
            'wedding' => ['id' => 1, 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira Pemilik', 'bride_nickname' => 'Mira', 'groom_name' => 'Bayu Pemilik', 'groom_nickname' => 'Bayu'],
            'events' => [], 'gallery' => [], 'gifts' => [], 'guest' => null, 'runtimeCaps' => [],
        ]);
        $this->assertStringContainsString('Mira &amp; Bayu', $document['body']);
        $this->assertStringContainsString('data-source-owner-field="groom_initial">B</div>', $document['body']);
    }

    public function test_provider_regions_use_owner_gallery_gifts_and_local_forms(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'akaddigitech-521']);
        $source['body'] .= '<section data-source-kind="gallery"><img src="old-photo.jpg"></section><section data-source-kind="gifts"><p>12345678</p></section><section data-source-kind="rsvp"><h2>RSVP</h2><form action="https://example.org/send"></form></section>';
        $document = SourceTemplatePreview::personalize($source, [
            'wedding' => ['id' => 1, 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira', 'groom_name' => 'Bayu'],
            'events' => [], 'gallery' => [['image_url' => base_url('assets/images/category-covers/wedding.jpg')]],
            'gifts' => [['bank_name' => 'Bank Kami', 'account_number' => '1122334455', 'account_name' => 'Mira']],
            'guest' => null, 'runtimeCaps' => [], 'isPreview' => false,
        ]);
        $this->assertStringContainsString('api/rsvp.php', $document['body']);
        $this->assertStringContainsString('api/comment.php', $document['body']);
        $this->assertStringContainsString('1122334455', $document['body']);
        $this->assertStringNotContainsString('12345678', $document['body']);
        $this->assertStringNotContainsString('old-photo.jpg', $document['body']);
        $this->assertStringNotContainsString('https://example.org/send', $document['body']);
    }

    public function test_owner_photo_overrides_demo_backgrounds_in_shared_stylesheets(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'akaddigitech-521']);
        $source['head'] = '<link rel="stylesheet" href="/assets/templates/akaddigitech/shared.css">';
        $source['demo_backgrounds'] = [
            ['selector' => '.elementor-521 .elementor-element-photo', 'path' => '/assets/templates/akaddigitech/demo.webp'],
            ['selector' => '.elementor-521 .elementor-element-photo > .elementor-widget-container', 'path' => '/assets/templates/akaddigitech/demo.webp'],
            ['selector' => 'body{color:red}', 'path' => '/assets/templates/akaddigitech/demo.webp'],
        ];
        $cover = base_url('assets/images/category-covers/wedding.jpg');
        $document = SourceTemplatePreview::personalize($source, [
            'wedding' => ['id' => 1, 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira', 'groom_name' => 'Bayu', 'cover_photo' => $cover],
            'events' => [], 'gallery' => [], 'gifts' => [], 'guest' => null, 'runtimeCaps' => [],
        ]);
        $this->assertStringContainsString('/assets/templates/akaddigitech/shared.css', $document['head']);
        $this->assertStringContainsString('.elementor-521 .elementor-element-photo{background-image:url("'.$cover.'")!important;}', $document['head']);
        $this->assertStringContainsString('.elementor-521 .elementor-element-photo > .elementor-widget-container{background-image:url("'.$cover.'")!important;}', $document['head']);
        $this->assertStringNotContainsString('body{color:red}', $document['head']);
    }

    public function test_twenty_new_wedding_templates_have_original_square_mockups_and_local_documents(): void
    {
        $file = resource_path('catalog/akaddigitech/batch-001.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(20, $designs);
        $this->assertCount(20, array_unique(array_column($designs, 'source_id')));
        foreach ($designs as $design) {
            $this->assertSame('akaddigitech', $design['provider']);
            $this->assertSame('wedding', $design['event_type']);
            $this->assertStringStartsWith('https://inv.akaddigitech.id/', $design['source_url']);
            $this->assertSame('original-source-mockup', $design['preview_origin']);
            $image = getimagesize(public_path($design['preview_image']));
            $this->assertSame($image[0], $image[1]);
            $document = SourceTemplatePreview::document(['slug' => 'akaddigitech-'.$design['source_id']]);
            $this->assertSame('akaddigitech', $document['provider']);
            $this->assertStringNotContainsString('<script', $document['body']);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $document['body']);
            $this->assertDoesNotMatchRegularExpression('/<form[^>]+action=/i', $document['body']);
            $this->assertSame(hash_file('sha256', public_path(ltrim($document['thumbnail'], '/'))), hash_file('sha256', public_path($design['preview_image'])));
        }
        $rows = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url());
        $this->assertGreaterThanOrEqual(160, count($rows));
        $this->assertCount(count($rows), array_unique(array_column($rows, 'slug')));
    }

    public function test_original_particle_effects_and_their_library_are_available_locally(): void
    {
        $document = SourceTemplatePreview::document(['slug' => 'akaddigitech-5379']);
        $this->assertSame(66, $document['particle_effects'][0]['config']['particles']['number']['value'] ?? null);
        $this->assertStringContainsString('data-akad-particles=', $document['body']);
        $this->assertNotEmpty($document['particle_library'] ?? null);
        $this->assertContains($document['particle_library'], $document['vendor_scripts']);
        $this->assertFileExists(public_path(ltrim($document['particle_library'], '/')));
    }
}
