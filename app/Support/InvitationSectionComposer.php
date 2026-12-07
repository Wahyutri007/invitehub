<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Validation\ValidationException;

final class InvitationSectionComposer
{
    public static function extract(array $document, string $uid): array
    {
        [$dom, $xpath] = self::dom($document['body']);
        $selected = [];
        foreach ($xpath->query('//*[@data-block-uid]') as $node) {
            if ($node->getAttribute('data-block-uid') === $uid) {
                $node->setAttribute('data-section-root', '');
                $selected[] = $node->getNodePath();
                for ($parent = $node->parentNode; $parent instanceof \DOMElement && ! in_array($parent->tagName, ['html', 'body'], true); $parent = $parent->parentNode) {
                    if ($parent->getAttribute('data-block-uid') === $uid) {
                        continue;
                    }
                    $parent->setAttribute('data-section-shell', '');
                    $parent->setAttribute('style', $parent->getAttribute('style').';display:block!important;position:relative!important;inset:auto!important;width:100%!important;max-width:100%!important;height:auto!important;min-height:0!important;max-height:none!important;margin:0!important;padding:0!important;overflow:visible!important;opacity:1!important;visibility:visible!important;transform:none!important;float:none!important;zoom:1!important;');
                }
            }
        }
        $nodes = iterator_to_array($xpath->query('//body//*'));
        $remove = [];
        foreach ($nodes as $node) {
            $path = $node->getNodePath();
            $keep = false;
            foreach ($selected as $target) {
                if ($path === $target || str_starts_with($path.'/', $target.'/') || str_starts_with($target.'/', $path.'/')) {
                    $keep = true;
                    break;
                }
            }
            if ($keep && ! $node->hasAttribute('data-section-shell')) {
                for ($ancestor = $node; $ancestor instanceof \DOMElement; $ancestor = $ancestor->parentNode) {
                    if (in_array($ancestor->getNodePath(), $selected, true)) {
                        break;
                    }
                    if ($ancestor->hasAttribute('data-block-uid') && $ancestor->getAttribute('data-block-uid') !== $uid) {
                        $keep = false;
                        break;
                    }
                }
            }
            if (! $keep) {
                $remove[] = $node;
            }
        }
        $definitions = '';
        foreach ($remove as $node) {
            if ($node->tagName === 'style') {
                $document['head'] = ($document['head'] ?? '').$dom->saveHTML($node);
            } elseif ($node->tagName === 'defs' || ($node->tagName === 'symbol' && ! $xpath->query('ancestor::defs', $node)->length)) {
                $definitions .= $dom->saveHTML($node);
            }
        }
        foreach (array_reverse($remove) as $node) {
            $node->parentNode?->removeChild($node);
        }
        $resources = $definitions !== '' ? '<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" aria-hidden="true" style="position:absolute;overflow:hidden;pointer-events:none">'.$definitions.'</svg>' : '';
        $document['body'] = $resources.self::body($dom);

        return $document;
    }

