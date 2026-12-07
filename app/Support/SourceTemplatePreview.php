<?php

namespace App\Support;

use Carbon\Carbon;

final class SourceTemplatePreview
{
    private const REGIONS = [
        'cover' => '//*[@data-source-cover]',
        'intro' => '(//*[@id="page"] | //*[contains(concat(" ",normalize-space(@class)," ")," header-section ")] | //*[contains(concat(" ",normalize-space(@class)," ")," box-1 ")] | //*[contains(concat(" ",normalize-space(@class)," ")," ucapan_pembuka_cli ")])[not(ancestor-or-self::*[@data-source-cover])]',
        'couple' => '//*[contains(concat(" ",normalize-space(@class)," ")," box-2 ")] | //*[contains(concat(" ",normalize-space(@class)," ")," data_pria_cli ")] | //*[contains(concat(" ",normalize-space(@class)," ")," data_wanita_cli ")]',
        'events' => '//*[contains(concat(" ",normalize-space(@class)," ")," data_acara_cli ")]',
        'story' => '//*[contains(concat(" ",normalize-space(@class)," ")," story_cli ")]',
        'gallery' => '//*[contains(concat(" ",normalize-space(@class)," ")," galery_cli ")]',
        'schedule' => '//*[contains(concat(" ",normalize-space(@class)," ")," susunan_acara_cli ")]',
        'rsvp' => '//*[contains(concat(" ",normalize-space(@class)," ")," kehadiran_cli ")]',
        'gifts' => '//*[contains(concat(" ",normalize-space(@class)," ")," titip_hadiah_cli ")]',
        'footer' => '//*[contains(concat(" ",normalize-space(@class)," ")," thank-section ")] | //*[contains(concat(" ",normalize-space(@class)," ")," box-akhir ")] | //*[contains(concat(" ",normalize-space(@class)," ")," akhir ")] | //*[contains(concat(" ",normalize-space(@class)," ")," footer_text_cli ")]',
    ];

    private static function regions(array $document): array
    {
        if (in_array($document['provider'] ?? '', ['akaddigitech', 'ourwedding', 'adat'], true)) {
            $regions = ['cover' => '//*[@data-source-cover]'];
            foreach (array_keys(default_wedding_blocks()) as $type) {
                if ($type !== 'cover') {
                    $regions[$type] = '//*[@data-source-kind="'.$type.'"]';
                }
            }

            return $regions;
        }
        $regions = self::REGIONS;
        if (($document['source_region_version'] ?? 1) < 2) {
            // Existing saved blocks use this mapping; changing it removes legacy content.
            $regions['intro'] = '//*[@id="page"] | //*[contains(concat(" ",normalize-space(@class)," ")," header-section ")] | //*[contains(concat(" ",normalize-space(@class)," ")," box-1 ")] | //*[contains(concat(" ",normalize-space(@class)," ")," nama_acara_cli ")]';
        }

        return $regions;
    }

