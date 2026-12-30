{{-- The first steps of a new store, on the dashboard. $steps: App\Support\SetupGuide::steps(). --}}
@php($done = count(array_filter(array_column($steps, 'done'))))
<section data-setup-guide aria-labelledby="setup-guide" class="bg-white border border-line rounded-2xl p-6 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="setup-guide" class="font-bold text-ink">Setup guide</h2>
            <p class="text-sm text-muted mt-0.5">{{ $done }} of {{ count($steps) }} done. Each step is ticked by itself.</p>
        </div>
        <form action="{{ route('client.setup.hide') }}" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="hidden" value="1">
            <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-line text-ink hover:bg-surface">Dismiss</button>
        </form>
    </div>
    <div class="h-1.5 rounded-full bg-surface overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-accent-deep" style="width: {{ round($done / count($steps) * 100) }}%"></div></div>
    <ol class="divide-y divide-line">
        @foreach($steps as $step)
            <li>
                <a href="{{ $step['url'] }}" class="group flex items-center gap-3 py-3">
                    <span class="shrink-0 w-6 h-6 rounded-full flex items-center justify-center {{ $step['done'] ? 'bg-emerald-700 text-white' : 'border-2 border-dashed border-field' }}">
                        @if($step['done'])<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>@endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold {{ $step['done'] ? 'text-muted' : 'text-ink group-hover:text-accent-text' }}">{{ $step['title'] }}<span class="sr-only">: {{ $step['done'] ? 'done' : 'not done yet' }}</span></span>
                        @unless($step['done'])<span class="block text-xs text-muted mt-0.5">{{ $step['text'] }}</span>@endunless
                    </span>
                    <span class="text-muted" aria-hidden="true">&rarr;</span>
                </a>
            </li>
        @endforeach
    </ol>
</section>
