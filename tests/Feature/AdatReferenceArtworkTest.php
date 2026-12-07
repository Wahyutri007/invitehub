<?php

namespace Tests\Feature;

use App\Support\AdatTemplateCatalog;
use App\Support\InvitationIllustrations;
use App\Support\InvitationSections;
use App\Support\InvitationThemeMedia;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class AdatReferenceArtworkTest extends TestCase
{
    public function test_regional_scenery_replaces_the_shared_generic_bouquet(): void
    {
        foreach ([1 => 'aceh', 2 => 'sumatera-utara', 3 => 'sumatera-barat'] as $id => $region) {
            $document = AdatTemplateCatalog::document($id);
            $this->assertStringContainsString('/assets/images/adat/scenic-v4/'.$region.'.png', $document['body']);
            $this->assertStringContainsString('adat-ornamental-frame', $document['body']);
            $this->assertStringNotContainsString('/shared/orn2.png', $document['body']);
        }
    }

    public function test_customer_photo_replacement_keeps_the_regional_artwork(): void
    {
        $row = AdatTemplateCatalog::templates()[2];
        $blocks = normalize_visual_blocks($row['blocks']);
        $data = [
            'wedding' => ['id' => 8, 'title' => 'Pernikahan Rani dan Dimas', 'bride_name' => 'Rani Test', 'bride_nickname' => 'Rani', 'bride_parent' => 'Keluarga Rani', 'groom_name' => 'Dimas Test', 'groom_nickname' => 'Dimas', 'groom_parent' => 'Keluarga Dimas', 'cover_photo' => '/uploads/weddings/8/image/cover.jpg', 'bride_photo' => '/uploads/weddings/8/image/bride.jpg', 'groom_photo' => '/uploads/weddings/8/image/groom.jpg'],
            'blocks' => $blocks, 'guest' => ['guest_name' => 'Keluarga Kami'],
            'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [],
            'runtimeCaps' => ['music' => false], 'isPreview' => false,
        ];
        $document = SourceTemplatePreview::personalize(SourceTemplatePreview::compose(AdatTemplateCatalog::document(3), $blocks), $data);
        $this->assertStringContainsString('/uploads/weddings/8/image/cover.jpg', $document['body']);
        $this->assertStringContainsString('/assets/images/adat/scenic-v4/sumatera-barat.png', $document['body']);
        $this->assertNotContains('/assets/images/adat/scenic-v4/sumatera-barat.png', $document['demo_photos']);
        $this->assertStringNotContainsString('Alya Contoh', $document['body']);
    }

    public function test_photo_placeholders_use_original_portraits_rather_than_the_flat_landmark_poster(): void
    {
        $document = AdatTemplateCatalog::document(3);
        $this->assertStringContainsString('/assets/images/adat/shared/couple-portrait-v2.png', $document['body']);
        $this->assertStringContainsString('/assets/images/adat/shared/bride-portrait-v2.png', $document['body']);
        $this->assertStringContainsString('/assets/images/adat/shared/groom-portrait-v2.png', $document['body']);
        foreach (['couple', 'bride', 'groom'] as $role) {
            $this->assertContains('/assets/images/adat/shared/'.$role.'-portrait-v2.png', $document['demo_photos']);
        }
    }

    public function test_all_provincial_frames_are_distinct_large_local_transparent_assets(): void
    {
        $file = public_path('assets/images/adat/scenic-v4/manifest.json');
        $this->assertFileExists($file);
        $manifest = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(38, $manifest);
        $this->assertCount(38, array_unique(array_column($manifest, 'sha256')));
        $byRegion = array_column($manifest, null, 'id');
        foreach (AdatTemplateCatalog::regions() as $region) {
            $id = $region['scene']['id'];
            $this->assertArrayHasKey($id, $byRegion);
            $path = public_path('assets/images/adat/scenic-v4/'.$id.'.png');
            $this->assertSame($byRegion[$id]['sha256'], hash_file('sha256', $path));
            [$width, $height] = getimagesize($path);
            $this->assertGreaterThanOrEqual(1000, $width);
            $this->assertGreaterThanOrEqual(1200, $height);
            $this->assertGreaterThan(100000, filesize($path));
            $this->assertSame(6, ord(file_get_contents($path, false, null, 25, 1)), $id.': RGBA transparency');
        }
    }

    public function test_final_renderer_and_empty_owner_fields_keep_distinct_portrait_samples(): void
    {
        $document = InvitationSections::source(AdatTemplateCatalog::document(3));
        foreach (['couple', 'bride', 'groom'] as $role) {
            $this->assertStringContainsString('/assets/images/adat/shared/'.$role.'-portrait-v2.png', $document['body']);
        }
        $this->assertStringNotContainsString('/poster.png', $document['body']);
        $this->assertStringNotContainsString('8000http', $document['body']);
        $context = InvitationThemeMedia::forTemplate(['slug' => 'adat-3']);
        $owner = InvitationIllustrations::wedding(['invitation_type' => 'wedding'], $context);
        foreach (['cover_photo' => 'couple', 'bride_photo' => 'bride', 'groom_photo' => 'groom'] as $field => $role) {
            $this->assertStringContainsString('/assets/images/adat/shared/'.$role.'-portrait-v2.png', $owner[$field]);
        }
    }
}
