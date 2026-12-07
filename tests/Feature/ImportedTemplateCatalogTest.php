<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportedTemplateCatalogTest extends TestCase
{
    private string $assetRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assetRoot = sys_get_temp_dir().'/invite-catalog-'.bin2hex(random_bytes(6));
        mkdir($this->assetRoot.'/assets/images/indoinvite', 0777, true);
        file_put_contents($this->assetRoot.'/assets/images/indoinvite/background.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    protected function tearDown(): void
    {
        unlink($this->assetRoot.'/assets/images/indoinvite/background.png');
        rmdir($this->assetRoot.'/assets/images/indoinvite');
        rmdir($this->assetRoot.'/assets/images');
        rmdir($this->assetRoot.'/assets');
        rmdir($this->assetRoot);
        parent::tearDown();
    }

    private function definitions(): array
    {
        return array_fill_keys(['cover', 'intro', 'couple', 'quote', 'countdown', 'events', 'map', 'story', 'gallery', 'rsvp', 'gifts', 'comments', 'footer'], [
            'content' => ['title' => 'Contoh', 'subtitle' => '', 'body' => '', 'button_label' => '', 'button_url' => ''],
            'style' => [],
        ]);
    }

    private function design(): array
    {
        return [
            'source_id' => 161, 'name' => 'Super-Classic', 'category' => 'floral',
            'preview_image' => 'assets/images/indoinvite/background.png', 'accent_color' => '#ae8f7a',
            'sections' => ['cover' => [
                'background_image' => 'assets/images/indoinvite/background.png',
                'background_color' => '#fdf9f6', 'text_color' => '#2e2e2e', 'heading_color' => '#ae8f7a',
                'title_font_key' => 'script', 'body_font_key' => 'sans', 'title_size' => 35,
                'layers' => [['src' => 'assets/images/indoinvite/background.png', 'x' => 0, 'y' => 0, 'width' => 40]],
            ]],
        ];
    }

    public function test_observed_artwork_becomes_editable_local_blocks_without_source_endpoints(): void
    {
        $rows = ImportedTemplateCatalog::build([$this->design()], $this->definitions(), 'https://invites.test', $this->assetRoot);
        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame('indoinvite-161', $row['slug']);
        $this->assertSame('cover', $row['blocks'][0]['type']);
        $this->assertSame('footer', $row['blocks'][array_key_last($row['blocks'])]['type']);
        $this->assertContains('rsvp', array_column($row['blocks'], 'type'));
        $this->assertSame('https://invites.test/assets/images/indoinvite/background.png', $row['blocks'][0]['style']['backgroundImage']);
        $this->assertSame(0, $row['blocks'][0]['style']['decorations'][0]['x']);
        $this->assertStringNotContainsString('indoinvite.com', json_encode($row));
        $this->assertStringNotContainsString('<script', json_encode($row));
    }

    public function test_missing_assets_are_rejected_before_database_changes(): void
    {
        $design = $this->design();
        $design['sections']['cover']['background_image'] = 'assets/images/indoinvite/missing.webp';
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_import_preserves_a_child_event_type(): void
    {
        $design = $this->design();
        $design['event_type'] = 'aqiqah';
        $row = ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot)[0];
        $this->assertSame('aqiqah', $row['event_type']);
    }

    public function test_source_document_is_required_for_a_source_preview_batch(): void
    {
        $design = $this->design();
        $design['source_id'] = 999999;
        $design['source_preview'] = true;
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_wedding_demo_cannot_be_installed_as_a_child_event(): void
    {
        $design = $this->design();
        $design['source_preview'] = true;
        $design['event_type'] = 'aqiqah';
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Dokumen sumber tidak tersedia atau jenis acaranya berbeda.');
        ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_observed_section_order_is_not_replaced_by_thirteen_generic_sections(): void
    {
        $design = $this->design();
        foreach (['intro', 'couple', 'events', 'gifts', 'rsvp', 'footer'] as $type) {
            $design['sections'][$type] = $design['sections']['cover'];
        }
        $design['sections']['events']['source_title'] = 'Save The Date';
        $design['section_order'] = ['cover', 'intro', 'couple', 'events', 'gifts', 'rsvp', 'footer'];
        $rows = ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
        $this->assertSame($design['section_order'], array_column($rows[0]['blocks'], 'type'));
        $this->assertSame('Save The Date', $rows[0]['blocks'][3]['content']['title']);
    }

    public function test_source_composition_survives_editor_save_and_rejects_a_missing_frame(): void
    {
        $design = $this->design();
        $design['sections']['cover']['composition'] = ['width' => 390, 'height' => 844,
            'names' => ['x' => 0, 'y' => 468, 'width' => 390, 'height' => 39, 'font_size' => 35],
        ];
        $design['sections']['cover']['portrait_frame'] = ['src' => 'assets/images/indoinvite/background.png', 'width' => 230, 'height' => 230];
        $rows = ImportedTemplateCatalog::build([$design], default_wedding_blocks(), 'https://invites.test', $this->assetRoot);
        $cover = normalize_visual_blocks($rows[0]['blocks'])[0];
        $this->assertSame(161, $cover['style']['importedSource']);
        $this->assertEquals(468, $cover['style']['sourceComposition']['names']['y']);
        $this->assertStringEndsWith('/background.png', $cover['style']['sourceComposition']['portrait_frame']['src']);
        $design['sections']['cover']['portrait_frame']['src'] = 'assets/images/indoinvite/missing.png';
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$design], default_wedding_blocks(), 'https://invites.test', $this->assetRoot);
    }

    public function test_remote_asset_urls_are_rejected(): void
    {
        $design = $this->design();
        $design['sections']['cover']['layers'][0]['src'] = 'https://indoinvite.com/unsafe.svg';
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_duplicate_source_ids_are_rejected(): void
    {
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$this->design(), $this->design()], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_solid_artwork_background_survives_editor_normalization_without_photo_fallback(): void
    {
        $design = $this->design();
        $design['sections']['cover']['background_image'] = '';
        $rows = ImportedTemplateCatalog::build([$design], default_wedding_blocks(), 'https://invites.test', $this->assetRoot);
        $cover = normalize_visual_blocks($rows[0]['blocks'])[0];

        $this->assertSame('', $cover['style']['backgroundImage']);
        $this->assertStringContainsString('background-image:none', wedding_block_inline_style($cover['style']));
    }

    public function test_unregistered_imported_fonts_are_rejected(): void
    {
        $design = $this->design();
        $design['sections']['cover']['title_font_key'] = 'ii-missing-font';
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_registered_fonts_with_missing_local_files_are_rejected(): void
    {
        config(['invitation-builder.font_families.ii-missing-font' => [
            'label' => 'Missing font', 'stack' => 'Missing,serif', 'asset' => 'assets/fonts/indoinvite/missing.woff2',
        ]]);
        $design = $this->design();
        $design['sections']['cover']['body_font_key'] = 'ii-missing-font';
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_missing_cover_portrait_is_rejected(): void
    {
        $design = $this->design();
        $design['sections']['cover']['photo'] = ['width' => 200, 'height' => 200, 'radius' => '50%'];
        $this->expectException(\RuntimeException::class);
        ImportedTemplateCatalog::build([$design], $this->definitions(), 'https://invites.test', $this->assetRoot);
    }

    public function test_replacement_removes_old_catalog_preserves_invitations_and_is_idempotent(): void
    {
        config(['database.connections.catalog_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        $connection = DB::connection('catalog_test');
        $schema = $connection->getSchemaBuilder();
        $schema->create('wedding_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('theme_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            foreach (['name', 'category', 'event_type', 'description', 'preview_image', 'primary_color', 'secondary_color', 'blocks_json', 'status'] as $column) {
                $table->text($column)->nullable();
            }
            $table->string('slug')->unique();
            $table->boolean('is_premium')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        $schema->create('weddings', function (Blueprint $table) {
            $table->id();
            $table->text('title');
            $table->integer('selected_template_id')->nullable();
        });
        $connection->table('wedding_templates')->insert(['id' => 7, 'slug' => 'old-template', 'name' => 'Old']);
        $connection->table('weddings')->insert(['id' => 9, 'title' => 'Keep my event', 'selected_template_id' => 7]);
        $before = json_encode($connection->table('weddings')->get());
        $rows = ImportedTemplateCatalog::build([$this->design()], $this->definitions(), 'https://invites.test', $this->assetRoot);
        $rows[0]['adat'] = ['summary' => 'Computed search metadata must not become a database column.'];
        ImportedTemplateCatalog::sync($connection, $rows, true);
        $id = $connection->table('wedding_templates')->value('id');
        $this->assertSame(1, $connection->table('wedding_templates')->count());
        $this->assertFalse($connection->table('wedding_templates')->where('slug', 'old-template')->exists());
        $this->assertSame($before, json_encode($connection->table('weddings')->get()));
        ImportedTemplateCatalog::sync($connection, $rows, false);
        $this->assertSame($id, $connection->table('wedding_templates')->value('id'));
        $this->assertSame(1, $connection->table('wedding_templates')->count());
        $this->assertSame($before, json_encode($connection->table('weddings')->get()));
        $this->expectException(\RuntimeException::class);
        try {
            ImportedTemplateCatalog::sync($connection, [], true);
        } finally {
            $this->assertSame(1, $connection->table('wedding_templates')->count());
            DB::purge('catalog_test');
        }
    }
}
