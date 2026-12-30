<?php

namespace App\Services\Builder\Blocks;

use App\Models\MenuItem;
use App\Models\StorefrontSection;
use App\Support\StoreTime;
use Illuminate\Support\Carbon;

/** The time that is left until a moment, such as the end of a sale. resources/js/countdown.js keeps it running. */
class CountdownBlock extends Block
{
    private const FORMAT = 'Y-m-d\TH:i';

    public function type(): string
    {
        return 'countdown';
    }

    public function label(): string
    {
        return 'Countdown';
    }

    public function icon(): string
    {
        return 'M12 8v5l3 2M9 2h6M12 5a8 8 0 100 16 8 8 0 000-16z';
    }

    public function view(): string
    {
        return 'components.storefront.countdown';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return ['ends_at' => now()->addWeek()->startOfDay()->format(self::FORMAT), 'button_label' => '', 'button_url' => '', 'after' => 'hide', 'ended_text' => ''];
    }

    public function fields(): array
    {
        return [
            ['name' => 'ends_at', 'label' => 'Counts down to', 'type' => 'datetime', 'help' => "On your store's own clock (time zone: Bookings → Availability)."],
            ['name' => 'button_label', 'label' => 'Button (optional)', 'type' => 'text'],
            ['name' => 'button_url', 'label' => 'Button link', 'type' => 'url'],
            ['name' => 'after', 'label' => 'When the time is up', 'type' => 'select', 'options' => ['hide' => 'Hide this block', 'text' => 'Show a text instead']],
            ['name' => 'ended_text', 'label' => 'Text when the time is up', 'type' => 'text'],
        ];
    }

    public function rules(): array
    {
        return [
            'ends_at' => ['required', 'date_format:' . self::FORMAT],
            'button_label' => ['nullable', 'string', 'max:60', 'required_with:button_url'],
            'button_url' => ['nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN, 'required_with:button_label'],
            'after' => ['nullable', 'in:hide,text'],
            'ended_text' => ['nullable', 'string', 'max:255', 'required_if:after,text'],
        ];
    }

    public function messages(): array
    {
        return [
            'ends_at.*' => 'Choose the day and time to count down to.',
            'button_label.required_with' => 'Give the button a label, or clear its link.',
            'button_url.required_with' => 'Give the button a link, or clear its label.',
            'button_url.regex' => 'The link must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
            'ended_text.required_if' => 'Write what to show when the time is up.',
        ];
    }

    public function normalize(array $config): array
    {
        return array_map(fn ($key) => trim((string) ($config[$key] ?? '')), ['ends_at' => 'ends_at', 'button_label' => 'button_label', 'button_url' => 'button_url', 'ended_text' => 'ended_text'])
            + ['after' => ($config['after'] ?? 'hide') === 'text' ? 'text' : 'hide'];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $this->normalize($section->config ?? []);
        $ends = rescue(fn () => Carbon::createFromFormat(self::FORMAT, $config['ends_at'], StoreTime::zone()), report: false);
        $endedText = $config['after'] === 'text' ? $config['ended_text'] : '';
        if (! $ends || ($ends->isPast() && $endedText === '')) {
            return null;
        }

        return [
            'ends' => $ends,
            'isOver' => $ends->isPast(),
            'endedText' => $endedText,
            'button' => $config['button_label'] !== '' && preg_match(MenuItem::URL_PATTERN, $config['button_url'])
                ? ['label' => $config['button_label'], 'url' => $config['button_url']] : null,
        ];
    }
}
