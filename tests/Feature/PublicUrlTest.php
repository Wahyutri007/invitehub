<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class PublicUrlTest extends TestCase
{
    private array $originalServer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalServer = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->originalServer;
        parent::tearDown();
    }

    private function tunnelRequest(): void
    {
        $request = Request::create('http://preview.ngrok-free.app/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);
        $this->app->instance('request', $request);
        $_SERVER['HTTP_HOST'] = 'preview.ngrok-free.app';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        unset($_SERVER['HTTPS']);
    }

    public function test_tunnel_assets_and_account_links_use_the_public_https_origin(): void
    {
        $this->tunnelRequest();
        $this->assertSame('https://preview.ngrok-free.app/assets/css/invite-brand.css?v=3', base_url('assets/css/invite-brand.css?v=3'));
        $this->assertSame('https://preview.ngrok-free.app/auth/register.php', base_url('auth/register.php'));
    }

    public function test_stored_application_images_follow_the_current_origin_without_changing_external_urls(): void
    {
        $this->tunnelRequest();
        $this->assertSame('https://preview.ngrok-free.app/assets/example.webp?v=2', safe_public_url(rtrim(BASE_URL, '/').'/assets/example.webp?v=2'));
        $this->assertSame('https://images.example.com/photo.jpg', safe_public_url('https://images.example.com/photo.jpg'));
        $this->assertSame('/uploads/photo.jpg', safe_public_url('/uploads/photo.jpg'));
        $this->assertSame('', safe_public_url('javascript:alert(1)'));
    }

    public function test_local_requests_keep_their_own_host_and_port(): void
    {
        $this->app->instance('request', Request::create('http://127.0.0.1:8000/'));
        $_SERVER['HTTP_HOST'] = '127.0.0.1:8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        unset($_SERVER['HTTPS']);
        $this->assertSame('http://127.0.0.1:8000/design', base_url('design'));
    }

    public function test_console_urls_keep_the_configured_base(): void
    {
        unset($_SERVER['HTTP_HOST']);
        $this->assertSame(rtrim(BASE_URL, '/').'/assets/example.webp', base_url('assets/example.webp'));
    }

    public function test_forwarded_https_is_not_accepted_from_an_untrusted_remote_client(): void
    {
        $this->tunnelRequest();
        app('request')->server->set('REMOTE_ADDR', '203.0.113.25');
        $scheme = TRUSTED_PROXY_HEADERS ? 'https' : 'http';
        $this->assertSame($scheme.'://preview.ngrok-free.app/design', base_url('design'));
    }

    public function test_other_local_services_and_non_asset_urls_are_not_rewritten(): void
    {
        $this->tunnelRequest();
        $this->assertSame('http://127.0.0.1:9000/assets/photo.jpg', safe_public_url('http://127.0.0.1:9000/assets/photo.jpg'));
        $original = rtrim(BASE_URL, '/').'/another-service';
        $this->assertSame($original, safe_public_url($original));
    }
}
