@extends('layouts.client')

@section('title', 'Edit Menu Item')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.navigation.index', $item->menu->location === 'header' ? [] : ['menu' => $item->menu->location]) }}" class="text-xs font-semibold text-muted hover:text-muted flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Navigation
        </a>
        <h1 class="text-2xl font-bold text-ink">Edit “{{ $item->displayLabel() }}”</h1>
        @if($item->targetMissing())
            <p class="mt-2 text-sm text-rose-700">The {{ strtolower(\App\Models\MenuItem::TYPES[$item->type]) }} this item linked to was deleted, so it's hidden on your store. Pick a new target or remove the item.</p>
        @endif
    </div>
    <form action="{{ route('client.navigation.update', $item) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-5">
        @csrf
        @method('PUT')
        @include('client.partials.form-errors')
        @include('client.navigation._form', ['item' => $item])
        <div class="flex justify-end gap-3">
            <a href="{{ route('client.navigation.index', $item->menu->location === 'header' ? [] : ['menu' => $item->menu->location]) }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Cancel</a>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
        </div>
    </form>
</div>
@endsection
