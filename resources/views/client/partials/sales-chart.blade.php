{{-- A line chart of one figure of $report, with its numbers as a table. $title, $figure, $isMoney. --}}
@php($points = $report->series($figure))
@php($show = fn ($value) => $isMoney ? \App\Support\Currency::format($value) : number_format($value))
<section class="bg-white border border-line rounded-2xl p-6 min-w-0">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 mb-4">
        <h2 class="font-bold text-ink">{{ $title }} <span class="text-xs font-normal text-muted">{{ $report->perWeek() ? 'per week' : 'per day' }}</span></h2>
        <ul class="flex gap-4 text-xs text-muted">
            <li class="flex items-center gap-1.5"><span class="w-3 h-0.5 bg-accent-deep"></span>These days</li>
            <li class="flex items-center gap-1.5"><span class="w-3 h-0.5 bg-[#7d8591]"></span>{{ $report->days }} days before</li>
        </ul>
    </div>
    <div class="relative" data-line-chart data-points='@json($points)' @if($isMoney) data-money="{{ \App\Support\Currency::prefix() }}" @endif
        data-label="{{ $title }}: {{ $show($report->totals()[$figure]) }}, before {{ $show($report->totals(true)[$figure]) }}"></div>
    <details class="mt-3 text-xs text-muted">
        <summary class="cursor-pointer font-semibold hover:text-ink">Show as table</summary>
        <div class="mt-2 max-h-56 overflow-auto">
            <table class="w-full tabular-nums">
                <thead><tr class="text-left border-b border-line"><th class="py-1.5">{{ $report->perWeek() ? 'Week' : 'Day' }}</th><th class="py-1.5 text-right">{{ $title }}</th><th class="py-1.5 text-right">{{ $report->days }} days before</th></tr></thead>
                <tbody>
                    @foreach($points as $point)
                        <tr class="border-b border-line"><td class="py-1.5 text-ink">{{ $point['label'] }}</td><td class="py-1.5 text-right text-ink">{{ $show($point['value']) }}</td><td class="py-1.5 text-right">{{ $show($point['before']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</section>
