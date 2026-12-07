<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class MusicCatalogAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        set_schema_write_allowed(false);
        $pdo = db();
        $pdo->exec('CREATE TABLE packages (id INTEGER PRIMARY KEY,name TEXT,slug TEXT,price INTEGER,duration_type TEXT,duration_days INTEGER,grace_days INTEGER,max_weddings INTEGER,max_gallery INTEGER,allow_music INTEGER,allow_gift INTEGER,allow_custom_slug INTEGER,max_storage_mb INTEGER,max_upload_mb INTEGER)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY,name TEXT,email TEXT,package_id INTEGER,role TEXT,status TEXT)');
        $pdo->exec('CREATE TABLE themes (id INTEGER PRIMARY KEY,name TEXT,slug TEXT)');
        $pdo->exec('CREATE TABLE weddings (id INTEGER PRIMARY KEY,user_id INTEGER,theme_id INTEGER)');
        $pdo->exec("INSERT INTO packages (id,name,slug,allow_music) VALUES (1,'Music','music',1)");
        $pdo->exec("INSERT INTO users VALUES (17,'Owner','owner@example.test',1,'user','active'),(18,'Other','other@example.test',1,'user','active')");
        $pdo->exec('INSERT INTO weddings VALUES (7,17,NULL),(8,18,NULL)');
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = ['user_id' => 17, 'csrf_token' => 'music-csrf'];
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        parent::tearDown();
    }

    public function test_catalog_requires_an_active_login(): void
    {
        unset($_SESSION['user_id']);
        $this->getJson('/api/music-catalog.php?wedding_id=7')->assertUnauthorized();
    }

    public function test_catalog_cannot_access_another_owners_invitation(): void
    {
        $this->getJson('/api/music-catalog.php?wedding_id=8')->assertNotFound();
    }

    public function test_music_package_is_required_before_calling_the_provider(): void
    {
        db()->exec('UPDATE packages SET allow_music=0');
        $this->getJson('/api/music-catalog.php?wedding_id=7')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_preview_requires_the_native_csrf_token(): void
    {
        $this->post('/api/music-catalog.php', ['wedding_id' => 7, 'action' => 'preview', 'track_id' => 'song123'], ['Accept' => 'application/json'])->assertStatus(419);
        Http::assertNothingSent();
    }

    public function test_unconfigured_catalog_returns_an_honest_unavailable_state(): void
    {
        config(['services.epidemic.api_key' => '', 'services.epidemic.licensed' => false]);
        $this->getJson('/api/music-catalog.php?wedding_id=7')->assertStatus(503)->assertJsonPath('message', 'Katalog online belum tersedia. Pilih musik tersimpan atau unggah lagu sendiri.');
        Http::assertNothingSent();
    }

    public function test_authenticated_preview_uses_the_provider_without_exposing_a_key(): void
    {
        config(['services.epidemic.api_key' => 'private-test-key', 'services.epidemic.licensed' => true]);
        Http::fake([
            'api.epidemicsound.com/v0/tracks/song123/stream' => Http::response(['url' => 'https://hls-storage.epidemicsite.com/hls/song/master.m3u8']),
            'api.epidemicsound.com/v0/analytics/report' => Http::response(['eventsCount' => 1]),
        ]);
        $this->post('/api/music-catalog.php', ['wedding_id' => 7, 'action' => 'preview', 'track_id' => 'song123', 'csrf_token' => 'music-csrf'], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('url', 'https://hls-storage.epidemicsite.com/hls/song/master.m3u8')->assertDontSee('private-test-key');
    }

    public function test_post_without_a_preview_action_is_a_validation_error(): void
    {
        $this->post('/api/music-catalog.php', ['wedding_id' => 7, 'csrf_token' => 'music-csrf'], ['Accept' => 'application/json'])->assertStatus(422);
    }
}
