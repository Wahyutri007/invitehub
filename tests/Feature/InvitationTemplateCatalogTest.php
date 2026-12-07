<?php

namespace Tests\Feature;

use App\Support\InvitationTemplateCatalog;
use Tests\TestCase;

class InvitationTemplateCatalogTest extends TestCase
{
    public function test_catalog_generator_builds_fifty_distinct_templates_for_each_event_type(): void
    {
        $templates = InvitationTemplateCatalog::generate(
            default_wedding_blocks(),
            builder_decoration_catalog(),
            'http://localhost/assets/images/template-catalog/generated'
        );

        $this->assertCount(450, $templates);
        $this->assertCount(450, array_unique(array_column($templates, 'name')));
        $this->assertCount(450, array_unique(array_column($templates, 'slug')));
        $this->assertCount(450, array_unique(array_column($templates, 'preview_image')));
        $this->assertCount(450, array_unique(array_column($templates, 'background_image')));

        $sequences = [];
        $fingerprints = [];
        $visualFingerprints = [];
        $eventTypes = [];
        $usedComponents = [];

        foreach ($templates as $template) {
            $blocks = $template['blocks'];
            $types = array_column($blocks, 'type');
            $cover = $blocks[0];

            $this->assertSame('cover', $types[0]);
            $this->assertSame('footer', $types[array_key_last($types)]);
            $this->assertGreaterThanOrEqual(12, count($blocks));
            $this->assertLessThanOrEqual(18, count($blocks));
            $this->assertNotSame('none', $cover['style']['frame']['preset']);
            $this->assertNotEmpty($cover['style']['regionalScene']);
            $this->assertSame('cinematic', $cover['style']['regionalMotion']);
            $this->assertCount(5, $cover['style']['decorations']);
            $this->assertSame($template['background_image'], $cover['style']['backgroundImage']);
            $this->assertNotSame($template['preview_image'], $cover['style']['backgroundImage']);

            $sequences[] = implode('|', $types);
            $fingerprints[] = hash('sha256', json_encode($blocks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $visualFingerprints[] = template_visual_fingerprint($blocks);
            $eventTypes[] = $template['event_type'];
            $usedComponents = array_merge($usedComponents, $types);
        }

        $this->assertCount(450, array_unique($sequences));
        $this->assertCount(450, array_unique($fingerprints));
        $this->assertCount(450, array_unique($visualFingerprints));
        $this->assertCount(9, array_unique($eventTypes));
        foreach (array_count_values($eventTypes) as $totalForType) {
            $this->assertSame(50, $totalForType);
        }

        foreach (array_keys(default_wedding_blocks()) as $component) {
            $this->assertContains($component, $usedComponents);
        }
    }
    public function test_visual_fingerprint_ignores_internal_ids_but_detects_content_changes(): void
    {
        $blocks = default_wedding_blocks();
        $first = normalize_visual_blocks([
            ['uid' => 'block-a', 'type' => 'cover', 'visible' => true, 'content' => $blocks['cover']['content'], 'style' => $blocks['cover']['style']],
            ['uid' => 'block-b', 'type' => 'footer', 'visible' => true, 'content' => $blocks['footer']['content'], 'style' => $blocks['footer']['style']],
        ]);
        $sameVisual = $first;
        $sameVisual[0]['uid'] = 'other-block-a';
        $sameVisual[1]['uid'] = 'other-block-b';
        $changedVisual = $first;
        $changedVisual[0]['content']['title'] = 'Judul yang benar-benar berbeda';

        $this->assertSame(template_visual_fingerprint($first), template_visual_fingerprint($sameVisual));
        $this->assertNotSame(template_visual_fingerprint($first), template_visual_fingerprint($changedVisual));
    }

    public function test_catalog_pagination_and_filters_keep_large_catalog_manageable(): void
    {
        $templates = InvitationTemplateCatalog::generate(
            default_wedding_blocks(),
            builder_decoration_catalog(),
            'http://localhost/assets/images/template-catalog/generated'
        );

        foreach ($templates as &$template) {
            $template['theme_name'] = 'Tema Katalog';
        }
        unset($template);

        $page = paginate_template_catalog($templates, ['page' => 2], 12);
        $this->assertCount(12, $page['items']);
        $this->assertSame(450, $page['total']);
        $this->assertSame(2, $page['page']);
        $this->assertSame(38, $page['last_page']);

        $wedding = paginate_template_catalog($templates, ['type' => 'wedding'], 12);
        $this->assertSame(50, $wedding['total']);
        $this->assertSame('wedding', $wedding['type']);

        $aurora = paginate_template_catalog($templates, ['q' => 'Aurora'], 12);
        $this->assertGreaterThanOrEqual(40, $aurora['total']);
        $this->assertCount(12, $aurora['items']);
    }
}
