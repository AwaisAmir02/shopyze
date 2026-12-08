<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Post;
use App\Services\Media\MediaLibrary;
use App\Support\RichText;
use App\Support\TenantRule;
use Illuminate\Http\Request;

/**
 * The store's blog: list, write, edit, publish/unpublish and delete posts.
 * Same patterns as PageController (slug rules, status toggle, SEO fields).
 * The author is whoever created the post; the publication date is set
 * automatically the first time it is published (see Post::booted()).
 */
class PostController extends Controller
{
    public function index()
    {
        $posts = Post::with('author:id,name')
            ->orderByRaw('published_at IS NULL DESC') // drafts never published first
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('client.posts.index', compact('posts'));
    }

    public function create()
    {
        return view('client.posts.create', ['post' => new Post(['status' => Post::STATUS_DRAFT])]);
    }

    public function store(Request $request)
    {
        $post = Post::create($this->validated($request) + ['author_id' => auth('client')->id()]);

        ActivityLog::log('post.created', "Created blog post \"{$post->title}\" (/blog/{$post->slug})", $post);

        return redirect()->route('client.posts.edit', $post)
            ->with('success', $post->isPublished() ? 'Post published.' : 'Post saved as a draft.');
    }

    public function edit(Post $post)
    {
        return view('client.posts.edit', compact('post'));
    }

    public function update(Request $request, Post $post)
    {
        $oldSlug = $post->slug;
        $post->update($this->validated($request, $post));

        ActivityLog::log('post.updated', "Updated blog post \"{$post->title}\"" . ($oldSlug !== $post->slug ? " (URL /blog/{$oldSlug} → /blog/{$post->slug})" : ''), $post);

        return redirect()->route('client.posts.edit', $post)->with('success', 'Post saved.');
    }

    /** Publish / unpublish without touching anything else. */
    public function status(Request $request, Post $post)
    {
        $request->validate(['status' => 'required|in:' . implode(',', Post::STATUSES)]);
        $post->update(['status' => $request->input('status')]);

        ActivityLog::log('post.' . $post->status, ucfirst($post->status) . " blog post \"{$post->title}\"", $post);

        return back()->with('success', $post->isPublished()
            ? "\"{$post->title}\" is published."
            : "\"{$post->title}\" is now a draft and hidden from customers.");
    }

    public function destroy(Post $post)
    {
        $title = $post->title;
        $post->delete(); // menu items linking to it lose their target (FK set null) and are hidden

        ActivityLog::log('post.deleted', "Deleted blog post \"{$title}\"");

        return redirect()->route('client.posts.index')->with('success', "Deleted \"{$title}\".");
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        $request->merge([
            'slug' => strtolower(trim((string) $request->input('slug'))) ?: null,
            'excerpt' => trim((string) $request->input('excerpt')) ?: null,
            'featured_image' => trim((string) $request->input('featured_image')) ?: null,
        ]);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^' . Post::SLUG_PATTERN . '$/',
                TenantRule::unique('posts', 'slug')->ignore($post?->id)],
            'status' => 'required|in:' . implode(',', Post::STATUSES),
            'excerpt' => 'nullable|string|max:' . Post::EXCERPT_MAX,
            'body' => 'nullable|string|max:' . RichText::MAX_LENGTH,
            'featured_image' => MediaLibrary::urlRules(),
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:320',
        ], [
            'slug.regex' => 'The URL may only contain lowercase letters, numbers and single hyphens (e.g. summer-lookbook).',
            'slug.unique' => 'Another post already uses this URL.',
        ]);

        $data['slug'] ??= Post::uniqueSlug($data['title'], $post?->id);
        $data['body'] = RichText::sanitize($data['body'] ?? '');

        return $data;
    }
}
