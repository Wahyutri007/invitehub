<?php

namespace Tests\Feature;

use App\Support\DesignCatalog;
use Tests\TestCase;

class DesignCatalogTest extends TestCase
{
    private function templates(): array
    {
        return [
            ['id' => 1, 'name' => 'Joglo Kertas', 'slug' => 'joglo-kertas', 'category' => 'traditional', 'event_type' => 'wedding', 'is_premium' => 1, 'status' => 'active'],
            ['id' => 2, 'name' => 'Rose Garden', 'slug' => 'rose-garden', 'category' => 'floral', 'event_type' => 'wedding', 'is_premium' => 0, 'status' => 'active'],
            ['id' => 3, 'name' => 'Minimal Aqiqah', 'slug' => 'minimal-aqiqah', 'category' => 'minimal', 'event_type' => 'aqiqah', 'is_premium' => 0, 'status' => 'active'],
            ['id' => 4, 'name' => 'Hidden Floral', 'slug' => 'hidden', 'category' => 'floral', 'event_type' => 'wedding', 'status' => 'inactive'],
            ['id' => 5, 'name' => 'Monochrome', 'slug' => 'monochrome', 'category' => 'minimal', 'event_type' => 'wedding', 'is_premium' => 1, 'status' => 'active'],
        ];
    }

    public function test_catalog_has_reference_categories_and_separates_event_tabs(): void
    {
        $page = DesignCatalog::build($this->templates());
        $this->assertSame(['Semua', 'Desain fleksibel', 'Adat', 'Minimalis', 'Floral', 'Elegan', 'Islami', 'Vintage', 'Animasi & 3D', 'Game', 'Dark & moody', 'Basic', 'Premium', 'Eksklusif', 'Luxury'], array_values($page['categories']));
        $this->assertSame([1, 2, 5], array_column($page['items'], 'id'));
        $this->assertSame('wedding', $page['event']);
        $other = DesignCatalog::build($this->templates(), ['event' => 'other']);
        $this->assertSame([3], array_column($other['items'], 'id'));
        $this->assertTrue($other['browse']);
    }

    public function test_style_filters_search_and_premium_groups_use_existing_template_metadata(): void
    {
        $this->assertSame([1], array_column(DesignCatalog::build($this->templates(), ['category' => 'adat'])['items'], 'id'));
        $this->assertSame([2], array_column(DesignCatalog::build($this->templates(), ['category' => 'floral', 'q' => ' ROSE '])['items'], 'id'));
        $this->assertSame([1, 5], array_column(DesignCatalog::build($this->templates(), ['category' => 'premium'])['items'], 'id'));
        $this->assertSame(0, DesignCatalog::build($this->templates(), ['category' => 'game'])['total']);
        $this->assertNotContains('animasi-3d', DesignCatalog::tags($this->templates()[0]));
    }

    public function test_filter_links_and_pagination_preserve_wedding_context_and_specific_event_type(): void
    {
        $templates = array_fill(0, 21, $this->templates()[2]);
        $page = DesignCatalog::build($templates, ['type' => 'aqiqah', 'category' => 'minimalis', 'q' => 'Minimal', 'page' => 99, 'wedding_id' => 42], 12);
        $this->assertSame('other', $page['event']);
        $this->assertSame(2, $page['page']);
        $this->assertCount(9, $page['items']);
        $this->assertSame(['event' => 'other', 'type' => 'aqiqah', 'category' => 'minimalis', 'q' => 'Minimal', 'wedding_id' => 42], $page['query']);
        $this->assertFalse($page['browse']);
    }

    public function test_invalid_filters_and_empty_catalog_have_safe_defaults(): void
    {
        $page = DesignCatalog::build([], ['event' => 'invalid', 'category' => '<script>', 'type' => 'unknown', 'page' => -2]);
        $this->assertSame('wedding', $page['event']);
        $this->assertSame('', $page['category']);
        $this->assertSame(1, $page['page']);
        $this->assertSame([], $page['items']);
        $this->assertSame([], $page['featured']);
    }

    public function test_array_query_values_are_ignored_and_search_length_is_bounded(): void
    {
        $page = DesignCatalog::build($this->templates(), ['type' => ['aqiqah'], 'event' => ['other'], 'q' => ['Rose'], 'category' => ['floral'], 'page' => [99], 'wedding_id' => [42]]);
        $this->assertSame('wedding', $page['event']);
        $this->assertSame('', $page['q']);
        $this->assertSame(1, $page['page']);
        $this->assertArrayNotHasKey('wedding_id', $page['query']);
        $this->assertSame(120, mb_strlen(DesignCatalog::build([], ['q' => str_repeat('a', 500)])['q']));
    }

