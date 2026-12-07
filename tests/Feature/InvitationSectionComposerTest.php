<?php

namespace Tests\Feature;

use App\Support\InvitationDocumentAssets;
use App\Support\InvitationSectionComposer;
use Tests\TestCase;

class InvitationSectionComposerTest extends TestCase
{
    public function test_borrowing_an_rsvp_component_does_not_bring_an_unrelated_gallery(): void
    {
        $definition = default_wedding_blocks()['rsvp'];
        $preset = ['key' => 'template-5855-4', 'type' => 'rsvp', 'slug' => 'ourwedding-580790444', 'block' => $definition];
        $block = ['block_uid' => 'rsvp', 'block_type' => 'rsvp', 'content' => $definition['content'], 'style' => []];
        $block['content']['title'] = 'Kehadiran Undangan Kami';
        $block['content']['button_label'] = 'Kirim konfirmasi kami';
        $context = ['wedding' => template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1], 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'guest' => null, 'runtimeCaps' => ['gift' => true], 'isPreview' => true];
        $html = InvitationSectionComposer::frame($preset, $block, $context);
        $this->assertStringContainsString('name="attendance"', $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $this->assertSame(1, (new \DOMXPath($dom))->query('//*[@data-section-root and @data-type="rsvp"]')->length, 'Select the RSVP widget inside a shared canvas.');
        $path = new \DOMXPath($dom);
        $this->assertSame('Kehadiran Undangan Kami', $path->query('//*[@data-section-root]//h1')->item(0)->textContent);
        $this->assertSame('Kirim konfirmasi kami', $path->query('//*[@data-section-root]//button[@type="submit"]')->item(0)->textContent);
    }

    public function test_local_assets_rebase_old_tunnel_urls_without_changing_external_customer_photos(): void
    {
        $path = 'assets/images/illustrated-invitations/couple-cover.webp';
        $old = 'https://old-preview.ngrok-free.app/'.$path;
        $external = 'https://customer.example/'.$path;
        $result = InvitationDocumentAssets::localize(['head' => '<style>body{background:url('.$old.')}</style>', 'body' => '<img src="'.$external.'"><div data-slides="'.e(json_encode([$old])).'"></div>']);
        $this->assertStringContainsString(base_url($path), $result['head']);
        $this->assertStringNotContainsString('old-preview.ngrok-free.app', $result['body']);
        $this->assertStringContainsString($external, $result['body']);
    }

    public function test_extraction_removes_other_components_nested_inside_a_selected_layout(): void
    {
        $result = InvitationSectionComposer::extract(['head' => '', 'body' => '<main data-block-uid="layout"><section data-block-uid="selected"><h2>RSVP kami</h2><aside data-block-uid="gallery">Galeri lain</aside><form><input name="guest_name"></form></section></main>'], 'selected');
        $this->assertStringContainsString('RSVP kami', $result['body']);
        $this->assertStringContainsString('guest_name', $result['body']);
        $this->assertStringNotContainsString('Galeri lain', $result['body']);
    }

