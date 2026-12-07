<?php

namespace Tests\Feature;

use App\Support\InvitationIllustrations;
use App\Support\InvitationSections;
use Tests\TestCase;

class IllustratedInvitationTest extends TestCase
{
    public function test_existing_copied_uploads_and_external_photos_are_replaced_without_blocking_new_uploads(): void
    {
        config(['invitation-illustrations.replaced_photo_hashes' => [hash('sha256', '/uploads/copied-existing.jpg'), hash('sha256', '/copied-existing.jpg')]]);
        $wedding = InvitationIllustrations::wedding(['cover_photo' => '/uploads/copied-existing.jpg', 'social_image' => 'https://cdn.example.com/copied-existing.jpg']);
        $this->assertSame(InvitationIllustrations::url(), $wedding['cover_photo']);
        $this->assertSame(InvitationIllustrations::url(), $wedding['social_image']);
        $gallery = InvitationIllustrations::media([['image_url' => '/uploads/copied-existing.jpg']]);
        $this->assertSame(InvitationIllustrations::url('gallery'), $gallery[0]['image_url']);
        $blocks = InvitationIllustrations::blocks([
            ['block_type' => 'gallery', 'style' => ['backgroundImage' => '/uploads/copied-existing.jpg']],
            ['block_type' => 'cover', 'style' => ['backgroundImage' => '/assets/images/template-catalog/generated/backgrounds/template-background-073.webp']],
        ]);
        $this->assertSame(InvitationIllustrations::url(), $blocks[0]['style']['backgroundImage']);
        $this->assertSame('/assets/images/template-catalog/generated/backgrounds/template-background-073.webp', $blocks[1]['style']['backgroundImage']);
        $source = InvitationSections::source(['event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><div data-ow-photo="bride"><img src="/uploads/copied-existing.jpg"></div><div data-ow-gallery><img src="https://cdn.example.com/copied-existing.jpg"></div></main>']);
        $this->assertStringNotContainsString('copied-existing.jpg', $source['body']);
        $this->assertSame('/uploads/new-owner-photo.jpg', InvitationIllustrations::wedding(['cover_photo' => '/uploads/new-owner-photo.jpg'])['cover_photo']);
    }

    public function test_source_photos_become_original_illustrations_while_decoration_and_qr_are_preserved(): void
    {
        $source = ['provider' => 'ourwedding', 'source_id' => 1, 'event_type' => 'wedding', 'head' => '', 'vendor_scripts' => [], 'demo_photos' => ['/borrowed-couple.jpg'], 'body' => '<main data-invite-preview-root><div data-source-cover style="background-image:url(/borrowed-couple.jpg)"><img src="/ornament.svg"></div><div data-ow-photo="bride"><img src="/borrowed-bride.jpg"></div><section data-source-kind="gallery"><div data-ow-gallery><img src="/gallery-one.jpg" alt="Kenangan pertama"><img src="/gallery-two.jpg" alt="Kenangan kedua"></div></section><img class="gift-qr-image" src="/payment-qr.png"></main>'];
        $result = InvitationSections::source($source);
        foreach (['/borrowed-couple.jpg', '/borrowed-bride.jpg', '/gallery-one.jpg', '/gallery-two.jpg'] as $photo) {
            $this->assertStringNotContainsString($photo, $result['body']);
        }
        $this->assertStringContainsString('/ornament.svg', $result['body']);
        $this->assertStringContainsString('/payment-qr.png', $result['body']);
        $this->assertStringContainsString(InvitationIllustrations::url('bride'), $result['body']);
        $this->assertStringContainsString('data-invitation-gallery', $result['body']);
        $this->assertStringContainsString('Kenangan pertama', $result['body']);
        $this->assertStringContainsString('Kenangan kedua', $result['body']);
    }

    public function test_family_invitation_uses_family_illustrations_and_keeps_customer_text(): void
    {
        $result = InvitationSections::source(['provider' => 'indoinvite', 'source_id' => 1, 'event_type' => 'aqiqah', 'head' => '', 'vendor_scripts' => [], 'demo_photos' => ['/borrowed-baby.jpg'], 'body' => '<main><h1>Aqiqah Fulan</h1><img src="/borrowed-baby.jpg"></main>']);
        $this->assertStringContainsString('Aqiqah Fulan', $result['body']);
        $this->assertStringContainsString(InvitationIllustrations::url('cover', 'aqiqah'), $result['body']);
        $this->assertStringNotContainsString('/borrowed-baby.jpg', $result['body']);
    }