    public function test_shared_catalog_renders_category_navigation_and_safe_preview_links(): void
    {
        $template = $this->templates()[1] + ['preview_image' => '/assets/example.webp', 'primary_color' => '#885544', 'secondary_color' => '#fffaf5'];
        $html = view('shared.design-catalog', [
            'designCatalog' => DesignCatalog::build([$template], ['view' => 'all', 'wedding_id' => 42]),
            'catalogAction' => '/design', 'catalogDashboard' => false, 'user' => null,
            'wedding' => null, 'invitationTypes' => invitation_type_catalog(),
        ])->render();
        $this->assertStringContainsString('Pernikahan', $html);
        $this->assertStringContainsString('Acara lain', $html);
        $this->assertStringContainsString('Animasi &amp; 3D', $html);
        $this->assertStringContainsString('category=floral', $html);
        $this->assertStringContainsString('wedding_id=42', $html);
        $this->assertStringContainsString('templates/preview.php?id=2', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('method="post"', $html);
    }

    public function test_dashboard_card_preserves_csrf_and_safe_application_mode(): void
    {
        $_SESSION['csrf_token'] = 'catalog-test-csrf';
        $html = view('shared.design-card', [
            'template' => $this->templates()[0], 'catalogDashboard' => true,
            'user' => ['role' => 'super_admin'], 'wedding' => ['id' => 42],
        ])->render();
        $this->assertStringContainsString('name="wedding_id" value="42"', $html);
        $this->assertStringContainsString('name="template_id" value="1"', $html);
        $this->assertStringContainsString('value="design"', $html);
        $this->assertStringContainsString('value="full"', $html);
        $this->assertStringContainsString('name="csrf_token"', $html);
    }

    public function test_portrait_preview_uses_two_phones_with_an_original_illustration(): void
    {
        $template = $this->templates()[1] + ['preview_image' => '/assets/rose-preview.webp'];
        $html = view('shared.design-card', ['template' => $template])->render();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);

        $this->assertSame(2, $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " dc-phone ")]')->length);
        $this->assertSame(2, $xpath->query('//img[contains(@src, "/illustrated-invitations/couple-cover.webp")]')->length);
        $this->assertStringNotContainsString('/assets/rose-preview.webp', $html);
        $this->assertStringContainsString('templates/preview.php?id=2', $html);
        $this->assertStringContainsString('Lihat desain Rose Garden', $html);
        $this->assertStringNotContainsString('<iframe', $html);
    }

    public function test_imported_source_mockup_uses_the_current_local_theme_thumbnail(): void
    {
        $template = array_replace($this->templates()[1], ['slug' => 'akaddigitech-2212', 'preview_image' => '/assets/source-mockup.webp']);
        $html = view('shared.design-card', ['template' => $template])->render();

        $this->assertStringContainsString('dc-card-mockup', $html);
        $this->assertStringContainsString('/invitation-theme-packs/thumbnails/akaddigitech-2212.jpg', $html);
        $this->assertStringNotContainsString('/assets/source-mockup.webp', $html);
    }

    public function test_missing_preview_keeps_a_named_fallback_without_empty_phone_images(): void
    {
        $html = view('shared.design-card', ['template' => $this->templates()[1]])->render();

        $this->assertStringContainsString('dc-art-placeholder', $html);
        $this->assertStringContainsString('Rose Garden', $html);
        $this->assertStringNotContainsString('dc-device-stage', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_home_catalog_can_show_every_matching_template_without_a_page_limit(): void
    {
        $templates = [];
        for ($id = 1; $id <= 65; $id++) {
            $templates[] = array_replace($this->templates()[1], ['id' => $id, 'name' => 'Rose '.$id]);
        }
        $templates[] = $this->templates()[2];
        $templates[] = $this->templates()[3];

        $page = DesignCatalog::build($templates, ['view' => 'all', 'page' => 99], null);
        $this->assertCount(65, $page['items']);
        $this->assertSame(65, $page['total']);
        $this->assertSame(1, $page['last_page']);
        $this->assertSame(1, $page['page']);
        $this->assertFalse($page['browse']);
        $this->assertCount(1, DesignCatalog::build($templates, ['event' => 'other', 'view' => 'all'], null)['items']);
        $this->assertSame(0, DesignCatalog::build([], ['view' => 'all'], null)['total']);
    }

    public function test_home_catalog_keeps_filters_and_all_preview_cards_on_the_front_page(): void
    {
        $templates = [];
        for ($id = 1; $id <= 42; $id++) {
            $templates[] = array_replace($this->templates()[1], ['id' => $id, 'name' => 'Rose '.$id]);
        }
        $html = view('public.home-catalog', [
            'designCatalog' => DesignCatalog::build($templates, ['view' => 'all'], null),
            'invitationTypes' => invitation_type_catalog(),
        ])->render();

        $this->assertSame(42, substr_count($html, '<article class="dc-card'));
        $this->assertStringContainsString('id="template"', $html);
        $this->assertStringContainsString('<h2 id="dc-title"', $html);
        $this->assertStringContainsString('index.php?event=other', $html);
        $this->assertStringContainsString('index.php?event=wedding&amp;category=floral#desain', $html);
        $this->assertStringContainsString('templates/preview.php?id=42', $html);
        $this->assertStringNotContainsString('dc-pagination', $html);
        $this->assertStringNotContainsString('landing-template-phone', $html);
    }
}