    public function test_an_empty_source_story_still_provides_a_usable_story_component(): void
    {
        $definition = default_wedding_blocks()['story'];
        $preset = ['key' => 'template-5436-4', 'type' => 'story', 'slug' => 'indoinvite-161', 'block' => $definition];
        $block = ['block_uid' => 'story', 'block_type' => 'story', 'content' => ['title' => '', 'body' => ''], 'style' => []];
        $context = ['wedding' => template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1], 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'guest' => null, 'runtimeCaps' => ['gift' => true], 'isPreview' => true];
        $html = InvitationSectionComposer::frame($preset, $block, $context);
        $this->assertStringContainsString('data-invitation-story', $html);
    }

    public function test_extraction_retains_shared_style_rules_and_svg_paint_definitions(): void
    {
        $result = InvitationSectionComposer::extract(['head' => '', 'body' => '<main><style>.paper{color:#123456}</style><svg width="0" height="0"><defs><linearGradient id="paint"><stop stop-color="#fff"></stop></linearGradient></defs></svg><section data-block-uid="selected"><svg><rect fill="url(#paint)"></rect></svg><h2 class="paper">Bagian pilihan</h2></section><aside>Bagian lain</aside></main>'], 'selected');
        $this->assertStringContainsString('.paper{color:#123456}', $result['head']);
        $this->assertStringContainsString('id="paint"', $result['body']);
        $this->assertStringContainsString('url(#paint)', $result['body']);
        $this->assertStringNotContainsString('Bagian lain', $result['body']);
    }

    public function test_a_reused_event_section_always_contains_the_owners_event_facts(): void
    {
        $definition = default_wedding_blocks()['events'];
        $preset = ['key' => 'template-1-1', 'type' => 'events', 'slug' => 'ourwedding-508609173', 'block' => ['content' => $definition['content'], 'style' => $definition['style']]];
        $block = ['block_uid' => 'owner-events', 'block_type' => 'events', 'content' => $definition['content'], 'style' => []];
        $context = ['wedding' => template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1], 'guest' => null, 'events' => [['event_type' => 'akad', 'title' => 'Akad Kami', 'event_date' => '2027-01-12', 'event_time' => '10:30', 'venue' => 'Gedung Test', 'address' => 'Jalan Test', 'map_url' => '']], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => ['gift' => false, 'music' => false], 'isPreview' => true];
        $html = InvitationSectionComposer::frame($preset, $block, $context);
        foreach (['Akad Kami', 'Gedung Test', 'Jalan Test', '2027'] as $fact) {
            $this->assertStringContainsString($fact, $html);
        }
    }

    public function test_guest_pass_and_rsvp_keep_their_real_payloads_in_reusable_sections(): void
    {
        $context = ['wedding' => template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1, 'slug' => 'undangan-uji'], 'guest' => ['id' => 7, 'personal_slug' => 'guest-token-uji', 'guest_name' => 'Tamu Uji'], 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => ['gift' => false, 'music' => false], 'isPreview' => true];
        foreach (['guest-qr', 'rsvp'] as $type) {
            $definition = default_wedding_blocks()[$type];
            $preset = ['key' => 'builtin-'.$type, 'type' => $type, 'slug' => '', 'block' => ['content' => $definition['content'], 'style' => $definition['style']]];
            $block = ['block_uid' => 'payload-'.$type, 'block_type' => $type, 'content' => $definition['content'], 'style' => []];
            $html = InvitationSectionComposer::frame($preset, $block, $context);
            $this->assertStringContainsString('guest-token-uji', $html);
            if ($type === 'guest-qr') {
                $this->assertStringContainsString('data-component-qr', $html);
                $this->assertStringContainsString('qrcode.min.js', $html);
            } else {
                $this->assertStringContainsString('name="attendance"', $html);
                $this->assertStringContainsString('value="7"', $html);
            }
        }
    }

    public function test_legacy_components_without_a_separate_source_region_still_render_a_working_section(): void
    {
        $definition = default_wedding_blocks()['comments'];
        $preset = ['key' => 'template-1-8', 'type' => 'comments', 'slug' => 'indoinvite-161', 'block' => ['content' => $definition['content'], 'style' => $definition['style']]];
        $block = ['block_uid' => 'legacy-comments', 'block_type' => 'comments', 'content' => ['title' => 'Ucapan kami'], 'style' => []];
        $context = ['wedding' => template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1], 'guest' => null, 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => ['gift' => false, 'music' => false], 'isPreview' => true];
        $html = InvitationSectionComposer::frame($preset, $block, $context);
        $this->assertStringContainsString('data-section-root', $html);
        $this->assertStringContainsString('Ucapan kami', $html);
        $this->assertStringContainsString('data-component-form', $html);
    }

    public function test_cross_provider_cover_keeps_its_opener_before_event_details_are_entered(): void
    {
        $preset = ['key' => 'template-5855-0', 'type' => 'cover', 'slug' => 'ourwedding-580790444'];
        $block = ['block_uid' => 'imported-2319-cover', 'block_type' => 'cover', 'content' => ['title' => 'The Wedding of', 'subtitle' => '', 'body' => '', 'button_label' => 'Buka Undangan', 'button_url' => ''], 'style' => ['sourceTemplate' => 2319, 'sourceProvider' => 'akaddigitech']];
        $context = ['wedding' => template_sample_invitation(['event_type' => 'wedding']) + ['id' => 1], 'guest' => null, 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => ['gift' => true, 'music' => false], 'isPreview' => true];
        $html = InvitationSectionComposer::frame($preset, $block, $context);
        $this->assertStringContainsString('data-section-root', $html);
        $this->assertStringContainsString('data-open-invite', $html);
    }

    public function test_extraction_keeps_selected_sections_and_their_layout_ancestors_only(): void
    {
        $document = ['body' => '<main class="theme"><aside>Other design text</aside><div class="paper"><section data-block-uid="cover"><h1>Old cover</h1></section><div class="columns"><section data-block-uid="selected"><h2>Selected bride</h2></section><section data-block-uid="selected"><h2>Selected groom</h2></section></div><section data-block-uid="gifts">Secret bank example</section></div></main>'];
        $result = InvitationSectionComposer::extract($document, 'selected');
        $this->assertStringContainsString('class="theme"', $result['body']);
        $this->assertStringContainsString('class="columns"', $result['body']);
        $this->assertStringContainsString('Selected bride', $result['body']);
        $this->assertStringContainsString('Selected groom', $result['body']);
        $this->assertStringNotContainsString('Old cover', $result['body']);
        $this->assertStringNotContainsString('Secret bank', $result['body']);
        $this->assertStringNotContainsString('Other design text', $result['body']);
        $this->assertSame(2, substr_count($result['body'], 'data-section-root'));
    }

    public function test_builtin_frame_escapes_owner_text_and_uses_local_isolated_assets(): void
    {
        $definitions = default_wedding_blocks();
        $preset = ['key' => 'builtin-story', 'type' => 'story', 'slug' => '', 'block' => ['content' => $definitions['story']['content'], 'style' => $definitions['story']['style']]];
        $block = ['block_uid' => 'safe-story', 'block_type' => 'story', 'content' => ['title' => '<script>bad</script>', 'body' => '2024|Pertemuan|Kenangan kami.'], 'style' => ['sectionAnimation' => 'fade-up']];
        $context = ['wedding' => template_sample_invitation(['event_type' => 'wedding']), 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'guest' => null, 'runtimeCaps' => ['gift' => true], 'isPreview' => true];
        $html = InvitationSectionComposer::frame($preset, $block, $context);
        $this->assertStringContainsString('&lt;script&gt;bad&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>bad</script>', $html);
        $this->assertStringContainsString('invitation-component-frame.js', $html);
        $this->assertStringContainsString('data-section-uid="safe-story"', $html);
        $this->assertStringContainsString('data-invitation-story', $html);
    }
}
