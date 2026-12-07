<?php

namespace App\Support;

use Carbon\Carbon;

final class OurWeddingSource
{
    public static function personalize(array $document, array $data): array
    {
        $wedding = $data['wedding'];
        $cover = safe_public_url((string) ($wedding['cover_photo'] ?? ''), true) ?: fallback_cover('wedding');
        [, $photoSlots] = self::dom($document['body']);
        foreach (InvitationSections::photoSources($photoSlots, $document['demo_photos'] ?? []) as $photo) {
            if (! InvitationIllustrations::isCustomerPhoto($photo)) {
                $document['body'] = str_replace([$photo, e($photo)], e($cover), $document['body']);
            }
        }
        [$dom, $xpath] = self::dom($document['body']);
        self::events($dom, $xpath, $data['events'] ?? []);
        $firstEvent = $data['events'][0] ?? null;
        $values = self::values($data);
        $eventValues = [];
        foreach ($data['events'] ?? [] as $index => $event) {
            $eventData = $data;
            $eventData['events'][0] = $event;
            $eventValues[$index] = self::values($eventData);
        }
        $context = static function (\DOMNode $node) use ($values, $eventValues): array {
            for ($parent = $node; $parent instanceof \DOMElement; $parent = $parent->parentNode) {
                if ($parent->hasAttribute('data-ow-event-index')) {
                    return $eventValues[(int) $parent->getAttribute('data-ow-event-index')] ?? $values;
                }
            }

            return $values;
        };
        foreach ($xpath->query('//*[@data-ow-text]') as $node) {
            if (! $node->hasAttribute('data-source-owner-content') && ! $node->hasAttribute('data-source-owner-body')) {
                $node->textContent = self::interpolate($node->getAttribute('data-ow-text'), $context($node));
            }
        }
        foreach ($xpath->query('//*[@data-ow-href]') as $node) {
            $url = safe_public_url(self::interpolate($node->getAttribute('data-ow-href'), $context($node)), true);
            if ($url === '') {
                $node->removeAttribute('href');
            } else {
                $node->setAttribute('href', $url);
                $node->setAttribute('target', '_blank');
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }
        foreach ($xpath->query('//*[@data-ow-button]') as $node) {
            if (! $node->hasAttribute('data-source-owner-content')) {
                $node->textContent = self::interpolate($node->getAttribute('data-ow-button'), $context($node));
            }
        }
        self::dates($xpath, $data);
        foreach (iterator_to_array($xpath->query('//*[@data-ow-demo-only]')) as $node) {
            $node->parentNode?->removeChild($node);
        }
        foreach ($xpath->query('//*[@data-ow-photo]') as $node) {
            $role = $node->getAttribute('data-ow-photo');
            $photo = in_array($role, ['bride', 'groom'], true) ? (safe_public_url((string) ($wedding[$role.'_photo'] ?? ''), true) ?: $cover) : $cover;
            foreach ($xpath->query('.//img', $node) as $image) {
                $image->setAttribute('src', $photo);
                $image->setAttribute('alt', (string) ($wedding[$role.'_name'] ?? $wedding['title']));
            }
        }
        foreach ($xpath->query('//*[@data-ow-demo-content]') as $node) {
            $templates = '';
            foreach ($xpath->query('.//*[@data-ow-text]', $node) as $text) {
                $templates .= $text->getAttribute('data-ow-text');
            }
            if (str_contains($templates, '{{st.') || str_contains($templates, '{{ws.') || preg_match('/\{\{rd\.(\d+)\./', $templates, $index) && ! isset($data['events'][(int) $index[1]])) {
                $node->setAttribute('hidden', '');
            }
        }
        self::gallery($dom, $xpath, $data['gallery'] ?? []);
        self::gifts($dom, $xpath, $data);
        self::forms($dom, $xpath, $data);
        foreach ($xpath->query('//audio') as $audio) {
            self::empty($audio);
            $music = InvitationWorkspace::musicUrl($wedding, $document, ! empty($data['runtimeCaps']['music']));
            $audio->removeAttribute('src');
            if ($music !== '') {
                $audio->setAttribute('src', $music);
            }
        }
        $document['body'] = preg_replace('/<\?xml[^>]*>/', '', $dom->saveHTML());
        $document['title'] = (string) $wedding['title'];
        $document['countdown'] = $firstEvent ? InvitationWorkspace::eventStart($firstEvent)->toIso8601String() : '';
        $document['personalized'] = true;

        return $document;
    }

    private static function values(array $data): array
    {
        $wedding = $data['wedding'];
        $event = $data['events'][0] ?? [];
        $addressParts = preg_split('/[,\n]+/u', (string) ($event['address'] ?? ''));
        $livestream = '';
        foreach ($data['blocks'] ?? [] as $block) {
            if (($block['type'] ?? $block['block_type'] ?? '') === 'livestream' && ($block['visible'] ?? $block['is_visible'] ?? true)) {
                $livestream = (string) ($block['content']['button_url'] ?? '');
                break;
            }
        }
        $values = [
            'nama_pria' => $wedding['groom_name'] ?? '', 'nama_wanita' => $wedding['bride_name'] ?? '',
            'nama_panggilan_pria' => ($wedding['groom_nickname'] ?? '') ?: ($wedding['groom_name'] ?? ''),
            'nama_panggilan_wanita' => ($wedding['bride_nickname'] ?? '') ?: ($wedding['bride_name'] ?? ''),
            'ayah_pria' => $wedding['groom_parent'] ?? '', 'ibu_pria' => '',
            'ayah_wanita' => $wedding['bride_parent'] ?? '', 'ibu_wanita' => '',
            'nama_tamu' => $data['guest']['guest_name'] ?? 'Bapak/Ibu/Saudara/i',
            'alamat:tempat' => $event['venue'] ?? '', 'alamat:jalan' => $event['address'] ?? '',
            'alamat:akhir' => trim(end($addressParts)),
            'alamat' => trim(($event['venue'] ?? '').' '.($event['address'] ?? '')),
            'link_lokasi' => $event['maps_url'] ?? $event['map_url'] ?? '',
            'link_live' => $livestream,
            'kutipan' => '', 'kata_penutup' => '',
        ];
        if (! empty($event['event_date'])) {
            $date = Carbon::parse($event['event_date'])->locale('id');
            $values += ['tanggal_pernikahan' => $date->translatedFormat('l, d F Y'), 'tanggal_pernikahan:date' => $date->format('d'), 'tanggal_pernikahan:monthnum' => $date->format('m'), 'tanggal_pernikahan:year' => $date->format('Y'), 'tanggal_pernikahan:month' => $date->translatedFormat('F'), 'tanggal_pernikahan:day' => $date->translatedFormat('l')];
            foreach (['slash' => 'd/m/Y', 'tengah' => 'd · m · Y', 'dotted' => 'd . m . y'] as $key => $format) {
                $values['tanggal_pernikahan:'.$key] = $date->format($format);
            }
        }
        foreach ($data['events'] ?? [] as $index => $event) {
            $values['rd.'.$index.'.title_schedule'] = $event['title'] ?? ucfirst($event['event_type'] ?? 'Acara');
            $values['rd.'.$index.'.time:mulai'] = (string) ($event['event_time'] ?? '');
            $values['rd.'.$index.'.time:selesai'] = (string) ($event['end_time'] ?? '');
            $values['rd.'.$index.'.time'] = trim(($event['event_time'] ?? '').(! empty($event['end_time']) ? ' - '.$event['end_time'] : ''));
            $values['rd.'.$index.'.date'] = ! empty($event['event_date']) ? Carbon::parse($event['event_date'])->locale('id')->translatedFormat('d F Y') : '';
            $values['rd.'.$index.'.date:medium'] = $values['rd.'.$index.'.date'];
            $values['rd.'.$index.'.date:tengah'] = ! empty($event['event_date']) ? Carbon::parse($event['event_date'])->format('d · m · Y') : '';
            $values['rd.'.$index.'.schedule_address:tempat'] = $event['venue'] ?? '';
            $values['rd.'.$index.'.schedule_address:jalan'] = $event['address'] ?? '';
            $values['rd.'.$index.'.address'] = trim(($event['venue'] ?? '').' '.($event['address'] ?? ''));
            $values['rd.'.$index.'.schedule_address'] = $values['rd.'.$index.'.address'];
            $addressParts = preg_split('/[,\n]+/u', (string) ($event['address'] ?? ''));
            $values['rd.'.$index.'.schedule_address:akhir'] = trim(end($addressParts));
            $values['rd.'.$index.'.schedule_location'] = $event['maps_url'] ?? $event['map_url'] ?? '';
            $values['rd.'.$index.'.link_lokasi'] = $values['rd.'.$index.'.schedule_location'];
        }

        return $values;
    }

    private static function events(\DOMDocument $dom, \DOMXPath $xpath, array $events): void
    {
        $slots = iterator_to_array($xpath->query('//*[@data-ow-event-slot]'));
        $last = $slots[count($slots) - 1] ?? null;
        if ($last) {
            for ($index = count($slots); $index < count($events); $index++) {
                $card = $last->cloneNode(true);
                $oldIndex = $card->getAttribute('data-ow-event-slot');
                $card->setAttribute('data-ow-event-slot', (string) $index);
                foreach ($xpath->query('.//*[@data-ow-text or @data-ow-href]', $card) as $node) {
                    foreach (['data-ow-text', 'data-ow-href'] as $attribute) {
                        if ($node->hasAttribute($attribute)) {
                            $node->setAttribute($attribute, str_replace('{{rd.'.$oldIndex.'.', '{{rd.'.$index.'.', $node->getAttribute($attribute)));
                        }
                    }
                }
                foreach ($xpath->query('.//*[@id]', $card) as $node) {
                    $node->removeAttribute('id');
                }
                $card->removeAttribute('id');
                $last->parentNode->insertBefore($card, $last->nextSibling);
                $last = $card;
            }
        }
        foreach ($slots as $slot) {
            if (! isset($events[(int) $slot->getAttribute('data-ow-event-slot')])) {
                $slot->parentNode->removeChild($slot);
            }
        }
        $prototypes = iterator_to_array($xpath->query('//*[@data-source-kind="events" and not(ancestor::*[@data-source-kind="events"]) and not(.//*[@data-ow-event-slot]) and .//*[@data-ow-text and (contains(@data-ow-text, ".title_schedule") or contains(@data-ow-text, ".time"))]]'));
        if ($slots !== []) {
            return;
        }
        $first = $prototypes[0] ?? null;
        if (! $first) {
            return;
        }
        foreach ($events as $index => $event) {
            $card = ($prototypes[$index] ?? $first)->cloneNode(true);
            $card->setAttribute('data-ow-event-index', (string) $index);
            if ($index > 0) {
                foreach ($xpath->query('.//*[@id]', $card) as $node) {
                    $node->removeAttribute('id');
                }
                $card->removeAttribute('id');
            }
            $first->parentNode->insertBefore($card, $first);
        }
        foreach ($prototypes as $prototype) {
            $prototype->parentNode->removeChild($prototype);
        }
    }

    private static function interpolate(string $template, array $values): string
    {
        $result = preg_replace_callback('/\{\{\s*([^{}]+?)\s*\}\}/u', static fn ($match) => (string) ($values[$match[1]] ?? ''), $template);

        $result = html_entity_decode($result, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_contains($template, '{{ibu_')) {
            $result = preg_replace('/\s*&\s*$/u', '', $result);
        }

        return $result;
    }

    private static function dates(\DOMXPath $xpath, array $data): void
    {
        foreach ($xpath->query('//*[@data-ow-date or @data-ow-calendar]') as $node) {
            $index = 0;
            for ($parent = $node; $parent instanceof \DOMElement; $parent = $parent->parentNode) {
                foreach (['data-ow-event-slot', 'data-ow-event-index'] as $attribute) {
                    if ($parent->hasAttribute($attribute)) {
                        $index = (int) $parent->getAttribute($attribute);
                        break 2;
                    }
                }
            }
            $event = $data['events'][$index] ?? null;
            if ($node->hasAttribute('data-ow-calendar')) {
                $node->removeAttribute('href');
                if ($event) {
                    $start = InvitationWorkspace::eventStart($event)->utc();
                    $node->setAttribute('href', 'https://calendar.google.com/calendar/render?'.http_build_query([
                        'action' => 'TEMPLATE', 'text' => (string) $data['wedding']['title'],
                        'dates' => $start->format('Ymd\THis\Z').'/'.$start->copy()->addHour()->format('Ymd\THis\Z'),
                        'location' => trim(($event['venue'] ?? '').' '.($event['address'] ?? '')),
                    ], '', '&', PHP_QUERY_RFC3986));
                    $node->setAttribute('target', '_blank');
                    $node->setAttribute('rel', 'noopener noreferrer');
                }

                continue;
            }
            if ($node->getAttribute('data-ow-date') === 'countdown') {
                foreach ($xpath->query('.//*[@data-source-countdown]', $node) as $number) {
                    $number->textContent = '0';
                }

                continue;
            }
            $date = $event ? Carbon::parse($event['event_date'])->locale('id') : null;
            if ($node->getAttribute('data-ow-date') === 'calendar') {
                self::calendar($xpath, $node, $date);

                continue;
            }
            $format = match ($node->getAttribute('data-ow-date')) {
                'dotted' => 'd . m . y', 'full-day' => 'l, d F Y', 'day' => 'l', 'month' => 'F',
                'slash' => 'd/m/Y', 'tengah' => 'd · m · Y', default => 'd F Y',
            };
            foreach ($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," db-text ")]', $node) as $text) {
                $text->textContent = $date?->translatedFormat($format) ?? '';
            }
        }
    }

    private static function calendar(\DOMXPath $xpath, \DOMElement $node, ?Carbon $date): void
    {
        if (! $date) {
            $node->setAttribute('hidden', '');
            self::empty($node);

            return;
        }
        foreach ($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," db-cal__title ")]', $node) as $title) {
            $title->textContent = $date->translatedFormat('F Y');
        }
        $heart = $xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," db-cal__heart ")]', $node)->item(0)?->cloneNode(true);
        $cursor = $date->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        foreach ($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," db-cal__cell ")]', $node) as $cell) {
            $selected = $cursor->isSameDay($date);
            $cell->setAttribute('class', 'db-cal__cell'.($cursor->month !== $date->month ? ' muted' : '').($selected ? ' sel' : ''));
            foreach (iterator_to_array($xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," db-cal__heart ")]', $cell)) as $oldHeart) {
                $oldHeart->parentNode->removeChild($oldHeart);
            }
            if ($selected && $heart) {
                $cell->insertBefore($heart->cloneNode(true), $cell->firstChild);
            }
            $day = $xpath->query('.//em', $cell)->item(0);
            if ($day) {
                $day->textContent = $cursor->format('j');
            }
            $cursor->addDay();
        }
    }

    private static function gallery(\DOMDocument $dom, \DOMXPath $xpath, array $images): void
    {
        foreach ($xpath->query('//*[@data-ow-gallery]') as $node) {
            self::empty($node);
            $grid = $dom->createElement('div');
            $grid->setAttribute('class', 'ow-gallery-grid galery_cli');
            foreach ($images as $item) {
                $url = safe_public_url((string) ($item['image_url'] ?? ''), true);
                if ($url === '') {
                    continue;
                }
                $image = $dom->createElement('img');
                $image->setAttribute('src', $url);
                $image->setAttribute('alt', (string) ($item['caption'] ?? 'Foto galeri'));
                $grid->appendChild($image);
            }
            $node->appendChild($grid);
        }
    }

    private static function gifts(\DOMDocument $dom, \DOMXPath $xpath, array $data): void
    {
        $visible = self::blockVisible($data, 'gifts');
        foreach ($xpath->query('//*[@data-type="gift"]') as $node) {
            self::empty($node);
            if (! $visible) {
                continue;
            }
            foreach ($data['gifts'] ?? [] as $gift) {
                $card = $dom->createElement('article');
                $card->setAttribute('class', 'ow-gift-card rek_body');
                foreach (['bank_name', 'account_number', 'account_name', 'delivery_address', 'instructions'] as $field) {
                    if (empty($gift[$field]) || trim((string) $gift[$field]) === '-') {
                        continue;
                    }
                    $text = $dom->createElement('p');
                    $text->textContent = (string) ($gift[$field] ?? '');
                    if ($field === 'account_number') {
                        $text->setAttribute('class', 'no_rek');
                    }
                    $card->appendChild($text);
                }
                $qr = safe_public_url((string) ($gift['qr_image'] ?? ''), true);
                if ($qr !== '') {
                    $image = $dom->createElement('img');
                    $image->setAttribute('src', $qr);
                    $image->setAttribute('alt', 'Kode QR hadiah');
                    $image->setAttribute('class', 'ow-gift-qr');
                    $card->appendChild($image);
                }
                if (! empty($gift['account_number']) && trim((string) $gift['account_number']) !== '-') {
                    $button = $dom->createElement('button', 'Salin nomor rekening');
                    $button->setAttribute('type', 'button');
                    $button->setAttribute('data-source-copy', '');
                    $card->appendChild($button);
                }
                $node->appendChild($card);
            }
        }
    }

    private static function forms(\DOMDocument $dom, \DOMXPath $xpath, array $data): void
    {
        foreach (iterator_to_array($xpath->query('//form')) as $form) {
            $form->parentNode?->removeChild($form);
        }
        $rsvp = $xpath->query('//*[@data-type="rsvp"]')->item(0);
        $wishes = $xpath->query('//*[@data-type="wishes" or @data-ow-wishes]')->item(0);
        if (! $rsvp && ! $wishes) {
            return;
        }
        [$forms, $formXpath] = self::dom('<main>'.view('shared.source-invitation-forms', $data)->render().'</main>');
        $isRsvp = true;
        foreach ($formXpath->query('//main/*') as $form) {
            if ($form->getAttribute('id') === 'comments') {
                $isRsvp = false;
            }
            if (! self::blockVisible($data, $isRsvp ? 'rsvp' : 'comments')) {
                continue;
            }
            $target = $isRsvp ? ($rsvp ?? $wishes) : ($wishes ?? $rsvp);
            if ($target) {
                if (! $target->hasAttribute('data-ow-local-forms')) {
                    $copy = [];
                    foreach ($xpath->query('(.//h1 | .//h2 | .//h3)[1] | .//*[@data-source-owner-content or @data-source-owner-body]', $target) as $node) {
                        $copy[] = $node->cloneNode(true);
                    }
                    self::empty($target);
                    foreach ($copy as $node) {
                        $target->appendChild($node);
                    }
                    $target->setAttribute('data-ow-local-forms', '');
                }
                $target->appendChild($dom->importNode($form, true));
            }
        }
    }

    private static function blockVisible(array $data, string $type): bool
    {
        return ! array_key_exists('blocks', $data) || count(array_filter($data['blocks'], static fn ($block) => ($block['type'] ?? $block['block_type'] ?? '') === $type && ($block['visible'] ?? $block['is_visible'] ?? true))) > 0;
    }

    private static function empty(\DOMNode $node): void
    {
        while ($node->firstChild) {
            $node->removeChild($node->firstChild);
        }
    }

    private static function dom(string $html): array
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return [$dom, new \DOMXPath($dom)];
    }
}
