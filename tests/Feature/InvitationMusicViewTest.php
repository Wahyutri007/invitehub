<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvitationMusicViewTest extends TestCase
{
    private function data(bool $allowed = true, bool $online = false): array
    {
        $_SESSION['csrf_token'] = 'music-form-token';

        return ['id' => 7, 'wedding' => ['music_url' => '/uploads/current.mp3'], 'meta' => [], 'input' => [],
            'owner' => ['id' => 17, 'role' => 'user', 'allow_music' => 1, 'max_upload_mb' => 8],
            'caps' => ['music' => $allowed], 'catalogAvailable' => $online,
            'savedMusic' => [['id' => 41, 'original_name' => '<Our Song>.mp3', 'url' => '/uploads/song.mp3', 'file_size' => 1024]]];
    }

    public function test_music_picker_has_saved_online_and_personal_upload_choices(): void
    {
        $html = view('workspace.music-picker', $this->data())->render();
        foreach (['Musik tersimpan', 'Katalog online', 'Unggah lagu sendiri', 'name="music_file"', 'value="music_saved"', 'value="music_clear"', 'value="music-form-token"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('&lt;Our Song&gt;', $html);
        $this->assertStringContainsString('Katalog online belum tersedia', $html);
        $this->assertStringNotContainsString('EPIDEMIC_SOUND', $html);
    }

    public function test_online_picker_is_enabled_only_with_production_access(): void
    {
        $html = view('workspace.music-picker', $this->data(true, true))->render();
        $this->assertStringContainsString('data-online-search', $html);
        $this->assertStringContainsString('value="music_online"', $html);
        $this->assertStringNotContainsString('Katalog online belum tersedia', $html);
    }

    public function test_package_without_music_does_not_offer_upload_or_catalog_access(): void
    {
        $html = view('workspace.music-picker', $this->data(false))->render();
        $this->assertStringContainsString('Lihat paket', $html);
        $this->assertStringNotContainsString('name="music_file"', $html);
        $this->assertStringNotContainsString('data-online-search', $html);
    }
}