    public function test_gallery_handles_empty_single_and_many_images(): void
    {
        $this->assertSame('', InvitationSections::gallery([]));
        $single = InvitationSections::gallery([['image_url' => '/borrowed.jpg', 'caption' => 'Satu kenangan']]);
        $this->assertStringContainsString('Satu kenangan', $single);
        $this->assertStringNotContainsString('/borrowed.jpg', $single);
        $this->assertStringContainsString('data-gallery-slide', $single);
        $many = InvitationSections::gallery([['image_url' => '/one.jpg'], ['image_url' => '/two.jpg'], ['image_url' => '/three.jpg']]);
        $this->assertSame(3, substr_count($many, 'data-gallery-slide'));
        $this->assertStringContainsString('Sebelumnya', $many);
        $this->assertStringContainsString('Berikutnya', $many);
        $this->assertStringContainsString('Jeda', $many);
    }

    public function test_story_preserves_legacy_format_and_supports_dates_without_inventing_facts(): void
    {
        $legacy = InvitationSections::storyItems("Pertama Bertemu|Kami berkenalan.\nLamaran|Kami mempertemukan keluarga.");
        $this->assertSame('Pertama Bertemu', $legacy[0]['title']);
        $this->assertSame('Kami berkenalan.', $legacy[0]['description']);
        $this->assertSame('', $legacy[0]['date']);
        $dated = InvitationSections::storyItems('12 Juni 2024|Pertama Bertemu|Kami berkenalan.');
        $this->assertSame('12 Juni 2024', $dated[0]['date']);
        $this->assertSame('Pertama Bertemu', $dated[0]['title']);
        $withPipe = InvitationSections::storyItems('Pertemuan|Kami bertemu | di kampus.');
        $this->assertSame('Pertemuan', $withPipe[0]['title']);
        $this->assertSame('Kami bertemu | di kampus.', $withPipe[0]['description']);
        $this->assertSame([], InvitationSections::storyItems(''));
        $html = InvitationSections::story('<script>alert(1)</script>|Cerita & kenangan');
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('data-invitation-story', $html);
        $this->assertStringContainsString('Cerita &amp; kenangan', $html);
    }

    public function test_source_story_cards_are_rearranged_without_losing_their_headings_and_copy(): void
    {
        $source = ['provider' => 'indoinvite', 'source_id' => 1, 'event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><section class="story_cli"><h1>Our Story</h1><p>Perjalanan kami</p><div class="story-card"><img src="/borrowed.jpg"><h3>Pertemuan Pertama</h3><p>2022</p><p>Kami berkenalan di kampus.</p></div><div class="story-card"><h3>Lamaran</h3><p>Keluarga kami bertemu.</p></div></section></main>'];
        $result = InvitationSections::source($source);
        $this->assertStringContainsString('data-invitation-story', $result['body']);
        foreach (['Our Story', 'Perjalanan kami', 'Pertemuan Pertama', '2022', 'Kami berkenalan di kampus.', 'Lamaran', 'Keluarga kami bertemu.'] as $text) {
            $this->assertStringContainsString($text, $result['body']);
        }
        $this->assertStringNotContainsString('/borrowed.jpg', $result['body']);
    }

    public function test_customer_photo_slots_change_while_identity_and_decorations_remain(): void
    {
        $original = ['invitation_type' => 'wedding', 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira', 'groom_name' => 'Bayu', 'cover_photo' => '/borrowed-cover.jpg', 'bride_photo' => '/borrowed-bride.jpg', 'groom_photo' => '/borrowed-groom.jpg'];
        $result = InvitationIllustrations::wedding($original);
        foreach (['title', 'bride_name', 'groom_name'] as $field) {
            $this->assertSame($original[$field], $result[$field]);
        }
        foreach (['cover_photo', 'bride_photo', 'groom_photo'] as $field) {
            $this->assertStringContainsString('/illustrated-invitations/', $result[$field]);
        }
        $this->assertSame('/borrowed-cover.jpg', $original['cover_photo']);
        $blocks = InvitationIllustrations::blocks([['type' => 'gallery', 'style' => ['mediaItems' => [['src' => '/borrowed.jpg']], 'decorations' => [['src' => '/floral-frame.png']]]]]);
        $this->assertSame('/floral-frame.png', $blocks[0]['style']['decorations'][0]['src']);
        $this->assertStringContainsString('/illustrated-invitations/', $blocks[0]['style']['mediaItems'][0]['src']);
    }

    public function test_saved_native_cover_does_not_reuse_the_controller_photo_or_a_photo_background_override(): void
    {
        config(['invitation-illustrations.replaced_photo_hashes' => [hash('sha256', '/assets/templates/borrowed-cover-override.jpg')]]);
        $definitions = default_wedding_blocks();
        $wedding = template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1];
        $wedding['cover_photo'] = '/borrowed-controller-cover.jpg';
        foreach (['', '/assets/templates/borrowed-cover-override.jpg'] as $background) {
            $html = view('wedding.index', [
                'wedding' => $wedding, 'cover' => $wedding['cover_photo'], 'gallery' => [],
                'blocks' => [['block_type' => 'cover', 'block_uid' => 'cover', 'is_visible' => true, 'content' => [], 'style' => ['backgroundImage' => $background]]],
                'definitions' => $definitions, 'isBuilder' => false, 'isPreview' => false, 'isEmbed' => true,
                'guest' => null, 'runtimeCaps' => ['music' => false], 'socialMeta' => ['og_title' => 'Undangan'],
                'invitationProfile' => invitation_profile($wedding), 'mainDate' => '2027-01-31',
                'firstContent' => true, 'builderEditableAttr' => static fn () => '',
            ])->render();
            $this->assertStringNotContainsString('/borrowed-controller-cover.jpg', $html);
            $this->assertStringNotContainsString('/assets/templates/borrowed-cover-override.jpg', $html);
            $this->assertStringContainsString(InvitationIllustrations::url(), $html);
        }
    }

