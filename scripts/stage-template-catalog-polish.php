<?php

use App\Support\InvitationThemeMedia;
use App\Support\SourceTemplatePreview;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$templates = [];
foreach (DB::table('wedding_templates')->where('status', 'active')->orderBy('id')->get() as $row) {
    $template = (array) $row;
    $source = SourceTemplatePreview::document($template);
    $templates[] = array_intersect_key($template, array_flip(['id', 'slug', 'name', 'event_type', 'category'])) + [
        'pack' => InvitationThemeMedia::forTemplate($template)['pack'],
        'provider' => $source ? ($source['provider'] ?? 'indoinvite') : 'native',
    ];
}
echo json_encode(['base' => base_url(), 'templates' => $templates], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
