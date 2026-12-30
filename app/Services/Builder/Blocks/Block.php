<?php

namespace App\Services\Builder\Blocks;

use App\Models\Page;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use Illuminate\Http\Request;

/**
 * One type of storefront section: everything the app knows about it in one
 * place. A StorefrontSection row stores the type and its config; the type's
 * Block says how that config is edited, validated and rendered.
 *
 * To add a type, extend this class and list it in BlockRegistry::BLOCKS. One
 * that belongs to a plugin extends App\Plugins\PluginBlock instead.
 */
abstract class Block
{
    /** Stored in storefront_sections.section_type; never change it once used. */
    abstract public function type(): string;

    abstract public function label(): string;

    /** The Blade view that renders the block; it receives props(). */
    abstract public function view(): string;

    /**
     * The data the view needs, or null when there is nothing to show (the
     * section is then left out of the page).
     */
    abstract public function resolve(StorefrontSection $section): ?array;

    /** Outline icon for the builder's palette: the path data of a 24x24 SVG. */
    abstract public function icon(): string;

    /** Config of a newly added block. */
    public function defaults(): array
    {
        return [];
    }

    /**
     * What the palette offers for this type: usually just the block itself.
     *
     * @return array<string, array{label: string, config: array}>
     */
    public function presets(): array
    {
        return ['default' => ['label' => $this->label(), 'config' => $this->defaults()]];
    }

    /**
     * The config fields, for building an editor. Each has a name (its config
     * key), label and type: text, textarea, richtext, image, url, number,
     * datetime, code, color, select (with options), category or repeater (with its own fields,
     * which may be repeaters again). A field in a repeater can have 'when' =>
     * [select field => values]: it shows only for those values.
     *
     * @return list<array<string, mixed>>
     */
    public function fields(): array
    {
        return [];
    }

    /** Validation rules for the config, keyed by config key. */
    public function rules(): array
    {
        return [];
    }

    /** Messages for rules(), keyed the same way. */
    public function messages(): array
    {
        return [];
    }

    /** Validated config input in the exact shape that is stored. */
    public function normalize(array $config): array
    {
        return $config;
    }

    /** Which of the section's own text columns the block shows. */
    public function headings(): array
    {
        return ['title', 'subtitle'];
    }

    /** @return list<string> the BlockStyle overrides that make sense for the block */
    public function styles(): array
    {
        return BlockStyle::without(BlockStyle::COLUMNS, BlockStyle::COLUMNS_PHONE); // columns are for grids
    }

    /** False for blocks that only the page builder can add and edit. */
    public function hasForm(): bool
    {
        return true;
    }

    /** Whether the block can be added to this page (null = the homepage). */
    public function allowedOn(?Page $page): bool
    {
        return true;
    }

    /** Whether the block can be used in a page (null), the header or the footer. */
    public function allowedIn(?string $region): bool
    {
        return $region === null;
    }

    /** At most one of these in a page, header or footer. */
    public function single(): bool
    {
        return $this->pinned();
    }

    /** Can't be hidden or removed. */
    public function essential(): bool
    {
        return false;
    }

    /** Why the block can't be on the store right now, for the owner in the builder. */
    public function hiddenBecause(): ?string
    {
        return null;
    }

    /** Pinned blocks render full-width above the page content, not in the list. */
    public function pinned(): bool
    {
        return false;
    }

    /**
     * Variables for the view. $context holds page-wide data: tenant and
     * wishlistProductIds.
     */
    public function props(array $resolved, array $context): array
    {
        return ['title' => $resolved['title'], 'subtitle' => $resolved['subtitle']] + $resolved['data'];
    }

    // The section form (client.appearance.sections._form) has flat field
    // names shared by all types. formMap() ties them to config keys, so the
    // form and the builder validate and store a block the same way.

    /** @return array<string, string> form field => config key, e.g. 'slide_image_url.*' => 'slides.*.image_url' */
    protected function formMap(): array
    {
        return [];
    }

    /** rules() for the section form; they apply only when this type is chosen. */
    public function formRules(): array
    {
        $map = $this->formMap();
        $rules = [];

        foreach ($map as $field => $key) {
            $rules[$field] = ['exclude_unless:section_type,' . $this->type()];
            foreach ($this->rules()[$key] ?? [] as $rule) {
                if (is_string($rule) && str_starts_with($rule, 'required_with:')) {
                    $rule = 'required_with:' . array_search(substr($rule, strlen('required_with:')), $map, true);
                }
                $rules[$field][] = $rule;
            }
        }

        return $rules;
    }

    /** messages() for the section form. */
    public function formMessages(): array
    {
        $messages = [];

        foreach ($this->formMap() as $field => $key) {
            foreach ($this->messages() as $name => $message) {
                if (str_starts_with($name, $key . '.')) {
                    $messages[$field . substr($name, strlen($key))] = $message;
                }
            }
        }

        return $messages;
    }

    /** The config to store from a section form submission. */
    public function configFromForm(Request $request): array
    {
        $config = [];
        foreach ($this->formMap() as $field => $key) {
            $config[$key] = $request->input($field);
        }

        return $this->normalize($config);
    }
}
