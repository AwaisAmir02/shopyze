<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\Storefront\Seo;
use App\Support\RichText;
use Illuminate\Http\Request;

/**
 * The store's blog: /blog lists published posts newest first; /blog/{slug}
 * shows one. Draft posts 404 for shoppers; the store's own signed-in staff
 * see a preview, exactly like draft pages.
 */
class BlogController extends Controller
{
    public function index(Request $request, Seo $seo)
    {
        $posts = Post::latestPublished()->with('author:id,name')->paginate(Post::PER_PAGE);
        abort_if($posts->currentPage() > 1 && $posts->isEmpty(), 404);

        $tenant = app('tenant');
        $seo->title(__('Blog') . ($posts->currentPage() > 1 ? ' - ' . __('Page :number', ['number' => $posts->currentPage()]) : ''))
            ->description(__('News, stories and guides from :store.', ['store' => $tenant->name]))
            ->image($posts->first()?->featured_image)
            ->canonical('/blog' . ($posts->currentPage() > 1 ? '?page=' . $posts->currentPage() : ''))
            ->breadcrumbs([[__('Home'), '/'], [__('Blog'), '/blog']]);

        return view('storefront.blog.index', compact('posts', 'tenant'));
    }

    public function show(string $post, Seo $seo)
    {
        $model = Post::where('slug', $post)->with('author:id,name')->first();

        $isPreview = $model && ! $model->isPublished() && auth('client')->check();

        abort_unless($model && ($model->isPublished() || $isPreview), 404);

        $tenant = app('tenant');
        $url = '/blog/' . $model->slug;
        $image = $seo->absolute($model->featured_image);

        $seo->subject($model)
            ->title($model->seoTitle())
            ->description($model->seoDescription())
            ->image($model->featured_image)
            ->type('article')
            ->canonical($url)
            ->noindex($isPreview)
            ->breadcrumbs([[__('Home'), '/'], [__('Blog'), '/blog'], [$model->title, $url]]);

        $seo->schema(array_filter([
            '@type' => 'BlogPosting',
            'headline' => $model->title,
            'description' => $model->seoDescription(),
            'image' => $image ? [$image] : null,
            'datePublished' => $model->published_at?->toIso8601String(),
            'dateModified' => $model->updated_at?->toIso8601String(),
            'author' => $model->authorName() ? ['@type' => 'Person', 'name' => $model->authorName()] : null,
            'publisher' => array_filter([
                '@type' => 'Organization',
                'name' => $tenant->name,
                'logo' => ($logo = $seo->absolute($tenant->logo_path)) ? ['@type' => 'ImageObject', 'url' => $logo] : null,
            ]),
            'mainEntityOfPage' => $seo->url($url),
        ], fn ($v) => $v !== null));

        return view('storefront.blog.show', [
            'post' => $model,
            'body' => RichText::sanitize($model->body), // stored sanitized; again on output
            'tenant' => $tenant,
            'isPreview' => $isPreview,
        ]);
    }
}
