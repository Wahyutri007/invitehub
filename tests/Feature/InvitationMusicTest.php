<?php

namespace Tests\Feature;

use App\Services\EpidemicSound;
use App\Services\InvitationMusic;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PDO;
use RuntimeException;
use Tests\TestCase;

class InvitationMusicTest extends TestCase
{
    private PDO $pdo;

    private array $owner = ['id' => 17, 'role' => 'user', 'allow_music' => 1, 'max_upload_mb' => 8, 'max_storage_mb' => 25];

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->exec('CREATE TABLE weddings (id INTEGER PRIMARY KEY,user_id INTEGER,music_url TEXT,invitation_meta TEXT)');
        $this->pdo->exec('CREATE TABLE media_assets (id INTEGER PRIMARY KEY,wedding_id INTEGER,user_id INTEGER,asset_type TEXT,original_name TEXT,stored_name TEXT,relative_path TEXT,mime_type TEXT,file_size INTEGER,width INTEGER,height INTEGER,created_at TEXT)');
        $this->pdo->prepare('INSERT INTO weddings VALUES (7,17,?,?)')->execute(['/old.mp3', json_encode(['guest_sides' => ['4' => 'bride'], 'music_enabled' => false])]);
        $this->pdo->exec("INSERT INTO media_assets (id,wedding_id,user_id,asset_type,original_name,relative_path,file_size) VALUES (41,7,17,'audio','Our song.mp3','uploads/weddings/7/audio/our-song.mp3',2048),(42,7,17,'image','Cover.jpg','uploads/weddings/7/images/cover.jpg',1024),(43,8,18,'audio','Private.mp3','uploads/weddings/8/audio/private.mp3',2048)");
    }

    private function music(): InvitationMusic
    {
        return new InvitationMusic($this->pdo, app(EpidemicSound::class));
    }

    public function test_saved_music_is_scoped_to_the_invitation(): void
    {
        $tracks = $this->music()->saved(7);
        $this->assertCount(1, $tracks);
        $this->assertSame(41, (int) $tracks[0]['id']);
        $this->assertStringContainsString('/uploads/weddings/7/audio/our-song.mp3', $tracks[0]['url']);
    }

    public function test_selecting_saved_music_reenables_audio_without_losing_other_settings(): void
    {
        $this->music()->selectSaved(7, $this->owner, 41);
        $row = $this->pdo->query('SELECT * FROM weddings')->fetch();
        $meta = json_decode($row['invitation_meta'], true);
        $this->assertStringContainsString('/uploads/weddings/7/audio/our-song.mp3', $row['music_url']);
        $this->assertTrue($meta['music_enabled']);
        $this->assertSame('bride', $meta['guest_sides'][4]);
        $this->assertSame('Our song.mp3', $meta['music_selection']['title']);
    }

    public function test_foreign_assets_and_non_audio_files_do_not_replace_current_music(): void
    {
        foreach ([42, 43] as $asset) {
            try {
                $this->music()->selectSaved(7, $this->owner, $asset);
                $this->fail('Foreign or non-audio asset must be rejected.');
            } catch (RuntimeException) {
                $this->assertSame('/old.mp3', $this->pdo->query('SELECT music_url FROM weddings')->fetchColumn());
            }
        }
    }

    public function test_package_and_owner_checks_run_before_selection(): void
    {
        foreach ([array_replace($this->owner, ['allow_music' => 0]), array_replace($this->owner, ['id' => 18])] as $owner) {
            try {
                $this->music()->selectSaved(7, $owner, 41);
                $this->fail('Unauthorized music selection must fail.');
            } catch (RuntimeException) {
                $this->assertSame('/old.mp3', $this->pdo->query('SELECT music_url FROM weddings')->fetchColumn());
            }
        }
    }

    public function test_clearing_music_disables_template_fallback_and_preserves_metadata(): void
    {
        $this->music()->activate(7, $this->owner, '', []);
        $meta = json_decode($this->pdo->query('SELECT invitation_meta FROM weddings')->fetchColumn(), true);
        $this->assertFalse($meta['music_enabled']);
        $this->assertSame('bride', $meta['guest_sides'][4]);
        $this->assertSame('', $this->pdo->query('SELECT music_url FROM weddings')->fetchColumn());
    }

    public function test_online_selection_saves_real_local_audio_and_never_the_expiring_url(): void
    {
        $this->fakeCatalog(str_repeat("\xff\xfb\x90\x64".str_repeat("\0", 413), 12));
        $this->withPublicRoot(function () {
            $this->music()->selectOnline(7, $this->owner, 'song123');
            $row = $this->pdo->query('SELECT * FROM weddings')->fetch();
            $meta = json_decode($row['invitation_meta'], true);
            $this->assertStringContainsString('/uploads/weddings/7/audio/music-', $row['music_url']);
            $this->assertStringNotContainsString('epidemicsound.com', $row['music_url']);
            $this->assertSame('epidemic', $meta['music_selection']['provider']);
            $asset = $this->music()->saved(7)[0];
            $this->assertFileExists(public_path($asset['relative_path']));
            $this->assertSame('bride', $meta['guest_sides'][4]);
            Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://pdn.epidemicsound.com/') && ! $request->hasHeader('Authorization'));
        });
    }

    public function test_invalid_and_oversized_downloads_leave_current_music_unchanged(): void
    {
        foreach (['<html>not audio</html>', str_repeat('X', 1024 * 1024 + 1)] as $body) {
            $this->fakeCatalog($body);
            $this->withPublicRoot(function () {
                try {
                    $this->music()->selectOnline(7, array_replace($this->owner, ['max_upload_mb' => 1]), 'song123');
                    $this->fail('Invalid downloads must fail.');
                } catch (RuntimeException) {
                    $this->assertSame('/old.mp3', $this->pdo->query('SELECT music_url FROM weddings')->fetchColumn());
                    $this->assertSame(3, (int) $this->pdo->query('SELECT COUNT(*) FROM media_assets')->fetchColumn());
                    $this->assertSame([], glob(public_path('uploads/weddings/7/audio/*.mp3')) ?: []);
                }
            });
        }
    }

    public function test_database_failure_rolls_back_import_and_removes_the_new_audio_file(): void
    {
        $this->fakeCatalog(str_repeat("\xff\xfb\x90\x64".str_repeat("\0", 413), 12));
        $this->pdo->exec("CREATE TRIGGER reject_music BEFORE UPDATE OF music_url ON weddings BEGIN SELECT RAISE(ABORT,'Write failed'); END");
        $this->withPublicRoot(function () {
            try {
                $this->music()->selectOnline(7, $this->owner, 'song123');
                $this->fail('Database write must fail.');
            } catch (\PDOException) {
                $this->assertSame('/old.mp3', $this->pdo->query('SELECT music_url FROM weddings')->fetchColumn());
                $this->assertSame(3, (int) $this->pdo->query('SELECT COUNT(*) FROM media_assets')->fetchColumn());
                $this->assertSame([], glob(public_path('uploads/weddings/7/audio/*.mp3')) ?: []);
            }
        });
    }

    private function fakeCatalog(string $audio): void
    {
        config(['services.epidemic.api_key' => 'private-test-key', 'services.epidemic.licensed' => true]);
        Http::preventStrayRequests();
        Http::fake([
            'api.epidemicsound.com/v0/tracks/metadata*' => Http::response([['id' => 'song123', 'title' => 'Our Day', 'mainArtists' => ['Artist'], 'isPreviewOnly' => false]]),
            'api.epidemicsound.com/v0/tracks/song123/download*' => Http::response(['url' => 'https://pdn.epidemicsound.com/audio/song.mp3?expires=123']),
            'pdn.epidemicsound.com/*' => Http::response($audio, 200, ['Content-Type' => 'audio/mpeg']),
            'api.epidemicsound.com/v0/analytics/report' => Http::response(['eventsCount' => 1]),
        ]);
    }

    private function withPublicRoot(callable $check): void
    {
        $original = public_path();
        $directory = storage_path('framework/music-test-'.bin2hex(random_bytes(6)));
        mkdir($directory, 0700, true);
        $this->app->usePublicPath($directory);
        try {
            $check();
        } finally {
            $this->app->usePublicPath($original);
            $this->assertStringStartsWith(realpath(storage_path('framework')).DIRECTORY_SEPARATOR, realpath($directory));
            File::deleteDirectory($directory);
        }
    }
}
