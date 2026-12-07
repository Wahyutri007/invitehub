<?php

namespace Database\Seeders;

use App\Support\ImportedTemplateCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvitationTemplateCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('wedding_templates')) {
            $this->command?->warn('Jalankan migration sebelum menyiapkan katalog template.');
            return;
        }

        $templates = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url());
        if ($templates === []) {
            $this->command?->warn('Belum ada batch template lokal yang siap.');
            return;
        }
        foreach ($templates as &$template) {
            $template['blocks'] = normalize_visual_blocks($template['blocks']);
        }
        unset($template);
        ImportedTemplateCatalog::sync(DB::connection(), $templates);
        $this->command?->info(count($templates).' template dari batch lokal berhasil disiapkan.');
    }
}
