<?php
namespace Tests\Feature;

use App\Support\NusantaraThemes;
use App\Support\InvitationTemplateCatalog;
use Tests\TestCase;

class NusantaraThemesTest extends TestCase
{
    public function test_provinces_have_assets_and_persistable_styles(): void
    {
        $themes = NusantaraThemes::all();
        $this->assertCount(38, $themes);
        $this->assertCount(38, array_unique(array_column($themes, 'province')));
        foreach ($themes as $theme) {
            $source = [['uid' => 'cover-test', 'type' => 'cover', 'visible' => true,
                'content' => ['title' => 'Nama Keluarga'], 'style' => []]];
            $blocks = normalize_visual_blocks(NusantaraThemes::apply($source, $theme));
            $this->assertSame('Nama Keluarga', $blocks[0]['content']['title']);
            $this->assertSame($theme['cover']['opening']['preset'], $blocks[0]['style']['opening']['preset']);
            $this->assertSame($theme['style']['accentColor'], $blocks[0]['style']['accentColor']);
            $this->assertCount(5, $blocks[0]['style']['decorations']);
            $this->assertSame($theme['scene']['id'], $blocks[0]['style']['regionalScene']);
            $this->assertSame('cinematic', $blocks[0]['style']['regionalMotion']);
            foreach ($theme['cover']['decorations'] as $decoration) {
                $this->assertFileExists(public_path(ltrim(parse_url($decoration['src'], PHP_URL_PATH), '/')));
            }
        }
    }

    public function test_every_event_has_all_provinces(): void
    {
        $templates = InvitationTemplateCatalog::generate(default_wedding_blocks(), builder_decoration_catalog(), 'https://example.com/catalog');
        foreach (array_unique(array_column($templates, 'event_type')) as $event) {
            $names = implode(' | ', array_column(array_filter($templates, fn($t) => $t['event_type'] === $event), 'name'));
            foreach (NusantaraThemes::all() as $theme) $this->assertStringContainsString($theme['province'], $names);
        }
    }

    public function test_disabled_motion_survives_normalization(): void
    {
        $normalized = normalize_builder_section_motion(['cinematicMotion' => 'none', 'cinematicParallax' => 20]);
        $this->assertSame('none', $normalized['cinematicFamily']);
        $this->assertSame(0, $normalized['cinematicParallax']);
    }
}
