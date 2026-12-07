<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PDO;

class InvitationWorkspace
{
    public const SIDES = ['both' => 'Bersama', 'bride' => 'Pihak perempuan', 'groom' => 'Pihak laki-laki'];

    public static function validateEvents(array $input): array
    {
        Validator::make($input, ['reception_mode' => 'required|in:together,separate', 'events' => 'sometimes|array'])->validate();
        $events = [];
        foreach (['akad', 'resepsi', 'lainnya'] as $type) {
            $event = $input['events'][$type] ?? [];
            if (empty($event['enabled']) || ($type === 'lainnya' && $input['reception_mode'] === 'together')) {
                continue;
            }
            $validated = Validator::make($event, [
                'title' => 'required|string|max:120', 'event_date' => 'required|date_format:Y-m-d',
                'event_time' => 'required|string|max:60', 'venue' => 'required|string|max:180',
                'address' => 'nullable|string|max:3000', 'map_url' => 'nullable|url:http,https|max:2000',
            ], [
                'required' => ':attribute wajib diisi.', 'event_date.date_format' => 'Tanggal acara tidak valid.',
                'map_url.url' => 'Link Maps harus menggunakan http:// atau https://.',
            ], ['title' => 'Nama acara', 'event_date' => 'Tanggal', 'event_time' => 'Waktu', 'venue' => 'Tempat'])->validate();
            $events[$type] = array_map(static fn ($value) => trim((string) $value), $validated);
        }

        return $events;
    }

    public static function eventsForSide(array $events, array $meta, string $side): array
    {
        return array_values(array_filter($events, static function ($event) use ($meta, $side) {
            $type = $event['event_type'];
            if (in_array($type, $meta['disabled_event_types'] ?? [], true)) {
                return false;
            }
            if (($meta['reception_mode'] ?? '') === 'together') {
                return $type !== 'lainnya';
            }
            if (($meta['reception_mode'] ?? '') !== 'separate' || $side === 'both' || $type === 'akad') {
                return true;
            }

            return $type === ($side === 'bride' ? 'resepsi' : 'lainnya');
        }));
    }

    public static function resolveSide(array $meta, ?array $guest, string $requested): string
    {
        $side = $guest ? ($meta['guest_sides'][(string) $guest['id']] ?? $requested) : $requested;

        return isset(self::SIDES[$side]) ? $side : 'both';
    }

    public static function sideUrl(string $url, string $side): string
    {
        return $url.($side !== 'both' && isset(self::SIDES[$side]) ? (str_contains($url, '?') ? '&' : '?').'side='.$side : '');
    }

    public static function eventStart(array $event): Carbon
    {
        $text = (string) ($event['event_time'] ?? '');
        $zone = preg_match('/\bWITA\b/i', $text) ? 'Asia/Makassar' : (preg_match('/\bWIT\b/i', $text) ? 'Asia/Jayapura' : 'Asia/Jakarta');
        $time = preg_match('/\b([01]?\d|2[0-3])[:.]([0-5]\d)/', $text, $match) ? sprintf('%02d:%s', $match[1], $match[2]) : '00:00';

        return Carbon::parse($event['event_date'].' '.$time, $zone);
    }

    public static function musicUrl(array $wedding, array $document, bool $allowed): string
    {
        $meta = decode_builder_json($wedding['invitation_meta'] ?? '');
        if (! $allowed || (array_key_exists('music_enabled', $meta) && ! $meta['music_enabled'])) {
            return '';
        }

        return safe_public_url((string) ($wedding['music_url'] ?? ''), true) ?: (string) ($document['music'] ?? '');
    }

    public static function validateMusicUrl(mixed $value): string
    {
        Validator::make(['music_url' => $value], ['music_url' => 'nullable|string|max:2000'])->validate();
        $url = trim((string) $value);
        $safe = safe_public_url($url, true);
        if ($url !== '' && $safe === '') {
            throw ValidationException::withMessages(['music_url' => 'Gunakan link http(s) atau alamat file musik yang sudah diunggah.']);
        }

        return $safe;
    }

    public static function updateComponents(array $blocks, array $input): array
    {
        Validator::make(['components' => $input], [
            'components.*' => 'array', 'components.*.title' => 'nullable|string|max:6000',
            'components.*.subtitle' => 'nullable|string|max:6000', 'components.*.body' => 'nullable|string|max:6000',
            'components.*.button_label' => 'nullable|string|max:6000', 'components.*.button_url' => 'nullable|string|max:2000',
            'components.*.visible' => 'sometimes|boolean', 'components.*.remove' => 'sometimes|boolean',
        ])->validate();
        $result = [];
        foreach ($blocks as $block) {
            $uid = $block['block_uid'] ?? $block['uid'];
            $type = $block['block_type'] ?? $block['type'];
            if (! isset($input[$uid]) || ! is_array($input[$uid])) {
                $result[] = $block;

                continue;
            }
            $changes = $input[$uid];
            if (! empty($changes['remove']) && $type !== 'cover') {
                continue;
            }
            $block['is_visible'] = $type === 'cover' || ! empty($changes['visible']) ? 1 : 0;
            $block['visible'] = (bool) $block['is_visible'];
            foreach (['title', 'subtitle', 'body', 'button_label', 'button_url'] as $field) {
                if (! array_key_exists($field, $changes)) {
                    continue;
                }
                $value = mb_substr(trim((string) $changes[$field]), 0, 6000);
                $block['content'][$field] = $field === 'button_url' ? safe_public_url($value, true) : $value;
            }
            $result[] = $block;
        }

        return $result;
    }

    public static function saveEvents(PDO $pdo, int $id, array $input): void
    {
        $events = self::validateEvents($input);
        self::withMeta($pdo, $id, static function (array $meta) use ($pdo, $id, $input, $events) {
            foreach ($events as $type => $event) {
                $find = $pdo->prepare('SELECT id FROM wedding_events WHERE wedding_id=? AND event_type=?');
                $find->execute([$id, $type]);
                $values = [$event['title'], $event['event_date'], $event['event_time'], $event['venue'], $event['address'] ?? '', $event['map_url'] ?? ''];
                if ($eventId = $find->fetchColumn()) {
                    $pdo->prepare('UPDATE wedding_events SET title=?,event_date=?,event_time=?,venue=?,address=?,map_url=? WHERE id=? AND wedding_id=?')->execute([...$values, $eventId, $id]);
                } else {
                    $pdo->prepare('INSERT INTO wedding_events (title,event_date,event_time,venue,address,map_url,wedding_id,event_type) VALUES (?,?,?,?,?,?,?,?)')->execute([...$values, $id, $type]);
                }
            }
            $meta['reception_mode'] = $input['reception_mode'];
            $meta['disabled_event_types'] = array_values(array_diff(['akad', 'resepsi', 'lainnya'], array_keys($events)));

            return $meta;
        });
    }

    public static function withMeta(PDO $pdo, int $id, callable $update): void
    {
        $pdo->beginTransaction();
        try {
            $select = $pdo->prepare('SELECT invitation_meta FROM weddings WHERE id=?'.($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : ''));
            $select->execute([$id]);
            $meta = json_decode((string) $select->fetchColumn(), true) ?: [];
            $meta = $update($meta);
            $pdo->prepare('UPDATE weddings SET invitation_meta=? WHERE id=?')->execute([json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $id]);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }
}
