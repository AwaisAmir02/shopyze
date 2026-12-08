{{-- Post fields, shared by create and edit. Expects $post. --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
    <div class="sm:col-span-2">
        <label for="title" class="block text-sm font-semibold text-slate-700">Title</label>
        <input type="text" name="title" id="title" required maxlength="255" value="{{ old('title', $post->title) }}" placeholder="e.g. Five ways to style our summer range"
            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
    </div>
    <div>
        <label for="status" class="block text-sm font-semibold text-slate-700">Status</label>
        <select name="status" id="status" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm text-sm bg-white">
            <option value="draft" @selected(old('status', $post->status) === 'draft')>Draft (hidden)</option>
            <option value="published" @selected(old('status', $post->status) === 'published')>Published</option>
        </select>
    </div>
    <div class="sm:col-span-3">
        <label for="slug" class="block text-sm font-semibold text-slate-700">URL</label>
        <div class="mt-1 flex rounded-lg shadow-sm">
            <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-slate-200 bg-slate-50 text-slate-500 text-sm font-mono">/blog/</span>
            <input type="text" name="slug" id="slug" maxlength="100" value="{{ old('slug', $post->slug) }}" placeholder="generated from the title"
                class="flex-1 block w-full px-3.5 py-2 border border-slate-200 rounded-r-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono">
        </div>
        <p class="text-xs text-slate-400 mt-1">Lowercase letters, numbers and hyphens. Changing it breaks existing links to the old URL.</p>
    </div>
    <div class="sm:col-span-3">
        <label for="featured_image" class="block text-sm font-semibold text-slate-700">Featured image <span class="font-normal text-slate-400">(optional)</span></label>
        @include('client.partials.media-field', ['name' => 'featured_image', 'id' => 'featured_image', 'value' => old('featured_image', $post->featured_image), 'placeholder' => 'Choose from the library or paste https://…', 'class' => 'mt-1', 'inputClass' => 'px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm text-sm'])
        <p class="text-xs text-slate-400 mt-1">Shown on the blog list, at the top of the post, and when the post is shared on social media.</p>
    </div>
    <div class="sm:col-span-3">
        <label for="excerpt" class="block text-sm font-semibold text-slate-700">Excerpt <span class="font-normal text-slate-400">(optional)</span></label>
        <textarea name="excerpt" id="excerpt" rows="2" maxlength="{{ \App\Models\Post::EXCERPT_MAX }}" placeholder="A sentence or two for the blog list. Leave blank to use the start of the post."
            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm text-sm">{{ old('excerpt', $post->excerpt) }}</textarea>
    </div>
    <div class="sm:col-span-3 space-y-1">
        <label for="body" class="block text-sm font-semibold text-slate-700">Post</label>
        @include('client.partials.rich-text-editor', ['name' => 'body', 'value' => old('body', $post->body ?? '')])
    </div>
</div>

<details class="rounded-xl border border-slate-100 bg-slate-50/50 p-4" @if($errors->hasAny(['meta_title', 'meta_description']) || $post->meta_title || $post->meta_description) open @endif>
    <summary class="text-sm font-semibold text-slate-700 cursor-pointer">Search engine listing (SEO)</summary>
    <div class="mt-4 space-y-4">
        <div>
            <label for="meta_title" class="block text-xs font-semibold text-slate-600">Post title in search results</label>
            <input type="text" name="meta_title" id="meta_title" maxlength="255" value="{{ old('meta_title', $post->meta_title) }}" placeholder="Defaults to the post title"
                class="mt-1 block w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        </div>
        <div>
            <label for="meta_description" class="block text-xs font-semibold text-slate-600">Meta description</label>
            <textarea name="meta_description" id="meta_description" rows="2" maxlength="320" placeholder="Defaults to the excerpt"
                class="mt-1 block w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">{{ old('meta_description', $post->meta_description) }}</textarea>
            <p class="text-xs text-slate-400 mt-1">About 150–160 characters is what search engines usually show.</p>
        </div>
    </div>
</details>
