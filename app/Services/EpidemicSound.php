<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class EpidemicSound
{
    private const API = 'https://api.epidemicsound.com/v0/';

    public function available(): bool
    {
        return trim((string) config('services.epidemic.api_key')) !== '' && (bool) config('services.epidemic.licensed');
    }

    public function search(string $term, int $page = 1): array
    {
        $page = max(1, min(500, $page));
        $data = $this->request('tracks/search', ['term' => mb_substr(trim($term), 0, 120) ?: 'wedding', 'limit' => 12, 'offset' => ($page - 1) * 12]);
        $tracks = array_map($this->track(...), array_slice($data['tracks'] ?? [], 0, 12));

        return ['tracks' => $tracks, 'page' => $page, 'has_more' => count($tracks) === 12];
    }

    public function preview(string $id, int $userId): string
    {
        $this->validateId($id);
        $data = $this->request('tracks/'.$id.'/stream');
        $url = $this->mediaUrl($data['url'] ?? '', ['hls-storage.epidemicsite.com', 'pdn.epidemicsound.com']);
        $this->report($id, $userId, 'trackPreviewed');

        return $url;
    }

    public function download(string $id, string $destination, int $maximumBytes, int $userId): array
    {
        $this->validateId($id);
        if ($maximumBytes < 1) {
            throw new RuntimeException('Kapasitas penyimpanan musik sudah tercapai.');
        }
        $metadata = $this->request('tracks/metadata', ['trackId' => $id]);
        $raw = collect($metadata)->firstWhere('id', $id);
        if (! is_array($raw)) {
            throw new RuntimeException('Lagu tidak ditemukan.');
        }
        $track = $this->track($raw);
        if (! $track['selectable']) {
            throw new RuntimeException('Lagu ini hanya tersedia untuk didengarkan.');
        }
        $download = $this->request('tracks/'.$id.'/download', ['format' => 'mp3', 'quality' => 'normal']);
        $url = $this->mediaUrl($download['url'] ?? '', ['pdn.epidemicsound.com', 'cdn.epidemicsound.com']);
        $created = false;
        try {
            // The CDN receives no API authorization header.
            $response = Http::connectTimeout(5)->timeout(60)->withOptions(['stream' => true, 'read_timeout' => 15, 'allow_redirects' => false])->get($url);
            if (! $response->successful()) {
                throw new RuntimeException('File musik belum dapat diambil. Coba lagi.');
            }
            $body = $response->toPsrResponse()->getBody();
            if ((int) $response->header('Content-Length') > $maximumBytes) {
                $body->close();
                throw new RuntimeException('Ukuran lagu melewati batas upload atau sisa penyimpanan akun.');
            }
            $file = @fopen($destination, 'xb');
            if (! $file) {
                $body->close();
                throw new RuntimeException('Penyimpanan musik belum dapat ditulis.');
            }
            $created = true;
            $bytes = 0;
            try {
                while (! $body->eof()) {
                    $chunk = $body->read(8192);
                    if ($chunk === '' && ! $body->eof()) {
                        throw new RuntimeException('Pengambilan musik terhenti. Coba lagi.');
                    }
                    $bytes += strlen($chunk);
                    if ($bytes > $maximumBytes) {
                        throw new RuntimeException('Ukuran lagu melewati batas upload atau sisa penyimpanan akun.');
                    }
                    if (fwrite($file, $chunk) !== strlen($chunk)) {
                        throw new RuntimeException('File musik tidak selesai disimpan.');
                    }
                }
            } finally {
                fclose($file);
                $body->close();
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($destination);
            if ($bytes < 1 || ! in_array($mime, ['audio/mpeg', 'audio/mp3'], true)) {
                throw new RuntimeException('Penyedia mengembalikan file audio yang tidak valid.');
            }
            $this->report($id, $userId, 'trackDownloaded');

            return $track + ['bytes' => $bytes, 'mime_type' => 'audio/mpeg'];
        } catch (Throwable $error) {
            if ($created && is_file($destination)) {
                unlink($destination);
            }
            if ($error instanceof RuntimeException && ! $error instanceof ConnectionException && ! $error instanceof RequestException) {
                throw $error;
            }
            throw new RuntimeException('File musik belum dapat diambil. Coba lagi.');
        }
    }

    private function track(array $track): array
    {
        return [
            'id' => (string) ($track['id'] ?? ''), 'title' => (string) ($track['title'] ?? 'Musik undangan'),
            'artist' => implode(', ', (array) ($track['mainArtists'] ?? [])),
            'selectable' => array_key_exists('isPreviewOnly', $track) && $track['isPreviewOnly'] === false,
        ];
    }

    private function validateId(string $id): void
    {
        if (! preg_match('/\A[A-Za-z0-9_-]{1,100}\z/D', $id)) {
            throw new RuntimeException('Pilihan lagu tidak valid.');
        }
    }

    private function mediaUrl(string $url, array $hosts): string
    {
        $parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || ! in_array($parts['host'] ?? '', $hosts, true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new RuntimeException('Alamat audio penyedia tidak valid.');
        }

        return $url;
    }

    private function request(string $path, array $query = []): array
    {
        $this->requireAvailable();
        try {
            $response = Http::withToken((string) config('services.epidemic.api_key'))->acceptJson()->connectTimeout(5)->timeout(20)
                ->retry(2, 200, static fn ($error) => $error instanceof ConnectionException || ($error instanceof RequestException && $error->response->serverError()), throw: false)
                ->get(self::API.$path, $query);
            if (! $response->successful() || ! is_array($response->json())) {
                throw new RuntimeException('Katalog musik sedang tidak dapat diakses.');
            }

            return $response->json();
        } catch (ConnectionException|RequestException) {
            throw new RuntimeException('Katalog musik sedang tidak dapat diakses.');
        }
    }

    private function report(string $id, int $userId, string $type): void
    {
        try {
            $response = Http::withToken((string) config('services.epidemic.api_key'))->acceptJson()->connectTimeout(5)->timeout(10)->post(self::API.'analytics/report', [
                'events' => [['userId' => (string) $userId, 'timestamp' => now()->utc()->toIso8601String(), 'userConnected' => false,
                    'analyticsEvent' => ['type' => $type, 'trackId' => $id] + ($type === 'trackDownloaded' ? ['format' => 'mp3', 'quality' => 'normal'] : [])]],
            ]);
            if (! $response->successful()) {
                throw new RuntimeException('Pemakaian musik belum dapat diproses. Coba lagi.');
            }
        } catch (ConnectionException|RequestException) {
            throw new RuntimeException('Pemakaian musik belum dapat diproses. Coba lagi.');
        }
    }

    private function requireAvailable(): void
    {
        if (! $this->available()) {
            throw new RuntimeException('Katalog online belum tersedia. Pilih musik tersimpan atau unggah lagu sendiri.');
        }
    }
}
