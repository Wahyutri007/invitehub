<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class InvitationSectionCatalog
{
    private array $presets = [];

    public function __construct(array $templates, private array $definitions)
    {
        foreach ($definitions as $type => $definition) {
            if (($definition['status'] ?? 'active') !== 'active') {
                continue;
            }
            $this->presets['builtin-'.$type] = [
                'key' => 'builtin-'.$type, 'type' => $type, 'label' => InvitationSectionEditor::LABELS[$type] ?? $definition['label'],
                'template_id' => null, 'template_name' => 'Komponen dasar', 'event_type' => 'all',
                'premium' => ! empty($definition['is_premium']), 'slug' => '',
                'block' => ['type' => $type, 'uid' => $type, 'content' => $definition['content'], 'style' => $definition['style']],
            ];
        }
        foreach ($templates as $template) {
            if (($template['status'] ?? 'active') !== 'active') {
                continue;
            }
            foreach ($template['blocks'] as $index => $block) {
                $type = $block['type'] ?? $block['block_type'] ?? '';
                if (! isset($definitions[$type])) {
                    continue;
                }
                $key = 'template-'.$template['id'].'-'.$index;
                $this->presets[$key] = [
                    'key' => $key, 'type' => $type, 'label' => InvitationSectionEditor::LABELS[$type] ?? $definitions[$type]['label'],
                    'template_id' => (int) $template['id'], 'template_name' => $template['name'],
                    'event_type' => $template['event_type'] ?? 'wedding',
                    'premium' => ! empty($template['is_premium']) || ! empty($definitions[$type]['is_premium']),
                    'slug' => $template['slug'] ?? '', 'source_uid' => $block['uid'] ?? '',
                    'thumbnail' => InvitationIllustrations::thumbnail($template + ['preview_image' => 'available']), 'block' => $block,
                ];
            }
        }
    }

    public static function load(): self
    {
        $templates = db()->query("SELECT id,name,slug,event_type,is_premium,status,blocks_json FROM wedding_templates WHERE status='active' ORDER BY name,id")->fetchAll();
        foreach ($templates as &$template) {
            $template['blocks'] = decode_builder_json($template['blocks_json'] ?? '[]');
            unset($template['blocks_json']);
        }
        unset($template);

        return new self($templates, default_wedding_blocks());
    }

    public function items(array $owner): array
    {
        $premium = package_entitlements($owner)['premium_assets'];

        return array_values(array_map(static function ($item) use ($premium) {
            unset($item['block']);
            $item['available'] = ! $item['premium'] || $premium;

            return $item;
        }, $this->presets));
    }

    public function groups(array $owner): array
    {
        $groups = [];
        foreach ($this->items($owner) as $item) {
            $type = $item['type'];
            $groups[$type] ??= ['label' => $item['label'], 'count' => 0];
            $groups[$type]['count']++;
        }

        $priority = array_flip(array_keys(InvitationSectionEditor::LABELS));
        uksort($groups, static fn ($a, $b) => [$priority[$a] ?? 100, $a] <=> [$priority[$b] ?? 100, $b]);

        return $groups;
    }

    public function resolve(string $key, ?array $owner = null): array
    {
        $item = $this->presets[$key] ?? null;
        if (! $item || ($owner !== null && $item['premium'] && ! package_entitlements($owner)['premium_assets'])) {
            throw ValidationException::withMessages(['sections' => 'Bagian tidak tersedia atau memerlukan paket Premium.']);
        }

        return $item;
    }

    public static function validKey(string $key): bool
    {
        return (bool) preg_match('/\A(?:builtin-[a-z][a-z0-9_-]{0,70}|template-[1-9][0-9]*-[0-9]{1,2})\z/', $key);
    }
}
