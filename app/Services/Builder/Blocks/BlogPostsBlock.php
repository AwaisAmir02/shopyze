<?php

namespace App\Services\Builder\Blocks;

use App\Models\Post;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;

/** The newest posts of the store's blog. */
class BlogPostsBlock extends Block
{
    public function type(): string
    {
        return 'blog_posts';
    }

    public function label(): string
    {
        return 'Blog posts';
    }

    public function icon(): string
    {
        return 'M4 4h16v6H4zM4 14h7M4 18h7M14 14h6M14 18h6';
    }

    public function view(): string
    {
        return 'components.storefront.blog-posts';
    }

    public function hasForm(): bool
    {
        return false;
    }

    /** Its layout has a fixed alignment. */
    public function styles(): array
    {
        return BlockStyle::without(BlockStyle::ALIGN);
    }

    public function defaults(): array
    {
        return ['limit' => 3, 'more' => 'show'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'limit', 'label' => 'How many posts', 'type' => 'number', 'min' => 1, 'max' => 12, 'help' => 'The newest ones that are published.'],
            ['name' => 'more', 'label' => 'Link to all posts', 'type' => 'select', 'options' => ['show' => 'Show', 'hide' => 'Hide']],
        ];
    }

    public function rules(): array
    {
        return ['limit' => ['required', 'integer', 'min:1', 'max:12'], 'more' => ['required', 'in:show,hide']];
    }

    public function normalize(array $config): array
    {
        return ['limit' => min(12, max(1, (int) ($config['limit'] ?? 3))), 'more' => ($config['more'] ?? 'show') === 'hide' ? 'hide' : 'show'];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $this->normalize($section->config ?? []);
        $posts = Post::latestPublished()->take($config['limit'])->get();

        return $posts->isEmpty() ? null : ['posts' => $posts, 'more' => $config['more'] === 'show'];
    }
}
