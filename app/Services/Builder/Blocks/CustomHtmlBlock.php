<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;

/**
 * The owner's own HTML and CSS. It is never read as Blade or PHP: the server
 * only passes it on, as the "srcdoc" of a sandboxed iframe without
 * allow-same-origin. To the browser that frame is another site, so nothing in
 * it can read the shopper's cookies, change the page around it, or act in the
 * dashboard, which is on the store's own address.
 */
class CustomHtmlBlock extends Block
{
    public const MAX_LENGTH = 20000;

    public function type(): string
    {
        return 'custom_html';
    }

    public function label(): string
    {
        return 'Custom HTML';
    }

    public function icon(): string
    {
        return 'M8 7l-5 5 5 5M16 7l5 5-5 5M14 4l-4 16';
    }

    public function view(): string
    {
        return 'components.storefront.custom-html';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function allowedIn(?string $region): bool
    {
        return true;
    }

    public function defaults(): array
    {
        return ['html' => "<h2>Your own HTML</h2>\n<p>Write anything here.</p>", 'css' => ''];
    }

    public function fields(): array
    {
        return [
            ['name' => 'html', 'label' => 'HTML', 'type' => 'code', 'help' => 'It is shown in a closed frame of its own: it can\'t read or change the rest of the page. Links open as usual. The frame grows with what is in it, so don\'t use heights in "vh".'],
            ['name' => 'css', 'label' => 'CSS', 'type' => 'code', 'help' => 'For this block only. The color var(--accent-color) is your store\'s accent color.'],
        ];
    }

    public function rules(): array
    {
        return [
            'html' => ['required', 'string', 'max:' . self::MAX_LENGTH],
            'css' => ['nullable', 'string', 'max:' . self::MAX_LENGTH],
        ];
    }

    public function messages(): array
    {
        $most = number_format(self::MAX_LENGTH);

        return [
            'html.required' => 'Write some HTML.',
            'html.max' => "The HTML can have at most {$most} characters.",
            'css.max' => "The CSS can have at most {$most} characters.",
        ];
    }

    public function normalize(array $config): array
    {
        return ['html' => trim((string) ($config['html'] ?? '')), 'css' => trim((string) ($config['css'] ?? ''))];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $this->normalize($section->config ?? []);

        return $config['html'] === '' ? null : $config;
    }

    /** The page's style doesn't reach into the frame, so the text color of the block is passed on. */
    public function props(array $resolved, array $context): array
    {
        return parent::props($resolved, $context) + ['textColor' => BlockStyle::normalize($this, $resolved['style'] ?? [])['text_color'] ?? null];
    }
}