    public static function frame(array $preset, array $block, array $context): string
    {
        $type = $block['block_type'] ?? $block['type'];
        $uid = $block['block_uid'] ?? $block['uid'];
        if ($type === 'story' && ! empty($context['isPreview']) && trim($block['content']['body'] ?? '') === '') {
            $block['content']['body'] = default_wedding_blocks()['story']['content']['body'];
        }
        $document = $preset['slug'] !== '' ? SourceTemplatePreview::document(['slug' => $preset['slug']]) : null;
        $mediaContext = $document ? InvitationThemeMedia::forDocument($document) : [];
        if ($mediaContext !== []) {
            $mediaContext['preview'] = false;
        }
        foreach (['cover_photo', 'bride_photo', 'groom_photo', 'social_image'] as $field) {
            $context['wedding'][$field] = InvitationDocumentAssets::rebase((string) ($context['wedding'][$field] ?? ''));
        }
        foreach ($context['gallery'] ?? [] as $index => $image) {
            $context['gallery'][$index]['image_url'] = InvitationDocumentAssets::rebase((string) ($image['image_url'] ?? ''));
        }
        $context['wedding'] = InvitationIllustrations::wedding($context['wedding'], $mediaContext);
        $context['gallery'] = InvitationIllustrations::media($context['gallery'] ?? [], $context['wedding']['invitation_type'] ?? 'wedding', $mediaContext);
        $defaults = $document ? SourceTemplatePreview::defaults($document) : [];
        if (! isset($defaults[$type])) {
            $document = null;
        }
        if ($document) {
            $sourceBlocks = [];
            foreach ($defaults as $kind => $content) {
                $sourceBlocks[] = ['uid' => $kind === $type ? $uid : 'frame-'.$kind, 'type' => $kind, 'visible' => true, 'content' => $content, 'style' => []];
            }
            $baselineDocument = SourceTemplatePreview::fromBlocks([$block]);
            $baseline = $baselineDocument ? (SourceTemplatePreview::defaults($baselineDocument)[$type] ?? []) : [];
            foreach ($sourceBlocks as &$sourceBlock) {
                if ($sourceBlock['type'] !== $type) {
                    continue;
                }
                foreach ($block['content'] ?? [] as $field => $value) {
                    if (! array_key_exists($field, $baseline) || $baseline[$field] !== $value) {
                        $sourceBlock['content'][$field] = $value;
                    }
                }
            }
            unset($sourceBlock);
            $document = SourceTemplatePreview::compose($document, $sourceBlocks);
            $document = SourceTemplatePreview::personalize($document, $context + ['blocks' => $sourceBlocks]);
            if ($type === 'rsvp' && ($document['provider'] ?? '') === 'ourwedding') {
                [$formDom, $formPath] = self::dom($document['body']);
                $widget = $formPath->query('//*[@data-ow-local-forms and @data-type="rsvp"]')->item(0);
                if ($widget) {
                    foreach ($formPath->query('//*[@data-block-uid]') as $region) {
                        if ($region->getAttribute('data-block-uid') === $uid) {
                            $region->removeAttribute('data-block-uid');
                        }
                    }
                    $widget->setAttribute('data-block-uid', $uid);
                    $heading = $formPath->query('.//*[self::h1 or self::h2 or self::h3]', $widget)->item(0);
                    $button = $formPath->query('.//button[@type="submit"]', $widget)->item(0);
                    if ($heading && ! empty($block['content']['title'])) {
                        $heading->textContent = $block['content']['title'];
                    }
                    if ($button && ! empty($block['content']['button_label'])) {
                        $button->textContent = $block['content']['button_label'];
                    }
                    $document['body'] = self::body($formDom);
                }
            }
            $document = self::extract($document, $uid);
            $hasOwnerFacts = true;
            if ($type === 'events') {
                $text = html_entity_decode(strip_tags($document['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                foreach ($context['events'] ?? [] as $event) {
                    foreach (['title', 'venue', 'address'] as $field) {
                        if (! empty($event[$field]) && ! str_contains($text, $event[$field])) {
                            $hasOwnerFacts = false;
                        }
                    }
                }
            }
            $document = $hasOwnerFacts && str_contains($document['body'], 'data-section-root') ? InvitationSections::source($document) : null;
        }
        if (! $document) {
            if (! empty($preset['block']['style']['backgroundImage']) && (float) ($preset['block']['style']['overlay'] ?? 0) > 0) {
                $preset['block']['style']['backgroundImage'] = $context['wedding']['cover_photo'];
            }
            $document = ['head' => '', 'body_class' => '', 'provider' => '', 'body' => view('shared.invitation-component', compact('preset', 'block', 'context', 'type'))->render()];
        }

        $document = InvitationDocumentAssets::localize($document);

        return view('shared.invitation-section-document', compact('document', 'block', 'context', 'type', 'uid'))->render();
    }

    public static function embed(array $preset, array $block, array $context): string
    {
        $html = self::frame($preset, $block, $context);
        $uid = $block['block_uid'] ?? $block['uid'];
        $label = default_wedding_blocks()[$block['block_type'] ?? $block['type']]['label'];
        $cover = ($block['block_type'] ?? $block['type']) === 'cover';

        return view('shared.invitation-section-embed', compact('html', 'uid', 'label', 'cover'))->render();
    }

    public static function apply(array $document, array $blocks, array $context): array
    {
        if (! array_filter($blocks, static fn ($block) => isset($block['style']['sectionPreset']) || isset($block['style']['sectionAnimation']))) {
            return $document;
        }
        [$dom, $xpath] = self::dom($document['body']);
        $catalog = null;
        foreach ($blocks as $block) {
            $uid = $block['block_uid'] ?? $block['uid'];
            $nodes = [];
            foreach ($xpath->query('//*[@data-block-uid]') as $node) {
                if ($node->getAttribute('data-block-uid') === $uid) {
                    $nodes[] = $node;
                }
            }
            foreach ($nodes as $node) {
                if (isset($block['style']['sectionAnimation'])) {
                    $node->setAttribute('data-section-animation', $block['style']['sectionAnimation']);
                    $node->setAttribute('data-section-duration', (string) ($block['style']['sectionAnimationDuration'] ?? 1));
                }
            }
            if (! $nodes || empty($block['style']['sectionPreset'])) {
                continue;
            }
            $catalog ??= InvitationSectionCatalog::load();
            try {
                $preset = $catalog->resolve($block['style']['sectionPreset']);
            } catch (ValidationException) {
                continue;
            }
            $first = $nodes[0];
            while ($first->firstChild) {
                $first->removeChild($first->firstChild);
            }
            $first->setAttribute('class', $first->getAttribute('class').' invitation-section-slot');
            $fragment = $dom->createDocumentFragment();
            $local = new DOMDocument;
            @$local->loadHTML('<?xml encoding="UTF-8"><div>'.self::embed($preset, $block, $context).'</div>');
            foreach (iterator_to_array($local->getElementsByTagName('div')->item(0)->childNodes) as $child) {
                $fragment->appendChild($dom->importNode($child, true));
            }
            $first->appendChild($fragment);
            foreach (array_slice($nodes, 1) as $other) {
                $other->parentNode?->removeChild($other);
            }
        }
        $document['body'] = self::body($dom);

        return $document;
    }

    public static function attributes(array $block): string
    {
        $metadata = InvitationSectionEditor::metadata($block['style'] ?? []);

        return isset($metadata['sectionAnimation']) ? ' data-section-animation="'.e($metadata['sectionAnimation']).'" data-section-duration="'.e($metadata['sectionAnimationDuration']).'"' : '';
    }

    private static function dom(string $html): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return [$dom, new DOMXPath($dom)];
    }

    private static function body(DOMDocument $dom): string
    {
        return implode('', array_map(static fn ($node) => $dom->saveHTML($node), iterator_to_array($dom->getElementsByTagName('body')->item(0)->childNodes)));
    }
}
