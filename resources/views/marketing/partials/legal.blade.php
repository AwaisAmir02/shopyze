{{-- The shape of a legal page: $title, $intro and $updated, with the text itself as the slot of @component. --}}
<section class="bg-white px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
    <div class="legal mx-auto max-w-3xl">
        <h1 class="text-4xl font-extrabold text-ink sm:text-5xl">{{ $title }}</h1>
        <p class="mt-4 text-lg">{{ $intro }}</p>
        <p class="mt-2 text-sm">Last updated: {{ $updated }}</p>
        {{ $slot }}
    </div>
</section>
