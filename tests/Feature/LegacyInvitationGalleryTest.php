<?php

namespace Tests\Feature;

use App\Support\InvitationSections;
use Tests\TestCase;

class LegacyInvitationGalleryTest extends TestCase
{
    public function test_legacy_gallery_is_rendered_in_the_visible_carousel_instead_of_the_hidden_source_viewer(): void
    {
        $source = ['provider' => 'ourwedding', 'event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main class="ow-legacy"><section id="galleries" class="galery_cli"><h1>Kenangan kami</h1><div id="owl-slider" class="owl-carousel owl-theme"><a data-src="/uploads/one.jpg" data-foto-asli="/uploads/one.jpg"></a><a data-src="/uploads/two.jpg" data-foto-asli="/uploads/two.jpg"></a></div><div class="show-image-wrapper" style="display:none"><div id="images-slider" data-ow-gallery><img src="/uploads/one.jpg"><img src="/uploads/two.jpg"></div></div></section></main>'];
        $result = InvitationSections::source($source);
        $dom = new \DOMDocument;
        @$dom->loadHTML($result['body']);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//*[@id="owl-slider"]//*[@data-invitation-gallery]')->length);
        $this->assertSame(0, $xpath->query('//*[contains(@class,"show-image-wrapper")]//*[@data-invitation-gallery]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-gallery-slide]')->length);
        $this->assertStringContainsString('Kenangan kami', $result['body']);
        $this->assertStringContainsString('/uploads/one.jpg', $result['body']);
    }

    public function test_legacy_masonry_gallery_uses_the_visible_grid(): void
    {
        $source = ['provider' => 'ourwedding', 'event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main class="ow-legacy"><section id="galleries" class="galery_cli"><div class="cover grid-masonry"><a><img src="/uploads/masonry.jpg"></a></div><div class="show-image-wrapper" style="display:none"><div data-ow-gallery><img src="/uploads/masonry.jpg"></div></div></section></main>'];
        $result = InvitationSections::source($source);
        $dom = new \DOMDocument;
        @$dom->loadHTML($result['body']);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//*[contains(@class,"grid-masonry")]//*[@data-invitation-gallery]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-gallery-slide]')->length);
    }
}
