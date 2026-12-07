<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$directory = storage_path('app/adat-reference/previews');
if (! is_dir($directory)) mkdir($directory, 0755, true);
$index = [];
foreach (App\Support\AdatTemplateCatalog::templates() as $template) {
    $sourceDocument = App\Support\SourceTemplatePreview::compose(App\Support\SourceTemplatePreview::document($template), normalize_visual_blocks($template['blocks']));
    $isBuilder = false;
    file_put_contents($directory.'/'.$template['slug'].'.html', view('public.source-template-preview', compact('sourceDocument', 'isBuilder'))->render());
    $index[] = ['slug' => $template['slug'], 'name' => $template['name'], 'province' => $sourceDocument['province'], 'tradition' => $sourceDocument['tradition']];
}
file_put_contents($directory.'/index.json', json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
echo count($index)." staged Adat invitations rendered.\n";
