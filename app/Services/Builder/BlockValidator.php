<?php

namespace App\Services\Builder;

use App\Services\Builder\Blocks\Block;
use Illuminate\Contracts\Validation\Validator;

/** Validates a block's config against its own rules. */
class BlockValidator
{
    /**
     * While drafting: the format of what was entered is checked, but a block
     * may be incomplete (an image block whose image isn't chosen yet).
     */
    public function forDraft(Block $block, array $config): Validator
    {
        $rules = array_map(fn (array $rules) => array_values(array_unique(
            array_map(fn ($rule) => is_string($rule) && str_starts_with($rule, 'required') ? 'nullable' : $rule, $rules),
            SORT_REGULAR,
        )), $block->rules());

        return $this->make($block, $config, $rules);
    }

    /** Before publishing: everything the block needs must be there. */
    public function forPublish(Block $block, array $config): Validator
    {
        return $this->make($block, $config, $block->rules());
    }

    /** The style overrides (BlockStyle); all of them are optional. */
    public function forStyle(array $style): Validator
    {
        return validator($style, BlockStyle::rules(), BlockStyle::messages(), BlockStyle::labels());
    }

    private function make(Block $block, array $config, array $rules): Validator
    {
        return validator($config, $rules, $block->messages(), $this->labels($block->fields()));
    }

    /** What messages call each field, also those inside repeaters. */
    private function labels(array $fields, string $prefix = ''): array
    {
        $labels = [];
        foreach ($fields as $field) {
            $labels[$prefix . $field['name']] = strtolower($field['label']);
            $labels += $this->labels($field['fields'] ?? [], "{$prefix}{$field['name']}.*.");
        }

        return $labels;
    }
}
