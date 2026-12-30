<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Services\Builder\Blocks\Concerns\HasRows;

/** Questions that open to show their answer. */
class FaqBlock extends Block
{
    use HasRows;

    public function type(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return 'Questions and answers';
    }

    public function icon(): string
    {
        return 'M8.5 9a3.5 3.5 0 116 2.5c-1 .8-2.5 1.4-2.5 3M12 18h.01M3 12a9 9 0 1018 0 9 9 0 10-18 0';
    }

    public function view(): string
    {
        return 'components.storefront.faq';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return ['items' => [
            ['question' => 'How long does delivery take?', 'answer' => 'Write your answer here.'],
            ['question' => 'Can I return something?', 'answer' => 'Write your answer here.'],
        ], 'open' => 'none'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'items', 'label' => 'Questions', 'type' => 'repeater', 'item' => 'Question', 'fields' => [
                ['name' => 'question', 'label' => 'Question', 'type' => 'text'],
                ['name' => 'answer', 'label' => 'Answer', 'type' => 'textarea'],
            ]],
            ['name' => 'open', 'label' => 'Open at first', 'type' => 'select', 'options' => ['none' => 'None', 'first' => 'The first one']],
        ];
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'max:40'],
            'items.*.question' => ['required', 'string', 'max:255'],
            'items.*.answer' => ['required', 'string', 'max:3000'],
            'open' => ['nullable', 'in:none,first'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one question.',
            'items.*.question.required' => 'Each answer needs its question.',
            'items.*.answer.required' => 'Each question needs an answer.',
        ];
    }

    public function normalize(array $config): array
    {
        return [
            'items' => $this->cleanRows($config['items'] ?? [], ['question', 'answer'], ['question', 'answer']),
            'open' => ($config['open'] ?? 'none') === 'first' ? 'first' : 'none',
        ];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $this->normalize($section->config ?? []);
        $items = array_values(array_filter($config['items'], fn ($item) => filled($item['question']) && filled($item['answer'])));

        return $items ? ['items' => $items, 'openFirst' => $config['open'] === 'first'] : null;
    }
}
