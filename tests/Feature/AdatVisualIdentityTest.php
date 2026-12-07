<?php

namespace Tests\Feature;

use App\Support\AdatTemplateCatalog;
use App\Support\DesignCatalog;
use App\Support\InvitationSections;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class AdatVisualIdentityTest extends TestCase
{
    public function test_installed_rows_can_be_found_by_adat_alias_motif_and_style_without_reinstallation(): void
    {
        $rows = [];
        foreach (range(1, 38) as $id) {
            $rows[] = ['id' => 5900 + $id, 'slug' => 'adat-'.$id, 'name' => 'Nama katalog lama', 'description' => 'Deskripsi lama', 'category' => 'adat', 'event_type' => 'wedding', 'blocks_json' => 'owner-preserved'];
        }
        foreach (['Adat Padang' => 3, 'Jogja' => 15, 'Gorga merah' => 2, 'Kanekes' => 12, 'Mega mendung' => 13, 'Karawo' => 26, 'Ikat Sumba' => 19, 'batak sumatra utara' => 2, 'Padang songket' => 3, "pa'ssura" => 29, 'Bali' => 17, 'Baduy Banten' => 12] as $query => $id) {
            $result = DesignCatalog::build($rows, ['category' => 'adat', 'q' => $query], null);
            $this->assertSame(['adat-'.$id], array_column($result['items'], 'slug'), $query);
            $this->assertSame(5900 + $id, $result['items'][0]['id']);
            $this->assertSame('owner-preserved', $result['items'][0]['blocks_json']);
            $this->assertNotEmpty($result['items'][0]['adat']['summary']);
        }
        $this->assertSame(1, DesignCatalog::build($rows, ['category' => 'adat', 'q' => 'Toraja'], null)['total']);
        $other = ['id' => 1, 'slug' => 'other-template', 'name' => 'Nama sendiri', 'description' => 'Isi sendiri'];
        $this->assertSame($other, AdatTemplateCatalog::describe($other));
        $invalid = $other + ['status' => 'inactive'];
        $invalid['slug'] = 'adat-999';
        $this->assertSame($invalid, AdatTemplateCatalog::describe($invalid));
    }

    public function test_every_region_has_a_visible_identity_and_its_own_scenery(): void
    {
        $regions = AdatTemplateCatalog::regions();
        $this->assertCount(38, $regions);
        $this->assertCount(38, array_unique(array_column(array_column($regions, 'identity'), 'label')));
        $hashes = [];
        foreach ($regions as $region) {
            $document = SourceTemplatePreview::document(['slug' => 'adat-'.$region['id']]);
            $this->assertStringContainsString($region['tradition'], $document['body']);
            $this->assertStringContainsString($region['artwork'], $document['body']);
            $this->assertStringNotContainsString('/adat/ornaments/', $document['body'].$document['head']);
            $this->assertStringNotContainsString('/adat/watercolor-v2/', $document['body'].$document['head']);
            $path = public_path(ltrim($region['artwork'], '/'));
            $this->assertFileExists($path);
            $hashes[] = hash_file('sha256', $path);
        }
        $this->assertCount(38, array_unique($hashes));
    }

    public function test_catalog_explains_the_tradition_ornaments_and_visual_style_with_safe_markup(): void
    {
        $template = AdatTemplateCatalog::templates()[2] + ['id' => 5914];
        $html = view('shared.design-card', ['template' => $template])->render();
        foreach (['Minangkabau', 'Sumatera Barat', 'Pucuk rebung', 'Rumah Gadang dan gonjong', 'Songket gonjong', 'Tentang adat dan ornamen', 'Inspirasi visual'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('templates/preview.php?id=5914', $html);
        $template['adat']['summary'] = '<script>alert("unsafe")</script>';
        $html = view('shared.design-card', ['template' => $template])->render();
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_every_region_keeps_its_scenery_when_customer_photos_are_applied(): void
    {
        foreach (AdatTemplateCatalog::templates() as $index => $template) {
            $blocks = normalize_visual_blocks($template['blocks']);
            $document = SourceTemplatePreview::compose(SourceTemplatePreview::document($template), $blocks);
            $document = SourceTemplatePreview::personalize($document, [
                'wedding' => ['id' => 8, 'title' => 'Pernikahan Contoh', 'bride_name' => 'Rani Test', 'bride_nickname' => 'Rani', 'groom_name' => 'Dimas Test', 'groom_nickname' => 'Dimas', 'cover_photo' => '/uploads/weddings/8/image/owner-cover.jpg', 'bride_photo' => '/uploads/weddings/8/image/owner-bride.jpg', 'groom_photo' => '/uploads/weddings/8/image/owner-groom.jpg'],
                'blocks' => $blocks, 'guest' => null, 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [],
                'runtimeCaps' => ['music' => false], 'isPreview' => false,
            ]);
            $document = InvitationSections::source($document);
            $this->assertStringContainsString(AdatTemplateCatalog::regions()[$index]['artwork'], $document['body']);
            foreach (['cover', 'bride', 'groom'] as $role) {
                $this->assertStringContainsString('/uploads/weddings/8/image/owner-'.$role.'.jpg', $document['body']);
            }
            $this->assertStringNotContainsString('Alya Contoh', $document['body']);
        }
    }
}
