<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialsBlock extends Block
{
    public function type(): string
    {
        return 'testimonials';
    }

    public function label(): string
    {
        return 'Testimonials';
    }

    public function icon(): string
    {
        return 'M8 10h8M8 14h4M21 12a8 8 0 01-8 8H4l2-3a8 8 0 1115-5z';
    }

    public function view(): string
    {
        return 'components.storefront.testimonials-carousel';
    }

    /** Its layout has a fixed alignment. */
    public function styles(): array
    {
        return BlockStyle::without(BlockStyle::ALIGN, BlockStyle::COLUMNS, BlockStyle::COLUMNS_PHONE);
    }

    public function defaults(): array
    {
        return ['limit' => 6];
    }

    public function fields(): array
    {
        return [
            ['name' => 'limit', 'label' => 'How many to show', 'type' => 'number', 'min' => 1, 'max' => 20,
                'help' => 'Shows your testimonials (Appearance → Testimonials), most recent first.'],
        ];
    }

    public function rules(): array
    {
        return ['limit' => ['required', 'integer', 'min:1', 'max:20']];
    }

    public function normalize(array $config): array
    {
        return ['limit' => (int) ($config['limit'] ?? 6)];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        return ['testimonials' => Testimonial::latest()->take($section->config['limit'] ?? 6)->get()];
    }

    public function configFromForm(Request $request): array
    {
        return ['limit' => (int) $request->input('testimonials_limit', 6)];
    }
}
