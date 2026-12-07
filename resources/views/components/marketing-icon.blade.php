@props(['name' => 'arrow'])
<?php
$paths = [
    'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
    'chevron' => '<path d="m6 9 6 6 6-6"/>',
    'close' => '<path d="m6 6 12 12M6 18 18 6"/>',
    'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'check' => '<path d="m5 12 4 4L19 6"/>',
    'envelope' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',
    'heart' => '<path d="M20 5.5a5 5 0 0 0-7 0L12 6.6l-1.1-1.1a5 5 0 0 0-7 7L12 21l8.1-8.5a5 5 0 0 0-.1-7Z"/>',
    'people' => '<circle cx="9" cy="7" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M16 4a3 3 0 0 1 0 6m2 4a5 5 0 0 1 3 4v3"/>',
    'photo' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 6-5 4 4 3-3 5 5"/>',
    'pin' => '<path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    'edit' => '<path d="m14 4 6 6M4 20l5-1L21 7a2 2 0 0 0 0-3l-1-1a2 2 0 0 0-3 0L5 15l-1 5Z"/>',
    'gift' => '<rect x="4" y="9" width="16" height="12" rx="1"/><path d="M3 9h18V6H3v3Zm9-3v15M12 6C7 6 5 4 7 2c2-2 5 4 5 4Zm0 0s3-6 5-4c2 2 0 4-5 4Z"/>',
];
?>
<svg {{ $attributes->merge(['viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.5', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>{!! $paths[$name] ?? $paths['arrow'] !!}</svg>
