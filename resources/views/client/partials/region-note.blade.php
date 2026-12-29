{{-- On the Appearance tabs about the header or footer ($region): the way to the page builder. --}}
<div class="bg-white border border-line rounded-2xl p-5 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-ink max-w-xl">
        @if(\App\Models\StorefrontSection::where('region', $region)->exists())
            You arranged the {{ $region }} in the page builder. What it shows, and in what order, is set there; the texts below are used where a text is left empty there.
        @else
            Move, hide and add parts of your {{ $region }} in the page builder.
        @endif
    </p>
    <a href="{{ route('client.builder.show', $region) }}" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Edit the {{ $region }}</a>
</div>
