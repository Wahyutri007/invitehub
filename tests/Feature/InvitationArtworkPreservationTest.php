<?php

namespace Tests\Feature;

use App\Support\InvitationIllustrations;
use App\Support\InvitationSections;
use App\Support\InvitationThemeMedia;
use App\Support\SourceTemplatePreview;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class InvitationArtworkPreservationTest extends TestCase
{
    public function test_narrative_metadata_without_a_media_pack_keeps_the_default_illustration(): void
    {
        $this->assertSame(InvitationIllustrations::url(), InvitationIllustrations::url('cover', 'wedding', 0, ['narrative_variant' => 'arch']));
    }

    public function test_rebuilt_catalog_thumbnails_have_an_asset_version(): void
    {
        $path = 'assets/images/invitation-theme-packs/thumbnails/indoinvite-485.jpg';
        $url = InvitationIllustrations::thumbnail(['slug' => 'indoinvite-485']);
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
        $this->assertSame((string) filemtime(public_path($path)), $query['v'] ?? null);
    }

    public function test_gallery_page_artwork_is_not_inferred_to_be_a_portrait(): void
    {
        $source = ['head' => '', 'event_type' => 'wedding', 'media_context' => ['pack' => 'garden', 'preview' => true], 'body' => '<main><section data-source-cover><img id="cover-art" class="top-main" src="/assets/ornate-border.webp"></section><section data-source-region="gallery"><img class="top-main" src="/assets/ornate-border.webp"><div class="galery_cli"><img src="/demo-portrait.jpg"></div></section></main>'];
        $result = InvitationSections::source($source);
        $dom = new DOMDocument;
        @$dom->loadHTML($result['body']);
        $this->assertSame('/assets/ornate-border.webp', $dom->getElementById('cover-art')->getAttribute('src'));
        $xpath = new DOMXPath($dom);
        $this->assertSame(6, $xpath->query('//*[@data-gallery-slide]')->length);
        $this->assertStringNotContainsString('/demo-portrait.jpg', $result['body']);
    }

    public function test_real_carousel_templates_keep_their_distinct_original_border_images(): void
    {
        foreach ([485, 484, 479, 480, 475] as $id) {
            $source = SourceTemplatePreview::document(['slug' => 'indoinvite-'.$id]);
            $blocks = [];
            foreach (SourceTemplatePreview::defaults($source) as $type => $content) {
                $blocks[] = ['uid' => $type, 'type' => $type, 'content' => $content, 'style' => [], 'visible' => true];
            }
            $source = SourceTemplatePreview::compose($source, $blocks);
            $source['media_context'] = InvitationThemeMedia::forDocument($source);
            $dom = new DOMDocument;
            @$dom->loadHTML($source['body']);
            $xpath = new DOMXPath($dom);
            $art = [];
            foreach ($xpath->query('//*[@data-source-cover]//img[@class="top-main" or @class="bot-main" or @class="top-left" or @class="top-right"]') as $image) {
                $art[$image->getAttribute('class')] = $image->getAttribute('src');
            }
            $this->assertNotEmpty($art);
            $result = InvitationSections::source($source);
            @$dom->loadHTML($result['body']);
            $xpath = new DOMXPath($dom);
            foreach ($art as $class => $url) {
                $image = $xpath->query('//*[@data-source-cover]//img[@class="'.$class.'"]')->item(0);
                $this->assertSame($url, $image->getAttribute('src'), 'Preserve '.$class.' in indoinvite-'.$id);
            }
        }
    }
}
