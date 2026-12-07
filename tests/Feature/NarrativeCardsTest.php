<?php

namespace Tests\Feature;

use App\Support\InvitationSections;
use Tests\TestCase;

class NarrativeCardsTest extends TestCase
{
    public function test_reported_template_has_separate_agenda_cards_without_the_repeating_photo(): void
    {
        $source = json_decode(file_get_contents(resource_path('catalog/indoinvite/previews/79.json')), true, flags: JSON_THROW_ON_ERROR);
        $result = InvitationSections::source($source);
        $xpath = $this->xpath($result['body']);
        $region = $xpath->query('//*[@id="c-susunan-acara-id"]')->item(0);
        $this->assertNotNull($region);
        $this->assertSame('agenda', $region->getAttribute('data-invitation-narrative'));
        $this->assertSame(4, $xpath->query('.//*[@data-invitation-agenda]/li', $region)->length);
        foreach (['Persiapan dan Kedatangan Tamu', '08 WIB', 'Akad Nikah', '10 WIB', 'Resepsi Pernikahan', '11 WIB', '14.00 WIB Sampai Acara Selesai', 'Hiburan dan makan siang'] as $text) {
            $this->assertStringContainsString($text, $region->textContent);
        }
        $this->assertSame(0, $xpath->query('.//*[local-name()="svg"]', $region)->length);
        $this->assertStringNotContainsString('background-image', $region->getAttribute('style'));
        $this->assertSame(1, $xpath->query('.//h1', $region)->length);
    }

    public function test_owner_story_is_preserved_in_individual_cards_with_safe_theme_attributes(): void
    {
        $source = ['provider' => 'indoinvite', 'source_id' => 79, 'head' => '', 'media_context' => ['pack' => 'burgundy'], 'body' => '<section id="owned" data-source-region="story"><h2>Kisah Kami</h2><div data-source-owner-body>2024|Pertemuan &amp; Kenangan|Kami bertemu.\n2025|Lamaran|Keluarga berkumpul.</div></section>'];
        $source['body'] = str_replace('\\n', "\n", $source['body']);
        $result = InvitationSections::source($source);
        $xpath = $this->xpath($result['body']);
        $this->assertSame(2, $xpath->query('//*[@data-invitation-story]/li/article')->length);
        $region = $xpath->query('//*[@id="owned"]')->item(0);
        $this->assertSame('burgundy', $region->getAttribute('data-narrative-theme'));
        $this->assertStringContainsString('Keluarga berkumpul.', $region->textContent);
        $this->assertStringContainsString('Kisah Kami', $region->textContent);
        $twice = InvitationSections::source($result);
        $this->assertSame(2, $this->xpath($twice['body'])->query('//*[@data-invitation-story]/li/article')->length);
        $html = InvitationSections::story('<script>alert(1)</script>|Cerita & kenangan', 'wedding', ['pack' => '"><script>']);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('data-narrative-theme="garden"', $html);
    }

    public function test_source_templates_have_stable_varied_card_layouts_and_keep_editor_bindings(): void
    {
        $layouts = [];
        for ($id = 79; $id < 85; $id++) {
            $source = ['provider' => 'indoinvite', 'source_id' => $id, 'head' => '', 'body' => '<section class="susunan_acara_cli" data-block-uid="keep" data-source-region="schedule"><h1 data-inline-field="title">Agenda</h1><div class="timeline-article"><div class="content-left"><p data-inline-field="subtitle" contenteditable="true">Akad</p><p>Doa bersama.</p></div><div class="content-right"><p>10.00 WIB</p></div></div></section>'];
            $first = InvitationSections::source($source, true);
            $second = InvitationSections::source($source, true);
            $region = $this->xpath($first['body'])->query('//*[@data-block-uid="keep"]')->item(0);
            $layouts[] = $region->getAttribute('data-narrative-variant');
            $this->assertSame($first['body'], $second['body']);
            $this->assertSame(1, $this->xpath($first['body'])->query('//*[@data-inline-field="subtitle" and @contenteditable="true"]')->length);
        }
        $this->assertGreaterThanOrEqual(3, count(array_unique($layouts)));
    }

    public function test_owner_agenda_keeps_custom_times_copy_and_inline_editor_target(): void
    {
        $source = ['source_id' => 79, 'head' => '', 'body' => '<section class="susunan_acara_cli" id="owner-agenda"><h2>Acara Keluarga</h2><div data-source-owner-body data-inline-field="body">08.30 WITA|Penyambutan|Keluarga menyambut tamu.\n10.00 WITA|Doa &amp; Ramah Tamah</div></section>'];
        $source['body'] = str_replace('\\n', "\n", $source['body']);
        $result = InvitationSections::source($source);
        $xpath = $this->xpath($result['body']);
        $this->assertSame(2, $xpath->query('//*[@data-invitation-agenda]/li')->length);
        $this->assertSame(1, $xpath->query('//*[@data-source-owner-body and @data-inline-field="body"]')->length);
        foreach (['08.30 WITA', 'Penyambutan', 'Keluarga menyambut tamu.', '10.00 WITA', 'Doa & Ramah Tamah'] as $text) {
            $this->assertStringContainsString($text, $xpath->query('//*[@id="owner-agenda"]')->item(0)->textContent);
        }
    }

    public function test_source_story_cards_retain_customer_photos_and_escape_their_titles(): void
    {
        $source = ['source_id' => 79, 'head' => '', 'body' => '<section class="story_cli"><h2>Kisah Kami</h2><div class="story-card"><img src="/uploads/weddings/7/image/first-meeting.jpg"><h3>Pertemuan &amp; Kenangan</h3><p>2024</p><p>Foto pertemuan kami.</p></div><div class="story-card"><img src="javascript:alert(1)"><h3>Lamaran</h3><p>Keluarga berkumpul.</p></div></section>'];
        $result = InvitationSections::source($source);
        $xpath = $this->xpath($result['body']);
        $this->assertSame('/uploads/weddings/7/image/first-meeting.jpg', $xpath->query('//*[@data-invitation-story]/li[1]//img')->item(0)->getAttribute('src'));
        $this->assertStringNotContainsString('javascript:', $result['body']);
        $this->assertStringContainsString('Pertemuan &amp; Kenangan', $result['body']);
    }

    public function test_nested_schedule_navigation_targets_are_kept(): void
    {
        $source = ['source_id' => 79, 'head' => '', 'body' => '<section id="schedule-section" data-source-region="schedule"><div id="schedule-anchor" class="susunan_acara_cli"><h2>Agenda</h2><div class="timeline-article"><div class="content-left"><p>Akad</p><p>Doa bersama.</p></div><div class="content-right"><p>10.00 WIB</p></div></div></div></section>'];
        $xpath = $this->xpath(InvitationSections::source($source)['body']);
        $this->assertSame(1, $xpath->query('//*[@id="schedule-section"]//*[@id="schedule-anchor"]//*[@data-invitation-agenda]')->length);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new \DOMXPath($dom);
    }
}
