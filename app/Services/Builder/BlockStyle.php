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
    public const TEXT_SIZE = 'text_size';
    public const ALIGN = 'align';
    public const PADDING = 'padding';
    public const PADDING_TOP = 'padding_top';
    public const PADDING_BOTTOM = 'padding_bottom';
    public const WIDTH = 'width';
    public const COLUMNS = 'columns';
    public const COLUMNS_PHONE = 'columns_phone';
    public const BORDER_WIDTH = 'border_width';
    public const BORDER_COLOR = 'border_color';
    public const RADIUS = 'radius';
    public const HIDE_ON = 'hide_on';

    /** In the order of the Style tab. */
    public const ALL = [
        self::BACKGROUND, self::TEXT, self::TEXT_SIZE, self::ALIGN,
        self::PADDING, self::PADDING_TOP, self::PADDING_BOTTOM,
        self::WIDTH, self::COLUMNS, self::COLUMNS_PHONE,
        self::BORDER_WIDTH, self::BORDER_COLOR, self::RADIUS,
        self::HIDE_ON,
    ];

    private const COLOR = '/^#[0-9a-fA-F]{6}$/';
    private const SPACES = ['none' => 'None', 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large', 'xl' => 'Extra large'];

    /** The Style tab's fields: colors, or a choice from fixed options. */
    private const FIELDS = [
        self::BACKGROUND => ['group' => 'Color and text', 'label' => 'Background color', 'type' => 'color'],
        self::TEXT => ['group' => 'Color and text', 'label' => 'Text color', 'type' => 'color'],
        self::TEXT_SIZE => ['group' => 'Color and text', 'label' => 'Text size', 'options' => ['sm' => 'Smaller', 'lg' => 'Larger', 'xl' => 'Largest']],
        self::ALIGN => ['group' => 'Color and text', 'label' => 'Alignment', 'options' => ['left' => 'Left', 'center' => 'Center', 'right' => 'Right']],
        self::PADDING => ['group' => 'Spacing', 'label' => 'Spacing inside the block', 'options' => ['none' => 'None', 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large']],
        self::PADDING_TOP => ['group' => 'Spacing', 'label' => 'Space at the top', 'options' => self::SPACES],
        self::PADDING_BOTTOM => ['group' => 'Spacing', 'label' => 'Space at the bottom', 'options' => self::SPACES],
        self::WIDTH => ['group' => 'Layout', 'label' => 'Width', 'options' => ['narrow' => 'Narrow', 'full' => 'Edge to edge'],
            'help' => 'Edge to edge needs the homepage, or a page whose width is Full.'],
        self::COLUMNS => ['group' => 'Layout', 'label' => 'Columns on computers', 'options' => ['2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6']],
        self::COLUMNS_PHONE => ['group' => 'Layout', 'label' => 'Columns on phones', 'options' => ['1' => '1', '2' => '2']],
        self::BORDER_WIDTH => ['group' => 'Border and corners', 'label' => 'Border', 'options' => ['1' => 'Thin', '2' => 'Medium', '4' => 'Thick']],
        self::BORDER_COLOR => ['group' => 'Border and corners', 'label' => 'Border color', 'type' => 'color'],
        self::RADIUS => ['group' => 'Border and corners', 'label' => 'Rounded corners', 'options' => ['none' => 'Square', 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large', 'xl' => 'Extra large'],
            'help' => 'Also for the images and cards in this block.'],
        self::HIDE_ON => ['group' => 'Visibility', 'label' => 'Hide on', 'options' => ['phone' => 'Phones', 'computer' => 'Tablets and computers']],
    ];

    /** @return list<string> every style but these, for blocks some make no sense for */
    public static function without(string ...$styles): array
    {
        return array_values(array_diff(self::ALL, $styles));
    }

    /** The Style tab's fields for a block, in the same shape as Block::fields(). */
    public static function fields(Block $block): array
    {
        $fields = [];
        foreach (Arr::only(self::FIELDS, $block->styles()) as $name => $field) {
            $fields[] = ['name' => $name] + (isset($field['options'])
                ? ['type' => 'select', 'options' => ['' => 'Default'] + $field['options']] + $field
                : $field);
        }

        return $fields;
    }

    public static function rules(): array
    {
        return array_map(fn (array $field) => isset($field['options'])
            ? ['nullable', 'in:' . implode(',', array_keys($field['options']))]
            : ['nullable', 'string', 'regex:' . self::COLOR], self::FIELDS);
    }

    public static function messages(): array
    {
        return ['*.regex' => 'Enter a color like #1e293b, or clear it.'];
    }

    /** @return array<string, string> what error messages call each field */
    public static function labels(): array
    {
        return array_map(fn (array $field) => strtolower($field['label']), self::FIELDS);
    }

    /** Only the valid overrides this block supports; null when there are none. */
    public static function normalize(Block $block, ?array $style): ?array
    {
        $valid = array_filter(Arr::only($style ?? [], $block->styles()), fn ($value, $key) => is_string($value) && (
            isset(self::FIELDS[$key]['options']) ? isset(self::FIELDS[$key]['options'][$value]) : preg_match(self::COLOR, $value) === 1
        ), ARRAY_FILTER_USE_BOTH);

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
        foreach ([self::BACKGROUND => 'bg', self::TEXT => 'text', self::BORDER_COLOR => 'border-color'] as $key => $name) {
            if (isset($style[$key])) {
                $css .= "--block-{$name}:{$style[$key]};";
                $attributes .= " data-{$name}";
            }
        }
        foreach ([self::PADDING, self::ALIGN, self::PADDING_TOP, self::PADDING_BOTTOM, self::TEXT_SIZE, self::WIDTH, self::COLUMNS, self::COLUMNS_PHONE,
            self::BORDER_WIDTH, self::RADIUS, self::HIDE_ON] as $key) {
            if (isset($style[$key])) {
                $attributes .= ' data-' . str_replace('_', '-', $key) . "=\"{$style[$key]}\"";
            }
        }

        return new HtmlString("<div class=\"block-styled\"{$attributes}" . ($css ? " style=\"{$css}\"" : '') . ">{$html}</div>");
    }
}
