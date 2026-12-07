<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvitationPreviewTest extends TestCase
{
    private function renderPreview(bool $builder = false, bool $thumbnail = false): string
    {
        $template = ['name' => 'Contoh', 'slug' => 'example', 'category' => 'floral', 'primary_color' => '#aa8855', 'secondary_color' => '#ffffff', 'event_type' => 'wedding'];
        $definitions = default_wedding_blocks();
        $sampleInvitation = template_sample_invitation($template);
        $blocks = [];
        foreach (['cover', 'intro', 'countdown'] as $type) {
            $blocks[] = ['type' => $type, 'uid' => $type, 'visible' => true,
                'content' => $definitions[$type]['content'], 'style' => $definitions[$type]['style']];
        }
        return view('public.template-preview', [
            'template' => $template, 'definitions' => $definitions, 'blocks' => $blocks,
            'sampleInvitation' => $sampleInvitation, 'invitationProfile' => invitation_profile($sampleInvitation),
            'eventType' => 'wedding', 'typeConfig' => invitation_type_catalog()['wedding'],
            'previewDate' => '2027-01-31', 'previewImage' => fallback_cover('wedding'),
            'isBuilder' => $builder, 'isThumbnail' => $thumbnail,
        ])->render();
    }

    public function test_public_preview_has_an_interactive_gate_and_local_music(): void
    {
        $html = $this->renderPreview();
        $this->assertStringContainsString('data-interactive-preview', $html);
        $this->assertStringContainsString('type="button" data-open-invite', $html);
        $this->assertStringContainsString('assets/audio/preview-piano.mp3', $html);
        $this->assertStringContainsString('data-countdown="2027-01-31T09:00:00+07:00"', $html);
        $this->assertStringNotContainsString(' autoplay', $html);
    }

    public function test_builder_and_thumbnail_keep_static_editable_rendering_without_audio(): void
    {
        foreach ([[true, false], [false, true]] as [$builder, $thumbnail]) {
            $html = $this->renderPreview($builder, $thumbnail);
            $this->assertStringNotContainsString('data-interactive-preview', $html);
            $this->assertStringNotContainsString('data-open-invite', $html);
            $this->assertStringNotContainsString('<audio', $html);
            $this->assertStringContainsString('invite-embed-mode', $html);
        }
        $this->assertStringContainsString('contenteditable="true"', $this->renderPreview(true));
    }

    public function test_source_hero_and_profile_layouts_use_local_photos_and_original_frames(): void
    {
        $definitions = default_wedding_blocks();
        $style = $definitions['intro']['style'] + ['sourceComposition' => [
            'width' => 390, 'height' => 844,
            'photo' => ['x' => 105, 'y' => 170, 'width' => 180, 'height' => 180, 'radius' => '100px'],
            'names' => ['x' => 0, 'y' => 375, 'width' => 390, 'height' => 66, 'font_size' => 30],
            'portrait_frame' => ['x' => 80, 'y' => 166, 'width' => 230, 'height' => 189, 'src' => 'https://local.test/assets/frame.webp'],
        ]];
        $data = ['style' => $style, 'type' => 'intro', 'content' => $definitions['intro']['content'],
            'subtitle' => '', 'body' => 'Doa', 'invitationProfile' => ['display_names' => 'Nama Pengguna'], 'isBuilder' => false,
            'iiCover' => 'https://local.test/photo.jpg', 'iiInvitation' => [], 'iiDate' => '2027-01-31', 'iiGuestName' => 'Tamu', 'iiInteractive' => true];
        $html = view('shared.imported-composition', $data)->render();
        $this->assertStringContainsString('ii-composition-intro', $html);
        $this->assertStringContainsString('Nama Pengguna', $html);
        $this->assertStringContainsString('https://local.test/photo.jpg', $html);
        $this->assertStringContainsString('https://local.test/assets/frame.webp', $html);
        $this->assertStringNotContainsString('indoinvite.com', $html);
        $this->assertStringNotContainsString('data-open-invite', $html);
    }
}
