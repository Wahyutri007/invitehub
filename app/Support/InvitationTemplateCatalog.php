<?php

namespace App\Support;

use RuntimeException;

final class InvitationTemplateCatalog
{
    public const PER_EVENT_TYPE_COUNT = 50;

    public const TEMPLATE_COUNT = 450;

    private const EVENT_TYPES = [
        'general', 'wedding', 'aqiqah', 'graduation', 'birthday',
        'engagement', 'thanksgiving', 'corporate', 'religious',
    ];

    private const PALETTES = [
        ['#7a4c58', '#f7edf0', '#351c25', '#fff9fb'],
        ['#9b762d', '#fff4d8', '#3f2d0c', '#fffaf0'],
        ['#496b58', '#eef5ed', '#20372a', '#f9fcf8'],
        ['#315f72', '#eaf4f7', '#17323d', '#f7fcfd'],
        ['#8a5948', '#f9eee8', '#442a21', '#fffaf7'],
        ['#5c557d', '#f0eef8', '#2d2943', '#fbfaff'],
        ['#b04f6b', '#fcecf2', '#512133', '#fff8fa'],
        ['#41766d', '#eaf6f3', '#1d3b36', '#f8fdfc'],
        ['#86652d', '#f8f1df', '#3e2e12', '#fffdf7'],
        ['#7a526f', '#f6edf4', '#382333', '#fdf9fc'],
        ['#43618c', '#edf2fa', '#1d2e49', '#fafcff'],
        ['#965f3b', '#f8eee6', '#452818', '#fffaf6'],
        ['#637249', '#f1f5e9', '#2c3820', '#fbfdf8'],
        ['#9a4751', '#faecee', '#491d23', '#fff9fa'],
        ['#3f6f83', '#eaf3f6', '#193743', '#f8fcfd'],
        ['#735f46', '#f5f0e8', '#352b20', '#fcfaf7'],
        ['#526a7a', '#edf3f6', '#24343e', '#fafcfd'],
        ['#77604f', '#f6efe9', '#392b23', '#fdfaf8'],
        ['#2f746b', '#e9f6f2', '#153a35', '#f7fdfb'],
        ['#8b4e7b', '#f8edf5', '#421f3a', '#fef9fc'],
        // Vivid / jewel-tone additions -- more saturated and higher contrast
        // than the muted set above, for a livelier, more "mewah" (premium)
        // feel where a category calls for it.
        ['#0f5c46', '#eafaf1', '#06281d', '#f5fffb'], // 20 emerald + mint
        ['#1e3a6e', '#eef2fb', '#0c1c3b', '#f8faff'], // 21 sapphire + ivory
        ['#8c1f3a', '#fdeef1', '#3f0c18', '#fff8f9'], // 22 ruby + blush
        ['#5b2d73', '#f4ecfa', '#291433', '#fbf7fe'], // 23 amethyst + lilac
        ['#b8863a', '#fff6e3', '#5a3d15', '#fffdf6'], // 24 champagne gold
        ['#a85f5a', '#fdeeec', '#4a2422', '#fff9f8'], // 25 rose gold + blush
        ['#c9a13b', '#faf6ec', '#111319', '#fffdf7'], // 26 midnight + gold
        ['#0f6e6a', '#eaf7f5', '#0a2f2d', '#f7fffe'], // 27 teal + copper
        ['#6e1f2e', '#fbeee7', '#33101a', '#fffaf6'], // 28 burgundy + champagne
    ];

    private const EVENT_PALETTES = [
        'general' => [0, 2, 3, 8, 24],
        'wedding' => [0, 1, 6, 24, 25],
        'aqiqah' => [2, 3, 7, 8, 23],
        'graduation' => [1, 3, 10, 13, 26],
        'birthday' => [3, 5, 6, 19, 22],
        'engagement' => [0, 4, 6, 9, 25],
        'thanksgiving' => [2, 4, 8, 12, 28],
        'corporate' => [3, 10, 14, 16, 21],
        'religious' => [1, 2, 7, 8, 20],
    ];

    /** Curated, license-clear photo per invitation type -- see
     *  public/assets/images/category-covers/SOURCES.md. Blended as a mood
     *  layer under the generated pattern art so every design in a category
     *  shares a warm, photographic undertone instead of a flat gradient. */
    private const CATEGORY_PHOTOS = [
        'general' => 'general.jpg', 'wedding' => 'wedding.jpg', 'aqiqah' => 'aqiqah.jpg',
        'graduation' => 'graduation.jpg', 'birthday' => 'birthday.jpg', 'engagement' => 'engagement.jpg',
        'thanksgiving' => 'thanksgiving.jpg', 'corporate' => 'corporate.jpg', 'religious' => 'religious.jpg',
    ];

    private const EVENT_DECORATION_CATEGORIES = [
        'general' => ['Minimal', 'Geometris', 'Botanical', 'Klasik', 'Alam'],
        'wedding' => ['Floral', 'Botanical', 'Klasik', 'Lamaran', 'Nusantara'],
        'aqiqah' => ['Anak', 'Islami', 'Celestial', 'Botanical'],
        'graduation' => ['Wisuda', 'Geometris', 'Minimal', 'Klasik'],
        'birthday' => ['Perayaan', 'Anak', 'Celestial'],
        'engagement' => ['Lamaran', 'Floral', 'Botanical', 'Klasik'],
        'thanksgiving' => ['Syukuran', 'Botanical', 'Islami', 'Floral', 'Klasik'],
        'corporate' => ['Korporat', 'Geometris', 'Minimal'],
        'religious' => ['Islami', 'Geometris', 'Celestial', 'Botanical'],
    ];

    private const FAMILY_NAMES = [
        'Aurora', 'Nusantara', 'Seruni', 'Aksara', 'Lentera',
        'Arunika', 'Purnama', 'Selaras', 'Cakrawala', 'Kirana',
    ];

    private const MOTIF_NAMES = [
        'Botanical', 'Kawung', 'Editorial', 'Celestial', 'Geometric',
        'Celebration', 'Laurel', 'Ribbon', 'Arch', 'Watercolor',
    ];

    private const CATEGORY_NAMES = [
        'botanical', 'nusantara', 'editorial', 'celestial', 'modern',
        'festive', 'academic', 'corporate', 'sacred', 'watercolor',
    ];