    public function test_old_gallery_gesture_hint_does_not_remove_the_actual_photo(): void
    {
        $source = ['provider' => 'indoinvite', 'event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><div class="galery_cli"><img src="/borrowed-gallery.jpg" alt="Swipe Up To Close"></div></main>'];
        $result = InvitationSections::source($source);
        $this->assertStringContainsString('data-invitation-gallery', $result['body']);
        $this->assertStringNotContainsString('/borrowed-gallery.jpg', $result['body']);
        $this->assertStringNotContainsString('Swipe Up To Close', $result['body']);
    }

    public function test_background_photo_galleries_also_become_slideshows(): void
    {
        $source = ['event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><div data-ow-gallery><div data-foto-asli="/borrowed-bg-one.jpg" style="background-image:url(/borrowed-bg-one.jpg)"></div><div data-bg="/borrowed-bg-two.jpg" style="background-image:url(/borrowed-bg-two.jpg)"></div></div></main>'];
        $result = InvitationSections::source($source);
        $this->assertStringContainsString('data-invitation-gallery', $result['body']);
        $this->assertStringNotContainsString('/borrowed-bg-one.jpg', $result['body']);
        $this->assertStringNotContainsString('/borrowed-bg-two.jpg', $result['body']);
        $this->assertSame(2, substr_count($result['body'], 'data-gallery-slide'));
    }

    public function test_legacy_cover_and_intro_background_photos_are_replaced_even_without_a_photo_manifest(): void
    {
        $source = ['event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><div class="cover-background"><div data-foto-asli="/old-cover.jpg" style="background-image:url(/old-cover.jpg)"></div></div><div class="image-separator-background"><div style="background-image:url(/old-intro.jpg)"></div></div><img class="ornament" src="/floral-decoration.png"></main>'];
        $result = InvitationSections::source($source);
        $this->assertStringNotContainsString('/old-cover.jpg', $result['body']);
        $this->assertStringNotContainsString('/old-intro.jpg', $result['body']);
        $this->assertStringContainsString('/floral-decoration.png', $result['body']);
        $this->assertStringContainsString(InvitationIllustrations::url('cover'), $result['body']);
    }

    public function test_lazy_gallery_sources_and_svg_paint_references_are_preserved_correctly(): void
    {
        $source = ['event_type' => 'wedding', 'head' => '', 'demo_photos' => [], 'body' => '<main><div class="cover-background"><svg><rect style="fill:url(#paint)"></rect></svg><img src="/borrowed.jpg"></div><div data-ow-gallery><img data-src="/lazy-borrowed.jpg"></div></main>'];
        $result = InvitationSections::source($source);
        $this->assertStringContainsString('fill:url(#paint)', $result['body']);
        $this->assertStringNotContainsString('/borrowed.jpg', $result['body']);
        $this->assertStringNotContainsString('/lazy-borrowed.jpg', $result['body']);
        $this->assertStringContainsString('data-invitation-gallery', $result['body']);
    }

    public function test_css_photo_replacement_keeps_the_source_stylesheet_unchanged(): void
    {
        $directory = public_path('assets/templates/illustrated-invitations');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $name = 'fixture-'.bin2hex(random_bytes(5));
        $relative = 'assets/templates/illustrated-invitations/'.$name.'.css';
        $file = public_path($relative);
        $original = '.'.$name.'{background-image:url("/borrowed-css-photo.jpg")}';
        file_put_contents($file, $original);
        $generated = null;
        try {
            $head = '<link rel="stylesheet" href="'.base_url($relative).'">';
            $result = InvitationIllustrations::stylesheets($head, ['/borrowed-css-photo.jpg'], 'wedding');
            $this->assertNotSame($head, $result);
            preg_match('/href="([^"]+)"/', $result, $match);
            $generated = public_path(ltrim(parse_url($match[1], PHP_URL_PATH), '/'));
            $this->assertStringNotContainsString('/borrowed-css-photo.jpg', file_get_contents($generated));
            $this->assertStringContainsString(parse_url(InvitationIllustrations::url('cover'), PHP_URL_PATH), file_get_contents($generated));
            $this->assertSame($original, file_get_contents($file));
        } finally {
            unlink($file);
            if ($generated && is_file($generated)) {
                unlink($generated);
            }
        }
    }
}
