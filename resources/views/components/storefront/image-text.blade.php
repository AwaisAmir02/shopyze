@props(['title' => null, 'subtitle' => null, 'data' => []])

{{-- Image beside text. $data['html'] is sanitized by App\Support\RichText (SectionRenderer). --}}
<section class="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-10 items-center" data-section="image-text" data-image-position="{{ $data['image_position'] }}">
    @if($data['image_url'] !== '')
        <div class="{{ $data['image_position'] === 'right' ? 'md:order-2' : '' }}">
            <img src="{{ $data['image_url'] }}" alt="{{ $data['alt'] }}" loading="lazy" class="w-full h-auto rounded-2xl object-cover bg-slate-100">
        </div>
    @endif
    <div class="space-y-4 {{ $data['image_url'] === '' ? 'md:col-span-2' : '' }} {{ $data['image_position'] === 'right' ? 'md:order-1' : '' }}">
        @if($title)
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $title }}</h2>
        @endif
        @if($subtitle)
            <p class="text-sm text-slate-500 font-medium -mt-2">{{ $subtitle }}</p>
        @endif
        @if($data['html'] !== '')
            <div class="cms-content">{!! $data['html'] !!}</div>
        @endif
        @if($data['button'])
            <a href="{{ $data['button']['url'] }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-accent text-white text-sm font-bold rounded-xl hover:opacity-90 transition-opacity">
                {{ $data['button']['label'] }}
            </a>
        @endif
    </div>
</section>
