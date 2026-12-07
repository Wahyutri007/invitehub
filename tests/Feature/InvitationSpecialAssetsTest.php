<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvitationSpecialAssetsTest extends TestCase
{
    public function test_frame_catalog_contains_one_hundred_unique_presets(): void
    {
        $catalog = builder_frame_catalog();

        $this->assertCount(100, $catalog);
        $this->assertCount(100, array_unique(array_column($catalog, 'id')));
        $this->assertCount(100, array_unique(array_column($catalog, 'name')));
    }

    public function test_opening_catalog_contains_one_hundred_unique_presets(): void
    {
        $catalog = builder_opening_catalog();

        $this->assertCount(100, $catalog);
        $this->assertCount(100, array_unique(array_column($catalog, 'id')));
        $this->assertCount(100, array_unique(array_column($catalog, 'name')));
    }

    public function test_frame_and_opening_values_are_normalized(): void
    {
        $frame = normalize_builder_frame([
            'preset' => 'frame-27',
            'color' => '#123456',
            'width' => 99,
            'animation' => 'glow',
        ]);
        $opening = normalize_builder_opening([
            'preset' => 'opening-50',
            'duration' => 99,
            'opacity' => 0,
            'fit' => 'contain',
        ]);

        $this->assertSame('frame-27', $frame['preset']);
        $this->assertSame(18.0, $frame['width']);
        $this->assertSame('glow', $frame['animation']);
        $this->assertSame('opening-50', $opening['preset']);
        $this->assertSame(12.0, $opening['duration']);
        $this->assertSame(0.1, $opening['opacity']);
        $this->assertSame('contain', $opening['fit']);
    }

    public function test_opening_media_types_include_gif_and_video(): void
    {
        $map = media_mime_map('video');

        $this->assertSame('gif', $map['image/gif']);
        $this->assertSame('mp4', $map['video/mp4']);
        $this->assertSame('webm', $map['video/webm']);
    }

    public function test_photo_frame_and_animation_catalogs_each_contain_one_hundred_unique_presets(): void
    {
        $frames = builder_photo_frame_catalog();
        $animations = builder_photo_animation_catalog();

        $this->assertCount(100, $frames);
        $this->assertCount(100, array_unique(array_column($frames, 'id')));
        $this->assertCount(100, $animations);
        $this->assertCount(100, array_unique(array_column($animations, 'id')));
    }

    public function test_section_motion_catalog_and_experience_are_normalized(): void
    {
        $motions = builder_section_motion_catalog();
        $this->assertCount(50, $motions);
        $this->assertCount(50, array_unique(array_column($motions, 'id')));

        $motion = normalize_builder_section_motion([
            'cinematicMotion' => 'section-motion-050',
            'cinematicDuration' => 99,
            'cinematicDelay' => -10,
            'cinematicParallax' => 999,
        ]);
        $experience = normalize_builder_experience([
            'loaderStyle' => 'curtain', 'loaderDuration' => 99,
            'navigationStyle' => 'dock', 'musicStyle' => 'pill', 'ambientEffect' => 'petals',
        ]);

        $this->assertSame('section-motion-050', $motion['cinematicMotion']);
        $this->assertSame(4.0, $motion['cinematicDuration']);
        $this->assertSame(0.0, $motion['cinematicDelay']);
        $this->assertSame(40.0, $motion['cinematicParallax']);
        $this->assertSame('curtain', $experience['loaderStyle']);
        $this->assertSame(8.0, $experience['loaderDuration']);
        $this->assertSame('petals', $experience['ambientEffect']);
    }

    public function test_slide_transition_catalog_contains_one_hundred_searchable_presets(): void
    {
        $transitions = builder_slide_transition_catalog();

        $this->assertCount(100, $transitions);
        $this->assertCount(100, array_unique(array_column($transitions, 'id')));
        $this->assertSame('rumah-gadang', $transitions[0]['family']);
        $this->assertSame('cahaya', $transitions[99]['family']);

        $transition = normalize_builder_slide_transition([
            'slideTransition' => 'slide-transition-100',
            'slideTransitionDuration' => 99,
        ]);
        $this->assertSame('slide-transition-100', $transition['slideTransition']);
        $this->assertSame('cahaya', $transition['slideTransitionFamily']);
        $this->assertSame(10, $transition['slideTransitionVariant']);
        $this->assertSame(2.4, $transition['slideTransitionDuration']);

        $none = normalize_builder_slide_transition(['slideTransition' => 'tidak-valid']);
        $this->assertSame('none', $none['slideTransition']);
    }

    public function test_slide_transition_picker_renders_all_one_hundred_presets(): void
    {
        $html = view('shared.builder-slide-transition-inspector')->render();

        $this->assertSame(100, substr_count($html, 'data-v70-transition-card'));
        $this->assertStringContainsString('Rumah Gadang Halus', $html);
        $this->assertStringContainsString('Cahaya Dramatis', $html);
        $this->assertStringContainsString('data-v70-transition="none"', $html);
    }

    public function test_photo_items_are_safely_normalized_for_free_position_editor(): void
    {
        $items = normalize_builder_media_items([[
            'id' => 'photo-one', 'src' => 'https://example.com/photo.webp',
            'x' => 999, 'y' => -999, 'width' => 300, 'height' => 1,
            'framePreset' => 'photo-frame-100', 'animation' => 'photo-animation-100',
        ]]);

        $this->assertSame(120.0, $items[0]['x']);
        $this->assertSame(-20.0, $items[0]['y']);
        $this->assertSame(140.0, $items[0]['width']);
        $this->assertSame(8.0, $items[0]['height']);
        $this->assertSame('photo-frame-100', $items[0]['framePreset']);
        $this->assertSame('photo-animation-100', $items[0]['animation']);
    }}
