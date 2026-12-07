<?php

// Original decorative interpretations of textile families, not scans of sacred motifs.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (App\Support\AdatTemplateCatalog::regions() as $region) {
    $ink = $region['ink'];
    $accent = $region['accent'];
    $path = match ($region['pattern']) {
        'rebung', 'tapis' => '<path d="M0 36L20 3 40 36 60 3 80 36 100 3 120 36M7 36L20 14 33 36M47 36L60 14 73 36M87 36L100 14 113 36"/>',
        'kawung' => '<path d="M30 20C0-12 0 50 30 20C60-12 60 50 30 20M90 20C60-12 60 50 90 20C120-12 120 50 90 20M30 20C0 0 60 0 30 20C0 40 60 40 30 20M90 20C60 0 120 0 90 20C60 40 120 40 90 20"/>',
        'parang' => '<path d="M-10 36L26 0M20 38L58 0M52 38L90 0M84 38L122 0M1 36Q8 12 28 8M33 36Q40 12 60 8M65 36Q72 12 92 8M97 36Q104 12 124 8"/>',
        'cloud' => '<path d="M0 26Q7 8 24 18Q25 0 40 10Q53 0 60 17Q78 8 82 25Q103 5 120 24M0 32Q8 20 24 26Q36 12 50 24Q66 16 76 31Q104 18 120 30"/>',
        'gorga', 'dayak' => '<path d="M0 20C10-4 37 0 29 16C24 28 12 12 23 10M0 20C10 44 37 40 29 24C24 12 12 28 23 30M60 20C50-4 23 0 31 16C36 28 48 12 37 10M60 20C70-4 97 0 89 16C84 28 72 12 83 10M60 20C70 44 97 40 89 24C84 12 72 28 83 30M120 20C110-4 83 0 91 16C96 28 108 12 97 10"/>',
        'toraja' => '<circle cx="20" cy="20" r="13"/><circle cx="20" cy="20" r="6"/><path d="M20 2V38M2 20H38M7 7L33 33M7 33L33 7M43 20L60 3 77 20 60 37ZM83 20L100 3 117 20 100 37Z"/>',
        'weave', 'noken' => '<path d="M-20 0L20 40M0 0L40 40M20 0L60 40M40 0L80 40M60 0L100 40M80 0L120 40M100 0L140 40M-20 40L20 0M0 40L40 0M20 40L60 0M40 40L80 0M60 40L100 0M80 40L120 0M100 40L140 0"/>',
        'ikat', 'sentani', 'asmat' => '<path d="M0 20L20 2 40 20 20 38ZM40 20L60 2 80 20 60 38ZM80 20L100 2 120 20 100 38ZM12 20L20 12 28 20 20 28ZM52 20L60 12 68 20 60 28ZM92 20L100 12 108 20 100 28Z"/>',
        'lattice' => '<path d="M0 4H120M0 12H120M0 28H120M0 36H120M12 0V40M20 0V40M44 0V40M52 0V40M76 0V40M84 0V40M108 0V40M116 0V40"/>',
        'balang' => '<path d="M0 5H120M0 12L15 35 30 12 45 35 60 12 75 35 90 12 105 35 120 12M7 12L15 26 23 12M37 12L45 26 53 12M67 12L75 26 83 12M97 12L105 26 113 12"/>',
        'sasirangan', 'wave' => '<path d="M-15 10Q0-5 15 10T45 10 75 10 105 10 135 10M-15 20Q0 5 15 20T45 20 75 20 105 20 135 20M-15 30Q0 15 15 30T45 30 75 30 105 30 135 30"/>',
        'lotus' => '<path d="M0 35Q0 13 15 20Q12 2 30 2Q48 2 45 20Q60 13 60 35Q30 42 0 35M60 35Q60 13 75 20Q72 2 90 2Q108 2 105 20Q120 13 120 35Q90 42 60 35M30 35V8M90 35V8"/>',
        'clove' => '<path d="M0 34Q30 18 60 34T120 34M20 28V11M60 34V9M100 28V11"/><circle cx="20" cy="8" r="5"/><circle cx="60" cy="6" r="5"/><circle cx="100" cy="8" r="5"/><path d="M14 24Q0 7 8 10Q20 13 20 26M66 28Q83 10 76 14Q63 16 60 29M96 24Q80 8 86 11Q99 14 100 26"/>',
        'karawo' => '<path d="M0 20H120M20 0V40M60 0V40M100 0V40M12 12L28 28M12 28L28 12M52 12L68 28M52 28L68 12M92 12L108 28M92 28L108 12"/><circle cx="20" cy="20" r="10"/><circle cx="60" cy="20" r="10"/><circle cx="100" cy="20" r="10"/>',
        default => '<path d="M0 24Q15 0 30 24T60 24 90 24 120 24M0 16Q15 40 30 16T60 16 90 16 120 16"/><path d="M15 20L20 12 25 20 20 28ZM55 20L60 12 65 20 60 28ZM95 20L100 12 105 20 100 28Z"/>',
    };
    $directory = public_path('assets/images/adat/'.$region['scene']['id']);
    if (! is_dir($directory)) mkdir($directory, 0755, true);
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="40" viewBox="0 0 120 40"><title>'.htmlspecialchars($region['motif'], ENT_XML1).'</title><g fill="none" stroke="'.$ink.'" stroke-width="1.2" stroke-linejoin="round">'.$path.'</g><path d="M0 1H120M0 39H120" stroke="'.$accent.'" stroke-width="1"/></svg>';
    file_put_contents($directory.'/motif.svg', $svg);
}
echo "38 local provincial motif borders generated.\n";
