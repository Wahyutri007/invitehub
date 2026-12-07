<?php

// Bind source-specific legacy labels and keep the captured event cards independent.
$root = dirname(__DIR__);
$manifest = json_decode(file_get_contents($root.'/docs/references/ourwedding-batch002-2026-12-03.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($manifest['templates'] as $entry) {
    $file = $root.'/resources/catalog/ourwedding/previews/'.$entry['source_id'].'.json';
    if (! is_file($file)) {
        throw new RuntimeException('Missing '.$entry['name']);
    }
    $source = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.$source['body']);
    $xpath = new DOMXPath($dom);
    foreach (iterator_to_array($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," pw ")]')) as $sourcePalette) {
        $sourcePalette->parentNode->removeChild($sourcePalette);
    }
    if (! empty($source['legacy'])) {
        foreach ($xpath->query('//*[@id="coupleProfile"]//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::p] | //*[contains(@class,"text-overlay")]//h1') as $node) {
            if ($node->hasAttribute('data-ow-text') || $node->hasAttribute('data-ow-demo-only')) {
                continue;
            }
            $text = trim(preg_replace('/\s+/u', ' ', $node->textContent));
            $token = match (true) {
                (bool) preg_match('/^(Mary|Adinda)$/iu', $text) => '{{nama_panggilan_wanita}}',
                (bool) preg_match('/^(Presets|John)$/iu', $text) => '{{nama_panggilan_pria}}',
                (bool) preg_match('/^Adinda Mawaria/iu', $text) => '{{nama_wanita}}',
                (bool) preg_match('/^John Doe/iu', $text) => '{{nama_pria}}',
                (bool) preg_match('/^(Mary|Adinda).*(&|dan).*?(Presets|John)$/iu', $text) => '{{nama_panggilan_wanita}} & {{nama_panggilan_pria}}',
                default => null,
            };
            if ($token) {
                $node->setAttribute('data-ow-text', $token);
            }
        }
        foreach ($xpath->query('//*[@id="story"]/*[not(self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6) and not(@data-source-detail-body)]') as $node) {
            $node->setAttribute('data-ow-demo-only', '');
        }
        $story = $xpath->query('//*[@id="story"]')->item(0);
        if ($story && ! $xpath->query('.//*[@data-source-detail-body]', $story)->length) {
            $body = $dom->createElement('div');
            $body->setAttribute('data-source-detail-body', 'story');
            $story->appendChild($body);
        }
    } else {
        foreach ($xpath->query('//*[@data-ow-event-slot]') as $node) {
            $node->removeAttribute('data-ow-event-slot');
        }
        $titles = iterator_to_array($xpath->query('//*[@data-ow-text and contains(@data-ow-text,"title_schedule")]'));
        foreach ($titles as $title) {
            if (! preg_match('/rd\.(\d+)\./', $title->getAttribute('data-ow-text'), $match)) {
                continue;
            }
            $index = $match[1];
            $fields = [];
            foreach ($xpath->query('//*[@data-ow-text or @data-ow-href]') as $field) {
                if (str_contains($field->getAttribute('data-ow-text').$field->getAttribute('data-ow-href'), '{{rd.'.$index.'.')) {
                    $fields[] = $field;
                }
            }
            $card = $title;
            foreach ($fields as $field) {
                while ($card instanceof DOMElement && ! $card->isSameNode($field) && ! $xpath->query('.//*', $card)->length) {
                    $card = $card->parentNode;
                }
                while ($card instanceof DOMElement) {
                    for ($parent = $field; $parent && ! $parent->isSameNode($card); $parent = $parent->parentNode) {
                    }
                    if ($parent) {
                        break;
                    }
                    $card = $card->parentNode;
                }
            }
            $foreign = false;
            foreach ($xpath->query('.//*[@data-ow-text]', $card) as $field) {
                preg_match_all('/rd\.(\d+)\./', $field->getAttribute('data-ow-text'), $matches);
                if (array_diff($matches[1], [$index])) {
                    $foreign = true;
                }
            }
            if ($foreign) {
                $wrapper = $dom->createElement('div');
                $wrapper->setAttribute('style', 'display:contents');
                foreach (iterator_to_array($card->childNodes) as $child) {
                    if (! $child instanceof DOMElement) {
                        continue;
                    }
                    $owned = false;
                    foreach ([$child, ...iterator_to_array($xpath->query('.//*[@data-ow-text or @data-ow-href]', $child))] as $field) {
                        if (str_contains($field->getAttribute('data-ow-text').$field->getAttribute('data-ow-href'), '{{rd.'.$index.'.')) {
                            $owned = true;
                        }
                    }
                    if (! $owned) {
                        continue;
                    }
                    if (! $wrapper->parentNode) {
                        $card->insertBefore($wrapper, $child);
                    }
                    $wrapper->appendChild($child);
                }
                $card = $wrapper;
            }
            while ($card->parentNode instanceof DOMElement && ! $card->parentNode->hasAttribute('data-source-content')) {
                $parent = $card->parentNode;
                $indices = [];
                foreach ($xpath->query('.//*[@data-ow-text]', $parent) as $field) {
                    preg_match_all('/rd\.(\d+)\./', $field->getAttribute('data-ow-text'), $matches);
                    $indices = array_merge($indices, $matches[1]);
                }
                if (array_diff(array_unique($indices), [$index])) {
                    break;
                }
                $card = $parent;
            }
            $card->setAttribute('data-ow-event-slot', $index);
            if ($entry['source_id'] === 580790444) {
                foreach ($xpath->query('.//*[@data-ow-text="{{rd.'.$index.'.schedule_address:tempat}}"]', $card) as $venue) {
                    $venue->setAttribute('data-ow-text', '{{rd.'.$index.'.address}}');
                }
                foreach ($xpath->query('.//*[@data-ow-text="{{rd.'.$index.'.schedule_address:jalan}}"]', $card) as $address) {
                    $address->setAttribute('data-ow-demo-only', '');
                }
            }
            if ($entry['source_id'] === 1073625281 && ! $xpath->query('.//*[@data-batch002-event-address]', $card)->length) {
                $address = $dom->createElement('p');
                $address->setAttribute('data-batch002-event-address', '');
                $address->setAttribute('data-ow-text', '{{rd.'.$index.'.address}}');
                $address->setAttribute('style', 'font:inherit;text-align:center;margin:12px 0');
                $card->appendChild($address);
            }
        }
    }
    foreach ($xpath->query('//@src | //@srcset | //@style | //@data-img | //@data-src | //@data-foto-asli') as $attribute) {
        $attribute->value = preg_replace('~https://owlink\.id/_ipx/[^/]+/(?=/assets/templates/ourwedding/)~', '', $attribute->value);
    }
    foreach ($xpath->query('//*[@data-ow-event-slot]') as $eventCard) {
        if (! str_contains(' '.$eventCard->getAttribute('class').' ', ' data_acara_cli ')) {
            $eventCard->setAttribute('class', trim($eventCard->getAttribute('class').' data_acara_cli'));
        }
    }
    $source['text'] = [];
    foreach ($xpath->query('//*[@data-source-content]//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::p]') as $node) {
        if (trim($node->textContent) !== '') {
            $source['text'][] = trim($node->textContent);
        }
    }
    $source['body'] = implode('', array_map(fn ($node) => $dom->saveHTML($node), iterator_to_array($dom->getElementsByTagName('body')->item(0)->childNodes)));
    $bytes = json_encode($source, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
    if (file_put_contents($file.'.partial', $bytes) !== strlen($bytes)) {
        throw new RuntimeException('Incomplete normalization.');
    }
    rename($file.'.partial', $file);
}
echo "Batch002 source bindings normalized.\n";
