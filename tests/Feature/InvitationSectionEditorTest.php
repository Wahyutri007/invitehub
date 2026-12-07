<?php

namespace Tests\Feature;

use App\Support\InvitationSectionCatalog;
use App\Support\InvitationSectionEditor;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvitationSectionEditorTest extends TestCase
{
    private function catalog(): InvitationSectionCatalog
    {
        return new InvitationSectionCatalog([
            ['id' => 10, 'name' => 'Taman Melati', 'slug' => 'indoinvite-161', 'event_type' => 'wedding', 'status' => 'active', 'is_premium' => 0, 'blocks' => [
                ['uid' => 'cover', 'type' => 'cover', 'content' => ['title' => 'Sampul taman'], 'style' => ['sourceTemplate' => 161]],
                ['uid' => 'story', 'type' => 'story', 'content' => ['title' => 'Cerita taman'], 'style' => ['sourceTemplate' => 161, 'textColor' => '#123456']],
            ]],
            ['id' => 20, 'name' => 'Malam Bintang', 'slug' => 'ourwedding-45', 'event_type' => 'wedding', 'status' => 'active', 'is_premium' => 1, 'blocks' => [
                ['uid' => 'gallery', 'type' => 'gallery', 'content' => [], 'style' => []],
            ]],
            ['id' => 30, 'name' => 'Arsip', 'status' => 'inactive', 'blocks' => [['type' => 'story']]],
        ], default_wedding_blocks());
    }

    private function blocks(): array
    {
        return [
            ['block_uid' => 'owned-cover', 'block_type' => 'cover', 'is_visible' => true, 'content' => ['title' => 'Undangan Kami'], 'style' => ['sourceTemplate' => 8916, 'sourceProvider' => 'akaddigitech']],
            ['block_uid' => 'owned-story', 'block_type' => 'story', 'is_visible' => true, 'content' => ['title' => 'Cerita Naya dan Arga', 'body' => 'Kami bertemu di kampus.'], 'style' => ['sourceTemplate' => 8916, 'sourceProvider' => 'akaddigitech', 'backgroundImage' => '/paper.jpg']],
        ];
    }

    public function test_catalog_groups_every_template_section_and_builtin_without_inactive_templates(): void
    {
        $catalog = $this->catalog();
        $items = $catalog->items(['allow_premium_assets' => 1]);
        $this->assertSame(3, count(array_filter($items, fn ($item) => $item['template_id'] !== null)));
        $this->assertContains('builtin-story', array_column($items, 'key'));
        $this->assertSame('story', $catalog->resolve('template-10-1', [])['type']);
        $this->assertArrayHasKey('story', $catalog->groups(['allow_premium_assets' => 1]));
        $this->assertFalse(in_array('Arsip', array_column($items, 'template_name'), true));
    }

    public function test_premium_presets_cannot_be_resolved_by_a_free_account(): void
    {
        $this->expectException(ValidationException::class);
        $this->catalog()->resolve('template-20-0', []);
    }

    public function test_replacement_keeps_owner_text_base_provider_and_the_original_input(): void
    {
        $blocks = $this->blocks();
        $editor = new InvitationSectionEditor($this->catalog());
        $result = $editor->update($blocks, [
            ['uid' => 'owned-cover', 'visible' => 1],
            ['uid' => 'owned-story', 'preset' => 'template-10-1', 'visible' => 1, 'animation' => 'fade-up', 'duration' => 1.2],
        ], []);
        $this->assertSame($blocks[1]['content'], $result[1]['content']);
        $this->assertSame('template-10-1', $result[1]['style']['sectionPreset']);
        $this->assertSame(8916, $result[1]['style']['sourceTemplate']);
        $this->assertSame('akaddigitech', $result[1]['style']['sourceProvider']);
        $this->assertSame('fade-up', $result[1]['style']['sectionAnimation']);
        $this->assertArrayNotHasKey('sectionPreset', $blocks[1]['style']);
    }

    public function test_add_reorder_hide_and_remove_use_explicit_owned_rows(): void
    {
        $result = (new InvitationSectionEditor($this->catalog()))->update($this->blocks(), [
            ['uid' => 'owned-cover'],
            ['uid' => 'new-story-copy', 'preset' => 'builtin-story', 'visible' => 1],
            ['uid' => 'owned-story', 'visible' => 0],
        ], []);
        $this->assertCount(3, $result);
        $this->assertNotSame('new-story-copy', $result[1]['block_uid']);
        $this->assertFalse((bool) $result[2]['is_visible']);
        $removed = (new InvitationSectionEditor($this->catalog()))->update($this->blocks(), [['uid' => 'owned-cover'], ['uid' => 'owned-story', 'remove' => 1]], []);
        $this->assertCount(1, $removed);
        $this->assertTrue((bool) $removed[0]['is_visible']);
    }

    public function test_invalid_structure_cannot_drop_existing_sections_or_change_their_types(): void
    {
        foreach ([
            [['uid' => 'owned-cover']],
            [['uid' => 'owned-cover', 'remove' => 1], ['uid' => 'owned-story']],
            [['uid' => 'owned-cover'], ['uid' => 'owned-story', 'preset' => 'builtin-gallery']],
            [['uid' => 'owned-cover'], ['uid' => 'someone-elses-section']],
            [['uid' => 'owned-cover'], ['uid' => 'owned-story'], ['uid' => 'owned-story']],
            [['uid' => 'owned-cover'], ['uid' => 'owned-story', 'animation' => 'arbitrary-code']],
            [['uid' => 'owned-cover'], ['uid' => 'owned-story', 'button_url' => 'javascript:alert(1)']],
        ] as $rows) {
            try {
                (new InvitationSectionEditor($this->catalog()))->update($this->blocks(), $rows, []);
                $this->fail('Invalid section requests must be rejected before saving.');
            } catch (ValidationException $error) {
                $this->assertNotEmpty($error->errors());
            }
        }
    }

    public function test_editor_metadata_survives_normalization_and_invalid_metadata_is_removed(): void
    {
        $blocks = normalize_visual_blocks([
            ['uid' => 'cover', 'type' => 'cover', 'style' => ['sectionPreset' => 'template-10-0', 'sectionAnimation' => 'zoom-in', 'sectionAnimationDuration' => 1.2]],
            ['uid' => 'story', 'type' => 'story', 'style' => ['sectionPreset' => '../../private', 'sectionAnimation' => '<script>']],
        ]);
        $this->assertSame('template-10-0', $blocks[0]['style']['sectionPreset']);
        $this->assertSame('zoom-in', $blocks[0]['style']['sectionAnimation']);
        $this->assertSame(1.2, $blocks[0]['style']['sectionAnimationDuration']);
        $this->assertArrayNotHasKey('sectionPreset', $blocks[1]['style']);
        $this->assertArrayNotHasKey('sectionAnimation', $blocks[1]['style']);
    }
}
