<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

final class InvitationSections
{
    public static function gallery(array $images, string $eventType = 'wedding', bool $isBuilder = false, array $mediaContext = []): string
    {
        if (! $images) {
            return '';
        }
        $images = array_values($images);
        $hasCustomerPhoto = count(array_filter($images, static fn (array $image): bool => InvitationIllustrations::isCustomerPhoto((string) ($image['image_url'] ?? $image['src'] ?? '')))) > 0;
        if (! empty($mediaContext['preview']) && ! $hasCustomerPhoto) {
            $images = array_slice(array_pad($images, 6, ['caption' => '']), 0, 6);
        }
        $images = InvitationIllustrations::media($images, $eventType, $mediaContext);

        return view('shared.invitation-gallery', compact('images', 'isBuilder'))->render();
    }

    public static function storyItems(string $body): array
    {
        $items = [];
        foreach (preg_split('/\R/u', $body) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 3));
            if (count($parts) === 3 && self::isDate($parts[0])) {
                [$date, $title, $description] = $parts;
            } elseif (count($parts) >= 2) {
                [$title, $description] = array_map('trim', explode('|', $line, 2));
                $date = '';
            } else {
                $date = $title = '';
                $description = $parts[0];
            }
            $items[] = compact('date', 'title', 'description');
        }

        return $items;
    }

    public static function story(string $body, string $eventType = 'wedding', array $mediaContext = []): string
    {
        $items = self::storyItems($body);

        return $items ? view('shared.invitation-story', compact('items', 'eventType', 'mediaContext'))->render() : '';
    }

    public static function narrativeStyle(array $mediaContext): array
    {
        $themes = ['garden', 'heritage', 'coastal', 'noir', 'burgundy', 'modern', 'aqiqah', 'khitanan'];
        $theme = in_array($mediaContext['pack'] ?? '', $themes, true) ? $mediaContext['pack'] : 'garden';
        $variants = ['arch', 'journal', 'framed'];
        $variant = $mediaContext['narrative_variant'] ?? $variants[array_search($theme, $themes, true) % 3];

        return ['theme' => $theme, 'variant' => in_array($variant, $variants, true) ? $variant : 'arch'];
    }

    public static function source(array $document, bool $isBuilder = false): array
    {
        $eventType = $document['event_type'] ?? 'wedding';
        $mediaContext = InvitationThemeMedia::forDocument($document);
        $document['body'] = InvitationIllustrations::replace($document['body'], $document['demo_photos'] ?? [], $eventType, $mediaContext);
        $document['head'] = InvitationIllustrations::replace($document['head'] ?? '', $document['demo_photos'] ?? [], $eventType, $mediaContext);
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$document['body']);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);
        $photos = self::photoSources($xpath, $document['demo_photos'] ?? []);
        $aliases = InvitationIllustrations::aliases($photos, $eventType, $mediaContext);
        foreach (iterator_to_array($xpath->query('//@*')) as $attribute) {
            $attribute->ownerElement->setAttribute($attribute->name, strtr($attribute->value, $aliases));
        }
        $document['head'] = InvitationIllustrations::replace($document['head'], $photos, $eventType, $mediaContext);
        $document['head'] = InvitationIllustrations::stylesheets($document['head'], $photos, $eventType, $mediaContext);
        $portraits = '//*[@data-ow-photo or contains(concat(" ",normalize-space(@class)," ")," foto_cli ") or contains(concat(" ",normalize-space(@class)," ")," data_foto_cli ")]';
        foreach ($xpath->query($portraits) as $portrait) {
            $role = $portrait->getAttribute('data-ow-photo') ?: 'cover';
            $url = InvitationIllustrations::url($role, $eventType, 0, $mediaContext);
            foreach ($xpath->query('descendant-or-self::img', $portrait) as $image) {
                self::photo($image, $url);
            }
        }
        foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," ow-legacy ")]//*[@id="galleries"]') as $region) {
            foreach (iterator_to_array($xpath->query('.//*[@id="sync2"]', $region)) as $thumbnails) {
                $thumbnails->parentNode?->removeChild($thumbnails);
            }
            $visibleGallery = $xpath->query('.//*[@id="owl-slider" or contains(concat(" ",normalize-space(@class)," ")," grid-masonry ")]', $region)->item(0);
            if (! $visibleGallery) {
                continue;
            }
            $visibleGallery->setAttribute('data-ow-gallery', '');
            foreach (iterator_to_array($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," show-image-wrapper ")]', $region)) as $oldViewer) {
                $oldViewer->parentNode?->removeChild($oldViewer);
            }
        }
        $galleries = $xpath->query('//*[@data-ow-gallery or @data-source-detail-body="gallery" or contains(concat(" ",normalize-space(@class)," ")," galery_cli ") or @data-source-kind="gallery" or @data-source-region="gallery"]');
        $handled = [];
        foreach (iterator_to_array($galleries) as $gallery) {
            if (! $gallery->parentNode) {
                continue;
            }
            $nested = $xpath->query('.//*[@data-ow-gallery or @data-source-detail-body="gallery" or contains(concat(" ",normalize-space(@class)," ")," galery_cli ")]', $gallery);
            if ($nested->length) {
                continue;
            }
            $images = [];
            foreach ($xpath->query('.//img | .//*[@data-bg or @data-img or @data-foto-asli or (@style and contains(@style,"url("))]', $gallery) as $image) {
                $src = $image->getAttribute('data-bg') ?: $image->getAttribute('data-img') ?: $image->getAttribute('data-src') ?: $image->getAttribute('data-foto-asli') ?: $image->getAttribute('src');
                if ($src === '' && preg_match('/url\(\s*["\']?(.*?)["\']?\s*\)/i', $image->getAttribute('style'), $match)) {
                    $src = trim($match[1], '"\' ');
                }
                if ($src === '' || self::decoration($image)) {
                    continue;
                }
                if (! self::isPhotoUrl($src)) {
                    continue;
                }
                $caption = $image->getAttribute('alt');
                if (preg_match('/swipe|close|tutup/i', $caption)) {
                    $caption = '';
                }
                $images[] = ['image_url' => $src, 'caption' => $caption];
            }
            if (! $images || isset($handled[$gallery->getNodePath()])) {
                continue;
            }
            $handled[$gallery->getNodePath()] = true;
            $heading = $xpath->query('.//*[self::h1 or self::h2 or self::h3 or self::h4]', $gallery)->item(0);
            $headingCopy = $heading && ! $heading->parentNode->isSameNode($gallery) ? $heading->cloneNode(true) : null;
            foreach (iterator_to_array($gallery->childNodes) as $child) {
                if ($child instanceof DOMElement && preg_match('/^h[1-6]$/i', $child->tagName)) {
                    continue;
                }
                $gallery->removeChild($child);
            }
            $gallery->setAttribute('data-invitation-gallery-host', '');
            if ($headingCopy) {
                $gallery->appendChild($headingCopy);
            }
            self::append($dom, $gallery, self::gallery($images, $eventType, $isBuilder, $mediaContext));
        }
        if (isset($document['source_id'])) {
            $mediaContext['narrative_variant'] = ['arch', 'journal', 'framed'][abs((int) $document['source_id']) % 3];
        }
        foreach ($xpath->query('//*[@data-source-owner-body and (ancestor::*[@data-source-region="story"] or @data-source-detail-body="story")]') as $body) {
            $text = trim($body->textContent);
            if ($text === '' || $xpath->query('.//*[@data-invitation-story]', $body)->length) {
                continue;
            }
            self::clear($body);
            self::append($dom, $body, self::story($text, $eventType, $mediaContext));
        }
        if (! $isBuilder) {
            self::sourceStories($dom, $xpath, $eventType, $mediaContext);
        }
        self::sourceAgenda($dom, $xpath);
        $narrativeStyle = self::narrativeStyle($mediaContext);
        foreach ($xpath->query('//*[@data-invitation-agenda-host or ((@data-source-region="story" or @data-source-kind="story" or contains(concat(" ",normalize-space(@class)," ")," story_cli ")) and .//*[@data-invitation-story]) ]') as $region) {
            $region->setAttribute('data-invitation-narrative', $region->hasAttribute('data-invitation-agenda-host') ? 'agenda' : 'story');
            foreach ($narrativeStyle as $key => $value) {
                $region->setAttribute('data-narrative-'.$key, $value);
            }
        }
        InvitationMediaLayout::apply($dom);
        $document['body'] = implode('', array_map(fn ($node) => $dom->saveHTML($node), iterator_to_array($dom->getElementsByTagName('body')->item(0)->childNodes)));
        $document['head'] .= '<link rel="stylesheet" href="'.e(base_url('assets/css/invitation-sections.css?v=3')).'">';
        $document['vendor_scripts'] = array_values(array_unique([...($document['vendor_scripts'] ?? []), base_url('assets/js/invitation-sections.js?v=1')]));

        return $document;
    }

    public static function photoSources(DOMXPath $xpath, array $known = []): array
    {
        $regions = $xpath->query('//*[@data-ow-photo or @data-ow-gallery or @data-source-kind="gallery" or @data-source-region="gallery" or contains(concat(" ",normalize-space(@class)," ")," galery_cli ") or contains(concat(" ",normalize-space(@class)," ")," foto_cli ") or contains(concat(" ",normalize-space(@class)," ")," data_foto_cli ") or contains(concat(" ",normalize-space(@class)," ")," cover-background ") or contains(concat(" ",normalize-space(@class)," ")," image-separator-background ")]');
        foreach ($regions as $region) {
            if ($xpath->query('.//*[@data-ow-gallery or @data-source-kind="gallery" or @data-source-region="gallery" or contains(concat(" ",normalize-space(@class)," ")," galery_cli ")]', $region)->length) {
                continue;
            }
            foreach ($xpath->query('descendant-or-self::*[@src or @data-bg or @data-img or @data-src or @data-foto-asli or @style]', $region) as $image) {
                if (self::decoration($image)) {
                    continue;
                }
                foreach (['src', 'data-bg', 'data-img', 'data-src', 'data-foto-asli'] as $attribute) {
                    $url = $image->getAttribute($attribute);
                    if (self::isPhotoUrl($url)) {
                        $known[] = $url;
                    }
                }
                preg_match_all('/url\(\s*["\']?(.*?)["\']?\s*\)/i', $image->getAttribute('style'), $matches);
                foreach ($matches[1] as $url) {
                    $url = trim($url, '"\' ');
                    if (self::isPhotoUrl($url)) {
                        $known[] = $url;
                    }
                }
            }
        }

        return array_values(array_unique($known));
    }

    private static function isPhotoUrl(string $url): bool
    {
        return $url !== '' && ! preg_match('~^(?:#|data:|about:|javascript:)~i', $url) && ! preg_match('/\.svg(?:[?#]|$)/i', $url);
    }

    private static function sourceStories(DOMDocument $dom, DOMXPath $xpath, string $eventType, array $mediaContext): void
    {
        $regions = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," story_cli ") or @data-source-kind="story" or @data-source-region="story"]');
        foreach ($regions as $region) {
            if ($xpath->query('.//*[@data-invitation-story]', $region)->length) {
                continue;
            }
            $cards = iterator_to_array($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," story-card ")]', $region));
            if (! $cards) {
                continue;
            }
            $items = [];
            foreach ($cards as $card) {
                $title = trim($xpath->query('.//*[self::h1 or self::h2 or self::h3 or self::h4]', $card)->item(0)?->textContent ?? '');
                $date = '';
                $paragraphs = [];
                foreach ($xpath->query('.//p', $card) as $paragraph) {
                    $text = trim($paragraph->textContent);
                    if ($text === '') {
                        continue;
                    }
                    if ($date === '' && self::isDate($text)) {
                        $date = $text;
                    } else {
                        $paragraphs[] = $text;
                    }
                }
                $description = implode("\n\n", $paragraphs);
                $imageUrl = '';
                foreach ($xpath->query('.//img', $card) as $image) {
                    $candidate = safe_public_url($image->getAttribute('src'), true);
                    if ($candidate !== '' && InvitationIllustrations::isCustomerPhoto($candidate)) {
                        $imageUrl = $candidate;
                        break;
                    }
                }
                $items[] = compact('date', 'title', 'description', 'imageUrl');
            }
            $holder = $dom->createElement('div');
            self::append($dom, $holder, view('shared.invitation-story', compact('items', 'eventType', 'mediaContext'))->render());
            $first = $cards[0];
            while ($holder->firstChild) {
                $first->parentNode->insertBefore($holder->firstChild, $first);
            }
            foreach ($cards as $card) {
                $card->parentNode?->removeChild($card);
            }
            $region->setAttribute('data-invitation-story-host', '');
        }
    }

    private static function sourceAgenda(DOMDocument $dom, DOMXPath $xpath): void
    {
        foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," susunan_acara_cli ") or @data-source-region="schedule" or @data-source-kind="schedule"]') as $region) {
            if ($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," susunan_acara_cli ") or @data-source-region="schedule" or @data-source-kind="schedule"]', $region)->length) {
                continue;
            }
            $ownerBody = $xpath->query('.//*[@data-source-owner-body]', $region)->item(0);
            if ($ownerBody && ! $xpath->query('.//*[@data-invitation-agenda]', $ownerBody)->length && trim($ownerBody->textContent) !== '') {
                $items = [];
                foreach (preg_split('/\R/u', trim($ownerBody->textContent)) ?: [] as $line) {
                    if (trim($line) === '') {
                        continue;
                    }
                    [$time, $title, $description] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
                    if ($title === '') {
                        $title = $time;
                        $time = '';
                    }
                    $items[] = compact('time', 'title', 'description');
                }
                self::clear($ownerBody);
                self::append($dom, $ownerBody, view('shared.invitation-agenda', compact('items'))->render());
                $region->setAttribute('data-invitation-agenda-host', '');
            }
            $rows = iterator_to_array($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," timeline-article ")]', $region));
            if (! $rows || $xpath->query('.//*[@data-invitation-agenda]', $region)->length) {
                continue;
            }
            $list = $dom->createElement('ol');
            $list->setAttribute('data-invitation-agenda', '');
            foreach ($rows as $row) {
                $parts = ['time' => [], 'copy' => []];
                foreach ($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," content-left ") or contains(concat(" ",normalize-space(@class)," ")," content-right ")]', $row) as $side) {
                    $paragraphs = iterator_to_array($xpath->query('.//p', $side));
                    $key = count($paragraphs) > 1 ? 'copy' : 'time';
                    $parts[$key] = array_merge($parts[$key], $paragraphs);
                }
                // Unknown source structures retain their original content.
                if (! $parts['copy'] || ! $parts['time']) {
                    continue 2;
                }
                $item = $dom->createElement('li');
                $card = $dom->createElement('article');
                $copy = $dom->createElement('div');
                $copy->setAttribute('class', 'invitation-agenda-copy');
                foreach ($parts as $key => $paragraphs) {
                    foreach ($paragraphs as $index => $paragraph) {
                        $node = $paragraph->cloneNode(true);
                        foreach (iterator_to_array($xpath->query('.//*[local-name()="svg" or contains(concat(" ",normalize-space(@class)," ")," article-number-left ") or contains(concat(" ",normalize-space(@class)," ")," article-number-right ")]', $node)) as $icon) {
                            $icon->parentNode?->removeChild($icon);
                        }
                        $node->removeAttribute('style');
                        $node->removeAttribute('data-aos');
                        $node->setAttribute('class', 'invitation-agenda-'.($key === 'time' ? 'time' : ($index === 0 ? 'title' : 'description')));
                        ($key === 'time' ? $card : $copy)->appendChild($node);
                    }
                }
                $card->appendChild($copy);
                $item->appendChild($card);
                $list->appendChild($item);
            }
            $heading = $xpath->query('.//*[self::h1 or self::h2 or self::h3]', $region)->item(0)?->cloneNode(true);
            if ($heading) {
                $heading->setAttribute('data-narrative-heading', '');
                $heading->removeAttribute('data-aos');
            }
            self::clear($region);
            if ($heading) {
                $region->appendChild($heading);
            }
            $region->appendChild($list);
            $region->setAttribute('data-invitation-agenda-host', '');
            $region->setAttribute('style', preg_replace('/background-image\s*:[^;]+;?/i', '', $region->getAttribute('style')));
        }
    }

    private static function isDate(string $value): bool
    {
        return (bool) preg_match('/^(?:(?:\d{1,2}[-\/.]){2}\d{2,4}|(?:19|20)\d{2}(?:[-\/.]\d{1,2}){0,2}|(?:\d{1,2}\s+)?[\p{L}.]+\s+(?:19|20)\d{2})$/u', $value);
    }

    private static function photo(DOMElement $image, string $url): void
    {
        if (self::decoration($image) || InvitationIllustrations::isCustomerPhoto($image->getAttribute('src'))) {
            return;
        }
        $image->setAttribute('src', $url);
        foreach (['srcset', 'data-srcset', 'data-img', 'data-src', 'data-foto-asli'] as $attribute) {
            $image->removeAttribute($attribute);
        }
    }

    private static function decoration(DOMElement $image): bool
    {
        $pattern = '/(?:ornament|separator|gift-qr|logo|\born\d|\bicon\b|swipe.up|close|tutup)/i';
        if (preg_match($pattern, $image->getAttribute('class'))) {
            return true;
        }
        $src = $image->getAttribute('src');
        if (InvitationIllustrations::isCustomerPhoto($src)) {
            return false;
        }

        return (bool) preg_match($pattern, $src) || str_ends_with(strtok($src, '?') ?: '', '.svg');
    }

    private static function clear(DOMElement $node): void
    {
        while ($node->firstChild) {
            $node->removeChild($node->firstChild);
        }
    }

    private static function append(DOMDocument $dom, DOMElement $parent, string $html): void
    {
        $fragment = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $fragment->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        foreach (iterator_to_array($fragment->getElementsByTagName('div')->item(0)->childNodes) as $child) {
            $parent->appendChild($dom->importNode($child, true));
        }
    }
}
