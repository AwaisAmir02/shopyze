{{-- Choosing the days of a $report on the screen $route. --}}
<div class="flex flex-wrap items-center gap-2">
    <nav aria-label="Period" class="flex flex-wrap gap-1 bg-white border border-line rounded-xl p-1">
        @foreach(\App\Services\Reports\SalesReport::RANGES as $days => $name)
            <a href="{{ route($route, ['range' => $days]) }}" @if($report->range() === $days) aria-current="true" @endif
                class="px-3 py-1.5 text-xs font-semibold rounded-lg {{ $report->range() === $days ? 'bg-ink text-white' : 'text-ink hover:bg-surface' }}">{{ $name }}</a>
        @endforeach
    </nav>
    <form action="{{ route($route) }}" method="GET" class="flex flex-wrap items-center gap-2 text-xs text-muted">
        <input type="date" name="from" aria-label="From" required value="{{ $report->from->format('Y-m-d') }}" class="px-2 py-1.5 border border-field rounded-lg bg-white text-ink">
        <span aria-hidden="true">–</span>
        <input type="date" name="to" aria-label="To" required value="{{ $report->to->format('Y-m-d') }}" class="px-2 py-1.5 border border-field rounded-lg bg-white text-ink">
        <button type="submit" class="px-3 py-1.5 border border-line bg-white text-ink font-semibold rounded-lg hover:bg-surface">Show</button>
    </form>
</div>
