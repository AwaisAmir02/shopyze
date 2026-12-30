<?php

namespace App\Plugins\TrustBadges;

use App\Plugins\Plugin;
use App\Support\BlockIcons;
use Illuminate\Validation\Rule;

/**
 * Short promises with an icon, such as "Cash on delivery", in a block for the
 * page builder. The badges are the plugin's settings, not the block's: they
 * are written once, and are the same wherever the owner puts the block.
 */
class TrustBadgesPlugin extends Plugin
{
    public const MAX_BADGES = 6;

    public function key(): string
    {
        return 'trust-badges';
    }

    public function name(): string
    {
        return 'Trust Badges';
    }

    public function description(): string
    {
        return 'Tell shoppers why they can buy from you with a row of small badges, such as “Cash on delivery”. Adds a block to the page builder.';
    }

    public function settingsView(): ?string
    {
        return 'plugins.trust-badges.settings';
    }

    public function blocks(): array
    {
        return [new BadgesBlock($this)];
    }

    public function defaults(): array
    {
        $defaults = [];
        foreach (range(1, self::MAX_BADGES) as $n) {
            [$defaults["icon_{$n}"], $defaults["text_{$n}"]] = [1 => ['truck', 'Cash on delivery'], ['lock', 'Secure checkout'], ['chat', 'We answer your questions']][$n] ?? ['check', null];
        }

        return $defaults;
    }

    public function rules(): array
    {
        $rules = [];
        foreach (range(1, self::MAX_BADGES) as $n) {
            $rules["icon_{$n}"] = ['required', Rule::in(array_keys(BlockIcons::options()))];
            $rules["text_{$n}"] = ['nullable', 'string', 'max:60'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['icon_*' => 'Choose one of the icons.', 'text_*.max' => 'A badge can have at most 60 characters.'];
    }

    /** @return list<array{icon: string, text: string}> those with a text */
    public static function badges(array $settings): array
    {
        $badges = [];
        foreach (range(1, self::MAX_BADGES) as $n) {
            if (filled($settings["text_{$n}"] ?? null)) {
                $badges[] = ['icon' => BlockIcons::path($settings["icon_{$n}"]) ?? BlockIcons::path('check'), 'text' => $settings["text_{$n}"]];
            }
        }

        return $badges;
    }
}
