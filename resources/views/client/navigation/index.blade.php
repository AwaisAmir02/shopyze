@extends('layouts.client')

@section('title', 'Navigation')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Navigation</h1>
        <p class="text-sm text-muted">
            The links in your store's header and footer. Drag rows or use the arrows to reorder (saved automatically);
            use the position menu on each row to put it under another item, up to {{ \App\Models\Menu::MAX_DEPTH }} levels. New categories, pages and products are <strong>not</strong> added here automatically, but a category can show its subcategories by itself.
        </p>
    </div>

    <nav class="flex gap-2" aria-label="Menus">
        @foreach(\App\Models\Menu::LOCATIONS as $location => $name)
            <a href="{{ route('client.navigation.index', $location === \App\Models\Menu::LOCATION_HEADER ? [] : ['menu' => $location]) }}" @if($location === $menu->location) aria-current="page" @endif
                class="px-4 py-2 text-sm font-semibold rounded-xl border {{ $location === $menu->location ? 'bg-ink border-ink text-white' : 'bg-white border-line text-ink hover:bg-surface' }}">{{ $name }}</a>
        @endforeach
    </nav>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-ink">{{ $menu->name }}</h2>
                <p class="text-xs text-muted">{{ $menu->location === 'footer' ? 'Each top-level item is a column of the footer, with the items under it as its links.' : 'Shown at the top of your store and in its menu drawer. Items under another one are its dropdown.' }}</p>
            </div>
            <a href="{{ route('storefront.catalog.index') }}" target="_blank" class="text-xs font-semibold text-muted hover:text-ink">View store ↗</a>
        </div>
        <div class="divide-y divide-line" data-sortable data-reorder-url="{{ route('client.navigation.reorder') }}" data-reorder-extra='@json(['menu' => $menu->location])' id="menu-top-level">
            @forelse($items as $item)
                @include('client.navigation._row', ['item' => $item, 'isChild' => false])
            @empty
                @if($menu->location === 'footer')
                    <div class="p-10 text-center text-sm text-muted space-y-4">
                        <p>Your footer shows the standard links. To change them, start from those, or add your own items below: they then take the place of the standard ones.</p>
                        <form action="{{ route('client.navigation.footer-defaults') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Start from the standard links</button>
                        </form>
                    </div>
                @else
                    <div class="p-10 text-center text-sm text-muted">Your menu is empty, so the storefront header shows no links. Add one below.</div>
                @endif
            @endforelse
        </div>
    </div>

    <form action="{{ route('client.navigation.store') }}" method="POST" id="add-item" class="bg-white border border-line rounded-2xl p-6 space-y-5">
        @csrf
        <input type="hidden" name="menu" value="{{ $menu->location }}">
        <h2 class="text-base font-bold text-ink">Add menu item</h2>
        @include('client.partials.form-errors')
        @include('client.navigation._form', ['item' => new \App\Models\MenuItem()])
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Add to Menu</button>
        </div>
    </form>
</div>
@endsection