    private const COPY = [
        'general' => ['Undangan Istimewa', 'Mari hadir dan menjadi bagian dari momen yang berarti ini.', 'Tentang Acara'],
        'wedding' => ['The Wedding Of', 'Kami mengundang Anda untuk hadir di hari bahagia kami.', 'Profil Mempelai'],
        'aqiqah' => ['Tasyakuran Aqiqah', 'Dengan penuh syukur, kami mengundang Anda untuk mendoakan buah hati kami.', 'Buah Hati Kami'],
        'graduation' => ['Graduation Celebration', 'Mari merayakan pencapaian dan langkah baru bersama kami.', 'Profil Wisudawan'],
        'birthday' => ['Birthday Celebration', 'Kehadiran Anda akan membuat perayaan ini semakin berkesan.', 'Tentang Perayaan'],
        'engagement' => ['Engagement Day', 'Kami mengundang Anda untuk menyaksikan awal langkah kami.', 'Profil Pasangan'],
        'thanksgiving' => ['Tasyakuran', 'Dengan rasa syukur, kami mengundang Anda untuk hadir bersama.', 'Tentang Syukuran'],
        'corporate' => ['You Are Invited', 'Bergabunglah dalam agenda dan pertemuan istimewa kami.', 'Tentang Agenda'],
        'religious' => ['Undangan Silaturahmi', 'Mari hadir, bersilaturahmi, dan mengikuti acara bersama.', 'Tentang Acara'],
    ];

    private const PREFERRED_COMPONENTS = [
        'general' => ['save-date', 'guest-qr', 'schedule', 'gallery', 'map', 'rsvp', 'host-contact'],
        'wedding' => ['couple', 'prayer', 'story', 'countdown', 'events', 'gallery', 'save-date', 'map', 'rsvp', 'gifts', 'comments'],
        'aqiqah' => ['prayer', 'couple', 'gallery', 'save-date', 'events', 'map', 'rsvp', 'gifts', 'comments'],
        'graduation' => ['couple', 'photo-showcase', 'story', 'save-date', 'events', 'guest-qr', 'map', 'comments'],
        'birthday' => ['photo-carousel', 'countdown', 'events', 'save-date', 'menu-highlight', 'map', 'rsvp', 'gifts', 'comments'],
        'engagement' => ['couple', 'prayer', 'story', 'photo-collage', 'save-date', 'events', 'map', 'rsvp', 'gifts'],
        'thanksgiving' => ['prayer', 'quote', 'gallery', 'save-date', 'events', 'menu-highlight', 'map', 'rsvp', 'gifts'],
        'corporate' => ['sponsor-wall', 'schedule', 'event-video', 'guest-qr', 'save-date', 'parking-guide', 'map', 'rsvp', 'host-contact'],
        'religious' => ['prayer', 'quote', 'adab', 'protocol', 'schedule', 'save-date', 'events', 'map', 'rsvp', 'comments'],
    ];

    /** Cover full-screen loader flourishes -- every value here has a matching
     *  [data-loader-style="..."] rule in cinematic-invitation-v66.css. */
    private const LOADER_STYLES = ['monogram', 'ring', 'curtain', 'shimmer', 'petals'];

    /** Cover ambient particle effects per event type, cycled by design variant
     *  so the 50 designs in a category don't all render the identical layer
     *  (or none at all). Every entry has a matching .invite-ambient-layer.is-*
     *  rule in cinematic-invitation-v66.css. */
    private const AMBIENT_CYCLES = [
        'general' => ['sparkles', 'none', 'dust', 'sparkles', 'none'],
        'wedding' => ['petals', 'none', 'sparkles', 'petals', 'none'],
        'aqiqah' => ['leaves', 'none', 'stars', 'leaves', 'none'],
        'graduation' => ['confetti', 'dust', 'none', 'sparkles', 'none'],
        'birthday' => ['confetti', 'none', 'sparkles', 'confetti', 'none'],
        'engagement' => ['petals', 'sparkles', 'none', 'petals', 'sparkles'],
        'thanksgiving' => ['leaves', 'none', 'dust', 'leaves', 'sparkles'],
        'corporate' => ['dust', 'none', 'none', 'dust', 'none'],
        'religious' => ['stars', 'none', 'dust', 'stars', 'none'],
    ];

    public static function generate(array $definitions, array $decorations, string $assetBaseUrl): array
    {
        if (!isset($definitions['cover'], $definitions['footer'])) {
            throw new RuntimeException('Komponen cover dan footer wajib tersedia untuk membuat katalog.');
        }

        $assetBaseUrl = rtrim($assetBaseUrl, '/');
        $middleTypes = array_values(array_diff(array_keys($definitions), ['cover', 'footer']));
        if (count($middleTypes) < 7) {
            throw new RuntimeException('Komponen aktif belum cukup untuk membuat variasi template.');
        }

        $templates = [];
        $regionalThemes = NusantaraThemes::all();
        $seenSequences = [];

        for ($index = 0; $index < self::TEMPLATE_COUNT; $index++) {
            $number = $index + 1;
            $eventIndex = intdiv($index, self::PER_EVENT_TYPE_COUNT);
            $designIndex = $index % self::PER_EVENT_TYPE_COUNT;
            $eventType = self::EVENT_TYPES[$eventIndex];
            $familyIndex = intdiv($designIndex, 10);
            $motifIndex = $designIndex % 10;
            $familyName = self::FAMILY_NAMES[($familyIndex + $eventIndex) % count(self::FAMILY_NAMES)];
            $motifName = self::MOTIF_NAMES[$motifIndex];
            $eventPalettes = self::EVENT_PALETTES[$eventType] ?? array_keys(self::PALETTES);
            $paletteIndex = $eventPalettes[($designIndex + $eventIndex) % count($eventPalettes)];
            $palette = self::PALETTES[$paletteIndex];
            $regionalTheme = $regionalThemes[$designIndex % count($regionalThemes)];
            $palette = [$regionalTheme['style']['accentColor'], $regionalTheme['style']['backgroundColor'], '#302820', $regionalTheme['style']['backgroundColor']];
            $name = self::COPY[$eventType][0] . ' - ' . $familyName . ' ' . $motifName;
            $slug = 'catalog-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT) . '-' . $eventType . '-' . strtolower($familyName) . '-' . strtolower($motifName);
            $middleCount = 10 + ($designIndex % 7);
            $types = self::uniqueComponentSequence($middleTypes, $eventType, $middleCount, $index, $seenSequences);
            $previewUrl = $assetBaseUrl . '/template-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT) . '.webp';
            $backgroundFile = 'template-background-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT) . '.webp';
            $backgroundUrl = $assetBaseUrl . '/backgrounds/' . $backgroundFile;
            $blocks = [];
            $allTypes = array_merge(['cover'], $types, ['footer']);

            foreach ($allTypes as $position => $type) {
                $blocks[] = self::makeBlock(
                    $definitions[$type],
                    $decorations,
                    $type,
                    $eventType,
                    $index,
                    $position,
                    $palette,
                    $backgroundUrl
                );
            }

            $blocks = NusantaraThemes::apply($blocks, $regionalTheme);
            $blocks[0]['style']['backgroundImage'] = $backgroundUrl;
            $templates[] = [
                'name' => $name . ' · ' . $regionalTheme['province'],
                'slug' => $slug,
                'category' => 'nusantara',
                'event_type' => $eventType,
                'description' => $regionalTheme['province'] . ' · Inspirasi ' . $regionalTheme['traditions'] . '. ' . self::description($eventType, $name, count($blocks), $motifIndex),
                'preview_image' => $previewUrl,
                'preview_file' => 'template-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT) . '.webp',
                'background_file' => $backgroundFile,
                'background_image' => $backgroundUrl,
                'primary_color' => $palette[0],
                'secondary_color' => $palette[1],
                'blocks' => $blocks,
                'regional_scene' => $regionalTheme['scene']['id'],
                'is_premium' => $number % 4 === 0 ? 1 : 0,
                'status' => 'active',
                'sort_order' => 1000 + ($number * 10),
                'design_index' => $designIndex,
                'event_design_index' => $eventIndex,
            ];
        }

        return $templates;
    }

