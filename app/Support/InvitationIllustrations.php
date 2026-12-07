<?php

namespace App\Support;

final class InvitationIllustrations
{
    public static function url(string $role = 'cover', string $eventType = 'wedding', int $index = 0, array $context = []): string
    {
        if (($context['portrait_set'] ?? '') === 'adat-reference-v2') {
            $portrait = in_array($role, ['bride', 'groom'], true) ? $role : 'couple';

            return base_url('assets/images/adat/shared/'.$portrait.'-portrait-v2.png');
        }
        if (! empty($context['regional_scene']) && in_array($context['regional_scene'], array_column(NusantaraScenes::manifest(), 'id'), true)) {
            return base_url('assets/images/nusantara/'.$context['regional_scene'].'/poster.png');
        }
        if (! empty($context['pack'])) {
            return InvitationThemeMedia::url($role, $index, $context);
        }
        if ($eventType === 'aqiqah') {
            $asset = in_array($role, ['gallery', 'story'], true) ? ['family', 'baby'][$index % 2] : ($role === 'bride' ? 'baby' : 'family');
        } elseif (in_array($eventType, ['khitanan', 'birthday'], true)) {
            $asset = 'child';
        } elseif ($eventType !== 'wedding') {
            $asset = 'family';
        } else {
            $asset = match ($role) {
                'bride' => 'bride',
                'groom' => 'groom',
                'gallery', 'story' => ['couple-garden', 'couple-terrace', 'couple-cover'][$index % 3],
                default => 'couple-cover',
            };
        }

        return base_url('assets/images/illustrated-invitations/'.$asset.'.webp');
    }

    public static function wedding(array $wedding, array $context = []): array
    {
        $eventType = $wedding['invitation_type'] ?? 'wedding';
        foreach (['cover_photo' => 'cover', 'bride_photo' => 'bride', 'groom_photo' => 'groom', 'social_image' => 'cover'] as $field => $role) {
            if (! self::isCustomerPhoto((string) ($wedding[$field] ?? ''))) {
                $wedding[$field] = self::url($role, $eventType, 0, $context);
            }
        }

        return $wedding;
    }

    public static function media(array $images, string $eventType = 'wedding', array $context = []): array
    {
        foreach ($images as $index => &$image) {
            $existing = (string) ($image['image_url'] ?? $image['src'] ?? '');
            $image['src'] = $image['image_url'] = self::isCustomerPhoto($existing) ? $existing : self::url('gallery', $eventType, $index, $context);
        }
        unset($image);

        return $images;
    }

    public static function blocks(array $blocks, string $eventType = 'wedding', array $context = []): array
    {
        foreach ($blocks as &$block) {
            if (! empty($block['style']['mediaItems'])) {
                $block['style']['mediaItems'] = self::media($block['style']['mediaItems'], $eventType, $context);
            }
            $background = (string) ($block['style']['backgroundImage'] ?? '');
            if ($background !== '' && self::isReplacedPhoto($background)) {
                $block['style']['backgroundImage'] = self::url('cover', $eventType, 0, $context);
            }
        }
        unset($block);

        return $blocks;
    }

    public static function thumbnail(array $template): string
    {
        if (str_starts_with((string) ($template['slug'] ?? ''), 'adat-')) {
            $slug = preg_replace('/[^a-z0-9-]/', '', (string) $template['slug']);
            $thumbnail = 'assets/images/adat/thumbnails/'.$slug.'.jpg';
            if (is_file(public_path($thumbnail))) {
                return base_url($thumbnail).'?v='.filemtime(public_path($thumbnail));
            }

            return self::url('cover', 'wedding', 0, InvitationThemeMedia::forTemplate($template));
        }
        $slug = preg_replace('/[^a-z0-9-]/i', '', (string) ($template['slug'] ?? ''));
        $themed = 'assets/images/invitation-theme-packs/thumbnails/'.$slug.'.jpg';
        if ($slug !== '' && is_file(public_path($themed))) {
            return base_url($themed).'?v='.filemtime(public_path($themed));
        }
        $relative = 'assets/images/illustrated-invitations/thumbnails/'.$slug.'.jpg';

        if (empty($template['preview_image']) && ! is_file(public_path($relative))) {
            return '';
        }

        return $slug !== '' && is_file(public_path($relative)) ? base_url($relative).'?v='.filemtime(public_path($relative)) : self::url('cover', $template['event_type'] ?? 'wedding');
    }

