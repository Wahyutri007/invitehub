<?php

namespace Tests\Feature;

use App\Support\ImportedTemplateCatalog;
use App\Support\SourceTemplatePreview;
use Tests\TestCase;

class OurWeddingSourceTemplateTest extends TestCase
{
    public function test_newspaper_publication_captions_do_not_claim_the_sample_city(): void
    {
        $result = $this->personalizedCatalogSource(1581644825);
        $text = html_entity_decode(strip_tags($result['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringNotContainsString('Jakarta', $text);
        $this->assertStringContainsString('Family edition', $text);
        $this->assertStringContainsString('Vol. I No. 1', $text);
    }

    public function test_a_separate_location_section_survives_when_the_owner_has_one_event(): void
    {
        $source = $this->document();
        $source['body'] .= '<section data-source-kind="events"><p data-ow-text="{{rd.0.schedule_address}}">Sample location</p></section>';
        $result = SourceTemplatePreview::personalize($source, $this->ownerData());
        $this->assertStringContainsString('Gedung Baru Jalan Pemilik', $result['body']);
        $this->assertStringNotContainsString('Sample location', $result['body']);
    }

    public function test_n_film_does_not_publish_the_sample_couple_hashtag(): void
    {
        $result = $this->personalizedCatalogSource(364559769);
        $text = html_entity_decode(strip_tags($result['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringNotContainsString('#DamarNaylaForever', $text);
        $this->assertStringContainsString('Mira', $text);
        $this->assertStringContainsString('Bayu', $text);
    }

    public function test_cypress_does_not_publish_the_sample_wedding_party(): void
    {
        $result = $this->personalizedCatalogSource(114587978, ['intro' => ['body' => 'Sambutan keluarga pemilik']]);
        $text = html_entity_decode(strip_tags($result['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        foreach (['Ayu', 'Raka', 'Nadia', 'Dimas'] as $sample) {
            $this->assertDoesNotMatchRegularExpression('/\b'.$sample.'\b/u', $text);
        }
        $this->assertStringContainsString('Sambutan keluarga pemilik', $text);
    }

    public function test_boarding_pass_removes_sample_story_years_and_keeps_owner_story_and_dialogs(): void
    {
        $source = SourceTemplatePreview::document(['slug' => 'ourwedding-1948227394']);
        $this->assertSame(5, $source['overlay_capture']['trigger_count']);
        foreach (['', '2026 | Kisah pemilik | Kami bertemu di perpustakaan.'] as $story) {
            $result = $this->personalizedCatalogSource(1948227394, ['story' => ['body' => $story]]);
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$result['body']);
            $xpath = new \DOMXPath($dom);
            $storyRegion = $xpath->query('//*[@data-source-kind="story"]')->item(0);
            $this->assertNotNull($storyRegion);
            foreach (['2019', '2022', '2025', 'First Meeting', 'Falling in Love', 'A Promise', 'We met at an office event'] as $sample) {
                $this->assertStringNotContainsString($sample, $storyRegion->textContent);
            }
            if ($story !== '') {
                $this->assertStringContainsString($story, $storyRegion->textContent);
            }
            $this->assertSame($source['overlay_capture'], $result['overlay_capture']);
            $this->assertSame(5, $xpath->query('//*[@data-source-dialog]')->length);
            foreach ($source['overlay_capture']['overlay_ids'] as $id) {
                $this->assertSame(1, $xpath->query('//dialog[@id="'.$id.'"]')->length);
            }
        }
    }

    public function test_gothic_location_uses_owner_event_without_losing_edited_intro(): void
    {
        $result = $this->personalizedCatalogSource(44311387, ['intro' => ['body' => 'Sambutan keluarga pemilik']]);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$result['body']);
        $xpath = new \DOMXPath($dom);
        $location = $xpath->query('//*[@data-block-id="canvas-rg125"]')->item(0);

        $this->assertNotNull($location);
        $this->assertStringContainsString('Gedung Baru', $location->textContent);
        $this->assertStringContainsString('Jalan Pemilik', $location->textContent);
        $this->assertStringContainsString('Sambutan keluarga pemilik', $location->textContent);
        $this->assertStringNotContainsString('Gereja Katedral', $location->textContent);
        $this->assertStringNotContainsString('Jakarta Pusat 10710', $location->textContent);
        $this->assertSame('https://maps.google.com/?q=Baru', $xpath->query('.//a[@data-ow-href]', $location)->item(0)->getAttribute('href'));
    }

    public function test_gothic_discards_sample_comments_and_keeps_the_local_comment_form(): void
    {
        $result = $this->personalizedCatalogSource(44311387);
        $text = html_entity_decode(strip_tags($result['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        foreach (['Dee', 'Bogor', 'Bekasi', 'Beautiful', 'Beatiful design matters'] as $sample) {
            $this->assertStringNotContainsString($sample, $text);
        }
        $this->assertStringContainsString('api/comment.php', $result['body']);
    }

    public function test_legacy_background_slots_use_the_uploaded_cover_without_a_photo_manifest(): void
    {
        $source = $this->document();
        $source['demo_photos'] = [];
        $source['body'] = '<main><div data-source-cover><div class="wrapper" style="background-image:url(/legacy-cover.jpg)"><div class="cover-background"><div data-foto-asli="/legacy-cover.jpg" style="background-image:url(/legacy-cover.jpg)"></div></div></div></div><div class="image-separator-background"><div style="background-image:url(/legacy-intro.jpg)"></div></div></main>';
        $data = $this->ownerData();
        $data['wedding']['cover_photo'] = '/uploads/customer-cover.jpg';
        $result = SourceTemplatePreview::personalize($source, $data);
        $this->assertStringNotContainsString('/legacy-cover.jpg', $result['body']);
        $this->assertStringNotContainsString('/legacy-intro.jpg', $result['body']);
        $this->assertStringContainsString('/uploads/customer-cover.jpg', $result['body']);
    }

    public function test_provider_identity_survives_editor_normalization(): void
    {
        $design = json_decode(file_get_contents(resource_path('catalog/indoinvite/batch-001.json')), true)[0];
        $design['provider'] = 'ourwedding';
        $row = ImportedTemplateCatalog::build([$design], default_wedding_blocks(), base_url(), public_path())[0];
        $this->assertSame('ourwedding-161', $row['slug']);
        $this->assertStringContainsString('Our Wedding Link', $row['description']);
        $blocks = normalize_visual_blocks([['type' => 'cover', 'style' => ['sourceTemplate' => 161, 'sourceProvider' => 'ourwedding']]]);
        $this->assertSame('ourwedding', $blocks[0]['style']['sourceProvider']);
    }

    public function test_sections_and_owner_values_are_bound_without_retaining_demo_facts(): void
    {
        $source = $this->document();
        $this->assertSame(['cover', 'couple', 'events', 'gallery', 'rsvp', 'gifts'], array_keys(SourceTemplatePreview::defaults($source)));
        $data = $this->ownerData();
        $result = SourceTemplatePreview::personalize($source, $data);
        foreach (['Mira Test', 'Bayu Test', 'Keluarga Mira', 'Akad Pemilik', 'Gedung Baru', '2029', 'api/rsvp.php', 'api/comment.php', '1234509876'] as $value) {
            $this->assertStringContainsString($value, $result['body']);
        }
        foreach (['Elang', 'Laila', 'Villa Mawar', '2028', '0660580697', 'https://our-wedding.link', 'src="/demo.jpg"'] as $sample) {
            $this->assertStringNotContainsString($sample, $result['body']);
        }
        $this->assertSame('2029-07-20T10:30:00+07:00', $result['countdown']);
    }

    public function test_owner_text_is_escaped_and_absent_events_and_gifts_are_empty(): void
    {
        $data = $this->ownerData();
        $data['wedding']['bride_name'] = '<script>alert(1)</script>';
        $data['events'] = $data['gifts'] = $data['gallery'] = [];
        $result = SourceTemplatePreview::personalize($this->document(), $data);
        $this->assertStringContainsString('&lt;script&gt;', $result['body']);
        $this->assertStringNotContainsString('<script>', $result['body']);
        $this->assertStringNotContainsString('Villa Mawar', $result['body']);
        $this->assertStringNotContainsString('0660580697', $result['body']);
        $this->assertSame('', $result['countdown']);
    }

    public function test_distinct_owner_events_each_keep_their_own_date_and_venue(): void
    {
        $data = $this->ownerData();
        $data['events'][] = ['title' => 'Resepsi Kedua', 'event_type' => 'reception', 'event_date' => '2029-07-21', 'event_time' => '19:00', 'venue' => 'Hotel Kedua', 'address' => 'Jalan Kedua', 'map_url' => 'https://maps.google.com/?q=Kedua'];
        $result = SourceTemplatePreview::personalize($this->document(), $data);
        $this->assertStringContainsString('Hotel Kedua', $result['body']);
        $this->assertStringContainsString('Resepsi Kedua', $result['body']);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$result['body']);
        $cards = (new \DOMXPath($dom))->query('//*[@data-source-kind="events"]');
        $this->assertSame(2, $cards->length);
        $this->assertStringContainsString('Gedung Baru', $cards->item(0)->textContent);
        $this->assertStringNotContainsString('Hotel Kedua', $cards->item(0)->textContent);
        $this->assertStringContainsString('Hotel Kedua', $cards->item(1)->textContent);
        $this->assertStringNotContainsString('Gedung Baru', $cards->item(1)->textContent);
    }

    public function test_hidden_form_blocks_stay_absent_and_status_anchors_survive(): void
    {
        $source = $this->document();
        $source['body'] = str_replace('<section data-source-kind="gifts">', '<section data-source-kind="comments"><div data-type="wishes"></div></section><section data-source-kind="gifts">', $source['body']);
        foreach (['rsvp', 'comments'] as $hidden) {
            $data = $this->ownerData();
            $data['blocks'] = array_map(static fn ($type) => ['type' => $type, 'visible' => $type !== $hidden], array_keys(SourceTemplatePreview::defaults($source)));
            $result = SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, $data['blocks']), $data);
            $this->assertStringNotContainsString($hidden === 'rsvp' ? 'api/rsvp.php' : 'api/comment.php', $result['body']);
            $this->assertStringContainsString($hidden === 'rsvp' ? 'id="comments"' : 'id="rsvp-done"', $result['body']);
        }
    }

    public function test_bound_text_edited_in_the_builder_survives_personalization(): void
    {
        $source = $this->document();
        $blocks = array_map(static fn ($type, $content) => ['type' => $type, 'content' => $content], array_keys(SourceTemplatePreview::defaults($source)), array_values(SourceTemplatePreview::defaults($source)));
        $blocks[0]['content']['subtitle'] = 'Kalimat pembuka milik pemilik';
        $result = SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, $blocks), $this->ownerData());
        $this->assertStringContainsString('Kalimat pembuka milik pemilik', $result['body']);
        $this->assertStringContainsString('Mira Test', $result['body']);
    }

    public function test_physical_gifts_render_the_delivery_address_without_an_empty_bank_button(): void
    {
        $data = $this->ownerData();
        $data['gifts'] = [['account_name' => 'Mira', 'delivery_address' => 'Jalan Pengiriman 99']];
        $result = SourceTemplatePreview::personalize($this->document(), $data);
        $this->assertStringContainsString('Jalan Pengiriman 99', $result['body']);
        $this->assertStringNotContainsString('Salin nomor rekening', $result['body']);
    }

    public function test_persisted_address_gifts_do_not_publish_placeholder_accounts(): void
    {
        $data = $this->ownerData();
        $data['gifts'] = [['gift_type' => 'address', 'bank_name' => 'Alamat Pengiriman Hadiah', 'account_number' => '-', 'account_name' => '-', 'delivery_address' => 'Jalan Hadiah 88']];
        $result = SourceTemplatePreview::personalize($this->document(), $data);
        $this->assertStringContainsString('Jalan Hadiah 88', $result['body']);
        $this->assertStringNotContainsString('Salin nomor rekening', $result['body']);
        $this->assertStringNotContainsString('class="no_rek"', $result['body']);
        $this->assertStringNotContainsString('>-</p>', $result['body']);
    }

    public function test_owner_qr_gifts_keep_their_image_and_instructions(): void
    {
        $data = $this->ownerData();
        $data['gifts'][0]['qr_image'] = base_url('assets/images/category-covers/wedding.jpg');
        $data['gifts'][0]['instructions'] = 'Pindai untuk mengirim hadiah';
        $result = SourceTemplatePreview::personalize($this->document(), $data);
        $this->assertStringContainsString('alt="Kode QR hadiah"', $result['body']);
        $this->assertStringContainsString('Pindai untuk mengirim hadiah', $result['body']);
    }

    public function test_livestream_links_use_the_visible_owner_block(): void
    {
        $source = $this->document();
        $source['body'] = str_replace('<audio', '<a data-ow-href="{{link_live}}">Live</a><audio', $source['body']);
        $data = $this->ownerData();
        $data['blocks'] = [['type' => 'livestream', 'visible' => true, 'content' => ['button_url' => 'https://youtube.com/watch?v=owner-stream']]];
        $result = SourceTemplatePreview::personalize($source, $data);
        $this->assertStringContainsString('href="https://youtube.com/watch?v=owner-stream"', $result['body']);
        $data['blocks'][0]['visible'] = false;
        $result = SourceTemplatePreview::personalize($source, $data);
        $this->assertStringNotContainsString('youtube.com', $result['body']);
    }

    public function test_edited_form_titles_survive_replacing_the_source_forms(): void
    {
        $source = $this->document();
        $source['body'] = str_replace('<div data-type="rsvp">', '<div data-type="rsvp"><h3>RSVP Source</h3>', $source['body']);
        $source['body'] = str_replace('<section data-source-kind="gifts">', '<section data-source-kind="comments"><div data-type="wishes"><h3>Comments Source</h3></div></section><section data-source-kind="gifts">', $source['body']);
        $blocks = array_map(static fn ($type, $content) => ['type' => $type, 'content' => $content], array_keys(SourceTemplatePreview::defaults($source)), array_values(SourceTemplatePreview::defaults($source)));
        foreach ($blocks as &$block) {
            if (in_array($block['type'], ['rsvp', 'comments'], true)) {
                $block['content']['title'] = 'Judul Pemilik '.$block['type'];
            }
        }
        unset($block);
        $data = $this->ownerData();
        $data['blocks'] = $blocks;
        $result = SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, $blocks), $data);
        $this->assertStringContainsString('Judul Pemilik rsvp', $result['body']);
        $this->assertStringContainsString('Judul Pemilik comments', $result['body']);
        $this->assertStringContainsString('api/rsvp.php', $result['body']);
        $this->assertStringContainsString('api/comment.php', $result['body']);
    }

    public function test_native_event_slots_and_date_widgets_use_the_corresponding_owner_event(): void
    {
        $source = $this->document();
        $source['body'] = preg_replace('~<section data-source-kind="events">.*?</section>~s', '<section data-source-kind="events"><div data-ow-event-slot="0"><p data-ow-text="{{rd.0.date}}">Sample date</p><p data-ow-text="{{rd.0.schedule_address:tempat}}">Sample venue</p><a data-ow-href="{{rd.0.schedule_location}}">Map</a></div><div data-ow-event-slot="1"><p data-ow-text="{{rd.1.date}}">Sample date</p><p data-ow-text="{{rd.1.address}}">Sample venue</p><a data-ow-href="{{rd.1.link_lokasi}}">Map</a></div><div data-ow-date="dotted"><span class="db-text">19 . 06 . 27</span></div><a data-ow-calendar>Calendar</a></section>', $source['body']);
        $data = $this->ownerData();
        $data['events'][] = ['title' => 'Resepsi Kedua', 'event_date' => '2029-07-21', 'event_time' => '19:00', 'venue' => 'Hotel Kedua', 'address' => 'Jalan Kedua', 'map_url' => 'https://maps.google.com/?q=Kedua'];
        $result = SourceTemplatePreview::personalize($source, $data);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$result['body']);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//*[@data-source-kind="events"]')->length);
        $cards = $xpath->query('//*[@data-ow-event-slot]');
        $this->assertSame(2, $cards->length);
        $this->assertStringContainsString('20 Juli 2029', $cards->item(0)->textContent);
        $this->assertStringContainsString('Gedung Baru', $cards->item(0)->textContent);
        $this->assertStringContainsString('21 Juli 2029', $cards->item(1)->textContent);
        $this->assertStringContainsString('Jalan Kedua', $cards->item(1)->textContent);
        $this->assertStringContainsString('20 . 07 . 29', $result['body']);
        $this->assertStringContainsString('calendar.google.com/calendar/render?', $result['body']);
        $this->assertStringContainsString('https://maps.google.com/?q=Kedua', $result['body']);
    }

