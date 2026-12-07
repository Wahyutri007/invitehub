<?php

namespace App\Console\Commands;

use App\Support\ImportedTemplateCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportInvitationTemplates extends Command
{
    protected $signature = 'templates:import {--replace : Back up and remove the previous catalog}';

    protected $description = 'Install the prepared local browser-captured template batches';

    public function handle(): int
    {
        $templates = ImportedTemplateCatalog::load(default_wedding_blocks(), base_url());
        if ($templates === []) {
            $this->error('Belum ada batch template yang siap diimpor.');
            return self::FAILURE;
        }
        foreach ($templates as &$template) {
            $template['blocks'] = normalize_visual_blocks($template['blocks']);
        }
        unset($template);

        $connection = DB::connection();
        $preserved = $this->invitationFingerprints();
        if ($this->option('replace')) {
            $snapshot = [
                'created_at' => now()->toIso8601String(),
                'wedding_templates' => $connection->table('wedding_templates')->orderBy('id')->get(),
                'template_media_assets' => $connection->getSchemaBuilder()->hasTable('template_media_assets')
                    ? $connection->table('template_media_assets')->orderBy('id')->get() : [],
                'preserved_data' => $preserved,
                'note' => 'Historical selected_template_id values refer to the template IDs in this archive. Invitation blocks and all media files are retained.',
            ];
            $directory = storage_path('app/private/template-catalog-backups');
            if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new RuntimeException('Folder cadangan tidak dapat dibuat.');
            }
            $backup = $directory.'/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
            $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (file_put_contents($backup, $json, LOCK_EX) !== strlen($json) || hash_file('sha256', $backup) !== hash('sha256', $json)) {
                throw new RuntimeException('Cadangan gagal diverifikasi; katalog tidak diubah.');
            }
            $this->line('Cadangan katalog: '.$backup);
        }

        $connection->transaction(function () use ($connection, $templates, $preserved): void {
            ImportedTemplateCatalog::sync($connection, $templates, (bool) $this->option('replace'));
            if ($this->invitationFingerprints() !== $preserved) {
                throw new RuntimeException('Data undangan berubah selama impor; perubahan katalog dibatalkan.');
            }
        });
        $this->info(count($templates).' template lokal berhasil dipasang. Data undangan dan berkas media tetap utuh.');
        foreach ($preserved as $table => $fingerprint) {
            $this->line($table.': '.$fingerprint['count'].' baris, checksum tetap');
        }
        return self::SUCCESS;
    }

    private function invitationFingerprints(): array
    {
        $connection = DB::connection();
        $fingerprints = [];
        foreach ($connection->getSchemaBuilder()->getTables() as $table) {
            $name = $table['name'];
            if ((!in_array($name, ['weddings', 'media_assets', 'gift_confirmations'], true) && !str_starts_with($name, 'wedding_')) || $name === 'wedding_templates') continue;
            $rows = $connection->table($name)->orderBy('id')->get();
            $fingerprints[$name] = ['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())];
        }
        ksort($fingerprints);
        return $fingerprints;
    }
}
