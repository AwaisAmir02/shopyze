<?php

namespace App\Plugins\TrustBadges;

use App\Models\StorefrontSection;
use App\Plugins\PluginBlock;
use App\Services\Builder\Blocks\Regions\RegionBlock;

/** The plugin's badges, side by side. */
class BadgesBlock extends PluginBlock
{
    protected function name(): string
    {
        return 'badges';
    }

    public function label(): string
    {
        return 'Trust badges';
    }

    public function icon(): string
    {
        return 'M9 12l2 2 4-4m5.6-4A12 12 0 0112 3a12 12 0 01-8.6 3A12 12 0 0012 21a12 12 0 008.6-15z';
    }

    public function view(): string
    {
        return 'plugins.trust-badges.badges';
    }

    public function defaults(): array
    {
        return ['look' => 'plain'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'look', 'label' => 'Look', 'type' => 'select', 'options' => ['plain' => 'Plain', 'boxes' => 'In boxes'], 'help' => 'The badges themselves are under Plugins → Trust Badges → Settings.'],
        ];
    }

    public function rules(): array
    {
        return ['look' => ['required', 'in:plain,boxes']];
    }

    public function normalize(array $config): array
    {
        return ['look' => ($config['look'] ?? 'plain') === 'boxes' ? 'boxes' : 'plain'];
    }

    protected function fits(?string $region): bool
    {
        return $region !== RegionBlock::HEADER;
    }

    protected function show(StorefrontSection $section, array $settings): ?array
    {
        $badges = TrustBadgesPlugin::badges($settings);

        return $badges ? ['badges' => $badges] + $this->normalize($section->config ?? []) : null;
    }
}
