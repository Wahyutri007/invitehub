<?php

namespace Tests\Feature;

use App\Support\InvitationIllustrations;
use App\Support\InvitationSections;
use App\Support\InvitationWorkspace;
use App\Support\SourceTemplatePreview;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvitationWorkspaceTest extends TestCase
{
    public function test_separate_receptions_keep_independent_dates_and_locations(): void
    {
        $events = InvitationWorkspace::validateEvents(['reception_mode' => 'separate', 'events' => [
            'resepsi' => ['enabled' => 1, 'title' => 'Resepsi perempuan', 'event_date' => '2027-01-12', 'event_time' => '10.00 WIB', 'venue' => 'Rumah perempuan', 'address' => 'Bandung'],
            'lainnya' => ['enabled' => 1, 'title' => 'Resepsi laki-laki', 'event_date' => '2027-01-15', 'event_time' => '19.00 WIB', 'venue' => 'Rumah laki-laki', 'address' => 'Solo'],
        ]]);
        $this->assertSame('2027-01-12', $events['resepsi']['event_date']);
        $this->assertSame('Solo', $events['lainnya']['address']);
    }

    public function test_invalid_event_date_and_unsafe_map_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        InvitationWorkspace::validateEvents(['reception_mode' => 'together', 'events' => [
            'resepsi' => ['enabled' => 1, 'title' => 'Resepsi', 'event_date' => '2027-02-30', 'event_time' => '10.00', 'venue' => 'Rumah', 'map_url' => 'javascript:alert(1)'],
        ]]);
    }

    public function test_side_filter_keeps_akad_and_only_the_selected_reception(): void
    {
        $events = [['event_type' => 'akad'], ['event_type' => 'resepsi'], ['event_type' => 'lainnya']];
        $meta = ['reception_mode' => 'separate'];
        $this->assertSame(['akad', 'resepsi'], array_column(InvitationWorkspace::eventsForSide($events, $meta, 'bride'), 'event_type'));
        $this->assertSame(['akad', 'lainnya'], array_column(InvitationWorkspace::eventsForSide($events, $meta, 'groom'), 'event_type'));
        $this->assertCount(3, InvitationWorkspace::eventsForSide($events, $meta, 'both'));
        $this->assertSame(['akad', 'resepsi'], array_column(InvitationWorkspace::eventsForSide($events, ['reception_mode' => 'together'], 'groom'), 'event_type'));
        $this->assertCount(3, InvitationWorkspace::eventsForSide($events, [], 'both'), 'Legacy extra events remain visible.');
    }

    public function test_personal_guest_side_cannot_be_changed_with_the_query_string(): void
    {
        $meta = ['guest_sides' => ['31' => 'bride']];
        $this->assertSame('bride', InvitationWorkspace::resolveSide($meta, ['id' => 31], 'groom'));
        $this->assertSame('both', InvitationWorkspace::resolveSide([], null, '<script>'));
        $this->assertSame('groom', InvitationWorkspace::resolveSide([], null, 'groom'));
    }

    public function test_editing_or_removing_a_component_preserves_original_design(): void
    {
        $blocks = [
            ['block_uid' => 'cover', 'block_type' => 'cover', 'is_visible' => 1, 'content' => ['title' => 'Wedding'], 'style' => ['sourceTemplate' => 9]],
            ['block_uid' => 'story', 'block_type' => 'story', 'is_visible' => 1, 'content' => ['body' => 'Old'], 'style' => ['backgroundImage' => '/original.jpg']],
        ];
        $updated = InvitationWorkspace::updateComponents($blocks, ['story' => ['title' => 'Cerita kami', 'body' => 'Pertemuan kami', 'visible' => 1, 'style' => ['sourceTemplate' => 100]]]);
        $this->assertSame($blocks[1]['style'], $updated[1]['style']);
        $this->assertSame('Pertemuan kami', $updated[1]['content']['body']);
        $this->assertSame('cover', InvitationWorkspace::updateComponents($blocks, ['story' => ['remove' => 1]])[0]['block_uid']);
        $this->assertCount(1, InvitationWorkspace::updateComponents($blocks, ['story' => ['remove' => 1]]));
        $this->assertCount(2, InvitationWorkspace::updateComponents($blocks, ['foreign-uid' => ['remove' => 1]]));
    }

    public function test_reception_updates_are_atomic_and_keep_saved_second_reception(): void
    {
        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE weddings (id INTEGER PRIMARY KEY, invitation_meta TEXT)');
        $pdo->exec('CREATE TABLE wedding_events (id INTEGER PRIMARY KEY AUTOINCREMENT, wedding_id INTEGER, event_type TEXT, title TEXT, event_date TEXT, event_time TEXT, venue TEXT, address TEXT, map_url TEXT)');
        $pdo->prepare('INSERT INTO weddings VALUES (?,?)')->execute([7, json_encode(['primary_name' => 'Naya', 'guest_sides' => ['4' => 'groom']])]);
        $input = ['reception_mode' => 'separate', 'events' => [
            'resepsi' => ['enabled' => 1, 'title' => 'Perempuan', 'event_date' => '2027-01-12', 'event_time' => '10.00', 'venue' => 'Bandung'],
            'lainnya' => ['enabled' => 1, 'title' => 'Laki-laki', 'event_date' => '2027-01-15', 'event_time' => '19.00', 'venue' => 'Solo'],
        ]];
        InvitationWorkspace::saveEvents($pdo, 7, $input);
        $input['reception_mode'] = 'together';
        InvitationWorkspace::saveEvents($pdo, 7, $input);
        $this->assertSame('Solo', $pdo->query("SELECT venue FROM wedding_events WHERE event_type='lainnya'")->fetchColumn());
        $meta = json_decode($pdo->query('SELECT invitation_meta FROM weddings WHERE id=7')->fetchColumn(), true);
        $this->assertSame('Naya', $meta['primary_name']);
        $this->assertSame('groom', $meta['guest_sides'][4]);
        $before = $pdo->query('SELECT * FROM wedding_events')->fetchAll();
        $input['events']['resepsi']['venue'] = 'Should not save';
        $input['events']['resepsi']['map_url'] = 'javascript:alert(1)';
        try {
            InvitationWorkspace::saveEvents($pdo, 7, $input);
            $this->fail('Unsafe map must be rejected.');
        } catch (ValidationException) {
            $this->assertSame($before, $pdo->query('SELECT * FROM wedding_events')->fetchAll());
        }
    }

    public function test_side_links_preserve_personal_and_preview_query_parameters(): void
    {
        $this->assertSame('https://invite.test/u/naya?to=guest&side=bride', InvitationWorkspace::sideUrl('https://invite.test/u/naya?to=guest', 'bride'));
        $this->assertSame('https://invite.test/u/naya?preview=1&side=groom', InvitationWorkspace::sideUrl('https://invite.test/u/naya?preview=1', 'groom'));
        $this->assertSame('/u/naya', InvitationWorkspace::sideUrl('/u/naya', 'invalid'));
    }

    public function test_indonesian_time_ranges_use_the_start_time_and_correct_timezone(): void
    {
        $this->assertSame('2027-01-12T10:00:00+07:00', InvitationWorkspace::eventStart(['event_date' => '2027-01-12', 'event_time' => '10.00–13.00 WIB'])->toIso8601String());
        $this->assertSame('2027-01-12T19:30:00+08:00', InvitationWorkspace::eventStart(['event_date' => '2027-01-12', 'event_time' => '19:30 WITA – selesai'])->toIso8601String());
    }

    public function test_nested_source_gallery_can_be_replaced_with_user_photos(): void
    {
        $document = ['provider' => 'akaddigitech', 'source_id' => 1, 'head' => '', 'body' => '<section data-source-kind="gallery"><div data-source-region="gallery">Demo photo</div></section>'];
        $result = SourceTemplatePreview::personalize($document, [
            'wedding' => ['id' => 1, 'title' => 'Naya & Arga'], 'guest' => null, 'events' => [],
            'gallery' => [['image_url' => '/uploads/real-photo.jpg', 'caption' => 'Foto kami']], 'gifts' => [],
            'comments' => [], 'runtimeCaps' => [], 'isPreview' => false,
        ]);
        $this->assertStringContainsString('/uploads/real-photo.jpg', $result['body']);
        $this->assertStringNotContainsString('Demo photo', $result['body']);
    }

    public function test_event_form_renders_saved_separate_dates_and_error_input(): void
    {
        $html = view('workspace.tabs.events', ['input' => [], 'meta' => ['reception_mode' => 'separate'], 'eventsByType' => [
            'resepsi' => ['event_date' => '2027-01-12', 'venue' => 'Bandung'],
            'lainnya' => ['event_date' => '2027-01-15', 'venue' => 'Solo'],
        ]])->render();
        $this->assertStringContainsString('2027-01-12', $html);
        $this->assertStringContainsString('2027-01-15', $html);
        $this->assertStringContainsString('Solo', $html);
    }

    public function test_component_fields_reject_arrays_instead_of_losing_content(): void
    {
        $this->expectException(ValidationException::class);
        InvitationWorkspace::updateComponents([['block_uid' => 'story', 'block_type' => 'story', 'content' => ['body' => 'Keep this']]], ['story' => ['body' => ['invalid']]]);
    }

    public function test_turning_music_off_does_not_restore_the_sample_track(): void
    {
        $document = ['provider' => 'indoinvite', 'source_id' => 1, 'head' => '', 'body' => '<audio src="/demo.mp3"></audio>', 'music' => '/demo.mp3'];
        $result = SourceTemplatePreview::personalize($document, [
            'wedding' => ['id' => 1, 'title' => 'Naya & Arga', 'invitation_meta' => '{"music_enabled":false}', 'music_url' => ''],
            'guest' => null, 'events' => [], 'gallery' => [], 'gifts' => [], 'comments' => [], 'runtimeCaps' => ['music' => true], 'isPreview' => false,
        ]);
        $this->assertStringNotContainsString('/demo.mp3', $result['body']);
    }

    public function test_music_can_keep_an_existing_local_upload(): void
    {
        $this->assertSame('/uploads/song.mp3', InvitationWorkspace::validateMusicUrl('/uploads/song.mp3'));
        $this->expectException(ValidationException::class);
        InvitationWorkspace::validateMusicUrl('javascript:alert(1)');
    }

    public function test_customer_uploads_survive_the_default_illustration_layer(): void
    {
        $wedding = InvitationIllustrations::wedding(['cover_photo' => '/uploads/weddings/7/image/cover.jpg']);
        $this->assertSame('/uploads/weddings/7/image/cover.jpg', $wedding['cover_photo']);
        $media = InvitationIllustrations::media([['image_url' => '/uploads/weddings/7/image/gallery.jpg']]);
        $this->assertSame('/uploads/weddings/7/image/gallery.jpg', $media[0]['image_url']);
        $result = InvitationSections::source(['body' => '<div class="foto_cli"><img src="/uploads/weddings/7/image/cover.jpg"></div>', 'head' => '', 'demo_photos' => []]);
        $this->assertStringContainsString('/uploads/weddings/7/image/cover.jpg', $result['body']);
    }

    public function test_legacy_customer_cdn_photos_are_preserved(): void
    {
        $photo = 'https://cdn.example.com/my-wedding.jpg';
        $wedding = InvitationIllustrations::wedding(['cover_photo' => $photo]);
        $this->assertSame($photo, $wedding['cover_photo']);
        $media = InvitationIllustrations::media([['image_url' => $photo]]);
        $this->assertSame($photo, $media[0]['image_url']);
    }
}
