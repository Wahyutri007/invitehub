<?php

namespace App\Console\Commands;

use App\Support\AdatTemplateCatalog;
use App\Support\ImportedTemplateCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InstallAdatTemplates extends Command
{
    protected $signature = 'templates:adat';

    protected $description = 'Install the local provincial Adat collection and verify preservation of other records';

    public function handle(): int
    {
        $rows = AdatTemplateCatalog::templates();
        $slugs = array_column($rows, 'slug');
        foreach ($rows as $row) {
            $path = public_path('assets/images/adat/thumbnails/'.$row['slug'].'.jpg');
            if (! is_file($path) || @getimagesize($path) === false) {
                throw new RuntimeException('Thumbnail preview belum diverifikasi: '.$row['slug']);
            }
        }
        $connection = DB::connection();
        $fingerprints = static function () use ($connection): array {
            $result = [];
            foreach ($connection->getSchemaBuilder()->getTables() as $table) {
                $name = $table['name'];
                if ((! in_array($name, ['weddings', 'media_assets', 'gift_confirmations'], true) && ! str_starts_with($name, 'wedding_')) || $name === 'wedding_templates') {
                    continue;
                }
                $data = $connection->table($name)->orderBy('id')->get();
                $result[$name] = ['count' => $data->count(), 'sha256' => hash('sha256', $data->toJson())];
            }
            ksort($result);

            return $result;
        };
        $preserved = $fingerprints();
        $others = $connection->table('wedding_templates')->whereNotIn('slug', $slugs)->orderBy('id')->get();
        $directory = storage_path('app/private/template-catalog-backups');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $backup = $directory.'/'.now()->format('Ymd-His').'-adat-'.bin2hex(random_bytes(3)).'.json';
        $json = json_encode(['catalog' => $connection->table('wedding_templates')->orderBy('id')->get(), 'preserved' => $preserved], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($backup, $json, LOCK_EX) !== strlen($json) || hash_file('sha256', $backup) !== hash('sha256', $json)) {
            throw new RuntimeException('Cadangan katalog gagal diverifikasi.');
        }
        $connection->transaction(function () use ($connection, $rows, $slugs, $preserved, $fingerprints, $others): void {
            ImportedTemplateCatalog::sync($connection, $rows);
            if ($preserved !== $fingerprints() || $others->toJson() !== $connection->table('wedding_templates')->whereNotIn('slug', $slugs)->orderBy('id')->get()->toJson()) {
                throw new RuntimeException('Pemeriksaan data lama gagal; pemasangan dibatalkan.');
            }
            if ($connection->table('wedding_templates')->whereIn('slug', $slugs)->where('category', 'adat')->count() !== count($rows)) {
                throw new RuntimeException('Jumlah template Adat terpasang tidak sesuai.');
            }
        });
        $report = ['templates' => count($rows), 'provinces' => 38, 'other_templates_unchanged' => $others->count(), 'preserved' => $preserved, 'backup' => $backup];
        file_put_contents(storage_path('app/adat-reference/install-report.json'), json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $this->info(count($rows).' tema Adat terpasang; katalog lain dan data undangan terverifikasi utuh.');

        return self::SUCCESS;
    }
}
