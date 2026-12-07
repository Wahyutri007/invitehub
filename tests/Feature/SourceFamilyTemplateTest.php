<?php

namespace Tests\Feature;

use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class SourceFamilyTemplateTest extends TestCase
{
    public function test_new_invitation_family_field_populates_the_child_profile(): void
    {
        foreach ([513, 503] as $id) {
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$id]);
            $document = SourceTemplatePreview::personalize($source, [
                'wedding' => ['id' => 8, 'invitation_type' => $source['event_type'], 'title' => 'Syukuran Fikri', 'bride_name' => 'Fikri Test', 'bride_parent' => '', 'groom_name' => 'Keluarga Surya', 'invitation_meta' => json_encode(['primary_name' => 'Fikri Test', 'secondary_name' => 'Keluarga Surya'])],
                'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'guest' => null, 'runtimeCaps' => [], 'isPreview' => false,
            ]);
            $dom = new \DOMDocument;
            @$dom->loadHTML($document['body']);
            $intro = (new \DOMXPath($dom))->query('//*[contains(concat(" ",normalize-space(@class)," ")," ucapan_pembuka_cli ")]')->item(0);
            $this->assertStringContainsString('Keluarga Surya', $intro->textContent, (string) $id);
            $this->assertStringNotContainsString('Saeful', $intro->textContent, (string) $id);
        }
    }

    public function test_saved_intro_copy_and_body_survive_child_personalization(): void
    {
        $manifest = json_decode(file_get_contents(base_path('docs/references/indoinvite-khitanan-aqiqah-2026-12-03.json')), true);
        foreach ($manifest['templates'] as $entry) {
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$entry['source_id']]);
            $defaults = SourceTemplatePreview::defaults($source);
            $hasSubtitle = ($defaults['intro']['subtitle'] ?? '') !== '';
            $blocks = [];
            foreach ($defaults as $type => $content) {
                if ($type === 'intro') {
                    if ($hasSubtitle) {
                        $content['subtitle'] = 'Harap mengenakan busana putih';
                    }
                    $content['body'] = 'Mohon hadir bersama keluarga tercinta';
                }
                $blocks[] = ['type' => $type, 'uid' => 'saved-'.$type, 'visible' => true, 'content' => $content, 'style' => ['sourceTemplate' => $entry['source_id']]];
            }
            $composed = SourceTemplatePreview::compose($source, $blocks);
            if ($hasSubtitle) {
                $this->assertStringContainsString('Harap mengenakan busana putih', $composed['body'], (string) $entry['source_id']);
            }
            $document = SourceTemplatePreview::personalize($composed, [
                'wedding' => ['id' => 8, 'invitation_type' => $entry['event_type'], 'title' => 'Syukuran Fikri', 'bride_name' => 'Fikri Test', 'bride_parent' => 'Bapak Surya dan Ibu Ratna', 'groom_name' => ''],
                'blocks' => $blocks, 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'guest' => null, 'runtimeCaps' => [], 'isPreview' => false,
            ]);
            $expected = ['Mohon hadir bersama keluarga tercinta', 'Bapak Surya dan Ibu Ratna'];
            if ($hasSubtitle) {
                $expected[] = 'Harap mengenakan busana putih';
            }
            foreach ($expected as $saved) {
                $this->assertStringContainsString($saved, $document['body'], (string) $entry['source_id']);
            }
            foreach (['Saeful Anwar', 'Rahmawati', 'Putra Ketiga dari pasangan'] as $sample) {
                $this->assertStringNotContainsString($sample, $document['body'], (string) $entry['source_id']);
            }
        }
    }

    public function test_child_and_family_replace_both_public_example_identities(): void
    {
        $manifest = json_decode(file_get_contents(base_path('docs/references/indoinvite-khitanan-aqiqah-2026-12-03.json')), true);
        foreach ($manifest['templates'] as $entry) {
            $id = $entry['source_id'];
            $kind = $entry['event_type'];
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$id]);
            $this->assertSame($kind, $source['event_type']);
            $blocks = [];
            foreach (SourceTemplatePreview::defaults($source) as $type => $content) {
                $blocks[] = ['type' => $type, 'uid' => 'family-'.$type, 'visible' => true, 'content' => $content, 'style' => ['sourceTemplate' => $id]];
            }
            $wedding = ['id' => 8, 'invitation_type' => $kind, 'invitation_meta' => json_encode(['primary_name' => 'Fikri Test', 'secondary_name' => 'Keluarga Test']), 'title' => ucfirst($kind).' Fikri Test', 'bride_name' => 'Fikri Test', 'bride_nickname' => 'Fikri', 'bride_parent' => 'Bapak Surya dan Ibu Ratna', 'groom_name' => '', 'groom_nickname' => '', 'groom_parent' => '', 'cover_photo' => base_url('assets/images/category-covers/aqiqah.jpg'), 'music_url' => ''];
            $document = SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, $blocks), ['wedding' => $wedding, 'blocks' => $blocks, 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'guest' => null, 'runtimeCaps' => ['music' => true], 'isPreview' => false]);
            $this->assertStringContainsString('Fikri Test', $document['body']);
            $this->assertStringContainsString('Bapak Surya dan Ibu Ratna', $document['body']);
            $this->assertStringNotContainsString($source['demo_primary_name'], $document['body']);
            $this->assertFalse(str_contains($document['body'], 'Saeful'), 'Demo parent must not remain in a family invitation.');
        }
    }
}
