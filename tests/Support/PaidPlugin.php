<?php

namespace Tests\Support;

use App\Plugins\Plugin;

/** A paid plugin with a setting, whatever the real ones are. */
class PaidPlugin extends Plugin
{
    public function key(): string
    {
        return 'gift-notes';
    }

    public function name(): string
    {
        return 'Gift Notes';
    }

    public function description(): string
    {
        return 'Let shoppers add a note to a gift.';
    }

    public function isPaid(): bool
    {
        return true;
    }

    public function settingsView(): ?string
    {
        return 'plugins.seo-tools.settings';
    }

    public function defaults(): array
    {
        return ['google_verification' => null, 'bing_verification' => null, 'share_image' => null];
    }

    public function rules(): array
    {
        return ['google_verification' => 'nullable|string'];
    }
}