    public function test_source_date_formats_and_calendar_month_are_personalized(): void
    {
        $source = $this->document();
        $cells = str_repeat('<span class="db-cal__cell"><em>3</em></span>', 42);
        $extra = '<section data-source-kind="countdown"><p data-ow-text="{{tanggal_pernikahan:slash}} | {{tanggal_pernikahan:tengah}} | {{rd.0.date:medium}} | {{rd.0.schedule_address:akhir}} | {{tanggal_pernikahan:dotted}} | {{alamat:akhir}}">Sample</p><div data-ow-date="calendar"><div class="db-cal__title">August 2027</div>'.$cells.'</div></section>';
        $source['body'] = str_replace('<audio', $extra.'<audio', $source['body']);
        $data = $this->ownerData();
        $data['events'][0]['address'] = 'Jalan Pemilik, Bandung';
        $result = SourceTemplatePreview::personalize($source, $data);
        $this->assertStringContainsString('20/07/2029 | 20 · 07 · 2029 | 20 Juli 2029 | Bandung | 20 . 07 . 29 | Bandung', html_entity_decode($result['body'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $this->assertStringContainsString('Juli 2029', $result['body']);
        $this->assertStringNotContainsString('August 2027', $result['body']);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$result['body']);
        $xpath = new \DOMXPath($dom);
        $selected = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," sel ")]');
        $this->assertSame(1, $selected->length);
        $this->assertSame('20', trim($selected->item(0)->textContent));
        $this->assertSame('25', trim($xpath->query('//*[contains(@class,"db-cal__cell")]')->item(0)->textContent));
    }

