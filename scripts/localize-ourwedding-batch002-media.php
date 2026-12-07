<?php

$root = dirname(__DIR__);
$work = $root.'/storage/app/ourwedding-research/batch-002';
$entries = json_decode(file_get_contents($root.'/docs/references/ourwedding-batch002-2026-12-03.json'), true, flags: JSON_THROW_ON_ERROR);
$entries = $entries['templates'];
$scan = ($argv[1] ?? '') === '--scan';
$mapping = $scan ? [] : json_decode(file_get_contents($work.'/media-map.json'), true, flags: JSON_THROW_ON_ERROR);
$needed = [];
foreach ($entries as $entry) {
    $file = $root.'/resources/catalog/ourwedding/previews/'.$entry['source_id'].'.json';
    if (! is_file($file)) {
        continue;
    }
    $source = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    if (empty($source['legacy'])) {
        continue;
    }
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.$source['body']);
    $xpath = new DOMXPath($dom);
    foreach ($xpath->query('//*[@data-img or @data-src or @data-foto-asli]') as $image) {
        foreach (['data-img', 'data-src', 'data-foto-asli'] as $attribute) {
            $remote = $image->getAttribute($attribute);
            if (! str_starts_with($remote, 'https://')) {
                continue;
            }
            $needed[$remote] = $image->getAttribute('src');
            if (! $scan && isset($mapping[$remote])) {
                if ($image->tagName === 'img') {
                    $image->setAttribute('src', $mapping[$remote]);
                }
                $image->setAttribute($attribute, $mapping[$remote]);
            }
        }
    }
    if ($scan) {
        continue;
    }
    $container = $xpath->query('//*[@data-invite-preview-root]')->item(0);
    $container->setAttribute('data-ourwedding-classic', '002');
    $container->setAttribute('class', trim(str_replace('style-desktop', '', $container->getAttribute('class'))));
    foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," item-rundown ")]') as $event) {
        if (! str_contains(' '.$event->getAttribute('class').' ', ' data_acara_cli ')) {
            $event->setAttribute('class', $event->getAttribute('class').' data_acara_cli');
        }
    }
    foreach ($xpath->query('//*[@id="couple-name-wrap"]') as $name) {
        $name->setAttribute('data-ow-text', '{{nama_panggilan_wanita}} & {{nama_panggilan_pria}}');
    }
    foreach (['cover_female_name' => 'wanita', 'cover_male_name' => 'pria'] as $id => $role) {
        foreach ($xpath->query('//*[@id="'.$id.'"]') as $name) {
            $name->setAttribute('data-ow-text', '{{nama_panggilan_'.$role.'}}');
        }
    }
    foreach ($xpath->query('//*[@id="welcome"]//*[contains(concat(" ",normalize-space(@class)," ")," new_date ")]') as $date) {
        $borders = $xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," border-date ")]', $date);
        if ($borders->length >= 2) {
            $borders->item(0)->setAttribute('data-ow-text', '{{tanggal_pernikahan:day}}');
            $borders->item(1)->setAttribute('data-ow-text', '{{tanggal_pernikahan:month}}');
        }
        foreach ($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," col-3 ")]//h1', $date) as $day) {
            $day->setAttribute('data-ow-text', '{{tanggal_pernikahan:date}}');
        }
        foreach ($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," years ")]', $date) as $year) {
            $year->setAttribute('data-ow-text', '{{tanggal_pernikahan:year}}');
        }
    }
    $guest = $xpath->query('//*[@data-ow-guest]')->item(0);
    $coverText = $xpath->query('//*[@id="welcome"]//*[contains(concat(" ",normalize-space(@class)," ")," text-wrapper ")]')->item(0);
    if ($guest && $coverText) {
        $coverText->appendChild($guest);
    }
    foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," item-rundown ")]//*[contains(concat(" ",normalize-space(@class)," ")," schedule_adress ")]') as $address) {
        $address->setAttribute('data-ow-text', '{{alamat}}');
    }
    $commonFile = __DIR__.'/lib/ourwedding-batch002-legacy.json';
    if (is_file($commonFile) && empty($source['has_component_css'])) {
        $common = json_decode(file_get_contents($commonFile), true, flags: JSON_THROW_ON_ERROR);
        $oldScope = null;
        foreach ($container->attributes as $attribute) {
            if (str_starts_with($attribute->name, 'data-v-')) {
                $oldScope = $attribute->name;
                break;
            }
        }
        if ($oldScope) {
            foreach ($xpath->query('//*[@'.$oldScope.']') as $node) {
                $node->setAttribute($common['scopes'][0], '');
            }
        }
        if (! str_contains($source['head'], $common['css_path'])) {
            $source['head'] = '<link rel="stylesheet" href="'.$common['css_path'].'">'.PHP_EOL.$source['head'];
        }
    }
    foreach (['female' => 'bride', 'male' => 'groom'] as $role => $ownerRole) {
        foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," '.$role.' ")]//*[contains(concat(" ",normalize-space(@class)," ")," couple-img ")]') as $portrait) {
            $portrait->setAttribute('data-ow-photo', $ownerRole);
        }
    }
    foreach ($xpath->query('//*[@id="countdown"]//a') as $calendar) {
        $calendar->setAttribute('data-ow-calendar', '');
    }
    foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," owl-carousel ")]') as $carousel) {
        $carousel->setAttribute('tabindex', '0');
        $carousel->setAttribute('aria-label', 'Galeri foto');
    }
    $pay = $xpath->query('//*[@id="pay"]')->item(0);
    if ($pay && ! $xpath->query('//*[@data-ow-classic-gift]')->length) {
        foreach ($xpath->query('.//*[@data-type="gift"]', $pay) as $old) {
            $old->removeAttribute('data-type');
        }
        $button = $xpath->query('.//a | .//button', $pay)->item(0);
        if ($button) {
            $button->setAttribute('data-ow-gift-open', '');
            $button->setAttribute('role', 'button');
            $button->setAttribute('tabindex', '0');
            $button->setAttribute('aria-label', 'Lihat hadiah');
        }
        $dialog = $dom->createElement('dialog');
        $dialog->setAttribute('data-ow-classic-gift', '');
        $dialog->setAttribute('aria-label', 'Hadiah');
        $close = $dom->createElement('button', 'Tutup');
        $close->setAttribute('data-ow-gift-close', '');
        $close->setAttribute('type', 'button');
        $dialog->appendChild($close);
        $body = $dom->createElement('div');
        $body->setAttribute('data-type', 'gift');
        $body->appendChild($dom->createElement('p', 'Detail hadiah tersedia pada undangan pemilik.'));
        $dialog->appendChild($body);
        $pay->appendChild($dialog);
    }
    $outer = $container;
    foreach ($source['ancestors'] ?? $common['ancestors'] ?? [] as $ancestor) {
        $wrapper = $dom->createElement($ancestor['tag']);
        foreach ($ancestor['attributes'] as $name => $value) {
            $wrapper->setAttribute($name, $name === 'class' ? trim(str_replace('no-scroll', '', $value)) : $value);
        }
        $wrapper->appendChild($outer);
        $outer = $wrapper;
    }
    $dom->getElementsByTagName('body')->item(0)->appendChild($outer);
    $source['body'] = $dom->saveHTML($outer);
    foreach (['ourwedding-preview', 'ourwedding-legacy-batch002'] as $css) {
        if (! str_contains($source['head'], '/assets/css/'.$css.'.css')) {
            $source['head'] .= '<link rel="stylesheet" href="/assets/css/'.$css.'.css">'.PHP_EOL;
        }
    }
    $source['vendor_scripts'] = array_values(array_unique(array_merge($source['vendor_scripts'], ['/assets/js/ourwedding-legacy-batch002.js'])));
    $source['text'] = [];
    foreach ($xpath->query('//*[@data-source-content]//h1|//*[@data-source-content]//h2|//*[@data-source-content]//h3|//*[@data-source-content]//h4|//*[@data-source-content]//h5|//*[@data-source-content]//h6|//*[@data-source-content]//p') as $text) {
        if (trim($text->textContent) !== '') {
            $source['text'][] = trim($text->textContent);
        }
    }
    $bytes = json_encode($source, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
    if (file_put_contents($file.'.partial', $bytes) !== strlen($bytes)) {
        throw new RuntimeException('Incomplete source update; retained original.');
    }
    rename($file.'.partial', $file);
}
if ($scan) {
    echo json_encode($needed, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
} else {
    echo "Portrait markers, native gallery and gift dialogs prepared.\n";
}
