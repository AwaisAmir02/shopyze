<?php

namespace App\Services\Builder;

use App\Services\Builder\Blocks\Block;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;

/**
 * The optional look of a single block (storefront_sections.style). Null, or a
 * missing key, means no override: the block looks as its type normally does,
 * and nothing is added to the page's HTML. The matching CSS is ".block-styled"
 * in resources/css/app.css.
 */
class BlockStyle
{
    public const BACKGROUND = 'background_color';
    public const TEXT = 'text_color';
    public const PADDING = 'padding';
    public const ALIGN = 'align';

    public const ALL = [self::BACKGROUND, self::TEXT, self::PADDING, self::ALIGN];

    private const COLOR = '/^#[0-9a-fA-F]{6}$/';
    private const PADDINGS = ['none' => 'None', 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large'];
    private const ALIGNS = ['left' => 'Left', 'center' => 'Center', 'right' => 'Right'];

    /** The Style tab's fields for a block, in the same shape as Block::fields(). */
    public static function fields(Block $block): array
    {
        return array_values(Arr::only([
            self::BACKGROUND => ['name' => self::BACKGROUND, 'label' => 'Background color', 'type' => 'color'],
            self::TEXT => ['name' => self::TEXT, 'label' => 'Text color', 'type' => 'color'],
            self::PADDING => ['name' => self::PADDING, 'label' => 'Spacing inside the block', 'type' => 'select', 'options' => ['' => 'Default'] + self::PADDINGS],
            self::ALIGN => ['name' => self::ALIGN, 'label' => 'Alignment', 'type' => 'select', 'options' => ['' => 'Default'] + self::ALIGNS],
        ], $block->styles()));
    }

    public static function rules(): array
    {
        return [
            self::BACKGROUND => ['nullable', 'string', 'regex:' . self::COLOR],
            self::TEXT => ['nullable', 'string', 'regex:' . self::COLOR],
            self::PADDING => ['nullable', 'in:' . implode(',', array_keys(self::PADDINGS))],
            self::ALIGN => ['nullable', 'in:' . implode(',', array_keys(self::ALIGNS))],
        ];
    }

    public static function messages(): array
    {
        return ['*.regex' => 'Enter a color like #1e293b, or clear it.'];
    }

    /** Only the valid overrides this block supports; null when there are none. */
    public static function normalize(Block $block, ?array $style): ?array
    {
        $style = Arr::only($style ?? [], $block->styles());
        $valid = array_filter($style, fn ($value, $key) => is_string($value) && match ($key) {
            self::BACKGROUND, self::TEXT => preg_match(self::COLOR, $value) === 1,
            self::PADDING => isset(self::PADDINGS[$value]),
            self::ALIGN => isset(self::ALIGNS[$value]),
        }, ARRAY_FILTER_USE_BOTH);

        return $valid ?: null;
    }

    /** $html with the overrides applied; exactly $html when there are none. */
    public static function apply(Block $block, ?array $style, HtmlString $html): HtmlString
    {
        $style = self::normalize($block, $style);
        if (! $style) {
            return $html;
        }

        $css = '';
        $attributes = '';
        foreach ([self::BACKGROUND => 'bg', self::TEXT => 'text'] as $key => $name) {
            if (isset($style[$key])) {
                $css .= "--block-{$name}:{$style[$key]};";
                $attributes .= " data-{$name}";
            }
        }
        foreach ([self::PADDING, self::ALIGN] as $key) {
            if (isset($style[$key])) {
                $attributes .= " data-{$key}=\"{$style[$key]}\"";
            }
        }

        return new HtmlString("<div class=\"block-styled\"{$attributes}" . ($css ? " style=\"{$css}\"" : '') . ">{$html}</div>");
    }
}
