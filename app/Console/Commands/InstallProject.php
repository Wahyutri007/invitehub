<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDOException;
use RuntimeException;

class InstallProject extends Command
{
    protected $signature = 'app:install';

    protected $description = 'Prepare the configured MySQL database, migrations and local invitation catalog';

    public function handle(): int
    {
        $connection = DB::connection();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Instalasi InviteHub membutuhkan MySQL/MariaDB.');

            return self::FAILURE;
        }

        try {
            try {
                $connection->getPdo();
            } catch (PDOException $error) {
                if (($error->errorInfo[1] ?? null) !== 1049) {
                    throw $error;
                }
                $this->createDatabase($connection->getConfig());
                $connection->disconnect();
            }

            if (blank(config('app.key')) && $this->call('key:generate', ['--force' => true]) !== self::SUCCESS) {
                return self::FAILURE;
            }

            if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
                return self::FAILURE;
            }

            if ($this->call('db:seed', ['--force' => true]) !== self::SUCCESS) {
                return self::FAILURE;
            }
        } catch (\Throwable $error) {
            $this->error('Instalasi gagal: '.($error->getPrevious() ?? $error)->getMessage());

            return self::FAILURE;
        }

        $this->info('InviteHub siap. Buka '.rtrim(config('app.url'), '/').'/install.php untuk membuat admin pertama.');

        return self::SUCCESS;
    }

    /** @param array<string, mixed> $configuration */
    private function createDatabase(array $configuration): void
    {
        $name = (string) ($configuration['database'] ?? '');
        if (! preg_match('/^[a-zA-Z0-9_]+$/D', $name)) {
            throw new RuntimeException('Nama database baru hanya boleh berisi huruf, angka, dan garis bawah.');
        }

        $server = $configuration;
        unset($server['name']);
        $server['database'] = null;
        $connection = DB::build($server);
        try {
            $connection->statement('CREATE DATABASE IF NOT EXISTS '.$connection->getQueryGrammar()->wrap($name).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } finally {
            $connection->disconnect();
        }
    }
}
