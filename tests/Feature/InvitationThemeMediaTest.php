<?php

namespace Tests\Feature;

use App\Support\InvitationIllustrations;
use App\Support\InvitationSections;
use App\Support\InvitationThemeMedia;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class InvitationThemeMediaTest extends TestCase
{
    public function test_preview_and_applied_template_choose_the_same_canonical_theme(): void
    {
        $source = \App\Support\SourceTemplatePreview::document(['slug' => 'ourwedding-364559769']);
        $preview = InvitationThemeMedia::forTemplate(['slug' => 'ourwedding-364559769', 'name' => 'N Film', 'primary_color' => '#ffffff', 'category' => 'elegant']);
        $actual = InvitationThemeMedia::forDocument($source + ['personalized' => true]);
        $this->assertSame($actual['pack'], $preview['pack']);
        $source = \App\Support\SourceTemplatePreview::document(['slug' => 'indoinvite-79']);
        $this->assertNotEmpty(InvitationThemeMedia::forDocument($source));
    }

    public function test_customer_close_up_and_logo_named_photos_are_never_removed_from_the_gallery(): void
    {
        $photos = ['/uploads/weddings/owner.jpg', 'https://photos.example.com/close-up.jpg', '/uploads/weddings/tutup-acara.jpg', '/uploads/weddings/logo-family.jpg'];
        $source = ['event_type' => 'wedding', 'personalized' => true, 'media_context' => ['pack' => 'garden', 'preview' => false], 'head' => '', 'body' => '<main><div data-ow-gallery>'.implode('', array_map(static fn ($src) => '<img src="'.$src.'">', $photos)).'<img class="gift-qr-image" src="/uploads/qr.png"></div></main>'];
        $result = InvitationSections::source($source);
        $this->assertSame(4, substr_count($result['body'], 'data-gallery-slide'));
        foreach ($photos as $photo) {
            $this->assertStringContainsString($photo, $result['body']);
        }
        $this->assertStringNotContainsString('/uploads/qr.png', $result['body']);
    }

    public function test_legacy_synced_gallery_does_not_leave_duplicate_thumbnail_strips(): void
    {
        $source = ['event_type' => 'wedding', 'media_context' => ['pack' => 'coastal', 'preview' => true], 'head' => '', 'body' => '<main class="dynamic-layout ow-legacy"><section id="galleries"><div id="sync1" data-ow-gallery><img src="/demo-one.jpg"><img src="/demo-two.jpg"></div><div id="sync2"><div class="item-image-cover"><img src="/demo-one.jpg"></div><div class="item-image-cover"><img src="/demo-two.jpg"></div></div></section></main>'];
        $result = InvitationSections::source($source);
        $this->assertStringNotContainsString('id="sync2"', $result['body']);
        $this->assertSame(6, substr_count($result['body'], 'data-gallery-slide'));
    }

    public function test_event_and_design_choose_matching_scenes(): void
    {
        foreach ([
            ['The Balinese Heritage', 'wedding', 'heritage'],
            ['Cerulean Postmark', 'wedding', 'coastal'],
            ['Romantic Gothic', 'wedding', 'noir'],
            ['Burgundy Rose', 'wedding', 'burgundy'],
            ['Silver Gelatin', 'wedding', 'modern'],
            ['Teratai Giverny', 'wedding', 'garden'],
            ['Rose Garden', 'aqiqah', 'aqiqah'],
            ['Black Gold', 'khitanan', 'khitanan'],
        ] as [$name, $event, $pack]) {
            $context = InvitationThemeMedia::forTemplate(['name' => $name, 'event_type' => $event]);
            $this->assertSame($pack, $context['pack']);
            $images = InvitationIllustrations::media(array_fill(0, 6, ['src' => '/demo.jpg']), $event, $context);
            $this->assertCount(6, array_unique(array_column($images, 'src')));
            foreach ($images as $image) {
                $this->assertStringContainsString('/invitation-theme-packs/'.$pack.'/', $image['src']);
                $this->assertFileExists(public_path(ltrim(parse_url($image['src'], PHP_URL_PATH), '/')));
            }
        }
    }

    public function test_real_catalog_source_gets_its_theme_and_six_unique_preview_scenes(): void
    {
        $source = ['provider' => 'ourwedding', 'source_id' => 349396356, 'event_type' => 'wedding', 'head' => '', 'body' => '<main><div data-ow-photo="bride"><img src="/bride.jpg"></div><div data-ow-gallery><img src="/one.jpg" alt="Kenangan pertama"></div></main>'];
        $result = InvitationSections::source($source);
        $dom = new DOMDocument;
        @$dom->loadHTML($result['body']);
        $xpath = new DOMXPath($dom);
        $photos = [];
        foreach ($xpath->query('//*[@data-gallery-slide]//img') as $image) {
            $photos[] = $image->getAttribute('src');
        }
        $this->assertCount(6, array_unique($photos));
        $this->assertStringContainsString('/coastal/3.webp', $result['body']);
        $this->assertStringContainsString('Kenangan pertama', $result['body']);
        $this->assertStringNotContainsString('/one.jpg', $result['body']);
    }

    public function test_customer_uploads_and_actual_single_photo_gallery_remain_intact(): void
    {
        $context = InvitationThemeMedia::forTemplate(['name' => 'Burgundy Rose', 'event_type' => 'wedding']);
        $context['preview'] = true;
        $uploaded = '/uploads/weddings/owner-photo.jpg';
        $html = InvitationSections::gallery([['src' => $uploaded]], 'wedding', false, $context);
        $this->assertSame(1, substr_count($html, 'data-gallery-slide'));
        $this->assertStringContainsString($uploaded, $html);
        $this->assertStringNotContainsString('/invitation-theme-packs/', $html);
        $context['preview'] = false;
        $html = InvitationSections::gallery([['src' => '/old-demo.jpg']], 'wedding', false, $context);
        $this->assertSame(1, substr_count($html, 'data-gallery-slide'));
        $this->assertSame('', InvitationSections::gallery([], 'wedding', false, $context));
        $wedding = InvitationIllustrations::wedding(['cover_photo' => $uploaded, 'bride_photo' => 'https://photos.example.com/bride.jpg'], $context);
        $this->assertSame($uploaded, $wedding['cover_photo']);
        $this->assertSame('https://photos.example.com/bride.jpg', $wedding['bride_photo']);
    }

    public function test_aliases_vary_demo_scenes_without_touching_customer_photos_and_story_follows_theme(): void
    {
        $context = InvitationThemeMedia::forTemplate(['name' => 'Romantic Gothic', 'event_type' => 'wedding']);
        $aliases = InvitationIllustrations::aliases(['/demo-one.jpg', '/demo-two.jpg', '/uploads/owner.jpg'], 'wedding', $context);
        $this->assertNotSame($aliases['/demo-one.jpg'], $aliases['/demo-two.jpg']);
        $this->assertArrayNotHasKey('/uploads/owner.jpg', $aliases);
        $html = InvitationSections::story("Pertemuan|Kami bertemu.\nLamaran|Keluarga berkumpul.", 'wedding', $context);
        $this->assertStringContainsString('/noir/0.webp', $html);
        $this->assertStringContainsString('/noir/1.webp', $html);
        $this->assertStringContainsString('Keluarga berkumpul.', $html);
    }
}
