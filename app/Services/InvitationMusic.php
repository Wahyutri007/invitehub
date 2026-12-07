<?php

namespace App\Services;

use App\Support\InvitationWorkspace;
use PDO;
use RuntimeException;
use Throwable;

class InvitationMusic
{
    public function __construct(private PDO $pdo, private EpidemicSound $catalog) {}

    public function saved(int $weddingId): array
    {
        $query = $this->pdo->prepare("SELECT id,original_name,relative_path,file_size FROM media_assets WHERE wedding_id=? AND asset_type='audio' ORDER BY id DESC LIMIT 100");
        $query->execute([$weddingId]);

        return array_map(static fn ($asset) => $asset + ['url' => media_asset_url($asset)], $query->fetchAll(PDO::FETCH_ASSOC));
    }

    public function selectSaved(int $weddingId, array $owner, int $assetId): void
    {
        $this->authorize($weddingId, $owner);
        $query = $this->pdo->prepare("SELECT * FROM media_assets WHERE id=? AND wedding_id=? AND asset_type='audio'");
        $query->execute([$assetId, $weddingId]);
        $asset = $query->fetch(PDO::FETCH_ASSOC);
        if (! $asset) {
            throw new RuntimeException('Musik tersimpan tidak ditemukan pada undangan ini.');
        }
        $this->activate($weddingId, $owner, media_asset_url($asset), ['provider' => 'upload', 'asset_id' => (int) $asset['id'], 'title' => $asset['original_name']]);
    }

    public function activate(int $weddingId, array $owner, string $url, array $selection): void
    {
        $this->authorize($weddingId, $owner);
        $url = InvitationWorkspace::validateMusicUrl($url);
        InvitationWorkspace::withMeta($this->pdo, $weddingId, function ($meta) use ($weddingId, $url, $selection) {
            $this->pdo->prepare('UPDATE weddings SET music_url=? WHERE id=?')->execute([$url, $weddingId]);
            $meta['music_enabled'] = $url !== '';
            unset($meta['music_selection']);
            if ($url !== '' && $selection !== []) {
                $meta['music_selection'] = $selection;
            }

            return $meta;
        });
    }

    public function selectOnline(int $weddingId, array $owner, string $trackId): void
    {
        $this->authorize($weddingId, $owner);
        if (! $this->catalog->available()) {
            throw new RuntimeException('Katalog online belum tersedia. Pilih musik tersimpan atau unggah lagu sendiri.');
        }
        $maximum = min(media_upload_limit($owner), media_storage_limit($owner) - $this->usage((int) $owner['id']));
        if ($maximum < 1) {
            throw new RuntimeException('Kapasitas penyimpanan musik sudah tercapai.');
        }
        $temporaryDirectory = storage_path('app/private/music-imports');
        if (! is_dir($temporaryDirectory) && ! mkdir($temporaryDirectory, 0700, true) && ! is_dir($temporaryDirectory)) {
            throw new RuntimeException('Penyimpanan musik belum tersedia.');
        }
        $temporary = $temporaryDirectory.'/'.bin2hex(random_bytes(16)).'.part';
        $destination = null;
        try {
            $track = $this->catalog->download($trackId, $temporary, $maximum, (int) $owner['id']);
            [$relativeDirectory, $directory] = create_media_directory($weddingId, 'audio');
            $name = 'music-'.bin2hex(random_bytes(16)).'.mp3';
            $destination = $directory.DIRECTORY_SEPARATOR.$name;
            if (! rename($temporary, $destination)) {
                throw new RuntimeException('File musik belum dapat disimpan.');
            }
            $relative = $relativeDirectory.'/'.$name;
            InvitationWorkspace::withMeta($this->pdo, $weddingId, function ($meta) use ($weddingId, $owner, $track, $relative, $name) {
                if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
                    // Quota belongs to the account, including its other invitations.
                    $lock = $this->pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
                    $lock->execute([(int) $owner['id']]);
                    if (! $lock->fetchColumn()) {
                        throw new RuntimeException('Akun pemilik undangan tidak ditemukan.');
                    }
                }
                if ($this->usage((int) $owner['id']) + $track['bytes'] > media_storage_limit($owner)) {
                    throw new RuntimeException('Kapasitas penyimpanan musik sudah tercapai.');
                }
                $insert = $this->pdo->prepare("INSERT INTO media_assets (wedding_id,user_id,asset_type,original_name,stored_name,relative_path,mime_type,file_size) VALUES (?,?,'audio',?,?,?,?,?)");
                $insert->execute([$weddingId, (int) $owner['id'], mb_substr($track['title'].' - '.$track['artist'].'.mp3', 0, 255), $name, $relative, $track['mime_type'], $track['bytes']]);
                $assetId = (int) $this->pdo->lastInsertId();
                $this->pdo->prepare('UPDATE weddings SET music_url=? WHERE id=?')->execute([base_url($relative), $weddingId]);
                $meta['music_enabled'] = true;
                $meta['music_selection'] = ['provider' => 'epidemic', 'track_id' => $track['id'], 'title' => $track['title'], 'artist' => $track['artist'], 'asset_id' => $assetId];

                return $meta;
            });
        } catch (Throwable $error) {
            if ($destination && is_file($destination)) {
                unlink($destination);
            }
            throw $error;
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function authorize(int $weddingId, array $owner): void
    {
        if (empty(package_entitlements($owner)['music'])) {
            throw new RuntimeException('Musik belum tersedia pada paket akun Anda.');
        }
        $query = $this->pdo->prepare('SELECT id FROM weddings WHERE id=? AND user_id=?');
        $query->execute([$weddingId, (int) $owner['id']]);
        if (! $query->fetchColumn()) {
            throw new RuntimeException('Undangan tidak ditemukan.');
        }
    }

    private function usage(int $userId): int
    {
        $query = $this->pdo->prepare('SELECT COALESCE(SUM(file_size),0) FROM media_assets WHERE user_id=?');
        $query->execute([$userId]);

        return (int) $query->fetchColumn();
    }
}
