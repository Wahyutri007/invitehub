<?php

namespace Tests\Feature;

use App\Support\InvitationMediaLayout;
use App\Support\InvitationSections;
use Tests\TestCase;

class InvitationMediaLayoutTest extends TestCase
{
    public function test_personalized_source_preserves_customer_cover_portrait_and_gallery(): void
    {
        $source = ['event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><div data-source-cover style="background-image:url(/uploads/cover.jpg)"></div><div data-ow-photo="bride"><img src="/uploads/bride.jpg"></div><div data-ow-gallery><img src="/uploads/gallery.jpg"></div></main>'];
        $result = InvitationSections::source($source);
        foreach (['/uploads/cover.jpg', '/uploads/bride.jpg', '/uploads/gallery.jpg'] as $photo) {
            $this->assertStringContainsString($photo, $result['body']);
        }
        $this->assertStringContainsString('data-invitation-photo="full"', $result['body']);
    }

    public function test_source_attributes_keep_names_and_urls_with_ampersands(): void
    {
        $source = ['event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><p title="Naya &amp; Arga">Naya &amp; Arga</p><img src="/uploads/photo.jpg?a=1&amp;b=2"></main>'];
        $result = InvitationSections::source($source);
        $this->assertStringContainsString('title="Naya &amp; Arga"', $result['body']);
        $this->assertStringContainsString('/uploads/photo.jpg?a=1&amp;b=2', $result['body']);
    }

    public function test_uploaded_photo_uses_its_whole_frame_without_changing_decoration(): void
    {
        $dom = new \DOMDocument;
        $dom->loadHTML('<div><img id="photo" src="/uploads/wedding/photo.jpg" style="height:200px;object-fit:cover!important;border-radius:50%"><img id="ornament" src="/assets/flower.svg" style="height:100px"></div>');
        InvitationMediaLayout::apply($dom);
        $photo = $dom->getElementById('photo');
        $this->assertSame('full', $photo->getAttribute('data-invitation-photo'));
        $this->assertStringContainsString('object-fit:contain!important', $photo->getAttribute('style'));
        $this->assertStringContainsString('height:200px', $photo->getAttribute('style'));
        $this->assertSame('height:100px', $dom->getElementById('ornament')->getAttribute('style'));
        $this->assertFalse($dom->getElementById('ornament')->hasAttribute('data-invitation-photo'));
    }

    public function test_customer_background_photo_is_contained_and_centered(): void
    {
        $dom = new \DOMDocument;
        $dom->loadHTML('<div id="cover" style="background-image:url(/uploads/wedding/wide.jpg);background-size:cover;border-radius:50%;clip-path:circle(50%)"></div>');
        InvitationMediaLayout::apply($dom);
        $style = $dom->getElementById('cover')->getAttribute('style');
        $this->assertStringContainsString('background-size:contain!important', $style);
        $this->assertStringContainsString('background-position:center!important', $style);
        $this->assertStringContainsString('border-radius:0!important', $style);
        $this->assertStringContainsString('clip-path:none!important', $style);
        $this->assertStringContainsString('/uploads/wedding/wide.jpg', $style);
    }

    public function test_reapplying_photo_layout_does_not_duplicate_styles(): void
    {
        $dom = new \DOMDocument;
        $dom->loadHTML('<img src="https://cdn.example.com/photo.jpg">');
        InvitationMediaLayout::apply($dom);
        $once = $dom->saveHTML();
        InvitationMediaLayout::apply($dom);
        $this->assertSame($once, $dom->saveHTML());
    }
}
