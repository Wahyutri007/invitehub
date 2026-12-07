<?php

namespace App\Support;

final class InvitationDocumentAssets
{
    public static function localize(array $document): array
    {
        foreach (['head', 'body'] as $field) {
            $document[$field] = self::rebase($document[$field] ?? '');
        }

        return $document;
    }

    public static function rebase(string $html): string
    {
        $hosts = [parse_url(BASE_URL, PHP_URL_HOST), parse_url(base_url(), PHP_URL_HOST), 'localhost', '127.0.0.1'];
        preg_match_all('~https?://[a-z0-9.:-]+/(?:assets|uploads)/[a-z0-9_./%\-]+~i', str_replace('\\/', '/', $html), $matches);
        $replacements = [];
        foreach (array_unique($matches[0]) as $url) {
            $host = parse_url($url, PHP_URL_HOST);
            $path = rawurldecode(parse_url($url, PHP_URL_PATH));
            if ((! in_array($host, $hosts, true) && ! preg_match('/\.ngrok(?:-free)?\.(?:app|io)$/i', $host)) || str_contains($path, '..') || ! is_file(public_path(ltrim($path, '/')))) {
                continue;
            }
            $local = base_url($path);
            $replacements[$url] = $local;
            $replacements[str_replace('/', '\\/', $url)] = str_replace('/', '\\/', $local);
        }

        return strtr($html, $replacements);
    }
}
