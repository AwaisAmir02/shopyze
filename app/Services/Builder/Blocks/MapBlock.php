<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Support\StoreLanguage;
use Illuminate\Validation\Rule;

/** Where the store is: a Google map, with the address, hours and phone next to it. */
class MapBlock extends Block
{
    public const HEIGHTS = ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'];

    public function type(): string
    {
        return 'map';
    }

    public function label(): string
    {
        return 'Map and location';
    }

    public function icon(): string
    {
        return 'M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z';
    }

    public function view(): string
    {
        return 'components.storefront.map';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return ['address' => '', 'hours' => '', 'phone' => '', 'height' => 'medium'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'address', 'label' => 'Address', 'type' => 'text', 'help' => 'As you would type it into Google Maps, with the city.'],
            ['name' => 'hours', 'label' => 'Opening hours (optional)', 'type' => 'textarea'],
            ['name' => 'phone', 'label' => 'Phone (optional)', 'type' => 'text'],
            ['name' => 'height', 'label' => 'Height of the map', 'type' => 'select', 'options' => self::HEIGHTS],
        ];
    }

    public function rules(): array
    {
        return [
            'address' => ['required', 'string', 'max:255'],
            'hours' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'height' => ['nullable', Rule::in(array_keys(self::HEIGHTS))],
        ];
    }

    public function messages(): array
    {
        return ['address.required' => 'Enter the address to show on the map.'];
    }

    public function normalize(array $config): array
    {
        return array_map(fn ($key) => trim((string) ($config[$key] ?? '')), ['address' => 'address', 'hours' => 'hours', 'phone' => 'phone'])
            + ['height' => isset(self::HEIGHTS[$config['height'] ?? '']) ? $config['height'] : 'medium'];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $this->normalize($section->config ?? []);
        if ($config['address'] === '') {
            return null;
        }
        $query = rawurlencode($config['address']);

        return $config + [
            'src' => "https://maps.google.com/maps?q={$query}&z=15&output=embed&hl=" . StoreLanguage::current(),
            'directions' => "https://www.google.com/maps/search/?api=1&query={$query}",
        ];
    }
}
