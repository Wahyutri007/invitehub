<?php

namespace Tests\Feature;

use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class SourcePreviewIsolationTest extends TestCase
{
    public function test_a_valid_preview_does_not_depend_on_an_unrelated_source_document(): void
    {
        $originalBase = $this->app->basePath();
        $originalPublic = $this->app->publicPath();
        $directory = storage_path('app/source-style-isolation-'.bin2hex(random_bytes(5)));
        mkdir($directory.'/resources/catalog/indoinvite/previews', 0700, true);
        $design = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-wedding-006.json')), true)[0];
        $design['source_id'] = 999998;
        $design['name'] = 'Isolated preview';
        $unrelated = $design;
        $unrelated['source_id'] = 999999;
        $unrelated['name'] = 'Unfinished unrelated source';
        $source = ['source_id' => 999998, 'name' => 'Isolated preview', 'event_type' => 'wedding', 'head' => '', 'body' => '<main><section data-source-cover><h2>Our own heading</h2><p>Our greeting</p><button data-open-invite>Open</button></section><div data-source-content></div></main>', 'music' => '', 'demo_photos' => []];
        file_put_contents($directory.'/resources/catalog/indoinvite/previews/999998.json', json_encode($source));
        file_put_contents($directory.'/resources/catalog/indoinvite/batch-fixture.json', json_encode([$design, $unrelated]));
        $this->app->setBasePath($directory)->usePublicPath($originalPublic);
        try {
            $blocks = [['type' => 'cover', 'uid' => 'isolated-cover', 'visible' => true, 'content' => SourceTemplatePreview::defaults($source)['cover'], 'style' => ['sourceTemplate' => 999998]]];
            $rendered = SourceTemplatePreview::compose($source, $blocks);
            $this->assertStringContainsString('Our own heading', $rendered['body']);
            $this->assertStringContainsString('Our greeting', $rendered['body']);
        } finally {
            $this->app->setBasePath($originalBase)->usePublicPath($originalPublic);
            unlink($directory.'/resources/catalog/indoinvite/previews/999998.json');
            unlink($directory.'/resources/catalog/indoinvite/batch-fixture.json');
            rmdir($directory.'/resources/catalog/indoinvite/previews');
            rmdir($directory.'/resources/catalog/indoinvite');
            rmdir($directory.'/resources/catalog');
            rmdir($directory.'/resources');
            rmdir($directory);
        }
    }
}
