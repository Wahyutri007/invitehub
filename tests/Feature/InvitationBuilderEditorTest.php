<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvitationBuilderEditorTest extends TestCase
{
    public function test_ornament_catalog_contains_fifty_distinct_assets(): void
    {
        $catalog = builder_decoration_catalog();

        $this->assertCount(50, $catalog);
        $this->assertCount(50, array_unique(array_column($catalog, 'url')));

        $hashes = [];
        foreach ((array) config('invitation-builder.decoration_assets', []) as $asset) {
            $path = public_path((string) ($asset['asset'] ?? ''));
            $this->assertFileExists($path);
            $hashes[] = hash_file('sha256', $path);
        }

        $this->assertCount(50, array_unique($hashes));
        $this->assertNull(config('invitation-builder.decoration_variants'));
    }

    public function test_cinematic_support_components_are_available_in_editor(): void
    {
        $components = default_wedding_blocks();
        foreach (['save-date', 'guest-qr', 'protocol', 'event-video', 'parking-guide', 'host-contact', 'social-hashtag', 'menu-highlight', 'sponsor-wall', 'prayer'] as $type) {
            $this->assertArrayHasKey($type, $components);
        }
    }

    public function test_free_element_layout_is_normalized_for_persistence(): void
    {
        $layout = normalize_builder_elements([
            'title' => [
                'x' => 18,
                'y' => -9,
                'width' => 76,
                'fontSize' => 52,
                'rotation' => 4,
                'opacity' => .8,
                'zIndex' => 8,
                'fontFamily' => 'garamond',
                'alignment' => 'right',
            ],
        ]);

        $this->assertSame(18.0, $layout['title']['x']);
        $this->assertSame(-9.0, $layout['title']['y']);
        $this->assertSame(76.0, $layout['title']['width']);
        $this->assertSame(52.0, $layout['title']['fontSize']);
        $this->assertSame('garamond', $layout['title']['fontFamily']);
        $this->assertSame('right', $layout['title']['alignment']);
    }

    public function test_music_picker_uses_the_local_searchable_media_library(): void
    {
        $picker = file_get_contents(resource_path('views/shared/builder-music-library.blade.php'));
        $script = file_get_contents(public_path('assets/js/app.js'));

        $this->assertStringContainsString('data-music-library', $picker);
        $this->assertStringContainsString('data-music-search', $picker);
        $this->assertStringContainsString('data-music-use', $picker);
        $this->assertStringContainsString('[data-music-library]', $script);
        $this->assertStringNotContainsString('<iframe', $picker);
    }
}