    public static function isCustomerPhoto(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (self::isReplacedPhoto($url)) {
            return false;
        }
        if (preg_match('~(?:^|/)(uploads|storage|media)/~', $path)) {
            return true;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $applicationHosts = ['localhost', '127.0.0.1', '::1', strtolower((string) parse_url(BASE_URL, PHP_URL_HOST)), strtolower((string) parse_url(base_url(), PHP_URL_HOST))];

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            && $host !== '' && ! in_array($host, $applicationHosts, true)
            && ! preg_match('/(?:^|\.)(indoinvite\.com|our-wedding\.link|akaddigitech\.id)$/', $host);
    }

    private static function isReplacedPhoto(string $url): bool
    {
        return in_array(hash('sha256', (string) parse_url($url, PHP_URL_PATH)), config('invitation-illustrations.replaced_photo_hashes', []), true);
    }

    public static function replace(string $html, array $photos, string $eventType, array $context = []): string
    {
        return strtr($html, self::aliases($photos, $eventType, $context));
    }

    public static function aliases(array $photos, string $eventType, array $context = []): array
    {
        $replacements = [];
        foreach (array_values(array_unique($photos)) as $index => $photo) {
            if ($photo === '' || str_contains($photo, '/invitation-theme-packs/') || preg_match('~/assets/images/adat/shared/(?:couple|bride|groom)-portrait-v2\.png$~', $photo) || ($context === [] && str_contains($photo, '/illustrated-invitations/')) || self::isCustomerPhoto($photo)) {
                continue;
            }
            $url = $context === [] ? self::url('cover', $eventType) : self::url('gallery', $eventType, $index, $context);
            $replacements[$photo] = $url;
            $replacements[e($photo)] = $url;
        }

        return $replacements;
    }

    public static function stylesheets(string $head, array $photos, string $eventType, array $context = []): string
    {
        return preg_replace_callback('~<link\b[^>]*\bhref=(["\'])(.*?)\1[^>]*>~si', static function (array $match) use ($photos, $eventType, $context): string {
            $href = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $path = parse_url($href, PHP_URL_PATH) ?: '';
            if (! str_starts_with($path, '/assets/templates/') || ! str_ends_with($path, '.css')) {
                return $match[0];
            }
            $file = realpath(public_path(ltrim($path, '/')));
            $allowed = realpath(public_path('assets/templates'));
            if (! $file || ! $allowed || ! str_starts_with(str_replace('\\', '/', $file), str_replace('\\', '/', $allowed).'/')) {
                return $match[0];
            }
            $original = file_get_contents($file);
            $css = self::replace($original, $photos, $eventType, $context);
            if ($css === $original) {
                return $match[0];
            }
            foreach (self::aliases($photos, $eventType, $context) as $illustration) {
                $css = str_replace($illustration, parse_url($illustration, PHP_URL_PATH), $css);
            }
            $relative = 'assets/templates/illustrated-invitations/'.substr(hash('sha256', $css), 0, 24).'.css';
            $target = public_path($relative);
            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            if (! is_file($target)) {
                $temporary = $target.'.'.bin2hex(random_bytes(4)).'.tmp';
                if (file_put_contents($temporary, $css) !== strlen($css)) {
                    throw new \RuntimeException('Cannot write illustrated template stylesheet.');
                }
                rename($temporary, $target);
            }

            return str_replace($match[2], e(base_url($relative)), $match[0]);
        }, $head);
    }
}