    public function test_reserved_twenty_designs_are_unique_local_and_usable_with_owner_data(): void
    {
        $file = resource_path('catalog/ourwedding/batch-001.json');
        $this->assertFileExists($file);
        $designs = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $manifest = json_decode(file_get_contents(base_path('docs/references/ourwedding-20-2026-12-03.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(20, $designs);
        $this->assertSame(array_column($manifest['templates'], 'source_id'), array_column($designs, 'source_id'));
        foreach (glob(base_path('docs/references/ourwedding-batch*.json')) as $reservation) {
            $other = json_decode(file_get_contents($reservation), true, flags: JSON_THROW_ON_ERROR)['templates'];
            $this->assertSame([], array_intersect(array_column($designs, 'source_id'), array_column($other, 'source_id')));
        }
        foreach ($designs as $design) {
            $source = SourceTemplatePreview::document(['slug' => 'ourwedding-'.$design['source_id']]);
            $this->assertNotNull($source, $design['name']);
            $this->assertFileExists(public_path($design['preview_image']));
            $this->assertStringNotContainsString('<script', $source['body']);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $source['body']);
            $design['source_preview'] = true;
            $row = ImportedTemplateCatalog::build([$design], default_wedding_blocks(), base_url(), public_path())[0];
            $blocks = normalize_visual_blocks($row['blocks']);
            $this->assertSame('ourwedding', SourceTemplatePreview::fromBlocks($blocks)['provider']);
            $data = $this->ownerData();
            $data['blocks'] = $blocks;
            $result = SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, $blocks), $data);
            $text = html_entity_decode(strip_tags($result['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->assertStringContainsString('Mira', $text, $design['name']);
            $this->assertStringContainsString('Bayu', $text, $design['name']);
            $this->assertStringNotContainsString('api.our-wedding.link', $result['body'], $design['name']);
        }
    }

    private function personalizedCatalogSource(int $sourceId, array $content = []): array
    {
        $source = SourceTemplatePreview::document(['slug' => 'ourwedding-'.$sourceId]);
        $this->assertNotNull($source);
        $blocks = [];
        foreach (SourceTemplatePreview::defaults($source) as $type => $defaults) {
            $blocks[] = ['type' => $type, 'content' => array_replace($defaults, $content[$type] ?? []), 'visible' => true];
        }
        $data = $this->ownerData();
        $data['blocks'] = $blocks;

        return SourceTemplatePreview::personalize(SourceTemplatePreview::compose($source, $blocks), $data);
    }

    private function document(): array
    {
        return ['provider' => 'ourwedding', 'source_id' => 161, 'head' => '', 'music' => '/music.mp3', 'demo_photos' => ['/demo.jpg'], 'body' => '<main><section data-source-cover><p data-ow-text="{{nama_panggilan_pria}} &amp; {{nama_panggilan_wanita}}">Elang &amp; Laila</p><a data-open-invite>Buka</a></section><div data-source-content><section data-source-kind="couple"><p data-ow-text="{{nama_wanita}}">Laila Anindita</p><p data-ow-text="{{nama_pria}}">Elang Prakoso</p><p data-ow-text="{{ayah_wanita}} &amp; {{ibu_wanita}}">Keluarga Contoh</p></section><section data-source-kind="events"><p data-ow-text="{{tanggal_pernikahan:year}}">2028</p><p data-ow-text="{{alamat:tempat}}">Villa Mawar</p><p data-ow-text="{{rd.0.title_schedule}}">Resepsi</p><a data-ow-href="{{link_lokasi}}" href="https://our-wedding.link">Map</a></section><section data-source-kind="gallery"><div data-ow-gallery><img src="/demo.jpg"></div></section><section data-source-kind="rsvp"><div data-type="rsvp"><form><input></form></div></section><section data-source-kind="gifts"><div data-type="gift">0660580697</div></section><audio id="playAudio"></audio></div></main>'];
    }

    private function ownerData(): array
    {
        return [
            'wedding' => ['id' => 8, 'title' => 'Mira dan Bayu', 'bride_name' => 'Mira Test', 'bride_nickname' => 'Mira', 'bride_parent' => 'Keluarga Mira', 'groom_name' => 'Bayu Test', 'groom_nickname' => 'Bayu', 'groom_parent' => 'Keluarga Bayu', 'cover_photo' => base_url('assets/images/category-covers/wedding.jpg')],
            'guest' => null, 'events' => [['title' => 'Akad Pemilik', 'event_type' => 'akad', 'event_date' => '2029-07-20', 'event_time' => '10:30', 'venue' => 'Gedung Baru', 'address' => 'Jalan Pemilik', 'map_url' => 'https://maps.google.com/?q=Baru']],
            'gifts' => [['bank_name' => 'Bank Pemilik', 'account_number' => '1234509876', 'account_name' => 'Mira']],
            'gallery' => [['image_url' => base_url('assets/images/category-covers/wedding.jpg'), 'caption' => 'Galeri Pemilik']], 'comments' => [], 'runtimeCaps' => ['music' => true], 'isPreview' => false,
        ];
    }
}
