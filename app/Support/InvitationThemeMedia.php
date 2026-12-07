<?php

namespace App\Support;

final class InvitationThemeMedia
{
    public static function forTemplate(array $template): array
    {
        if (preg_match('/\Aadat-([1-9][0-9]*)\z/', (string) ($template['slug'] ?? ''), $match)) {
            $region = AdatTemplateCatalog::regions()[(int) $match[1] - 1] ?? null;

            return $region ? ['regional_scene' => $region['scene']['id'], 'portrait_set' => 'adat-reference-v2'] : [];
        }
        $slug = (string) ($template['slug'] ?? '');
        if (preg_match('/\A(?:indoinvite|akaddigitech|ourwedding)-[0-9]+\z/', $slug)) {
            $template = self::catalog()[$slug] ?? $template;
        }
        $event = $template['event_type'] ?? $template['invitation_type'] ?? 'wedding';
        if (in_array($event, ['aqiqah', 'khitanan', 'birthday'], true)) {
            return ['pack' => $event === 'birthday' ? 'khitanan' : $event];
        }
        $name = implode(' ', array_filter([
            $template['name'] ?? '', $template['category'] ?? '', $template['theme_slug'] ?? '',
            implode(' ', $template['source_tags'] ?? []),
        ]));
        foreach (config('invitation-theme-media.themes') as $pack => $pattern) {
            if (preg_match('~'.$pattern.'~iu', $name)) {
                return compact('pack');
            }
        }
        $color = $template['primary_color'] ?? $template['sections']['cover']['background_color'] ?? '';
        if (preg_match('/^#([a-f0-9]{6})$/i', $color, $match)) {
            [$red, $green, $blue] = array_map('hexdec', str_split($match[1], 2));
            if (max($red, $green, $blue) < 70) {
                return ['pack' => 'noir'];
            }
            if ($blue > $red * 1.2 && $blue > $green * 1.1) {
                return ['pack' => 'coastal'];
            }
            if ($red > $green * 1.4 && $red > $blue * 1.2) {
                return ['pack' => 'burgundy'];
            }
        }

        return ['pack' => 'garden'];
    }

    public static function forDocument(array $document): array
    {
        if (($document['provider'] ?? '') === 'adat') {
            return self::forTemplate(['slug' => 'adat-'.(int) $document['source_id']]);
        }
        if (isset($document['media_context'])) {
            return $document['media_context'];
        }
        $catalog = self::catalog();
        $key = ($document['provider'] ?? 'indoinvite').'-'.($document['source_id'] ?? '');
        if (! isset($catalog[$key])) {
            return [];
        }

        return self::forTemplate($catalog[$key]) + ['preview' => empty($document['personalized'])];
    }

    private static function catalog(): array
    {
        static $catalog;
        if ($catalog === null) {
            $catalog = [];
            foreach (ImportedTemplateCatalog::PROVIDERS as $provider) {
                foreach (glob(resource_path('catalog/'.$provider.'/batch-*.json')) ?: [] as $file) {
                    foreach (json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) as $template) {
                        $catalog[$provider.'-'.$template['source_id']] = $template;
                    }
                }
            }
        }

        return $catalog;
    }

    public static function url(string $role, int $index, array $context): string
    {
        $pack = $context['pack'];
        if (in_array($role, ['gallery', 'story'], true)) {
            $frames = config('invitation-theme-media.gallery');
            $frame = $frames[$index % count($frames)];
        } else {
            $frame = config('invitation-theme-media.roles.'.$role, 0);
            if ($pack === 'aqiqah' && $role === 'groom') {
                $frame = 2;
            }
        }

        return base_url('assets/images/invitation-theme-packs/'.$pack.'/'.$frame.'.webp');
    }
}
