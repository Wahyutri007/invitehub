<?php

namespace App\Support;

final class DesignCatalog
{
    public const CATEGORIES = [
        '' => 'Semua', 'fleksibel' => 'Desain fleksibel', 'adat' => 'Adat',
        'minimalis' => 'Minimalis', 'floral' => 'Floral', 'elegan' => 'Elegan',
        'islami' => 'Islami', 'vintage' => 'Vintage', 'animasi-3d' => 'Animasi & 3D',
        'game' => 'Game', 'dark-moody' => 'Dark & moody', 'basic' => 'Basic',
        'premium' => 'Premium', 'eksklusif' => 'Eksklusif', 'luxury' => 'Luxury',
    ];

    public static function tags(array $template): array
    {
        $text = mb_strtolower(implode(' ', [
            $template['category'] ?? '', $template['name'] ?? '', $template['theme_name'] ?? '',
        ]));
        $text = str_replace(['-', '_'], ' ', $text);
        $patterns = [
            'adat' => 'adat|traditional|tradisional|cultural|nusantara|jawa|javanese|joglo|bali|balinese|batak|sunda|padang|minang|bugis|dayak|banjar|palembang',
            'minimalis' => 'minimal|minimalis|minimalist|simple|simplicity|clean|monochrom(?:e)?',
            'floral' => 'floral|flower|flowers|bunga|garden|bloom|blossom|rose|romantic|romantis|botanical|botani',
            'elegan' => 'elegant|elegance|elegan|luxury|classic|klasik|gold|golden|royal|glamour|premium',
            'islami' => 'islami|islamic|islam|syari|syar[’\']i|muslim|mosque|masjid',
            'vintage' => 'vintage|retro|newspaper|kertas|rustic',
            'animasi-3d' => 'animation|animated|animasi|3d|motion|cinematic|slideshow',
            'game' => 'game|gaming|pixel|arcade|isometric',
            'dark-moody' => 'dark|moody|black|noir|monochrom(?:e)?|gothic',
            'eksklusif' => 'exclusive|eksklusif',
            'luxury' => 'luxury|luxe',
        ];
        $tags = ['fleksibel', ! empty($template['is_premium']) ? 'premium' : 'basic'];
        foreach ($patterns as $tag => $pattern) {
            if (preg_match('/\b(?:'.$pattern.')\b/u', $text)) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    public static function build(array $templates, array $input = [], ?int $perPage = 16): array
    {
        foreach (['type', 'event', 'category', 'q', 'view'] as $key) {
            $input[$key] = is_string($input[$key] ?? null) ? $input[$key] : '';
        }
        $input['page'] = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $input['wedding_id'] = filter_var($input['wedding_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
        $type = (string) ($input['type'] ?? '');
        $type = isset(invitation_type_catalog()[$type]) ? $type : '';
        $event = $type !== '' ? ($type === 'wedding' ? 'wedding' : 'other') : (($input['event'] ?? '') === 'other' ? 'other' : 'wedding');
        $aliases = ['minimal' => 'minimalis', 'classic' => 'elegan', 'elegant' => 'elegan', 'romantic' => 'floral', 'syari' => 'islami', 'motion' => 'animasi-3d', 'traditional' => 'adat'];
        $category = (string) ($input['category'] ?? '');
        $category = $aliases[$category] ?? $category;
        $category = array_key_exists($category, self::CATEGORIES) ? $category : '';
        $q = mb_substr(trim($input['q']), 0, 120);
        $all = [];
        foreach ($templates as $template) {
            if (($template['status'] ?? 'active') !== 'active') {
                continue;
            }
            $templateType = $template['event_type'] ?? 'wedding';
            if (($event === 'wedding') !== ($templateType === 'wedding') || ($type !== '' && $templateType !== $type)) {
                continue;
            }
            $template = AdatTemplateCatalog::describe($template);
            $template['catalog_tags'] = self::tags($template);
            $all[] = $template;
        }
        $filtered = array_values(array_filter($all, static function (array $template) use ($category, $q): bool {
            if ($category !== '' && ! in_array($category, $template['catalog_tags'], true)) {
                return false;
            }
            $text = implode(' ', [$template['name'] ?? '', $template['description'] ?? '', $template['category'] ?? '', $template['theme_name'] ?? '']);

            if ($q !== '' && isset($template['adat'])) {
                $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
                $queryWords = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY);

                return $queryWords !== [] && array_diff($queryWords, $words) === [];
            }

            return $q === '' || mb_stripos($text, $q) !== false;
        }));
        $total = count($filtered);
        $perPage = $perPage === null ? max(1, $total) : max(6, min(36, $perPage));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($lastPage, (int) ($input['page'] ?? 1)));
        $browse = $category === '' && $q === '' && ($input['view'] ?? '') !== 'all';
        $query = ['event' => $event];
        if ($type !== '') {
            $query['type'] = $type;
        }
        if ($category !== '') {
            $query['category'] = $category;
        }
        if ($q !== '') {
            $query['q'] = $q;
        }
        if (($input['view'] ?? '') === 'all') {
            $query['view'] = 'all';
        }
        if ((int) ($input['wedding_id'] ?? 0) > 0) {
            $query['wedding_id'] = (int) $input['wedding_id'];
        }

        $recent = $all;
        usort($recent, static fn (array $a, array $b): int => (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0));
        $featured = array_slice(array_values(array_filter($recent, static fn (array $item): bool => ! empty($item['preview_image']))), 0, 3);
        $sections = [];
        if ($browse && $all) {
            $sections[] = ['id' => 'pilihan', 'title' => 'Desain pilihan', 'category' => '', 'items' => array_slice($all, 0, 10), 'ranked' => true];
            $sections[] = ['id' => 'baru', 'title' => 'Baru rilis', 'category' => '', 'items' => array_slice($recent, 0, 10), 'ranked' => false];
            $shelves = ['adat' => 'Adat & tradisional', 'minimalis' => 'Minimalis', 'animasi-3d' => 'Animasi & 3D', 'game' => 'Game', 'luxury' => 'Desain Luxury', 'floral' => 'Floral & bunga', 'elegan' => 'Elegan & mewah', 'vintage' => 'Vintage & retro', 'dark-moody' => 'Dark & moody'];
            foreach ($shelves as $tag => $title) {
                $items = array_values(array_filter($all, static fn (array $item): bool => in_array($tag, $item['catalog_tags'], true)));
                if ($items) {
                    $sections[] = ['id' => $tag, 'title' => $title, 'category' => $tag, 'items' => array_slice($items, 0, 10), 'ranked' => false];
                }
            }
        }

        return [
            'items' => array_slice($filtered, ($page - 1) * $perPage, $perPage),
            'total' => $total, 'available' => count($all), 'page' => $page, 'last_page' => $lastPage,
            'per_page' => $perPage, 'q' => $q, 'type' => $type, 'event' => $event,
            'category' => $category, 'categories' => self::CATEGORIES, 'query' => $query,
            'browse' => $browse, 'featured' => $featured, 'sections' => $sections,
        ];
    }
}
