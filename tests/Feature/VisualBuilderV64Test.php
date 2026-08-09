<?php

namespace Tests\Feature;

use App\Services\PageResponder;
use App\Support\InvitationTemplateCatalog;
use Illuminate\Http\Request;
use Tests\TestCase;

class VisualBuilderV64Test extends TestCase
{
    public function test_page_responder_bridges_laravel_input_to_native_helpers(): void
    {
        $request = Request::create('/probe?template=42', 'POST', ['name' => 'Studio']);
        $response = app(PageResponder::class)->endpoint($request, static function (): void {
            echo getv('template') . ':' . post('name');
        });

        $this->assertSame('42:Studio', $response->getContent());
    }

    public function test_catalog_uses_all_cover_media_modes_with_clean_default_elements(): void
    {
        $templates = InvitationTemplateCatalog::generate(
            default_wedding_blocks(),
            builder_decoration_catalog(),
            'http://localhost/assets/images/template-catalog/generated'
        );

        $modes = [];
        foreach ($templates as $template) {
            $cover = $template['blocks'][0];
            $modes[] = $cover['style']['coverMediaMode'];
            $this->assertSame([], $cover['style']['elements']);
            $this->assertGreaterThanOrEqual(100, $cover['style']['backgroundScale']);
            $this->assertLessThanOrEqual(180, $cover['style']['backgroundScale']);
        }

        sort($modes);
        $this->assertSame(
            ['card-left', 'card-right', 'full', 'split-left', 'split-right'],
            array_values(array_unique($modes))
        );
    }

    public function test_cover_media_values_are_normalized_for_safe_rendering(): void
    {
        $normalized = normalize_builder_cover_media([
            'coverMediaMode' => 'unknown',
            'backgroundPositionX' => -40,
            'backgroundPositionY' => 190,
            'backgroundScale' => 900,
        ]);

        $this->assertSame('full', $normalized['coverMediaMode']);
        $this->assertSame(0.0, $normalized['backgroundPositionX']);
        $this->assertSame(100.0, $normalized['backgroundPositionY']);
        $this->assertSame(180.0, $normalized['backgroundScale']);
    }

    public function test_dynamic_cover_elements_can_be_positioned_and_resized(): void
    {
        $elements = normalize_builder_elements([
            'headline' => ['x' => 18, 'y' => -12, 'width' => 84, 'fontSize' => 56],
            'date' => ['x' => 4, 'y' => 8, 'width' => 52],
            'guest' => ['x' => -6, 'y' => 10, 'width' => 76],
        ]);

        $this->assertSame(18.0, $elements['headline']['x']);
        $this->assertSame(56.0, $elements['headline']['fontSize']);
        $this->assertSame(52.0, $elements['date']['width']);
        $this->assertSame(76.0, $elements['guest']['width']);
    }

    public function test_empty_draft_colors_receive_readable_visual_defaults(): void
    {
        $blocks = normalize_visual_blocks([
            [
                'uid' => 'draft-cover',
                'type' => 'cover',
                'content' => ['title' => 'Undangan'],
                'style' => ['backgroundColor' => '', 'textColor' => '', 'accentColor' => '', 'minHeight' => 0],
                'visible' => true,
            ],
            [
                'uid' => 'draft-intro',
                'type' => 'intro',
                'content' => ['title' => 'Salam'],
                'style' => ['backgroundColor' => '', 'textColor' => '', 'accentColor' => ''],
                'visible' => true,
            ],
        ]);

        $this->assertSame('#253633', $blocks[0]['style']['backgroundColor']);
        $this->assertSame('#ffffff', $blocks[0]['style']['textColor']);
        $this->assertSame(880, $blocks[0]['style']['minHeight']);
        $this->assertSame('#ffffff', $blocks[1]['style']['backgroundColor']);
        $this->assertSame('#263238', $blocks[1]['style']['textColor']);
    }

    public function test_generated_templates_use_distinct_editable_photo_compositions(): void
    {
        $templates = InvitationTemplateCatalog::generate(
            default_wedding_blocks(),
            builder_decoration_catalog(),
            'http://localhost/assets/images/template-catalog/generated'
        );
        $galleryBlocks = [];
        foreach ($templates as $template) {
            foreach ($template['blocks'] as $block) {
                if (($block['type'] ?? '') === 'gallery') $galleryBlocks[] = $block;
            }
        }

        $this->assertNotEmpty($galleryBlocks);
        $this->assertCount(4, $galleryBlocks[0]['style']['mediaItems']);
        $this->assertCount(4, array_unique(array_column($galleryBlocks[0]['style']['mediaItems'], 'src')));
        $this->assertContains($galleryBlocks[0]['style']['mediaLayout'], ['free','grid','masonry','scroll-left','scroll-right','depth','convex','filmstrip','stack']);
    }

    public function test_generated_template_ornaments_follow_the_event_category(): void
    {
        $catalog = builder_decoration_catalog();
        $categoryByUrl = [];
        foreach ($catalog as $asset) {
            $categoryByUrl[(string)($asset['url'] ?? '')] = (string)($asset['category_label'] ?? '');
        }

        $allowed = [
            'general' => ['Minimal', 'Geometris', 'Botanical', 'Klasik', 'Alam'],
            'wedding' => ['Floral', 'Botanical', 'Klasik', 'Lamaran', 'Nusantara'],
            'aqiqah' => ['Anak', 'Islami', 'Celestial', 'Botanical'],
            'graduation' => ['Wisuda', 'Geometris', 'Minimal', 'Klasik'],
            'birthday' => ['Perayaan', 'Anak', 'Celestial'],
            'engagement' => ['Lamaran', 'Floral', 'Botanical', 'Klasik'],
            'thanksgiving' => ['Syukuran', 'Botanical', 'Islami', 'Floral', 'Klasik'],
            'corporate' => ['Korporat', 'Geometris', 'Minimal'],
            'religious' => ['Islami', 'Geometris', 'Celestial', 'Botanical'],
        ];

        $templates = InvitationTemplateCatalog::generate(
            default_wedding_blocks(),
            $catalog,
            'http://localhost/assets/images/template-catalog/generated'
        );

        foreach ($templates as $template) {
            foreach ($template['blocks'] as $block) {
                foreach (($block['style']['decorations'] ?? []) as $decoration) {
                    $category = $categoryByUrl[(string)($decoration['src'] ?? '')] ?? '';
                    $this->assertContains($category, $allowed[$template['event_type']]);
                    $this->assertLessThanOrEqual(21, (float)($decoration['width'] ?? 0));
                }
            }
        }
    }
}
