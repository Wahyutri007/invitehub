<?php
namespace App\Support;
final class NusantaraThemes
{
    public static function all(): array { return NusantaraScenes::all(); }
    public static function apply(array $blocks, array $theme): array { return NusantaraScenes::apply($blocks, $theme); }
}
