@if ($value === true)
    <svg class="h-5 w-5 text-accent-text" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" role="img" aria-label="Included"><path d="M5 13l4 4L19 7"/></svg>
@elseif ($value === false)
    <span class="text-muted"><span aria-hidden="true">&ndash;</span><span class="sr-only">Not included</span></span>
@else
    {{ $value }}
@endif
