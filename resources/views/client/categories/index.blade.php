@extends('layouts.client')

@section('title', 'Manage Categories')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink">Categories</h1>
            <p class="text-sm text-muted">Organize your store products into parent and child categories.</p>
        </div>
        <a href="{{ route('client.categories.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Category
        </a>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Category Name</th>
                        <th class="px-6 py-4">Parent Category</th>
                        <th class="px-6 py-4">Created At</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($categories as $cat)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 font-semibold text-ink">
                                {{ $cat->name }}
                                <a href="{{ $cat->url() }}" target="_blank" rel="noopener" class="block text-xs font-mono font-normal text-muted hover:text-ink" data-category-url>{{ $cat->path() }}</a>
                            </td>
                            <td class="px-6 py-4">
                                @if($cat->parent)
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-ink border border-line">
                                        {{ $cat->parent->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-muted">None (Root Category)</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-muted">{{ $cat->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('client.categories.edit', $cat) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    Edit
                                </a>
                                @if(auth('client')->user()->hasRole('Owner'))
                                    <form action="{{ route('client.categories.destroy', $cat) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this category?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">
                                            Delete
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-muted">No categories found in store.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