    private static function dom(string $body): array
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$body, LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return [$dom, new \DOMXPath($dom)];
    }

    private static function fields(\DOMXPath $xpath, \DOMElement $region): array
    {
        $find = static fn (string $query) => $xpath->query($query, $region)->item(0);

        return array_filter([
            'title' => $find('.//h1 | .//h2 | .//h3'),
            'subtitle' => $find('.//p[not(ancestor::form)]'),
            'button_label' => $find('.//*[@data-open-invite]'),
        ]);
    }

    public static function defaults(array $document): array
    {
        [, $xpath] = self::dom($document['body']);
        $result = [];
        $order = [];
        foreach (self::regions($document) as $type => $query) {
            $region = $xpath->query($query)->item(0);
            if (! $region instanceof \DOMElement) {
                continue;
            }
            $result[$type] = ['title' => '', 'subtitle' => '', 'body' => '', 'button_label' => '', 'button_url' => ''];
            $order[$type] = $type === 'cover' ? -1 : $xpath->evaluate('count(preceding::*)', $region);
            foreach (self::fields($xpath, $region) as $field => $node) {
                $result[$type][$field] = trim($node->textContent);
            }
        }
        uksort($result, static fn (string $a, string $b): int => $order[$a] <=> $order[$b]);

        return $result;
    }

    public static function compose(array $document, array $blocks, bool $builder = false): array
    {
        [$dom, $xpath] = self::dom($document['body']);
        // Bind source navigation before blocks can be removed or reordered.
        $slides = $xpath->query('//*[@data-source-content]/*[contains(concat(" ",normalize-space(@class)," ")," page1 ")]');
        foreach ($slides as $index => $slide) {
            $slide->setAttribute('data-source-slide-key', 'slide-'.$index);
        }
        $menu = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," splide-menu ")]//*[contains(concat(" ",normalize-space(@class)," ")," splide__slide ")]');
        foreach ($menu as $index => $item) {
            if ($index > 0 && $slides->item($index - 1)) {
                $item->setAttribute('data-source-slide-target', 'slide-'.($index - 1));
            }
        }
        $regions = [];
        $queries = self::regions($document);
        foreach ($queries as $type => $query) {
            foreach ($xpath->query($query) as $node) {
                $section = self::section($node);
                $regions[$type][$section->getNodePath()] = $section;
            }
        }
        $shared = [];
        foreach ($regions as $type => $sections) {
            foreach ($sections as $path => $section) {
                $shared[$path][] = $type;
            }
        }
        foreach ($shared as $path => $types) {
            if (count($types) < 2) {
                continue;
            }
            foreach ($types as $type) {
                unset($regions[$type][$path]);
                foreach ($xpath->query($queries[$type]) as $node) {
                    if (self::section($node)->getNodePath() === $path) {
                        $regions[$type][$node->getNodePath()] = $node;
                    }
                }
            }
        }
        $present = array_map(static fn ($block) => $block['type'] ?? $block['block_type'] ?? '', $blocks);
        $defaults = self::defaults($document);
        foreach ($regions as $type => $sections) {
            foreach ($sections as $section) {
                $section->setAttribute('data-source-region', $type);
                if (! in_array($type, $present, true)) {
                    $section->setAttribute('hidden', '');
                }
            }
        }
        $ordered = [];
        $used = [];
        $baseStyles = self::baseStyles((int) $document['source_id'], $document['provider'] ?? 'indoinvite');
        foreach ($blocks as $block) {
            $type = $block['type'] ?? $block['block_type'] ?? '';
            $sections = array_values($regions[$type] ?? []);
            if (isset($used[$type])) {
                $sections = array_map(static fn ($section) => $section->cloneNode(true), $sections);
                foreach ($sections as $section) {
                    ($regions[$type][array_key_first($regions[$type])])->parentNode->appendChild($section);
                }
            }
            $used[$type] = true;
            if ($sections === [] && isset(default_wedding_blocks()[$type])) {
                $section = $dom->createElement('section');
                $section->setAttribute('class', 'source-custom-block');
                $section->appendChild($dom->createElement('h2'));
                $section->appendChild($dom->createElement('p'));
                $xpath->query('//*[@data-source-content]')->item(0)?->appendChild($section);
                $sections = [$section];
            }
            foreach ($sections as $region) {
                $region->setAttribute('data-source-region', $type);
                $region->setAttribute('data-block-uid', $block['uid'] ?? $block['block_uid'] ?? '');
                $region->setAttribute('data-block-type', $type);
                $region->removeAttribute('hidden');
                if (empty($block['visible'] ?? $block['is_visible'] ?? true)) {
                    $region->setAttribute('hidden', '');
                }
                $scope = $region;
                foreach ($xpath->query($queries[$type] ?? '/*[false()]') as $candidate) {
                    if ($candidate->isSameNode($region) || str_starts_with($candidate->getNodePath(), $region->getNodePath().'/')) {
                        $scope = $candidate;
                        break;
                    }
                }
                foreach (self::fields($xpath, $scope) as $field => $node) {
                    $node->setAttribute('data-inline-field', $field);
                    $value = $block['content'][$field] ?? trim($node->textContent);
                    if ($value !== ($defaults[$type][$field] ?? '') && $value !== trim($node->textContent)) {
                        $node->textContent = $value;
                        if (($document['provider'] ?? '') === 'ourwedding') {
                            $node->setAttribute('data-source-owner-content', '');
                        }
                    }
                    if ($builder) {
                        $node->setAttribute('data-source-default-content', (string) ($defaults[$type][$field] ?? ''));
                    }
                    if ($builder) {
                        $node->setAttribute('contenteditable', 'true');
                    }
                }
                if (trim((string) ($block['content']['body'] ?? '')) !== '') {
                    $body = self::bodyRegion($dom, $xpath, $region, $type);
                    $body->textContent = $block['content']['body'];
                    $body->setAttribute('data-inline-field', 'body');
                    $body->setAttribute('data-source-owner-body', '');
                    if ($builder) {
                        $body->setAttribute('contenteditable', 'true');
                    }
                }
                self::applyStyle($region, $block['style'] ?? [], $baseStyles[$type] ?? []);
                $ordered[] = $region;
            }
        }
        $expectedOrder = array_values(array_filter(array_keys(self::defaults($document)), static fn ($type) => $type !== 'cover' && in_array($type, $present, true)));
        $requestedOrder = array_values(array_filter($present, static fn ($type) => $type !== 'cover'));
        if ($expectedOrder !== $requestedOrder) {
            self::reorder($dom, $ordered);
        }
        if (! $builder) {
            foreach (iterator_to_array($xpath->query('//*[@data-source-region and @hidden]')) as $section) {
                $section->parentNode?->removeChild($section);
            }
        }
        if (($document['provider'] ?? '') === 'adat') {
            foreach (iterator_to_array($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," adat-navigation ")]//a')) as $link) {
                $target = ltrim($link->getAttribute('href'), '#');
                if (! preg_match('/^adat-[a-z-]+$/', $target) || ! $xpath->query('//*[@id="'.$target.'" and not(@hidden)]')->length) {
                    $link->parentNode?->removeChild($link);
                }
            }
        }
        $document['body'] = preg_replace('/<\?xml[^>]*>/', '', $dom->saveHTML());

        return $document;
    }

    private static function section(\DOMElement $node): \DOMElement
    {
        for ($ancestor = $node; $ancestor instanceof \DOMElement; $ancestor = $ancestor->parentNode) {
            if ($ancestor->hasAttribute('data-source-cover') || $ancestor->hasAttribute('data-source-kind') || preg_match('/(?:^|\s)(?:box(?:-\w+)?|header-section|page1|thank-section|akhir)(?:\s|$)/', $ancestor->getAttribute('class'))) {
                return $ancestor;
            }
            if ($ancestor->hasAttribute('data-source-content')) {
                break;
            }
        }

        return $node;
    }

    private static function reorder(\DOMDocument $dom, array $sections): void
    {
        $sections = array_values(array_filter($sections, static fn ($node) => $node->getAttribute('data-block-type') !== 'cover'));
        if (count($sections) < 2) {
            return;
        }
        $xpath = new \DOMXPath($dom);
        $pages = iterator_to_array($xpath->query('//*[@data-source-content]/*[contains(concat(" ",normalize-space(@class)," ")," page1 ")]'));
        if ($pages !== []) {
            $orderedPages = [];
            foreach ($sections as $section) {
                for ($node = $section; $node instanceof \DOMElement; $node = $node->parentNode) {
                    if (in_array($node, $pages, true)) {
                        $orderedPages[$node->getNodePath()] = $node;
                        break;
                    }
                }
            }
            $markers = [];
            foreach ($pages as $page) {
                if (in_array($page, $orderedPages, true)) {
                    $marker = $dom->createComment('source-slide-order');
                    $page->parentNode->replaceChild($marker, $page);
                    $markers[] = $marker;
                }
            }
            foreach (array_values($orderedPages) as $index => $page) {
                $markers[$index]->parentNode->replaceChild($page, $markers[$index]);
            }

            return;
        }
        $parent = $sections[0]->parentNode;
        foreach ($sections as $section) {
            while ($parent && ! str_starts_with($section->getNodePath().'/', $parent->getNodePath().'/')) {
                $parent = $parent->parentNode;
            }
        }
        if (! $parent instanceof \DOMElement) {
            return;
        }
        $roots = [];
        $copies = [];
        foreach ($sections as $section) {
            $root = $section;
            while (! $root->parentNode->isSameNode($parent)) {
                $root = $root->parentNode;
            }
            $roots[$root->getNodePath()] = $root;
            $copy = $root->cloneNode(true);
            $uid = $section->getAttribute('data-block-uid');
            $local = new \DOMXPath($dom);
            foreach (iterator_to_array($local->query('.//*[@data-source-region]', $copy)) as $node) {
                if ($node->getAttribute('data-block-uid') !== $uid) {
                    $node->parentNode?->removeChild($node);
                }
            }
            $copies[] = $copy;
        }
        $marker = $dom->createComment('source-order');
        foreach ($parent->childNodes as $child) {
            if (in_array($child, $roots, true)) {
                $parent->insertBefore($marker, $child);
                break;
            }
        }
        foreach ($copies as $copy) {
            $parent->insertBefore($copy, $marker);
        }
        foreach ($roots as $root) {
            $parent->removeChild($root);
        }
        $parent->removeChild($marker);
    }

    private static function bodyRegion(\DOMDocument $dom, \DOMXPath $xpath, \DOMElement $section, string $type): \DOMElement
    {
        $popup = $xpath->query('//*[@data-source-detail-body="'.$type.'"]')->item(0);
        if ($popup instanceof \DOMElement) {
            return $popup;
        }
        foreach (['story' => 'story_cli', 'schedule' => 'susunan_acara_cli'] as $kind => $class) {
            if ($type !== $kind) {
                continue;
            }
            $container = $xpath->query('descendant-or-self::*[contains(concat(" ",normalize-space(@class)," ")," '.$class.' ")]', $section)->item(0);
            if ($container instanceof \DOMElement) {
                foreach (iterator_to_array($container->childNodes) as $child) {
                    if ($child instanceof \DOMElement && in_array($child->nodeName, ['h1', 'h2', 'h3'], true)) {
                        continue;
                    }
                    $container->removeChild($child);
                }
                $body = $dom->createElement('div');
                $container->appendChild($body);

                return $body;
            }
        }
        $body = $dom->createElement('div');
        $section->appendChild($body);

        return $body;
    }

    private static function baseStyles(int $id, string $provider = 'indoinvite'): array
    {
        if ($provider === 'adat') {
            return AdatTemplateCatalog::styles($id);
        }
        static $styles = [];
        $slug = $provider.'-'.$id;
        if (! isset($styles[$slug])) {
            foreach (glob(resource_path('catalog/'.$provider.'/batch-*.json')) ?: [] as $file) {
                $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
                foreach ($designs as $design) {
                    if ((int) ($design['source_id'] ?? 0) !== $id) {
                        continue;
                    }
                    $design['source_preview'] = true;
                    $row = ImportedTemplateCatalog::build([$design], default_wedding_blocks(), base_url(), public_path())[0];
                    $styles[$slug] = array_column(normalize_visual_blocks($row['blocks']), 'style', 'type');

                    return $styles[$slug];
                }
            }
            $styles[$slug] = [];
        }

        return $styles[$slug];
    }

    private static function applyStyle(\DOMElement $section, array $style, array $baseline): void
    {
        $css = '';
        foreach (['backgroundColor' => 'background-color', 'textColor' => 'color'] as $key => $property) {
            if (isset($style[$key]) && $style[$key] !== ($baseline[$key] ?? null) && preg_match('/^(#[\da-f]{3,8}|rgba?\([\d., %]+\))$/i', $style[$key])) {
                $css .= $property.':'.$style[$key].'!important;';
            }
        }
        if (isset($style['alignment']) && $style['alignment'] !== ($baseline['alignment'] ?? null) && in_array($style['alignment'], ['left', 'center', 'right', 'justify'], true)) {
            $css .= 'text-align:'.$style['alignment'].'!important;';
        }
        if (isset($style['fontFamily']) && $style['fontFamily'] !== ($baseline['fontFamily'] ?? null)) {
            $font = config('invitation-builder.font_families.'.$style['fontFamily'].'.stack');
            if ($font) {
                $css .= 'font-family:'.$font.'!important;';
            }
        }
        foreach (['paddingTop' => 'padding-top', 'paddingBottom' => 'padding-bottom', 'minHeight' => 'min-height'] as $key => $property) {
            if (isset($style[$key]) && $style[$key] != ($baseline[$key] ?? null) && is_numeric($style[$key])) {
                $css .= $property.':'.max(0, min(6000, (float) $style[$key])).'px;';
            }
        }
        $backgroundPath = parse_url((string) ($style['backgroundImage'] ?? ''), PHP_URL_PATH);
        $baselinePath = parse_url((string) ($baseline['backgroundImage'] ?? ''), PHP_URL_PATH);
        $sameLocalImage = $backgroundPath === $baselinePath && str_starts_with((string) $backgroundPath, '/assets/');
        if (array_key_exists('backgroundImage', $style) && ! $sameLocalImage && $style['backgroundImage'] !== ($baseline['backgroundImage'] ?? null)) {
            $url = safe_public_url((string) $style['backgroundImage'], true);
            $css .= 'background-image:'.($url ? 'url("'.str_replace('"', '%22', $url).'")' : 'none').'!important;';
        }
        if ($css !== '') {
            $section->setAttribute('style', $section->getAttribute('style').';'.$css);
        }
        $xpath = new \DOMXPath($section->ownerDocument);
        foreach (['title' => ['headingColor' => 'color', 'titleSize' => 'font-size', 'titleFontFamily' => 'font-family', 'titleAlignment' => 'text-align'], 'subtitle' => ['subtitleSize' => 'font-size', 'subtitleFontFamily' => 'font-family'], 'body' => ['bodySize' => 'font-size', 'bodyFontFamily' => 'font-family', 'bodyAlignment' => 'text-align']] as $field => $properties) {
            $fieldCss = '';
            foreach ($properties as $key => $property) {
                if (! isset($style[$key]) || $style[$key] == ($baseline[$key] ?? null)) {
                    continue;
                }
                $value = $style[$key];
                if ($property === 'font-size') {
                    $value = max(8, min(120, (float) $value)).'px';
                } elseif ($property === 'font-family') {
                    $value = config('invitation-builder.font_families.'.$value.'.stack', '');
                } elseif ($property === 'color' && ! preg_match('/^(#[\da-f]{3,8}|rgba?\([\d., %]+\))$/i', $value)) {
                    continue;
                } elseif ($property === 'text-align' && ! in_array($value, ['left', 'center', 'right', 'justify'], true)) {
                    continue;
                }
                if ($value !== '') {
                    $fieldCss .= $property.':'.$value.'!important;';
                }
            }
            if ($fieldCss !== '') {
                foreach ($xpath->query('.//*[@data-inline-field="'.$field.'"]', $section) as $node) {
                    $node->setAttribute('style', $node->getAttribute('style').';'.$fieldCss);
                }
            }
        }
    }

    public static function fromBlocks(array $blocks): ?array
    {
        foreach ($blocks as $block) {
            $id = (int) ($block['style']['sourceTemplate'] ?? 0);
            if ($id > 0) {
                return self::document(['slug' => ($block['style']['sourceProvider'] ?? 'indoinvite').'-'.$id]);
            }
        }

        return null;
    }

    public static function personalize(array $document, array $data): array
    {
        if (($document['provider'] ?? '') === 'ourwedding') {
            return OurWeddingSource::personalize($document, $data);
        }
        $wedding = $data['wedding'];
        if (array_key_exists('blocks', $data)) {
            $visibleTypes = array_map(static fn ($block) => $block['type'] ?? $block['block_type'] ?? '', array_filter($data['blocks'], static fn ($block) => $block['visible'] ?? $block['is_visible'] ?? true));
            if (! in_array('gifts', $visibleTypes, true)) {
                $data['gifts'] = [];
            }
        }
        $kind = $document['event_type'] ?? $wedding['invitation_type'] ?? 'wedding';
        $cover = safe_public_url((string) ($wedding['cover_photo'] ?? ''), true) ?: fallback_cover(in_array($kind, ['khitanan', 'aqiqah'], true) ? 'aqiqah' : 'wedding');
        foreach ($document['demo_photos'] ?? [] as $photo) {
            $document['body'] = str_replace($photo, e($cover), $document['body']);
            $document['head'] = str_replace($photo, e($cover), $document['head']);
        }
        if (($document['provider'] ?? '') === 'akaddigitech') {
            $backgrounds = '';
            $scope = '.elementor-'.(int) ($document['source_id'] ?? 0).' ';
            $image = str_replace(['\\', '"', '<', "\r", "\n"], ['\\\\', '\\"', '\\3c ', '', ''], $cover);
            foreach ($document['demo_backgrounds'] ?? [] as $background) {
                $selector = (string) ($background['selector'] ?? '');
                if (str_starts_with($selector, $scope) && ! preg_match('/[{},<]/', $selector)) {
                    $backgrounds .= $selector.'{background-image:url("'.$image.'")!important;}';
                }
            }
            if ($backgrounds !== '') {
                $document['head'] .= '<style data-source-owner-backgrounds>'.$backgrounds.'</style>';
            }
        }
        [$dom, $xpath] = self::dom($document['body']);
        $class = static fn (string $name): string => 'contains(concat(" ",normalize-space(@class)," ")," '.$name.' ")';
        $nodes = static fn (string $name) => $xpath->query('//*['.$class($name).']');
        $replaceText = static function (string $name, string $text) use ($nodes): void {
            foreach ($nodes($name) as $node) {
                $node->textContent = $text;
            }
        };
        $sampleNames = ['Tobias Justin' => (string) ($wedding['groom_name'] ?? ''), 'Sisca Kohl' => (string) ($wedding['bride_name'] ?? ''), 'Sisca Chol' => (string) ($wedding['bride_name'] ?? ''), 'Justins' => (string) (($wedding['groom_nickname'] ?? '') ?: ($wedding['groom_name'] ?? '')), 'Justin' => (string) (($wedding['groom_nickname'] ?? '') ?: ($wedding['groom_name'] ?? '')), 'Sisca' => (string) (($wedding['bride_nickname'] ?? '') ?: ($wedding['bride_name'] ?? ''))];
        $ownerNames = [];
        foreach (['groom', 'bride'] as $role) {
            $ownerNames[$role.'_name'] = (string) ($wedding[$role.'_name'] ?? '');
            $ownerNames[$role.'_nickname'] = (string) (($wedding[$role.'_nickname'] ?? '') ?: $ownerNames[$role.'_name']);
            $ownerNames[$role.'_initial'] = mb_substr($ownerNames[$role.'_nickname'], 0, 1);
        }
        $nameOrder = ($document['couple_order'] ?? '') === 'bride-first' ? ['bride', 'groom'] : ['groom', 'bride'];
        $ownerNames['couple_names'] = implode(' & ', array_map(static fn ($role) => $ownerNames[$role.'_nickname'], $nameOrder));
        $ownerNames['initials'] = implode(' & ', array_map(static fn ($role) => $ownerNames[$role.'_initial'], $nameOrder));
        foreach ($document['sample_names'] ?? [] as $sample => $field) {
            if ($sample !== '' && array_key_exists($field, $ownerNames)) {
                $sampleNames[$sample] = $ownerNames[$field];
            }
        }
        foreach ($xpath->query('//text()') as $text) {
            $text->nodeValue = strtr($text->nodeValue, $sampleNames);
        }
        foreach (['pria' => 'groom', 'wanita' => 'bride'] as $sourceRole => $role) {
            $replaceText('nama_panggilan_'.$sourceRole.'_gr', (string) (($wedding[$role.'_nickname'] ?? '') ?: ($wedding[$role.'_name'] ?? '')));
            foreach ($nodes('data_'.$sourceRole.'_cli') as $profile) {
                $name = $xpath->query('.//h1 | .//h2 | .//h3', $profile)->item(0);
                if ($name) {
                    $name->textContent = (string) $wedding[$role.'_name'];
                }
                $parent = $xpath->query('.//*['.$class('detail-pengantin').'] | .//*[@id="'.$sourceRole.'-h3-id2"] | .//p', $profile)->item(0);
                foreach ($xpath->query('.//text()', $profile) as $text) {
                    if ($name && str_starts_with($text->getNodePath(), $name->getNodePath().'/')) {
                        continue;
                    }
                    $text->nodeValue = '';
                }
                if (! $parent) {
                    $parent = $dom->createElement('p');
                    $profile->appendChild($parent);
                }
                $parent->textContent = (string) ($wedding[$role.'_parent'] ?? '');
                foreach (iterator_to_array($xpath->query('.//a', $profile)) as $social) {
                    $social->parentNode->removeChild($social);
                }
            }
            $photo = safe_public_url((string) ($wedding[$role.'_photo'] ?? ''), true) ?: $cover;
            foreach ($nodes('foto_'.$sourceRole.'_cli') as $portrait) {
                foreach ($xpath->query('.//img', $portrait) as $img) {
                    if ($img->getAttribute('src') === $cover) {
                        $img->setAttribute('src', $photo);
                    }
                }
                foreach ($xpath->query('.//*[@style]', $portrait) as $element) {
                    $element->setAttribute('style', str_replace($cover, $photo, $element->getAttribute('style')));
                }
            }
        }
        foreach ($xpath->query('//*[@data-source-owner-field]') as $node) {
            $field = $node->getAttribute('data-source-owner-field');
            if (array_key_exists($field, $ownerNames) || in_array($field, ['bride_parent', 'groom_parent'], true)) {
                $value = (string) ($ownerNames[$field] ?? $wedding[$field] ?? '');
                if ($field === 'bride_parent' && trim($value) === '' && in_array($kind, ['khitanan', 'aqiqah'], true)) {
                    $value = invitation_profile($wedding)['secondary_name'];
                }
                $node->textContent = $value;
            }
        }
        foreach (iterator_to_array($xpath->query('//*[@data-source-demo-only]')) as $node) {
            $node->parentNode->removeChild($node);
        }
        foreach ($xpath->query('//*[@data-source-type-label]') as $node) {
            $node->textContent = invitation_type_catalog()[normalize_invitation_type($kind)]['cover_title'];
        }
        $replaceText('nama_acara_gr', (string) ($wedding['title'] ?? 'The Wedding'));
        if (in_array($kind, ['khitanan', 'aqiqah'], true)) {
            $profile = invitation_profile($wedding);
            $childName = $profile['primary_name'];
            $family = trim((string) ($wedding['bride_parent'] ?? '')) ?: $profile['secondary_name'];
            $sample = (string) ($document['demo_primary_name'] ?? '');
            if ($sample !== '') {
                $pattern = '/'.str_replace(' ', '[\\s\\x{00a0}]+', preg_quote($sample, '/')).'/u';
                foreach ($xpath->query('//text()') as $text) {
                    $text->nodeValue = preg_replace_callback($pattern, static fn () => $childName, $text->nodeValue);
                }
            }
            foreach ($nodes('ucapan_pembuka_cli') as $intro) {
                if ($family !== '' && $xpath->query('.//*[@data-source-owner-field="bride_parent"]', $intro)->length === 0) {
                    $parent = $dom->createElement('p');
                    $parent->textContent = $family;
                    $intro->appendChild($parent);
                }
            }
            foreach (['footer_text_cli', 'footer_text_gr'] as $className) {
                $replaceText($className, $family ?: $childName);
            }
        }
        foreach ($xpath->query('//*[@id="kpd"]') as $guest) {
            $guest->textContent = 'Yth. '.($data['guest']['guest_name'] ?? 'Bapak/Ibu/Saudara/i');
        }
        foreach ($xpath->query('//*[@data-source-guest]') as $guest) {
            $guest->textContent = $data['guest']['guest_name'] ?? 'Bapak/Ibu/Saudara/i';
        }
        // Calendar, location and date information must come from this invitation.
        $eventCards = iterator_to_array($nodes('data_acara_cli'));
        $prototype = $eventCards[0] ?? null;
        if ($prototype) {
            foreach ($data['events'] ?? [] as $index => $event) {
                $card = ($eventCards[$index] ?? $prototype)->cloneNode(true);
                foreach (['title' => (string) ($event['title'] ?? ucfirst($event['event_type'] ?? 'Acara')), 'time' => (string) ($event['event_time'] ?? ''), 'location' => trim(($event['venue'] ?? '').' '.($event['address'] ?? ''))] as $field => $value) {
                    $targets = $xpath->query('.//*[@data-source-event-field="'.$field.'"]', $card);
                    if ($targets->length === 0) {
                        $target = $dom->createElement('p');
                        $target->setAttribute('data-source-event-field', $field);
                        $card->appendChild($target);
                        $target->textContent = $value;
                    }
                    foreach ($targets as $target) {
                        $target->textContent = $value;
                    }
                }
                $date = Carbon::parse($event['event_date'])->locale('id');
                $dateParts = ['day' => $date->format('d'), 'month' => $date->translatedFormat('F'), 'year' => $date->format('Y'), 'weekday' => $date->translatedFormat('l'), 'full' => $date->translatedFormat('l, d F Y'), 'numeric' => $date->format('d.m.Y')];
                $dates = $xpath->query('.//*[@data-source-event-date]', $card);
                if ($dates->length === 0) {
                    $target = $dom->createElement('p');
                    $target->textContent = $dateParts['full'];
                    $card->appendChild($target);
                }
                foreach ($dates as $target) {
                    $target->textContent = $dateParts[$target->getAttribute('data-source-event-date')] ?? $dateParts['full'];
                }
                foreach ($xpath->query('.//a', $card) as $map) {
                    $url = safe_public_url((string) ($event['maps_url'] ?? $event['map_url'] ?? ''), true);
                    if ($url) {
                        $map->setAttribute('href', $url);
                    } else {
                        $map->parentNode->removeChild($map);
                    }
                }
                $prototype->parentNode->insertBefore($card, $prototype);
            }
            foreach ($eventCards as $card) {
                $card->parentNode->removeChild($card);
            }
        }
        $firstEvent = $data['events'][0] ?? null;
        $document['countdown'] = $firstEvent ? InvitationWorkspace::eventStart($firstEvent)->toIso8601String() : '';
        foreach (iterator_to_array($xpath->query('//a[@data-source-calendar]')) as $calendar) {
            if (! $firstEvent) {
                $calendar->parentNode->removeChild($calendar);

                continue;
            }
            $start = InvitationWorkspace::eventStart($firstEvent)->utc();
            $calendar->setAttribute('href', 'https://calendar.google.com/calendar/render?'.http_build_query([
                'action' => 'TEMPLATE',
                'text' => (string) ($wedding['title'] ?? ''),
                'dates' => $start->format('Ymd\THis\Z').'/'.$start->copy()->addHour()->format('Ymd\THis\Z'),
                'location' => trim(($firstEvent['venue'] ?? '').' '.($firstEvent['address'] ?? '')),
            ], '', '&', PHP_QUERY_RFC3986));
        }
        if ($firstEvent) {
            $date = Carbon::parse($firstEvent['event_date'])->locale('id');
            $parts = ['day' => $date->format('d'), 'month' => $date->translatedFormat('F'), 'year' => $date->format('Y'), 'weekday' => $date->translatedFormat('l'), 'full' => $date->translatedFormat('l, d F Y'), 'numeric' => $date->format('d.m.Y')];
            foreach ($xpath->query('//*[@data-source-event-date]') as $target) {
                if ($xpath->query('ancestor::*['.$class('data_acara_cli').']', $target)->length) {
                    continue;
                }
                $target->textContent = $parts[$target->getAttribute('data-source-event-date')] ?? $parts['full'];
            }
        } else {
            foreach ($xpath->query('//*[@data-source-event-date]') as $target) {
                $target->textContent = '';
            }
        }
        foreach (['story', 'schedule'] as $type) {
            foreach ($xpath->query('//*[@data-source-region="'.$type.'"]') as $section) {
                if ($xpath->query('.//*[@data-source-owner-body]', $section)->length || $xpath->query('//*[@data-source-detail-body="'.$type.'" and @data-source-owner-body]')->length) {
                    continue;
                }
                $body = self::bodyRegion($dom, $xpath, $section, $type);
                $body->textContent = '';
            }
        }
        foreach (['pengumuman_cli', 'embed_map_cli'] as $name) {
            foreach (iterator_to_array($nodes($name)) as $node) {
                if ($name === 'pengumuman_cli' && $node->hasAttribute('data-source-owner-field')) {
                    continue;
                }
                $node->parentNode->removeChild($node);
            }
        }
        $galleryPopup = $xpath->query('//*[@data-source-detail-body="gallery"]')->item(0);
        $galleryRegions = $galleryPopup ? [$galleryPopup] : $nodes('galery_cli');
        if (($document['provider'] ?? '') === 'akaddigitech' && ! $galleryPopup) {
            $galleryRegions = $xpath->query('//*[@data-source-kind="gallery" or @data-source-region="gallery"]');
        }
        foreach ($galleryRegions as $gallery) {
            while ($gallery->firstChild) {
                $gallery->removeChild($gallery->firstChild);
            }
            foreach ($data['gallery'] ?? [] as $item) {
                $src = safe_public_url((string) ($item['image_url'] ?? $item['src'] ?? ''), true);
                if (! $src) {
                    continue;
                }
                $img = $dom->createElement('img');
                $img->setAttribute('src', $src);
                $img->setAttribute('alt', (string) ($item['caption'] ?? ''));
                $img->setAttribute('loading', 'lazy');
                $img->setAttribute('style', 'width:48%;height:220px;object-fit:cover;margin:1%;border-radius:6px');
                $gallery->appendChild($img);
            }
        }
        $giftPopup = $xpath->query('//*[@data-source-detail-body="gifts"]')->item(0);
        $giftRegions = $giftPopup ? [$giftPopup] : $nodes('titip_hadiah_cli');
        if (($document['provider'] ?? '') === 'akaddigitech') {
            $giftRegions = $xpath->query($giftPopup ? '//*[@data-source-detail-body="gifts"]' : '//*[@data-source-kind="gifts" or @data-source-region="gifts"]');
        }
        foreach ($giftRegions as $giftRegion) {
            while ($giftRegion->firstChild) {
                $giftRegion->removeChild($giftRegion->firstChild);
            }
            foreach ($data['gifts'] ?? [] as $gift) {
                $card = $dom->createElement('article');
                $card->setAttribute('class', 'rek_each_soft_white');
                foreach (['bank_name' => 'h3', 'account_number' => 'p', 'account_name' => 'p', 'delivery_address' => 'p'] as $key => $tag) {
                    if (empty($gift[$key]) || $gift[$key] === '-') {
                        continue;
                    }
                    $element = $dom->createElement($tag);
                    $element->textContent = $gift[$key];
                    $element->setAttribute('class', $key === 'account_number' ? 'rek_norek' : '');
                    $card->appendChild($element);
                }
                if (! empty($gift['account_number']) && $gift['account_number'] !== '-') {
                    $button = $dom->createElement('button', 'Salin Nomor');
                    $button->setAttribute('type', 'button');
                    $button->setAttribute('data-source-copy', '');
                    $card->appendChild($button);
                }
                $giftRegion->appendChild($card);
            }
        }
        // All demo forms, including sample gift confirmations, are replaced with local forms.
        foreach (iterator_to_array($xpath->query('//form')) as $form) {
            $form->parentNode->removeChild($form);
        }
        $rsvp = $xpath->query('//*[@data-source-detail-body="rsvp"]')->item(0) ?? $nodes('kehadiran_cli')->item(0);
        $rsvpRegions = $rsvp ? [$rsvp] : [];
        if (($document['provider'] ?? '') === 'akaddigitech') {
            $rsvpRegions = $xpath->query('//*[@data-source-kind="rsvp" or @data-source-region="rsvp"]');
        }
        foreach ($rsvpRegions as $rsvp) {
            $html = view('shared.source-invitation-forms', $data)->render();
            [$forms] = self::dom('<div>'.$html.'</div>');
            foreach (iterator_to_array($forms->documentElement->childNodes) as $child) {
                $rsvp->appendChild($dom->importNode($child, true));
            }
        }
        foreach ($xpath->query('//audio') as $audio) {
            while ($audio->firstChild) {
                $audio->removeChild($audio->firstChild);
            }
            $music = InvitationWorkspace::musicUrl($wedding, $document, !empty($data['runtimeCaps']['music']));
            if ($music) {
                $audio->setAttribute('src', $music);
            } else {
                $audio->removeAttribute('src');
            }
        }
        $document['body'] = preg_replace('/<\?xml[^>]*>/', '', $dom->saveHTML());
        $document['title'] = (string) $wedding['title'];
        $document['personalized'] = true;

        return $document;
    }

    public static function document(array $template): ?array
    {
        if (preg_match('/\Aadat-([1-9][0-9]*)\z/', (string) ($template['slug'] ?? ''), $adat)) {
            return AdatTemplateCatalog::document((int) $adat[1]);
        }
        if (! preg_match('/\A(indoinvite|akaddigitech|ourwedding)-([1-9][0-9]*)\z/', (string) ($template['slug'] ?? ''), $match)) {
            return null;
        }
        $path = resource_path('catalog/'.$match[1].'/previews/'.$match[2].'.json');
        if (! is_file($path)) {
            return null;
        }

        $document = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (! str_contains($document['body'], 'data-bg=')) {
            return $document;
        }
        $assets = json_decode(file_get_contents(resource_path('catalog/indoinvite/previews/assets.json')), true, flags: JSON_THROW_ON_ERROR);
        [$dom, $xpath] = self::dom($document['body']);
        foreach ($xpath->query('//*[@data-bg]') as $node) {
            $original = $node->getAttribute('data-bg');
            $local = isset($assets[$original]) ? '/'.$assets[$original]['path'] : $original;
            if (! preg_match('~^/assets/templates/indoinvite/[a-f0-9]+\.[a-z0-9]+$~', $local) || ! is_file(public_path(ltrim($local, '/')))) {
                continue;
            }
            $node->setAttribute('data-bg', $local);
            $node->setAttribute('style', rtrim($node->getAttribute('style'), ';').';background-image:url("'.$local.'")');
            if (preg_match('~/upload/(?!media/|produk/)~', $original)) {
                $document['demo_photos'][] = $local;
            }
        }
        $document['demo_photos'] = array_values(array_unique($document['demo_photos'] ?? []));
        $document['body'] = preg_replace('/<\?xml[^>]*>/', '', $dom->saveHTML());

        return $document;
    }
}
