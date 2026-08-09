@extends('layouts.client')

@section('title', 'Theme Appearance Customization')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Store Theme Appearance</h1>
            <p class="text-sm text-slate-500 font-medium">Personalize your customer storefront layout, logo, colors, and headlines.</p>
        </div>
        @php
            $primaryDomain = $tenant->domains()->where('is_primary', true)->first();
            $port = request()->getPort();
            $portSuffix = ($port && $port != 80 && $port != 443) ? ':' . $port : '';
            $storefrontUrl = $primaryDomain ? 'http://' . $primaryDomain->domain . $portSuffix : 'http://' . $tenant->slug . '.localhost' . $portSuffix;
        @endphp
        <a href="{{ $storefrontUrl }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl border border-indigo-100 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
            Live Preview Storefront
        </a>
    </div>

    <form action="{{ route('client.appearance.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-xs rounded-r-xl">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Identity Section (Logo) -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">1. Store Logo</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Shown in the main header navigation of your customer shop.</p>
            </div>
            
            <div class="md:col-span-2 space-y-4">
                <div class="flex items-center gap-6">
                    <div class="w-20 h-20 bg-slate-50 border border-slate-150 rounded-2xl flex items-center justify-center p-2 shrink-0">
                        @if($tenant->logo_path)
                            <img src="{{ $tenant->logo_path }}" alt="Logo Preview" class="max-h-full max-w-full object-contain">
                        @else
                            <span class="text-xs text-slate-400">No Logo</span>
                        @endif
                    </div>
                    <div class="flex-1 space-y-2">
                        <label class="block text-xs font-semibold text-slate-600">Upload Logo File</label>
                        <input type="file" name="logo_file" class="block w-full text-xs text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">...or Paste Logo Image URL</label>
                    <input type="text" name="logo_path" value="{{ old('logo_path', $tenant->logo_path) }}" placeholder="https://unsplash.com/logo.png" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                </div>
            </div>
        </div>

        <!-- Banner & Tagline Section -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">2. Hero Banner & Tagline</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Customize the main hero slider section of your store homepage.</p>
            </div>
            
            <div class="md:col-span-2 space-y-4">
                <div class="aspect-video w-full bg-slate-50 border border-slate-150 rounded-2xl overflow-hidden relative">
                    @if($tenant->banner_path)
                        <img src="{{ $tenant->banner_path }}" alt="Banner Preview" class="w-full h-full object-cover">
                    @else
                        <div class="absolute inset-0 flex items-center justify-center text-xs text-slate-400">No Banner Background</div>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Upload Banner Image</label>
                        <input type="file" name="banner_file" class="block w-full text-xs text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">...or Paste Banner Image URL</label>
                        <input type="text" name="banner_path" value="{{ old('banner_path', $tenant->banner_path) }}" placeholder="https://unsplash.com/banner.jpg" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Homepage Title Headline</label>
                    <input type="text" name="tagline" value="{{ old('tagline', $tenant->tagline) }}" placeholder="e.g. Welcome to Vintage Apparel" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Homepage Subheadline Text</label>
                    <input type="text" name="subheadline" value="{{ old('subheadline', $tenant->subheadline) }}" placeholder="e.g. The finest selection of carefully curated retro items." class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                </div>
            </div>
        </div>

        <!-- Color Palette -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">3. Accent Brand Color</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Defines the primary color for buttons, links, banners, and store highlight badges.</p>
            </div>
            
            <div class="md:col-span-2 space-y-4">
                <div class="flex items-center gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Select Accent HEX</label>
                        <div class="flex gap-2">
                            <input type="color" id="color_picker" value="{{ old('accent_color', $tenant->accent_color ?? '#4f46e5') }}" class="w-10 h-10 border border-slate-200 rounded-lg cursor-pointer p-0.5">
                            <input type="text" id="color_text" name="accent_color" required value="{{ old('accent_color', $tenant->accent_color ?? '#4f46e5') }}" placeholder="#4f46e5" class="w-28 px-3 py-2 border border-slate-200 rounded-lg text-xs font-mono text-center">
                        </div>
                    </div>

                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Preset Palette Recommendations</label>
                        <div class="flex gap-2">
                            <button type="button" onclick="setAccent('#4f46e5')" class="w-7 h-7 rounded-full bg-[#4f46e5] border border-white ring-2 ring-slate-100 hover:scale-110 transition-transform" title="Indigo"></button>
                            <button type="button" onclick="setAccent('#10b981')" class="w-7 h-7 rounded-full bg-[#10b981] border border-white ring-2 ring-slate-100 hover:scale-110 transition-transform" title="Emerald"></button>
                            <button type="button" onclick="setAccent('#f43f5e')" class="w-7 h-7 rounded-full bg-[#f43f5e] border border-white ring-2 ring-slate-100 hover:scale-110 transition-transform" title="Rose"></button>
                            <button type="button" onclick="setAccent('#f59e0b')" class="w-7 h-7 rounded-full bg-[#f59e0b] border border-white ring-2 ring-slate-100 hover:scale-110 transition-transform" title="Amber"></button>
                            <button type="button" onclick="setAccent('#8b5cf6')" class="w-7 h-7 rounded-full bg-[#8b5cf6] border border-white ring-2 ring-slate-100 hover:scale-110 transition-transform" title="Violet"></button>
                            <button type="button" onclick="setAccent('#0ea5e9')" class="w-7 h-7 rounded-full bg-[#0ea5e9] border border-white ring-2 ring-slate-100 hover:scale-110 transition-transform" title="Sky"></button>
                            <button type="button" onclick="setAccent('#1e293b')" class="w-7 h-7 rounded-full bg-[#1e293b] border border-white ring-2 ring-slate-100 hover:scale-110 transition-transform" title="Slate Dark"></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end">
            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                Apply Theme Appearances
            </button>
        </div>
    </form>
</div>

<script>
    function setAccent(color) {
        document.getElementById('color_picker').value = color;
        document.getElementById('color_text').value = color;
    }
    
    document.getElementById('color_picker').addEventListener('input', function(e) {
        document.getElementById('color_text').value = e.target.value;
    });

    document.getElementById('color_text').addEventListener('input', function(e) {
        if(/^#[0-9a-fA-F]{6}$/.test(e.target.value)) {
            document.getElementById('color_picker').value = e.target.value;
        }
    });
</script>
@endsection
