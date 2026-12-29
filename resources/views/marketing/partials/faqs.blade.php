{{-- Questions and answers: a list of [question, answer]. --}}
<div class="border-t border-line {{ $class ?? '' }}">
    @foreach ($faqs as [$question, $answer])
        <details class="faq group border-b border-line">
            <summary class="flex items-center justify-between gap-4 py-5 font-heading text-lg font-bold">
                {{ $question }}
                <svg class="h-5 w-5 shrink-0 text-muted transition-transform group-open:rotate-45 motion-reduce:transition-none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            </summary>
            <p class="max-w-2xl pb-6 leading-relaxed text-muted">{{ $answer }}</p>
        </details>
    @endforeach
</div>
