<?php

namespace Tests\Feature;

use App\Services\EpidemicSound;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class EpidemicSoundTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.epidemic.api_key' => 'private-test-key', 'services.epidemic.licensed' => true]);
        Http::preventStrayRequests();
    }

    public function test_unconfigured_or_unlicensed_catalog_makes_no_requests(): void
    {
        Http::fake();
        foreach ([['', true], ['private-test-key', false]] as [$key, $licensed]) {
            config(['services.epidemic.api_key' => $key, 'services.epidemic.licensed' => $licensed]);
            $this->assertFalse(app(EpidemicSound::class)->available());
            try {
                app(EpidemicSound::class)->search('wedding', 1);
                $this->fail('Unavailable catalog must not call the provider.');
            } catch (RuntimeException $error) {
                $this->assertStringNotContainsString('private-test-key', $error->getMessage());
            }
        }
        Http::assertNothingSent();
    }

    public function test_search_uses_server_credentials_and_bounded_pagination(): void
    {
        Http::fake(['api.epidemicsound.com/v0/tracks/search*' => Http::response(['tracks' => [
            ['id' => 'song123', 'title' => 'Our Day', 'mainArtists' => ['Artist'], 'isPreviewOnly' => false],
            ['id' => 'song456', 'title' => 'Preview', 'mainArtists' => ['Other Artist'], 'isPreviewOnly' => true],
        ]])]);
        $result = app(EpidemicSound::class)->search('piano', 2);
        $this->assertSame('Our Day', $result['tracks'][0]['title']);
        $this->assertTrue($result['tracks'][0]['selectable']);
        $this->assertFalse($result['tracks'][1]['selectable']);
        $this->assertStringNotContainsString('private-test-key', json_encode($result));
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer private-test-key') && $request['limit'] === 12 && $request['offset'] === 12 && $request['term'] === 'piano');
    }

    public function test_provider_errors_do_not_expose_keys_or_response_bodies(): void
    {
        Http::fake(['*' => Http::response(['message' => 'private-test-key internal detail'], 401)]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Katalog musik sedang tidak dapat diakses.');
        app(EpidemicSound::class)->search('piano', 1);
    }

    public function test_preview_resolves_hls_and_reports_the_request_without_exposing_api_keys(): void
    {
        Http::fake([
            'api.epidemicsound.com/v0/tracks/song123/stream' => Http::response(['url' => 'https://hls-storage.epidemicsite.com/hls/song/master.m3u8']),
            'api.epidemicsound.com/v0/analytics/report' => Http::response(['eventsCount' => 1]),
        ]);
        $this->assertSame('https://hls-storage.epidemicsite.com/hls/song/master.m3u8', app(EpidemicSound::class)->preview('song123', 17));
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request['events'][0]['userId'] === '17' && $request['events'][0]['analyticsEvent']['type'] === 'trackPreviewed');
    }

    public function test_preview_only_tracks_cannot_be_imported(): void
    {
        Http::fake(['api.epidemicsound.com/v0/tracks/metadata*' => Http::response([['id' => 'song123', 'title' => 'Preview', 'isPreviewOnly' => true]])]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Lagu ini hanya tersedia untuk didengarkan.');
        app(EpidemicSound::class)->download('song123', storage_path('app/should-not-exist.mp3'), 1000, 17);
    }

    public function test_provider_media_urls_cannot_target_private_or_unrelated_hosts(): void
    {
        Http::fake(['api.epidemicsound.com/v0/tracks/song123/stream' => Http::response(['url' => 'https://127.0.0.1/internal'])]);
        $this->expectException(RuntimeException::class);
        app(EpidemicSound::class)->preview('song123', 17);
    }
}