    public static function renderPreviewAssets(array $templates, string $directory): void
    {
        if (!extension_loaded('gd') || !function_exists('imagewebp')) {
            throw new RuntimeException('Ekstensi GD dengan dukungan WebP diperlukan untuk membuat preview template.');
        }
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder preview template tidak dapat dibuat.');
        }

        $backgroundDirectory = $directory . DIRECTORY_SEPARATOR . 'backgrounds';
        if (!is_dir($backgroundDirectory) && !mkdir($backgroundDirectory, 0775, true) && !is_dir($backgroundDirectory)) {
            throw new RuntimeException('Folder background template tidak dapat dibuat.');
        }

        $sourceMtime = max(
            (int)(filemtime(__FILE__) ?: 0),
            (int)(filemtime(config_path('invitation-builder.php')) ?: 0),
            (int)(filemtime(public_path('assets/images/nusantara/manifest.json')) ?: 0)
        );

        foreach ($templates as $template) {
            $file = basename((string)($template['preview_file'] ?? ''));
            $backgroundFile = basename((string)($template['background_file'] ?? ''));
            if ($file === '' || $backgroundFile === '') continue;
            $backgroundPath = $backgroundDirectory . DIRECTORY_SEPARATOR . $backgroundFile;
            $previewPath = $directory . DIRECTORY_SEPARATOR . $file;

            if (!is_file($backgroundPath) || (int)filemtime($backgroundPath) < $sourceMtime) {
                self::renderBackground($template, $backgroundPath);
            }
            if (!is_file($previewPath) || (int)filemtime($previewPath) < $sourceMtime) {
                self::renderPreview($template, $previewPath);
            }
        }
    }

    private static function uniqueComponentSequence(array $available, string $eventType, int $count, int $index, array &$seen): array
    {
        $preferred = array_values(array_filter(
            self::PREFERRED_COMPONENTS[$eventType] ?? [],
            static fn(string $type): bool => in_array($type, $available, true)
        ));

        for ($attempt = 0; $attempt < 600; $attempt++) {
            $priority = $preferred;
            usort($priority, static function (string $left, string $right) use ($index, $attempt): int {
                return strcmp(hash('sha256', 'priority:' . $index . ':' . $attempt . ':' . $left), hash('sha256', 'priority:' . $index . ':' . $attempt . ':' . $right));
            });
            $candidates = $available;
            usort($candidates, static function (string $left, string $right) use ($index, $attempt): int {
                return strcmp(hash('sha256', 'catalog:' . $index . ':' . $attempt . ':' . $left), hash('sha256', 'catalog:' . $index . ':' . $attempt . ':' . $right));
            });
            $sequence = [];
            foreach (array_merge($priority, $candidates) as $type) {
                if (!in_array($type, $sequence, true)) $sequence[] = $type;
                if (count($sequence) >= min($count, count($available))) break;
            }
            $signature = implode('|', $sequence);
            if (!isset($seen[$signature])) {
                $seen[$signature] = true;
                return $sequence;
            }
        }

        throw new RuntimeException('Tidak dapat membentuk kombinasi komponen template yang unik.');
    }

    private static function makeBlock(array $definition, array $decorations, string $type, string $eventType, int $templateIndex, int $position, array $palette, string $backgroundUrl): array
    {
        $content = array_merge([
            'title' => '', 'subtitle' => '', 'body' => '', 'button_label' => '', 'button_url' => '',
        ], is_array($definition['content'] ?? null) ? $definition['content'] : []);
        $copy = self::COPY[$eventType];

        if ($type === 'cover') {
            $content['title'] = $copy[0];
            $content['subtitle'] = $copy[1];
            $content['button_label'] = ['Buka Undangan', 'Lihat Detail', 'Masuk ke Acara', 'Mulai'][($templateIndex + 1) % 4];
        } elseif ($type === 'couple') {
            $content['title'] = $copy[2];
            $content['subtitle'] = '{nama_utama}' . (in_array($eventType, ['wedding', 'engagement'], true) ? ' & {nama_pendamping}' : '');
        } elseif ($type === 'events') {
            $content['title'] = ['Waktu & Tempat', 'Agenda Utama', 'Detail Kehadiran', 'Jadwal Acara'][$templateIndex % 4];
            $content['subtitle'] = 'Catat tanggal dan lokasi {judul_acara}.';
        } elseif ($type === 'intro') {
            $content['title'] = ['Salam Hangat', 'Dengan Bahagia', 'Selamat Datang', 'Sebuah Undangan'][$templateIndex % 4];
            $content['body'] = 'Merupakan kehormatan bagi kami apabila Anda berkenan hadir dan berbagi momen dalam {judul_acara}.';
        } elseif ($type === 'quote') {
            $content['title'] = ['Pesan Hari Ini', 'Sepenggal Makna', 'Doa & Harapan', 'Catatan Istimewa'][$templateIndex % 4];
            $content['body'] = ['Kebersamaan membuat setiap perayaan menjadi lebih bermakna.', 'Satu momen, banyak cerita, dan kenangan yang tinggal selamanya.', 'Semoga langkah baik ini dipenuhi kebahagiaan dan keberkahan.', 'Kehadiran Anda adalah bagian terbaik dari hari istimewa kami.'][$templateIndex % 4];
        } elseif ($type === 'footer') {
            $content['title'] = ['Terima Kasih', 'Sampai Berjumpa', 'Dengan Hormat', 'Salam Hangat'][$templateIndex % 4];
            $content['body'] = 'Atas perhatian, kehadiran, dan doa baik Anda, kami mengucapkan terima kasih.';
        }

        $systems = [
            ['font' => 'editorial', 'title' => 'editorial', 'align' => 'left',   'tone' => 'paper'],
            ['font' => 'garamond',  'title' => 'garamond',  'align' => 'center', 'tone' => 'botanical'],
            ['font' => 'modern',    'title' => 'modern',    'align' => 'left',   'tone' => 'mono'],
            ['font' => 'luxury',    'title' => 'luxury',    'align' => 'center', 'tone' => 'night'],
            ['font' => 'humanist',  'title' => 'copperplate','align' => 'center','tone' => 'heritage'],
            ['font' => 'bodoni',    'title' => 'bodoni',    'align' => 'center', 'tone' => 'rose'],
            ['font' => 'humanist',  'title' => 'garamond',  'align' => 'left',   'tone' => 'sage'],
            ['font' => 'geometric', 'title' => 'modern',    'align' => 'left',   'tone' => 'corporate'],
            ['font' => 'cambria',   'title' => 'cambria',   'align' => 'center', 'tone' => 'classic'],
            ['font' => 'rounded',   'title' => 'rounded',   'align' => 'center', 'tone' => 'celebration'],
        ];
        $eventIndex = intdiv($templateIndex, self::PER_EVENT_TYPE_COUNT);
        $designIndex = $templateIndex % self::PER_EVENT_TYPE_COUNT;
        $family = intdiv($designIndex, 10);
        $variant = $designIndex % 10;
        $system = $systems[($family + $eventIndex) % count($systems)];
        $coverModes = ['full', 'split-left', 'split-right', 'card-left', 'card-right'];
        $coverMode = $coverModes[($variant + $family) % count($coverModes)];
        $isCover = $type === 'cover';
        $isFooter = $type === 'footer';
        $isFullCover = $isCover && $coverMode === 'full';
        $sectionBackgrounds = [$palette[3], '#ffffff', self::mixHex($palette[1], '#ffffff', 0.62)];
        $alignment = $isCover && $coverMode !== 'full' ? 'left' : $system['align'];
        $animation = ['fade-up', 'fade-in', 'fade-up', 'zoom-in'][($family + $position) % 4];
        $featuredFrame = in_array($variant, [1, 4, 7], true);
        $frameAnimations = ['pulse', 'glow', 'trace', 'breathe', 'shimmer'];
        $frameAnimation = $frameAnimations[($family + $variant) % count($frameAnimations)];
        $frame = $isCover ? [
            'preset' => 'frame-' . str_pad((string)((($family * 5 + $variant) % 100) + 1), 2, '0', STR_PAD_LEFT),
            'color' => $isFullCover ? '#ffffff' : $palette[0],
            'width' => $featuredFrame ? 2 : 1,
            'inset' => 14 + ($family % 3) * 4,
            'radius' => $family % 2 === 0 ? 0 : 12,
            'opacity' => $featuredFrame ? 0.72 : 0.24,
            'animation' => $frameAnimation,
        ] : [];

        $style = array_merge(is_array($definition['style'] ?? null) ? $definition['style'] : [], [
            'backgroundColor' => $isCover ? ($isFullCover ? $palette[2] : $palette[3]) : $sectionBackgrounds[($position + $family) % count($sectionBackgrounds)],
            'textColor' => $isFullCover ? '#ffffff' : $palette[2],
            'accentColor' => $palette[0],
            'alignment' => $alignment,
            'titleAlignment' => $alignment,
            'subtitleAlignment' => $alignment,
            'bodyAlignment' => $alignment,
            'paddingTop' => $isCover ? 76 : 68 + (($position + $variant) % 3) * 8,
            'paddingBottom' => $isCover ? 76 : 68 + (($position + $variant + 1) % 3) * 8,
            'minHeight' => $isCover ? 880 : ($isFooter ? 320 : 0),
            'fontFamily' => $system['font'],
            'titleFontFamily' => $system['title'],
            'subtitleFontFamily' => $system['font'],
            'bodyFontFamily' => $system['font'],
            'titleSize' => $isCover ? 54 + (($variant % 3) * 4) : 34 + (($family + $position) % 3) * 2,
            'subtitleSize' => $isCover ? 17 : 16,
            'bodySize' => 16,
            'titleWeight' => in_array($family, [0, 2, 7], true) ? 700 : 600,
            'titleLineHeight' => 1.08,
            'subtitleLineHeight' => 1.55,
            'bodyLineHeight' => 1.75,
            'titleLetterSpacing' => in_array($family, [0, 4, 7], true) ? 0.8 : 0,
            'animation' => $animation,
            'borderStyle' => $isCover && in_array($family, [4, 8], true) ? 'corners' : 'none',
            'borderColor' => $isFullCover ? '#ffffff' : $palette[0],
            'borderWidth' => 1,
            'borderRadius' => 0,
            'borderAnimation' => 'none',
            'borderInset' => 16,
            'backgroundImage' => $isCover ? $backgroundUrl : '',
            'backgroundPositionX' => [42, 50, 58, 36, 64][($variant + $family) % 5],
            'backgroundPositionY' => [42, 50, 58, 46, 54][($variant * 2 + $family) % 5],
            'backgroundScale' => 100 + (($variant + $family) % 5) * 5,
            'coverMediaMode' => $isCover ? $coverMode : 'full',
            'overlay' => $isFullCover ? 0.34 + (($family % 3) * 0.07) : 0,
            'decorations' => self::blockDecorations($decorations, $eventType, $templateIndex, $position, $type),
            'elements' => self::elementLayout($templateIndex, $position),
            'frame' => $frame,
            // Opening presets only exist as opening-01..opening-50 in the runtime
            // registry (see invitation-special-assets.js); anything outside that
            // range silently falls back to "none" and the cover never animates
            // in. $designIndex already runs 0..49 per event type, so offsetting
            // by 1 gives every one of the 50 designs its own distinct, valid
            // preset instead of colliding on (or breaking on) a shared one.
            'opening' => $isCover ? [
                'preset' => 'opening-' . str_pad((string)($designIndex + 1), 2, '0', STR_PAD_LEFT),
                'duration' => 1.15 + (($variant % 4) * 0.12),
                'opacity' => 1,
                'fit' => 'cover',
            ] : [],
            'cinematicMotion' => 'section-motion-' . str_pad((string)((($designIndex + $position * 7) % 50) + 1), 3, '0', STR_PAD_LEFT),
            'cinematicDuration' => .68 + (($variant % 5) * .12),
            'cinematicDelay' => ($position % 3) * .04,
            'cinematicParallax' => in_array($type, ['cover', 'gallery', 'photo-showcase'], true) ? 10 + (($variant % 4) * 4) : 0,
            'loaderStyle' => $isCover ? self::LOADER_STYLES[($family + $variant) % count(self::LOADER_STYLES)] : 'none',
            'loaderText' => 'Menyiapkan ' . self::COPY[$eventType][0],
            'loaderDuration' => 1 + (($variant % 4) * .18),
            'navigationStyle' => $isCover ? ($variant % 4 === 0 ? 'minimal' : 'dock') : 'none',
            'musicStyle' => ['disc', 'pill', 'minimal'][($family + $variant) % 3],
            'ambientEffect' => $isCover ? (self::AMBIENT_CYCLES[$eventType] ?? self::AMBIENT_CYCLES['general'])[$variant % 5] : 'none',
        ]);

        if ($type === 'gallery' || in_array((string)($definition['renderer'] ?? ''), ['gallery'], true)) {
            $layouts = ['free', 'grid', 'masonry', 'scroll-left', 'scroll-right', 'depth', 'convex', 'filmstrip', 'stack'];
            $positions = [[24, 31, 31, 39, -4], [73, 30, 34, 44, 5], [35, 73, 39, 36, 3], [78, 72, 28, 38, -5]];
            $mediaItems = [];
            for ($photoIndex = 0; $photoIndex < 4; $photoIndex++) {
                $assetNumber = (($templateIndex + ($photoIndex * 23)) % self::TEMPLATE_COUNT) + 1;
                $assetUrl = preg_replace('/template-background-\d{3}\.webp$/', 'template-background-' . str_pad((string)$assetNumber, 3, '0', STR_PAD_LEFT) . '.webp', $backgroundUrl);
                [$x, $y, $width, $height, $rotation] = $positions[$photoIndex];
                $frameNumber = (($templateIndex * 7 + $photoIndex * 19) % 100) + 1;
                $animationNumber = (($templateIndex * 11 + $photoIndex * 17) % 100) + 1;
                $mediaItems[] = [
                    'id' => 'catalog-photo-' . ($templateIndex + 1) . '-' . ($photoIndex + 1),
                    'name' => 'Foto Tema ' . ($photoIndex + 1), 'src' => $assetUrl, 'caption' => '',
                    'x' => $x, 'y' => $y, 'width' => $width, 'height' => $height, 'rotation' => $rotation,
                    'zIndex' => $photoIndex + 4,
                    'framePreset' => 'photo-frame-' . str_pad((string)$frameNumber, 3, '0', STR_PAD_LEFT),
                    'animation' => 'photo-animation-' . str_pad((string)$animationNumber, 3, '0', STR_PAD_LEFT),
                    'duration' => 6 + (($templateIndex + $photoIndex) % 5),
                    'objectPositionX' => 35 + (($photoIndex * 17 + $templateIndex) % 31),
                    'objectPositionY' => 38 + (($photoIndex * 13 + $templateIndex) % 29),
                ];
            }
            $style['mediaItems'] = normalize_builder_media_items($mediaItems);
            $style['mediaLayout'] = $layouts[($templateIndex + $position) % count($layouts)];
            $style['mediaHeight'] = 580 + (($templateIndex + $position) % 3) * 40;
        }
        return [
            'uid' => 'catalog-' . str_pad((string)($templateIndex + 1), 3, '0', STR_PAD_LEFT) . '-' . preg_replace('/[^a-z0-9_-]/', '', strtolower($type)) . '-' . str_pad((string)($position + 1), 2, '0', STR_PAD_LEFT),
            'type' => $type,
            'position' => ($position + 1) * 10,
            'content' => $content,
            'style' => $style,
            'visible' => true,
        ];
    }

    private static function blockDecorations(array $decorations, string $eventType, int $templateIndex, int $position, string $type): array
    {
        $allowedCategories = self::EVENT_DECORATION_CATEGORIES[$eventType] ?? self::EVENT_DECORATION_CATEGORIES['general'];
        $decorations = array_values(array_filter($decorations, static fn(array $asset): bool => in_array((string)($asset['category_label'] ?? ''), $allowedCategories, true)));
        if ($decorations === []) return [];
        $designIndex = $templateIndex % self::PER_EVENT_TYPE_COUNT;
        $family = intdiv($designIndex, 10);
        $variant = $designIndex % 10;
        $isCover = $type === 'cover';
        $allowedSection = in_array($type, ['intro', 'quote', 'footer'], true) && (($position + $variant) % 7 === 0);
        if (!$isCover && !$allowedSection) return [];

        $effects = ['soft', 'none', 'sage', 'monochrome'];
        $animations = ['none', 'float', 'sway', 'none'];
        $firstAsset = $decorations[(($templateIndex * 13) + ($position * 7)) % count($decorations)];
        $balancedCategories = ['Floral', 'Botanical', 'Klasik', 'Geometris', 'Celestial'];
        $count = $isCover && $variant % 3 === 0 && in_array((string)($firstAsset['category_label'] ?? ''), $balancedCategories, true) ? 2 : 1;
        $items = [];
        for ($offset = 0; $offset < $count; $offset++) {
            $asset = $count === 2 ? $firstAsset : $decorations[(($templateIndex * 13) + ($position * 7) + ($offset * 19)) % count($decorations)];
            $right = $count === 2 ? $offset === 1 : $variant % 2 === 1;
            $bottom = $count === 2 ? true : (($variant + $position) % 3 === 0);
            $items[] = [
                'id' => 'catalog-decor-' . ($templateIndex + 1) . '-' . $position . '-' . $offset,
                'name' => (string)($asset['name'] ?? 'Ornamen'),
                'src' => (string)($asset['url'] ?? ''),
                'x' => $right ? 96 : 4,
                'y' => $bottom ? 94 : 6,
                'width' => $isCover ? 17 + (($family + $variant) % 3) * 2 : 14,
                'opacity' => $isCover ? 0.58 : 0.32,
                'rotation' => $right ? 1 + ($variant % 3) : -1 - ($variant % 3),
                'flipX' => $right,
                'flipY' => false,
                'animation' => $animations[($family + $variant + $offset) % count($animations)],
                'duration' => 7 + (($family + $variant) % 5),
                'zIndex' => 3,
                'effect' => $effects[($family + $offset) % count($effects)],
                'blendMode' => 'normal',
                'shadow' => $isCover ? 1 : 0,
            ];
        }
        return $items;
    }

    private static function elementLayout(int $templateIndex, int $position): array
    {
        return [];
    }

    private static function description(string $eventType, string $name, int $blocks, int $motifIndex): string
    {
        $eventLabels = [
            'general' => 'berbagai acara', 'wedding' => 'pernikahan', 'aqiqah' => 'aqiqah',
            'graduation' => 'wisuda', 'birthday' => 'ulang tahun', 'engagement' => 'lamaran',
            'thanksgiving' => 'syukuran', 'corporate' => 'acara perusahaan', 'religious' => 'acara keagamaan',
        ];
        return $name . ' menghadirkan komposisi ' . self::MOTIF_NAMES[$motifIndex] . ' untuk ' . $eventLabels[$eventType] . ' dengan ' . $blocks . ' komponen yang seluruhnya dapat diedit.';
    }

    /** @var array<string, \GdImage|false> decoded-photo cache so 50 designs
     *  sharing one event type don't re-decode the same JPEG 50 times. */
    private static array $photoCache = [];

    private static function categoryPhoto(string $eventType): \GdImage|false
    {
        $file = self::CATEGORY_PHOTOS[$eventType] ?? self::CATEGORY_PHOTOS['general'];
        if (array_key_exists($file, self::$photoCache)) return self::$photoCache[$file];
        $path = public_path('assets/images/category-covers/' . $file);
        $photo = is_file($path) ? @imagecreatefromjpeg($path) : false;
        return self::$photoCache[$file] = $photo;
    }

    private static function renderBackground(array $template, string $path): void
    {
        if (!empty($template['regional_scene'])) {
            $source = public_path('assets/images/nusantara/' . basename($template['regional_scene']) . '/sky.png');
            $image = imagecreatefrompng($source);
            if (!$image || !imagewebp($image, $path, 88)) throw new RuntimeException('Gagal membuat latar daerah.');
            imagedestroy($image);
            return;
        }
        $width = 900;
        $height = 1600;
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) throw new RuntimeException('Canvas background tidak dapat dibuat.');
        if (function_exists('imageantialias')) imageantialias($image, true);

        $primary = self::hexRgb((string)$template['primary_color']);
        $secondary = self::hexRgb((string)$template['secondary_color']);
        $designIndex = (int)($template['design_index'] ?? 0);
        $eventIndex = (int)($template['event_design_index'] ?? 0);
        $deep = self::mixRgb($primary, [14, 20, 22], .5);
        $light = self::mixRgb($secondary, [255, 255, 255], .38);
        $photo = self::categoryPhoto((string)($template['event_type'] ?? 'general'));

        if ($photo !== false) {
            // Photographic mood layer: cover-fit crop that pans differently
            // per design (so the 50 designs sharing a category photo don't
            // all show the identical framing), then duotone-tint it toward
            // the palette so it still reads as one coherent, on-brand image
            // rather than a raw stock photo.
            $srcW = imagesx($photo);
            $srcH = imagesy($photo);
            if ($srcW / $srcH > $width / $height) {
                $cropH = $srcH;
                $cropW = (int)round($srcH * $width / $height);
            } else {
                $cropW = $srcW;
                $cropH = (int)round($srcW * $height / $width);
            }
            $panSeed = $designIndex + ($eventIndex * 7);
            $srcX = (int)round(max(0, $srcW - $cropW) * (($panSeed * 37) % 100) / 100);
            $srcY = (int)round(max(0, $srcH - $cropH) * (($panSeed * 53) % 100) / 100);
            imagecopyresampled($image, $photo, 0, 0, $srcX, $srcY, $width, $height, $cropW, $cropH);

            $tinted = imagecreatetruecolor($width, $height);
            imagecopy($tinted, $image, 0, 0, 0, 0, $width, $height);
            imagefilter($tinted, IMG_FILTER_GRAYSCALE);
            imagefilter($tinted, IMG_FILTER_CONTRAST, -8);
            imagefilter($tinted, IMG_FILTER_COLORIZE, $deep[0] - 128, $deep[1] - 128, $deep[2] - 128);
            imagecopymerge($image, $tinted, 0, 0, 0, 0, $width, $height, 58);
            imagedestroy($tinted);

            for ($y = 0; $y < $height; $y++) {
                $ratio = $y / max(1, $height - 1);
                $curve = max(0, (pow(1 - (2 * min(.5, abs($ratio - .5))), 2.2) * .5) - .06);
                if ($curve <= 0.01) continue;
                $rgb = $ratio < .5 ? $deep : $primary;
                $alpha = (int)round(127 * (1 - $curve));
                imageline($image, 0, $y, $width, $y, imagecolorallocatealpha($image, $rgb[0], $rgb[1], $rgb[2], $alpha));
            }
            self::paintPattern($image, ($designIndex + ($eventIndex * 3)) % 10, ($eventIndex * 100) + $designIndex, $primary, $secondary);
            $veil = imagecolorallocatealpha($image, 9, 14, 16, 88);
            imagefilledrectangle($image, 0, 0, $width, $height, $veil);
        } else {
            for ($y = 0; $y < $height; $y++) {
                $ratio = $y / max(1, $height - 1);
                $curve = .12 + (pow($ratio, 1.15) * .78);
                $rgb = self::mixRgb($light, $deep, $curve);
                imageline($image, 0, $y, $width, $y, imagecolorallocate($image, ...$rgb));
            }
            self::paintPattern($image, ($designIndex + ($eventIndex * 3)) % 10, ($eventIndex * 100) + $designIndex, $primary, $secondary);
            $veil = imagecolorallocatealpha($image, 9, 14, 16, 102);
            imagefilledrectangle($image, 0, 0, $width, $height, $veil);
        }

        if (!imagewebp($image, $path, 84)) {
            imagedestroy($image);
            throw new RuntimeException('Background WebP gagal disimpan: ' . $path);
        }
        imagedestroy($image);
    }

    private static function renderPreview(array $template, string $path): void
    {
        $width = 540;
        $height = 960;
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) throw new RuntimeException('Canvas preview tidak dapat dibuat.');
        if (function_exists('imageantialias')) imageantialias($image, true);

        $primary = self::hexRgb((string)$template['primary_color']);
        $secondary = self::hexRgb((string)$template['secondary_color']);
        $backgroundFile = dirname($path) . DIRECTORY_SEPARATOR . 'backgrounds' . DIRECTORY_SEPARATOR . basename((string)($template['background_file'] ?? ''));
        $sceneFile = public_path('assets/images/nusantara/' . basename($template['regional_scene'] ?? '') . '/poster.png');
        $background = is_file($sceneFile) ? imagecreatefrompng($sceneFile) : (is_file($backgroundFile) ? imagecreatefromwebp($backgroundFile) : false);
        if ($background !== false) {
            imagecopyresampled($image, $background, 0, 0, 0, 0, $width, $height, imagesx($background), imagesy($background));
            imagedestroy($background);
        } else {
            imagefill($image, 0, 0, imagecolorallocate($image, ...$primary));
        }
        $vignette = imagecolorallocatealpha($image, 15, 20, 22, 94);
        for ($i = 0; $i < 11; $i++) {
            imagerectangle($image, $i, $i, $width - 1 - $i, $height - 1 - $i, $vignette);
        }

        self::paintPreviewCopy($image, $template, $primary, $secondary);

        if (!imagewebp($image, $path, 88)) {
            imagedestroy($image);
            throw new RuntimeException('Preview WebP gagal disimpan: ' . $path);
        }
        imagedestroy($image);
    }

    private static function paintPreviewCopy($image, array $template, array $primary, array $secondary): void
    {
        $width = imagesx($image);
        $eventType = (string)($template['event_type'] ?? 'general');
        $sampleNames = [
            'general' => 'Nama Acara',
            'wedding' => 'Alya & Raka',
            'aqiqah' => 'Aqila Zahra',
            'graduation' => 'Nadia Putri',
            'birthday' => 'Nadira Turns 17',
            'engagement' => 'Alya & Raka',
            'thanksgiving' => 'Keluarga Harmoni',
            'corporate' => 'Annual Gathering',
            'religious' => 'Majelis Silaturahmi',
        ];
        $copy = self::COPY[$eventType] ?? self::COPY['general'];
        $headline = $sampleNames[$eventType] ?? 'Nama Acara';
        $serif = self::previewFont(true);
        $sans = self::previewFont(false);
        if (!empty($template['regional_scene'])) {
            $ink = imagecolorallocate($image, 73, 58, 48);
            $accent = imagecolorallocate($image, ...$primary);
            self::drawPreviewText($image, strtoupper($copy[0]), 15, 180, $accent, $sans);
            imageline($image, 225, 215, 315, 215, $accent);
            self::drawPreviewText($image, $headline, strlen($headline) > 17 ? 32 : 42, 300, $ink, $serif);
            foreach (array_slice(explode("\n", wordwrap($copy[1], 40, "\n", true)), 0, 3) as $i => $text) {
                self::drawPreviewText($image, $text, 14, 345 + $i * 24, $ink, $sans);
            }
            self::drawPreviewText($image, '08 OCTOBER 2026', 13, 435, $accent, $sans);
            self::drawPreviewText($image, 'Kepada Yth. Bapak/Ibu/Saudara/i', 12, 495, $ink, $sans);
            return;
        }
        $white = imagecolorallocatealpha($image, 255, 255, 255, 4);
        $muted = imagecolorallocatealpha($image, 255, 255, 255, 24);
        $softWhite = imagecolorallocatealpha($image, 255, 255, 255, 96);
        $deep = self::mixRgb($primary, [13, 18, 21], .72);
        $deepInk = imagecolorallocate($image, ...$deep);
        $line = imagecolorallocatealpha($image, $secondary[0], $secondary[1], $secondary[2], 62);
        $panel = imagecolorallocatealpha($image, 18, 24, 27, 67);

        self::drawPreviewText($image, strtoupper($copy[0]), 18, 218, $white, $sans, 2);
        imageline($image, 185, 255, $width - 185, 255, $line);
        self::drawPreviewText($image, $headline, strlen($headline) > 17 ? 39 : 47, 330, $white, $serif);

        $subtitleLines = explode("\n", wordwrap($copy[1], 42, "\n", true));
        foreach (array_slice($subtitleLines, 0, 3) as $lineIndex => $subtitleLine) {
            self::drawPreviewText($image, $subtitleLine, 18, 405 + ($lineIndex * 27), $muted, $sans);
        }
        self::drawPreviewText($image, '08 OCTOBER 2026', 16, 500, $white, $sans, 1);

        imagefilledrectangle($image, 58, 562, $width - 58, 690, $panel);
        imagerectangle($image, 58, 562, $width - 58, 690, $line);
        self::drawPreviewText($image, 'Kepada Yth.', 15, 602, $muted, $sans);
        self::drawPreviewText($image, 'Bapak/Ibu/Saudara/i', 23, 643, $white, $serif);

        imagefilledrectangle($image, 174, 732, $width - 174, 794, $softWhite);
        self::drawPreviewText($image, 'BUKA UNDANGAN', 14, 770, $deepInk, $sans, 1);

        $templateLabel = strtoupper(substr((string)($template['name'] ?? ''), 0, 46));
        self::drawPreviewText($image, $templateLabel, 13, 892, $muted, $sans, 1);
        self::drawPreviewText($image, count((array)($template['blocks'] ?? [])) . ' EDITABLE COMPONENTS', 11, 922, $muted, $sans, 1);
    }

    private static function drawPreviewText($image, string $text, int $size, int $baseline, int $color, string $font, int $spacing = 0): void
    {
        if ($font !== '' && function_exists('imagettftext')) {
            $box = imagettfbbox($size, 0, $font, $text);
            $textWidth = is_array($box) ? abs((int)$box[2] - (int)$box[0]) : 0;
            $x = max(14, (int)round((imagesx($image) - $textWidth) / 2));
            imagettftext($image, $size, 0, $x, $baseline, $color, $font, $text);
            return;
        }

        $fontId = $size >= 24 ? 5 : ($size >= 16 ? 4 : 3);
        $textWidth = imagefontwidth($fontId) * strlen($text);
        imagestring($image, $fontId, max(8, (int)round((imagesx($image) - $textWidth) / 2)), max(0, $baseline - imagefontheight($fontId)), $text, $color);
    }

    private static function previewFont(bool $serif): string
    {
        $windows = rtrim((string)(getenv('WINDIR') ?: 'C:/Windows'), '/\\');
        $candidates = $serif ? [
            $windows . '/Fonts/georgia.ttf',
            $windows . '/Fonts/times.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSerif.ttf',
            '/usr/share/fonts/truetype/liberation2/LiberationSerif-Regular.ttf',
        ] : [
            $windows . '/Fonts/arial.ttf',
            $windows . '/Fonts/segoeui.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation2/LiberationSans-Regular.ttf',
        ];
        foreach ($candidates as $candidate) if (is_file($candidate) && is_readable($candidate)) return $candidate;
        return '';
    }

    private static function paintPattern($image, int $pattern, int $seed, array $primary, array $secondary): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $ink = imagecolorallocatealpha($image, $primary[0], $primary[1], $primary[2], 82);
        $soft = imagecolorallocatealpha($image, $secondary[0], $secondary[1], $secondary[2], 91);
        $light = imagecolorallocatealpha($image, 255, 255, 255, 101);
        $glow = imagecolorallocatealpha($image, 255, 255, 255, 112);
        imagesetthickness($image, 2);

        if ($pattern === 0) {
            foreach ([[15, 40, 1], [$w - 15, $h - 80, -1]] as [$x, $y, $direction]) {
                imageline($image, $x, $y, $x + (150 * $direction), $y + 250, $ink);
                for ($i = 0; $i < 7; $i++) {
                    $leafX = $x + ($i * 22 * $direction);
                    $leafY = $y + ($i * 36);
                    imagefilledellipse($image, $leafX + (18 * $direction), $leafY, 42, 18, $i % 2 ? $soft : $light);
                }
            }
        } elseif ($pattern === 1) {
            for ($x = 38 + ($seed % 13); $x < $w; $x += 54) imageline($image, $x, 0, $x, $h, $glow);
            imageline($image, 74, 0, 74, $h, $ink);
        } elseif ($pattern === 2) {
            for ($i = 0; $i < 6; $i++) {
                $inset = 28 + ($i * 24);
                imagearc($image, (int)($w / 2), 330 + ($i * 10), $w - ($inset * 2), 560 - ($i * 35), 180, 360, $i % 2 ? $light : $ink);
                imageline($image, $inset, 330, $inset, $h, $light);
                imageline($image, $w - $inset, 330, $w - $inset, $h, $light);
            }
        } elseif ($pattern === 3) {
            for ($i = 0; $i < 46; $i++) {
                $x = (int)(abs(crc32($seed . ':x:' . $i)) % $w);
                $y = (int)(abs(crc32($seed . ':y:' . $i)) % $h);
                $r = $i % 11 === 0 ? 7 : 2;
                imagefilledellipse($image, $x, $y, $r, $r, $i % 3 ? $light : $ink);
            }
            imagearc($image, $w - 80, 130, 210, 210, 40, 320, $light);
            imagearc($image, $w - 80, 130, 150, 150, 40, 320, $ink);
        } elseif ($pattern === 4) {
            for ($x = -80; $x < $w + 100; $x += 70) {
                imageline($image, $x, 0, $x + 220, $h, $light);
                imageline($image, $x + 36, 0, $x + 256, $h, $glow);
            }
            imagefilledpolygon($image, [0, 0, 180, 0, 0, 250], $soft);
        } elseif ($pattern === 5) {
            for ($y = 90; $y < $h; $y += 130) {
                for ($x = -20; $x < $w; $x += 12) {
                    $waveY = $y + (int)(sin(($x + $seed) / 42) * 17);
                    imagesetpixel($image, $x, $waveY, $x % 24 === 0 ? $ink : $light);
                }
            }
        } elseif ($pattern === 6) {
            imagearc($image, (int)($w / 2), 210, 310, 310, 205, 335, $ink);
            imagearc($image, (int)($w / 2), 210, 250, 250, 205, 335, $light);
            for ($i = 0; $i < 9; $i++) {
                $x = 132 + ($i * 34);
                imageellipse($image, $x, 128 + abs(4 - $i) * 16, 36, 68, $i % 2 ? $soft : $light);
            }
        } elseif ($pattern === 7) {
            imagefilledpolygon($image, [0, 0, $w, 0, $w, 165, 0, 330], $soft);
            imagefilledpolygon($image, [0, $h - 140, $w, $h - 320, $w, $h, 0, $h], $glow);
            for ($i = 0; $i < 5; $i++) imageline($image, 0, 235 + ($i * 18), $w, 60 + ($i * 18), $light);
        } elseif ($pattern === 8) {
            for ($y = 42; $y < $h; $y += 52) for ($x = 28; $x < $w; $x += 52) {
                $shift = ((int)($y / 52) % 2) * 26;
                imagefilledellipse($image, $x + $shift, $y, 4, 4, ($x + $y + $seed) % 3 ? $light : $ink);
            }
        } else {
            for ($i = 0; $i < 15; $i++) {
                $x = (int)(abs(crc32('w:' . $seed . ':' . $i)) % $w);
                $y = (int)(abs(crc32('q:' . $seed . ':' . $i)) % $h);
                $radius = 90 + (($i + $seed) % 5) * 34;
                imagefilledellipse($image, $x, $y, $radius, $radius, $i % 3 === 0 ? $soft : $glow);
            }
        }
    }

    private static function hexRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) return [120, 90, 72];
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private static function mixRgb(array $from, array $to, float $amount): array
    {
        return [
            (int)round($from[0] + (($to[0] - $from[0]) * $amount)),
            (int)round($from[1] + (($to[1] - $from[1]) * $amount)),
            (int)round($from[2] + (($to[2] - $from[2]) * $amount)),
        ];
    }

    private static function mixHex(string $from, string $to, float $amount): string
    {
        $rgb = self::mixRgb(self::hexRgb($from), self::hexRgb($to), $amount);
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}
