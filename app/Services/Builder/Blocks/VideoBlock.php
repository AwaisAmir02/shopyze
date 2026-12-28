<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Support\VideoEmbed;

class VideoBlock extends Block
{
    public function type(): string
    {
        return 'video';
    }

    public function label(): string
    {
        return 'Video (YouTube / Vimeo)';
    }

    public function icon(): string
    {
        return 'M4 5h16v14H4zM10 9l5 3-5 3z';
    }

    public function view(): string
    {
        return 'components.storefront.video-embed';
    }

    public function defaults(): array
    {
        return ['url' => '', 'caption' => ''];
    }

    public function fields(): array
    {
        return [
            ['name' => 'url', 'label' => 'YouTube or Vimeo link', 'type' => 'url', 'help' => 'Paste the video\'s page or share link.'],
            ['name' => 'caption', 'label' => 'Caption (optional)', 'type' => 'text'],
        ];
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (! VideoEmbed::parse($value)) {
                    $fail('Enter a YouTube or Vimeo video link, e.g. https://www.youtube.com/watch?v=… or https://vimeo.com/123456. Other sites and embed code are not accepted.');
                }
            }],
            'caption' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['url.required' => 'Paste the YouTube or Vimeo link of the video.'];
    }

    public function normalize(array $config): array
    {
        // Only the provider and id are used for the embed; the URL is kept
        // so the editor can show what the merchant pasted.
        return (VideoEmbed::parse($config['url'] ?? null) ?? []) + [
            'url' => trim((string) ($config['url'] ?? '')),
            'caption' => trim((string) ($config['caption'] ?? '')),
        ];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $section->config ?? [];
        $src = VideoEmbed::embedUrl($config);

        return $src ? ['src' => $src, 'provider' => $config['provider'], 'caption' => $config['caption'] ?? null] : null;
    }

    protected function formMap(): array
    {
        return ['video_url' => 'url', 'video_caption' => 'caption'];
    }
}
