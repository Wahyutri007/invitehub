<?php

namespace Database\Seeders;

use App\Support\InvitationTemplateCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvitationTemplateCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('wedding_templates') || !Schema::hasTable('themes')) {
            $this->command?->warn('Tabel template atau tema belum tersedia. Jalankan migration terlebih dahulu.');
            return;
        }

        $templates = InvitationTemplateCatalog::generate(
            default_wedding_blocks(),
            builder_decoration_catalog(),
            rtrim(base_url(), '/') . '/assets/images/template-catalog/generated'
        );

        $uniqueFields = ['name', 'slug', 'preview_image', 'background_image'];
        foreach ($uniqueFields as $field) {
            if (count(array_unique(array_column($templates, $field))) !== count($templates)) {
                throw new \RuntimeException("Generator menghasilkan {$field} template yang sama.");
            }
        }
        $visualFingerprints = array_map(static fn(array $template): string => template_visual_fingerprint($template['blocks']), $templates);
        if (count(array_unique($visualFingerprints)) !== count($templates)) {
            throw new \RuntimeException('Generator menghasilkan isi visual template yang sama.');
        }

        InvitationTemplateCatalog::renderPreviewAssets(
            $templates,
            public_path('assets/images/template-catalog/generated')
        );

        $themeIds = DB::table('themes')->orderBy('id')->pluck('id')->map(static fn($id): int => (int)$id)->all();
        $now = now();
        $rows = [];

        foreach ($templates as $index => $template) {
            $rows[] = [
                'theme_id' => $themeIds ? $themeIds[$index % count($themeIds)] : null,
                'created_by' => null,
                'name' => $template['name'],
                'slug' => $template['slug'],
                'category' => $template['category'],
                'event_type' => $template['event_type'],
                'description' => $template['description'],
                'preview_image' => $template['preview_image'],
                'primary_color' => $template['primary_color'],
                'secondary_color' => $template['secondary_color'],
                'blocks_json' => json_encode(
                    normalize_visual_blocks($template['blocks']),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ),
                'is_premium' => $template['is_premium'],
                'status' => 'active',
                'sort_order' => $template['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $generatedSlugs = array_column($rows, 'slug');
        DB::table('wedding_templates')
            ->where('slug', 'like', 'catalog-%')
            ->whereNotIn('slug', $generatedSlugs)
            ->delete();

        foreach (array_chunk($rows, 20) as $chunk) {
            DB::table('wedding_templates')->upsert(
                $chunk,
                ['slug'],
                [
                    'theme_id', 'name', 'category', 'event_type', 'description', 'preview_image',
                    'primary_color', 'secondary_color', 'blocks_json', 'is_premium', 'status',
                    'sort_order', 'updated_at',
                ]
            );
        }

        $this->refreshLegacyTemplates($templates, $themeIds, $now);
        $this->command?->info(count($templates) . ' template katalog unik, 5 template awal, dan preview WebP berhasil disiapkan.');
    }

    private function refreshLegacyTemplates(array $templates, array $themeIds, $now): void
    {
        // Keep the five original slugs, but source every legacy design from the wedding catalog.
        $mapping = [
            'syari-calm' => 50,
            'classic-gold-layout' => 61,
            'romantic-rose-layout' => 72,
            'minimal-modern-layout' => 83,
            'garden-sage-layout' => 94,
        ];

        foreach ($mapping as $slug => $designIndex) {
            $existing = DB::table('wedding_templates')->where('slug', $slug)->first();
            $source = $templates[$designIndex] ?? null;
            if (!$existing || !$source) continue;
            $currentBlocks = json_decode((string)$existing->blocks_json, true);
            if (!is_array($currentBlocks) || $currentBlocks === []) $currentBlocks = $source['blocks'];
            $sourceBlocks = $source['blocks'];
            $redesigned = [];

            foreach ($currentBlocks as $position => $block) {
                if (!is_array($block)) continue;
                $type = (string)($block['type'] ?? 'intro');
                $visual = null;
                foreach ($sourceBlocks as $candidate) {
                    if (($candidate['type'] ?? '') === $type) {
                        $visual = $candidate;
                        break;
                    }
                }
                $visual ??= $sourceBlocks[$position % count($sourceBlocks)];
                $block['style'] = $visual['style'];
                $block['position'] = ($position + 1) * 10;
                $block['visible'] = (bool)($block['visible'] ?? true);
                $redesigned[] = $block;
            }

            DB::table('wedding_templates')->where('id', $existing->id)->update([
                'theme_id' => $themeIds ? $themeIds[$designIndex % count($themeIds)] : $existing->theme_id,
                'category' => $source['category'],
                'description' => $existing->name . ' kini memakai komposisi yang bersih, elegan, responsif, dan seluruh elemennya dapat diedit.',
                'preview_image' => $source['preview_image'],
                'primary_color' => $source['primary_color'],
                'secondary_color' => $source['secondary_color'],
                'blocks_json' => json_encode(
                    normalize_visual_blocks($redesigned),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ),
                'updated_at' => $now,
            ]);
        }
    }
}
