<?php

namespace Tests\Feature;

use App\Support\InvitationIllustrations;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class SourceTemplateMediaTest extends TestCase
{
    public function test_hiding_intro_keeps_the_cover_identity_and_removes_the_greeting(): void
    {
        foreach ([513, 502, 493] as $id) {
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$id]);
            $blocks = [];
            foreach (SourceTemplatePreview::defaults($source) as $type => $content) {
                $blocks[] = ['type' => $type, 'uid' => 'check-'.$type, 'visible' => $type !== 'intro', 'content' => $content, 'style' => []];
            }
            $document = SourceTemplatePreview::compose($source, $blocks);
            $dom = new \DOMDocument;
            @$dom->loadHTML($document['body']);
            $xpath = new \DOMXPath($dom);
            $this->assertStringContainsString($source['demo_primary_name'], $xpath->query('//*[@data-source-cover]')->item(0)->textContent, (string) $id);
            $this->assertSame(0, $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," ucapan_pembuka_cli ")]')->length, (string) $id);
        }
    }

    public function test_applied_source_invitation_retains_share_metadata(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'indoinvite-503']);
        $blocks = [];
        foreach (SourceTemplatePreview::defaults($source) as $type => $content) {
            $blocks[] = ['type' => $type, 'uid' => 'share-'.$type, 'visible' => true, 'content' => $content, 'style' => ['sourceTemplate' => 503]];
        }
        $data = [
            'blocks' => $blocks, 'isBuilder' => false, 'isPreview' => false,
            'wedding' => ['id' => 8, 'title' => 'Aqiqah Anak Test', 'bride_name' => 'Anak Test', 'bride_parent' => 'Orang Tua Test', 'groom_name' => '', 'invitation_type' => 'aqiqah'],
            'guest' => null, 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => [],
            'socialMeta' => ['og_title' => 'Aqiqah Anak Test', 'description' => 'Undangan keluarga Test', 'image' => base_url('assets/images/category-covers/aqiqah.jpg'), 'canonical' => base_url('undangan/anak-test'), 'robots' => 'index,follow'],
        ];
        $html = view('wedding.index', $data)->render();
        $this->assertStringContainsString('property="og:title" content="Aqiqah Anak Test"', $html);
        $this->assertStringContainsString('property="og:image" content="'.InvitationIllustrations::url('cover', 'aqiqah').'"', $html);
        $this->assertStringContainsString('name="robots" content="index,follow"', $html);
        $preview = view('public.source-template-preview', ['sourceDocument' => $source, 'isBuilder' => false])->render();
        $this->assertStringContainsString('name="robots" content="noindex,nofollow"', $preview);
    }

    public function test_lazy_gallery_backgrounds_use_local_assets_and_are_visible_without_source_scripts(): void
    {
        $document = SourceTemplatePreview::document(['slug' => 'indoinvite-503']);
        $dom = new \DOMDocument;
        @$dom->loadHTML($document['body']);
        $nodes = (new \DOMXPath($dom))->query('//*[@data-bg]');
        $this->assertGreaterThan(0, $nodes->length);
        foreach ($nodes as $node) {
            $local = $node->getAttribute('data-bg');
            $this->assertStringStartsWith('/assets/templates/indoinvite/', $local);
            $this->assertFileExists(public_path(ltrim($local, '/')));
            $this->assertStringContainsString($local, $node->getAttribute('style'));
            $this->assertContains($local, $document['demo_photos']);
        }
    }
}
