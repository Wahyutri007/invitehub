<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$row = App\Support\AdatTemplateCatalog::templates()[2];
$blocks = normalize_visual_blocks($row['blocks']);
$source = App\Support\SourceTemplatePreview::document($row);
$sourceDocument = App\Support\SourceTemplatePreview::compose($source, $blocks, true);
$isBuilder = true;
$directory = storage_path('app/adat-reference/previews');
file_put_contents($directory.'/builder.html', view('public.source-template-preview', compact('sourceDocument', 'isBuilder'))->render());
$context = [
    'wedding' => ['id' => 8, 'title' => 'Pernikahan Rani dan Dimas', 'bride_name' => 'Rani Test', 'bride_nickname' => 'Rani', 'bride_parent' => 'Orang Tua Rani', 'groom_name' => 'Dimas Test', 'groom_nickname' => 'Dimas', 'groom_parent' => 'Orang Tua Dimas', 'cover_photo' => base_url('uploads/adat-test.webp'), 'bride_photo' => base_url('uploads/adat-test.webp'), 'groom_photo' => base_url('uploads/adat-test.webp')],
    'blocks' => $blocks, 'events' => [], 'gallery' => [['image_url' => base_url('uploads/adat-test.webp'), 'caption' => 'Foto keluarga']], 'gifts' => [], 'comments' => [], 'guest' => null, 'runtimeCaps' => [], 'isPreview' => false,
];
$gallery = array_values(array_filter($blocks, static fn ($block) => $block['type'] === 'gallery'))[0];
file_put_contents($directory.'/gallery-frame.html', App\Support\InvitationSectionComposer::frame(['slug' => $row['slug']], $gallery, $context));
$sourceDocument = App\Support\SourceTemplatePreview::personalize(App\Support\SourceTemplatePreview::compose($source, $blocks), $context);
$isBuilder = false;
file_put_contents($directory.'/applied.html', view('public.source-template-preview', compact('sourceDocument', 'isBuilder'))->render());
echo "Adat editor, applied invitation and gallery frame rendered.\n";
