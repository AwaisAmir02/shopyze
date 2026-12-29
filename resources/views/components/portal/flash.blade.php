{{-- The message a screen leaves for the next one. --}}
@foreach(['success' => ['status', 'border-emerald-200 bg-emerald-50 text-emerald-900'], 'error' => ['alert', 'border-rose-200 bg-rose-50 text-rose-900']] as $key => [$role, $look])
    @if(session($key))
        <p role="{{ $role }}" class="rounded-xl border p-4 text-sm font-medium {{ $look }}">{{ session($key) }}</p>
    @endif
@endforeach
