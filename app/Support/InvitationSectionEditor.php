<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class InvitationSectionEditor
{
    public const LABELS = [
        'cover' => 'Sampul', 'intro' => 'Salam pembuka', 'couple' => 'Profil', 'events' => 'Acara',
        'story' => 'Cerita kami', 'gallery' => 'Galeri foto', 'map' => 'Lokasi', 'rsvp' => 'Kehadiran',
        'gifts' => 'Hadiah digital', 'comments' => 'Ucapan', 'countdown' => 'Hitung mundur',
        'schedule' => 'Rundown', 'save-date' => 'Simpan tanggal', 'footer' => 'Penutup',
    ];

    public const ANIMATIONS = [
        'original' => 'Asli dari desain', 'none' => 'Tanpa animasi', 'fade-in' => 'Muncul lembut',
        'fade-up' => 'Naik perlahan', 'slide-left' => 'Geser dari kiri', 'slide-right' => 'Geser dari kanan',
        'zoom-in' => 'Zoom halus', 'flip-up' => 'Buka perlahan', 'blur-in' => 'Fokus perlahan',
    ];

    public function __construct(private InvitationSectionCatalog $catalog) {}

    public function update(array $blocks, array $rows, array $owner): array
    {
        Validator::make(['sections' => $rows], [
            'sections' => 'required|array|min:1|max:80', 'sections.*' => 'array',
            'sections.*.uid' => 'required|string|max:100|distinct', 'sections.*.preset' => 'nullable|string|max:100',
            'sections.*.visible' => 'sometimes|boolean', 'sections.*.remove' => 'sometimes|boolean',
            'sections.*.animation' => 'sometimes|in:'.implode(',', array_keys(self::ANIMATIONS)),
            'sections.*.duration' => 'sometimes|numeric|min:0.3|max:2',
            'sections.*.title' => 'nullable|string|max:6000', 'sections.*.subtitle' => 'nullable|string|max:6000',
            'sections.*.body' => 'nullable|string|max:6000', 'sections.*.button_label' => 'nullable|string|max:6000',
            'sections.*.button_url' => 'nullable|string|max:2000',
        ])->validate();
        $existing = [];
        foreach ($blocks as $block) {
            $existing[$block['block_uid'] ?? $block['uid']] = $block;
        }
        if (array_diff(array_keys($existing), array_column($rows, 'uid'))) {
            self::invalid('Daftar bagian berubah. Muat ulang halaman sebelum menyimpan.');
        }
        $result = [];
        foreach ($rows as $row) {
            $block = $existing[$row['uid']] ?? null;
            if (! $block && ! str_starts_with($row['uid'], 'new-')) {
                self::invalid('Bagian tersebut bukan milik undangan ini.');
            }
            $preset = ! empty($row['preset']) && $row['preset'] !== 'original' ? $this->catalog->resolve($row['preset'], $owner) : null;
            if (! $block) {
                if (! $preset) {
                    self::invalid('Pilih komponen untuk bagian baru.');
                }
                $block = ['block_uid' => visual_block_uid(), 'block_type' => $preset['type'], 'content' => $preset['block']['content'], 'style' => default_wedding_blocks()[$preset['type']]['style']];
            }
            $type = $block['block_type'] ?? $block['type'];
            if (! empty($row['remove'])) {
                if ($type === 'cover') {
                    self::invalid('Sampul pembuka harus tetap ada.');
                }

                continue;
            }
            if ($preset && $preset['type'] !== $type) {
                self::invalid('Pilih variasi dengan jenis komponen yang sama.');
            }
            if (! empty($row['button_url']) && safe_public_url(trim($row['button_url']), true) === '') {
                self::invalid('Gunakan link tombol http(s) atau alamat halaman yang valid.');
            }
            if ($preset) {
                $block['style']['sectionPreset'] = $preset['key'];
            } elseif (($row['preset'] ?? '') === 'original') {
                unset($block['style']['sectionPreset']);
            }
            $changes = InvitationWorkspace::updateComponents([$block], [($block['block_uid'] ?? $block['uid']) => $row]);
            $block = $changes[0];
            if (isset($row['animation'])) {
                unset($block['style']['sectionAnimation'], $block['style']['sectionAnimationDuration']);
                if ($row['animation'] !== 'original') {
                    $block['style']['sectionAnimation'] = $row['animation'];
                    $block['style']['sectionAnimationDuration'] = (float) ($row['duration'] ?? 1);
                }
            }
            $block['position'] = (count($result) + 1) * 10;
            $result[] = $block;
        }
        $types = array_column($result, 'block_type');
        if (($types[0] ?? '') !== 'cover' || count(array_filter($types, static fn ($type) => $type === 'cover')) !== 1) {
            self::invalid('Gunakan satu sampul pembuka di urutan pertama.');
        }

        return $result;
    }

    public static function metadata(array $style): array
    {
        $result = [];
        if (InvitationSectionCatalog::validKey((string) ($style['sectionPreset'] ?? ''))) {
            $result['sectionPreset'] = $style['sectionPreset'];
        }
        if (isset(self::ANIMATIONS[$style['sectionAnimation'] ?? '']) && $style['sectionAnimation'] !== 'original') {
            $result['sectionAnimation'] = $style['sectionAnimation'];
            $result['sectionAnimationDuration'] = max(.3, min(2, (float) ($style['sectionAnimationDuration'] ?? 1)));
        }

        return $result;
    }

    public static function revision(array $blocks): string
    {
        return hash('sha256', json_encode(array_map(static fn ($block) => [
            $block['block_uid'] ?? $block['uid'], $block['block_type'] ?? $block['type'],
            $block['content'], $block['style'], $block['is_visible'] ?? $block['visible'] ?? true,
        ], $blocks), JSON_THROW_ON_ERROR));
    }

    private static function invalid(string $message): never
    {
        throw ValidationException::withMessages(['sections' => $message]);
    }
}
