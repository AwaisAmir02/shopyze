@props(['title' => null, 'subtitle' => null, 'columns' => [], 'layout' => 'equal'])

{{-- Each column's html is sanitized by App\Support\RichText (RichColumnsBlock). Below each other on phones. --}}
<section class="space-y-6" data-section="rich-columns">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <div class="grid gap-8 {{ [2 => ['equal' => 'md:grid-cols-2', 'left' => 'md:grid-cols-[2fr_1fr]', 'right' => 'md:grid-cols-[1fr_2fr]'][$layout] ?? '', 3 => 'md:grid-cols-3'][count($columns)] ?? '' }}">
        @foreach($columns as $column)
            <div class="cms-content min-w-0">{!! $column['html'] !!}</div>
        @endforeach
    </div>
</section>
