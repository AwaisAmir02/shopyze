@extends('layouts.client')

@section('title', 'Edit Category')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <a href="{{ route('client.categories.index') }}" class="text-xs font-semibold text-muted hover:text-muted transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Categories
        </a>
        <h1 class="text-2xl font-bold text-ink">Edit Category: {{ $category->name }}</h1>
        <p class="text-sm text-muted">Update category details and hierarchy mapping.</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8">
        <form action="{{ route('client.categories.update', $category) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6">
                <!-- Name -->
                <div>
                    <label for="name" class="block text-sm font-semibold text-ink">Category Name</label>
                    <input type="text" name="name" id="name" required value="{{ old('name', $category->name) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                </div>

                <!-- URL slug -->
                <div>
                    <label for="slug" class="block text-sm font-semibold text-ink">URL</label>
                    <div class="mt-1 flex rounded-lg shadow-sm">
                        <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-line bg-surface text-muted text-sm font-mono">/category/</span>
                        <input type="text" name="slug" id="slug" maxlength="100" value="{{ old('slug', $category->slug) }}" placeholder="generated from the name"
                            class="flex-1 block w-full px-3.5 py-2 border border-field rounded-r-lg focus:outline-none focus:ring-2 focus:ring-accent-deep text-sm font-mono">
                    </div>
                    <p class="mt-1 text-xs text-muted">Lowercase letters, numbers and hyphens. Renaming the category keeps this URL. @include('client.partials.address-change-note') Leave blank to make a new one from the name.</p>
                </div>

                <!-- Image -->
                <div>
                    <label for="image_path" class="block text-sm font-semibold text-ink">Category Image (Optional)</label>
                    @include('client.partials.media-field', ['name' => 'image_path', 'id' => 'image_path', 'value' => old('image_path', $category->image_path), 'placeholder' => 'Choose from the library or paste https://…', 'class' => 'mt-1', 'inputClass' => 'px-3.5 py-2 border border-line rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm'])
                    <p class="mt-1 text-xs text-muted">Used by the Category Showcase section on your homepage.</p>
                </div>

                <!-- Parent Category -->
                <div>
                    <label for="parent_id" class="block text-sm font-semibold text-ink">Parent Category (Optional)</label>
                    <select name="parent_id" id="parent_id"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        <option value="">None (Make root category)</option>
                        @foreach($parentCategories as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id', $category->parent_id) == $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Navigation Badge -->
                <div>
                    <label for="nav_badge" class="block text-sm font-semibold text-ink">Nav Badge (Optional)</label>
                    <input type="text" name="nav_badge" id="nav_badge" value="{{ old('nav_badge', $category->nav_badge) }}" placeholder="e.g. HOT, SALE, NEW"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                    <p class="mt-1 text-xs text-muted">Shows a small badge next to this category in the storefront header menu.</p>
                </div>

                <!-- Header navigation is curated in Navigation, not per category -->
                <p class="text-xs text-muted self-center">
                    To show this category in your storefront header, add it under
                    <a href="{{ route('client.navigation.index') }}" class="font-semibold text-accent-text hover:underline">Navigation</a>.
                    The badge above appears wherever the category is in the menu.
                </p>
            </div>

            <details class="rounded-xl border border-line bg-surface p-4" @if($errors->hasAny(['meta_title', 'meta_description']) || $category->meta_title || $category->meta_description) open @endif>
                <summary class="text-sm font-semibold text-ink cursor-pointer">Search engine listing (SEO)</summary>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="meta_title" class="block text-xs font-semibold text-muted">Category title in search results</label>
                        <input type="text" name="meta_title" id="meta_title" maxlength="255" value="{{ old('meta_title', $category->meta_title) }}" placeholder="Defaults to the category name"
                            class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label for="meta_description" class="block text-xs font-semibold text-muted">Meta description</label>
                        <textarea name="meta_description" id="meta_description" rows="2" maxlength="320" placeholder="Defaults to “Shop <category> at <store>.”"
                            class="mt-1 block w-full px-3 py-2 border border-line rounded-lg text-sm bg-white">{{ old('meta_description', $category->meta_description) }}</textarea>
                        <p class="text-xs text-muted mt-1">About 150–160 characters is what search engines usually show.</p>
                    </div>
                </div>
            </details>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
                <a href="{{ route('client.categories.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
