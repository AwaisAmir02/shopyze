{{-- Page details + SEO fields, shared by create and edit. Expects $page. --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
    <div class="sm:col-span-2">
        <label for="title" class="block text-sm font-semibold text-slate-700">Title</label>
        <input type="text" name="title" id="title" required maxlength="255" value="{{ old('title', $page->title) }}" placeholder="e.g. Shipping Policy"
            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
    </div>
    <div>
        <label for="status" class="block text-sm font-semibold text-slate-700">Status</label>
        <select name="status" id="status" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm text-sm bg-white">
            <option value="draft" @selected(old('status', $page->status) === 'draft')>Draft (hidden)</option>
            <option value="published" @selected(old('status', $page->status) === 'published')>Published</option>
        </select>
    </div>
    <div class="sm:col-span-2">
        <label for="slug" class="block text-sm font-semibold text-slate-700">URL</label>
        <div class="mt-1 flex rounded-lg shadow-sm">
            <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-slate-200 bg-slate-50 text-slate-500 text-sm font-mono">/pages/</span>
            <input type="text" name="slug" id="slug" maxlength="100" value="{{ old('slug', $page->slug) }}" placeholder="generated from the title"
                class="flex-1 block w-full px-3.5 py-2 border border-slate-200 rounded-r-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono">
        </div>
        <p class="text-xs text-slate-400 mt-1">Lowercase letters, numbers and hyphens. Changing it breaks existing links to the old URL.</p>
    </div>
    <div>
        <label for="layout" class="block text-sm font-semibold text-slate-700">Width</label>
        <select name="layout" id="layout" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm text-sm bg-white">
            @foreach(\App\Models\Page::LAYOUTS as $value => $label)
                <option value="{{ $value }}" @selected(old('layout', $page->layout ?? 'standard') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="text-xs text-slate-400 mt-1">Full width suits image, video and product sections.</p>
    </div>
</div>

<details class="rounded-xl border border-slate-100 bg-slate-50/50 p-4" @if($errors->hasAny(['meta_title', 'meta_description']) || $page->meta_title || $page->meta_description) open @endif>
    <summary class="text-sm font-semibold text-slate-700 cursor-pointer">Search engine listing (SEO)</summary>
    <div class="mt-4 space-y-4">
        <div>
            <label for="meta_title" class="block text-xs font-semibold text-slate-600">Page title in search results</label>
            <input type="text" name="meta_title" id="meta_title" maxlength="255" value="{{ old('meta_title', $page->meta_title) }}" placeholder="Defaults to the page title"
                class="mt-1 block w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        </div>
        <div>
            <label for="meta_description" class="block text-xs font-semibold text-slate-600">Meta description</label>
            <textarea name="meta_description" id="meta_description" rows="2" maxlength="320" placeholder="Defaults to the start of the page text"
                class="mt-1 block w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">{{ old('meta_description', $page->meta_description) }}</textarea>
            <p class="text-xs text-slate-400 mt-1">About 150–160 characters is what search engines usually show.</p>
        </div>
    </div>
</details>
