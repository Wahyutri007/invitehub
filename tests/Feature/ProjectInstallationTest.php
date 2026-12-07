<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProjectInstallationTest extends TestCase
{
    public function test_installation_rejects_an_unsupported_database_before_writing_anything(): void
    {
        config(['database.default' => 'sqlite']);
        $key = config('app.key');
        $this->artisan('app:install')
            ->expectsOutputToContain('MySQL/MariaDB')
            ->assertFailed();
        $this->assertSame($key, config('app.key'));
    }
}
