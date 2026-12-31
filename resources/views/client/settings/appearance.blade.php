@extends('layouts.client')

@section('title', 'Store Appearance')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-line pb-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">Store Appearance</h1>
            <p class="text-sm text-muted font-medium">Brand your storefront, control its homepage layout, and manage social proof.</p>
        </div>
        @php
            $storefrontUrl = \App\Support\TenantUrl::forTenant($tenant);
        @endphp
        <a href="{{ $storefrontUrl }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 bg-accent-soft hover:bg-accent-soft text-accent-text text-xs font-bold rounded-xl border border-accent-line transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
            Visit Storefront
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-md flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <p class="text-sm font-medium text-emerald-800">{{ session('success') }}</p>
        </div>
    @endif
    @if ($errors->any())
        <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-xs rounded-r-xl">
            <ul class="list-disc pl-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Tabs -->
    <div class="flex items-center gap-1 overflow-x-auto no-scrollbar border-b border-line">
        @foreach(['branding' => 'Branding', 'style' => 'Theme Style', 'header' => 'Header & Navigation', 'offer' => 'Offer Strip', 'sections' => 'Homepage Sections', 'testimonials' => 'Testimonials', 'footer' => 'Footer & Social', 'seo' => 'SEO Content', 'code' => 'Custom Code'] as $key => $label)
            <button type="button" data-tab="{{ $key }}" onclick="showAppearanceTab('{{ $key }}')"
                class="appearance-tab-btn shrink-0 px-4 py-3 text-xs font-bold border-b-2 transition-colors whitespace-nowrap {{ $loop->first ? 'text-accent-text border-accent-deep' : 'border-transparent text-muted hover:text-ink' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <!-- ===================== BRANDING ===================== -->
    <div id="tab-branding" class="appearance-tab-panel space-y-6">
        <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-ink">Theme: {{ app(\App\Services\Theme\ThemeRegistry::class)->forStore($tenant)->name }}</h3>
                <p class="text-xs text-muted leading-relaxed">Fonts, corners, cards and colors for your whole store. The colors below belong to this theme.</p>
            </div>
            <a href="{{ route('client.appearance.themes.index') }}" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Browse themes</a>
        </div>

        <form action="{{ route('client.appearance.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="space-y-1">
                    <h3 class="text-base font-bold text-ink">Logo</h3>
                    <p class="text-xs text-muted leading-relaxed">Shown in the header of your customer storefront.</p>
                </div>
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center gap-6">
                        <div class="w-20 h-20 bg-surface border border-line rounded-2xl flex items-center justify-center p-2 shrink-0">
                            <img @if($tenant->logo_path) src="{{ $tenant->logo_path }}" @else hidden @endif alt="Logo Preview" data-image-preview="logo_file" class="max-h-full max-w-full object-contain">
                            @unless($tenant->logo_path)
                                <span class="text-xs text-muted">No Logo</span>
                            @endunless
                        </div>
                        <div class="flex-1 space-y-2">
                            <label for="logo_file" class="block text-xs font-semibold text-muted">Upload Logo File</label>
                            <input type="file" name="logo_file" id="logo_file" accept="image/*" class="block w-full text-xs text-muted file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface file:text-ink hover:file:bg-line">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1">...or Paste Logo Image URL</label>
                        <input type="text" name="logo_path" value="{{ old('logo_path', $tenant->logo_path) }}" placeholder="https://example.com/logo.png" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                    </div>
                </div>
            </div>

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="space-y-1">
                    <h3 class="text-base font-bold text-ink">Favicon</h3>
                    <p class="text-xs text-muted leading-relaxed">The small icon shown in the browser tab.</p>
                </div>
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center gap-6">
                        <div class="w-12 h-12 bg-surface border border-line rounded-xl flex items-center justify-center p-1.5 shrink-0">
                            <img @if($tenant->favicon_path) src="{{ $tenant->favicon_path }}" @else hidden @endif alt="Favicon Preview" data-image-preview="favicon_file" class="max-h-full max-w-full object-contain">
                            @unless($tenant->favicon_path)
                                <span class="text-[9px] text-muted">None</span>
                            @endunless
                        </div>
                        <div class="flex-1 space-y-2">
                            <label for="favicon_file" class="block text-xs font-semibold text-muted">Upload Favicon File</label>
                            <input type="file" name="favicon_file" id="favicon_file" accept="{{ implode(',', array_map(fn ($type) => ".{$type}", \App\Http\Controllers\Client\AppearanceController::FAVICON_TYPES)) }}" aria-describedby="favicon-help" class="block w-full text-xs text-muted file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface file:text-ink hover:file:bg-line">
                            <p id="favicon-help" class="text-xs text-muted">ICO, PNG, JPG, GIF or WebP, up to 512 KB. Square, at least 48 × 48 pixels, looks best.</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1">...or Paste Favicon URL</label>
                        <input type="text" name="favicon_path" value="{{ old('favicon_path', $tenant->favicon_path) }}" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                    </div>
                </div>
            </div>

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="space-y-1">
                    <h3 class="text-base font-bold text-ink">Colors</h3>
                    <p class="text-xs text-muted leading-relaxed">Your storefront's color palette. Preview updates live.</p>
                </div>
                <div class="md:col-span-2 space-y-4">
                    @php
                        $colorFields = [
                            'primary_color' => 'Primary',
                            'accent_color' => 'Accent',
                            'button_color' => 'Button',
                            'button_text_color' => 'Button Text',
                            'background_color' => 'Background',
                            'text_color' => 'Text',
                        ];
                        // Classic's page background and text are fixed.
                        $isClassic = app(\App\Services\Theme\ThemeRegistry::class)->forStore($tenant)->isClassic();
                        if ($isClassic) {
                            unset($colorFields['background_color'], $colorFields['text_color']);
                        }
                    @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @foreach($colorFields as $field => $label)
                            <div>
                                <label class="block text-xs font-semibold text-muted mb-1">{{ $label }}</label>
                                <div class="flex gap-1.5 items-center">
                                    <input type="color" data-color-preview="{{ $field }}" value="{{ old($field, $tenant->$field ?? '#4f46e5') }}" class="w-9 h-9 border border-field rounded-lg cursor-pointer p-0.5 shrink-0"
                                        onchange="document.getElementById('{{ $field }}_text').value = this.value; updateSwatchPreview();">
                                    <input type="text" id="{{ $field }}_text" name="{{ $field }}" required value="{{ old($field, $tenant->$field ?? '#4f46e5') }}" placeholder="#000000"
                                        class="w-full px-2 py-2 border border-field rounded-lg text-[11px] font-mono"
                                        oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)) { this.previousElementSibling.value = this.value; updateSwatchPreview(); }">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @unless($isClassic)
                        <p class="text-xs text-muted">Background is the page behind your content. Product cards and forms stay white, so choose a dark text color.</p>
                    @endunless

                    <!-- Live swatch preview -->
                    <div id="swatch-preview" class="rounded-2xl border border-line p-5 space-y-3" @unless($isClassic) style="background-color: {{ $tenant->background_color }};" @endunless>
                        <p id="swatch-preview-text" class="text-sm font-bold" @unless($isClassic) style="color: {{ $tenant->text_color }};" @endunless>Preview: This is how your storefront text looks.</p>
                        <button type="button" id="swatch-preview-btn" class="px-4 py-2 rounded-lg text-xs font-bold" style="background-color: {{ $tenant->button_color ?? '#4f46e5' }}; color: {{ $tenant->button_text_color ?? '#ffffff' }};">
                            Sample Button
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end">
                <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Save Branding
                </button>
            </div>
        </form>
    </div>

    <!-- ===================== HEADER & NAVIGATION ===================== -->
    <div id="tab-header" class="appearance-tab-panel space-y-6 hidden">
        @include('client.partials.region-note', ['region' => 'header'])
        <form action="{{ route('client.appearance.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
                <h3 class="text-base font-bold text-ink">Announcement Bar</h3>
                <p class="text-xs text-muted">The thin strip at the very top of your storefront.</p>

                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="hidden" name="announcement_bar_enabled" value="0">
                    <input type="checkbox" name="announcement_bar_enabled" value="1" {{ $tenant->announcement_bar_enabled ? 'checked' : '' }}
                        class="h-4 w-4 text-accent-text border-field rounded focus:ring-accent-deep">
                    <span class="text-sm font-medium text-ink">Show announcement bar</span>
                </label>

                <div>
                    <label class="block text-xs font-semibold text-muted mb-1">Announcement Text</label>
                    <input type="text" name="announcement_bar_text" value="{{ old('announcement_bar_text', $tenant->announcement_bar_text) }}" placeholder="e.g. 100% Money Back Guarantee"
                        class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                </div>

                <div class="flex items-center justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                        Save
                    </button>
                </div>
            </div>
        </form>

        <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-3">
            <h3 class="text-base font-bold text-ink">Category Navigation Badges</h3>
            <p class="text-xs text-muted leading-relaxed">Nav badges (e.g. "HOT", "SALE") and which categories appear in the header menu are managed per-category.</p>
            <a href="{{ route('client.categories.index') }}" class="inline-flex px-4 py-2 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                Manage Categories &rarr;
            </a>
        </div>
    </div>

    <!-- ===================== OFFER STRIP ===================== -->
    <div id="tab-offer" class="appearance-tab-panel space-y-6 hidden">
        @include('client.partials.region-note', ['region' => 'header'])
        <form action="{{ route('client.appearance.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
                <h3 class="text-base font-bold text-ink">Offer Marquee Strip</h3>
                <p class="text-xs text-muted">A continuous scrolling text strip below your header navigation.</p>

                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="hidden" name="offer_marquee_enabled" value="0">
                    <input type="checkbox" name="offer_marquee_enabled" value="1" {{ $tenant->offer_marquee_enabled ? 'checked' : '' }}
                        class="h-4 w-4 text-accent-text border-field rounded focus:ring-accent-deep">
                    <span class="text-sm font-medium text-ink">Show offer strip</span>
                </label>

                <div>
                    <label class="block text-xs font-semibold text-muted mb-1">Offer Text</label>
                    <input type="text" name="offer_marquee_text" value="{{ old('offer_marquee_text', $tenant->offer_marquee_text) }}" placeholder="e.g. UPTO 50% OFF — LIMITED TIME"
                        class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                    <p class="mt-1 text-[11px] text-muted">Type it once — it repeats automatically across the strip.</p>
                </div>

                <div class="flex items-center justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                        Save
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ===================== HOMEPAGE SECTIONS ===================== -->
    <div id="tab-sections" class="appearance-tab-panel space-y-6 hidden">
        <div class="flex items-center justify-between">
            <p class="text-xs text-muted max-w-lg">Drag to reorder, or use the arrows. Changes save immediately.</p>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('client.builder.show', \App\Services\Builder\BuilderContext::HOME) }}" class="inline-flex items-center justify-center px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl transition-colors">Open page builder</a>
                <a href="{{ route('client.appearance.sections.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors shrink-0">
                    <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Add Section
                </a>
            </div>
        </div>

        <div class="bg-white border border-line rounded-2xl overflow-hidden">
            <div id="sortable-sections" class="divide-y divide-line" data-sortable data-reorder-url="{{ route('client.appearance.sections.reorder') }}">
                @forelse($sections as $section)
                    <div class="p-4 flex items-center gap-3 bg-white" draggable="true" data-id="{{ $section->id }}">
                        <span class="cursor-grab text-muted hover:text-muted shrink-0" title="Drag to reorder">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                        </span>
                        <div class="flex flex-col gap-0.5 shrink-0">
                            <button type="button" data-move="up" title="Move up" class="p-1 rounded border border-line text-muted hover:bg-surface disabled:opacity-30 disabled:cursor-not-allowed">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"></path></svg>
                            </button>
                            <button type="button" data-move="down" title="Move down" class="p-1 rounded border border-line text-muted hover:bg-surface disabled:opacity-30 disabled:cursor-not-allowed">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-bold text-accent-text bg-accent-soft border border-accent-line px-2 py-0.5 rounded">{{ str_replace('_', ' ', ucfirst($section->section_type)) }}</span>
                                @if($section->is_enabled)
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Enabled</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-surface text-muted border border-line">Disabled</span>
                                @endif
                            </div>
                            <p class="font-semibold text-ink text-sm mt-1 truncate">{{ $section->title ?: '(no title)' }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('client.appearance.sections.edit', $section) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">Edit</a>
                            <form action="{{ route('client.appearance.sections.destroy', $section) }}" method="POST" onsubmit="return confirm('Remove this section?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center text-muted">No homepage sections yet. Add one to start building your storefront.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- ===================== TESTIMONIALS ===================== -->
    <div id="tab-testimonials" class="appearance-tab-panel space-y-6 hidden">
        <div class="flex items-center justify-between">
            <p class="text-xs text-muted">Most recent 5 shown here.</p>
            <a href="{{ route('client.appearance.testimonials.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors shrink-0">
                <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Add Testimonial
            </a>
        </div>

        <div class="bg-white border border-line rounded-2xl overflow-hidden divide-y divide-line">
            @forelse($testimonials as $t)
                <div class="p-4 flex items-center gap-3">
                    <div class="flex-1 min-w-0">
                        <span class="font-semibold text-ink text-sm">{{ $t->customer_name }}</span>
                        @if($t->verified)<span class="ml-1 text-[9px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded uppercase">Verified</span>@endif
                        <p class="text-xs text-muted truncate">{{ $t->body }}</p>
                    </div>
                    <span class="text-amber-400 text-xs shrink-0">{{ $t->rating ? str_repeat('★', $t->rating) : '' }}</span>
                    <a href="{{ route('client.appearance.testimonials.edit', $t) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors shrink-0">Edit</a>
                </div>
            @empty
                <div class="p-12 text-center text-muted">No testimonials yet.</div>
            @endforelse
        </div>
        @if($testimonials->isNotEmpty())
            <a href="{{ route('client.appearance.testimonials.index') }}" class="text-xs font-bold text-accent-text hover:underline">View all testimonials &rarr;</a>
        @endif
    </div>

    <!-- ===================== THEME STYLE ===================== -->
    <div id="tab-style" class="appearance-tab-panel hidden">
        @php($currentTheme = app(\App\Services\Theme\ThemeRegistry::class)->forStore($tenant))
        @php($style = \App\Services\Theme\ThemeStyle::of($tenant, $currentTheme))
        <form action="{{ route('client.appearance.style') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')
            <div>
                <h3 class="text-base font-bold text-ink">Theme Style</h3>
                <p class="text-xs text-muted">For the whole store, while it uses the {{ $currentTheme->name }} theme. Every theme keeps its own choices.</p>
            </div>
            @foreach(\App\Services\Theme\ThemeStyle::FIELDS as $field => $info)
                <fieldset>
                    <legend class="text-sm font-semibold text-ink">{{ $info['label'] }}</legend>
                    @if($info['help'])<p class="text-xs text-muted">{{ $info['help'] }}</p>@endif
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach(['' => \App\Services\Theme\ThemeStyle::DEFAULTS[$field] ?? 'Theme default'] + $info['options'] as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="{{ $field }}" value="{{ $value }}" @checked(($style[$field] ?? '') === (string) $value) class="peer sr-only">
                                <span class="block px-4 py-2 border border-field rounded-xl text-sm text-ink hover:border-ink peer-checked:bg-ink peer-checked:border-ink peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent-deep">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Theme Style</button>
            </div>
        </form>
    </div>

    <!-- ===================== FOOTER & SOCIAL ===================== -->
    <div id="tab-footer" class="appearance-tab-panel space-y-6 hidden">
        @include('client.partials.region-note', ['region' => 'footer'])
        <form action="{{ route('client.appearance.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
                <h3 class="text-base font-bold text-ink">Store Description &amp; Contact</h3>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1">Store Description (shown in footer)</label>
                    <textarea name="about_text" rows="3" class="w-full px-3 py-2 border border-field rounded-lg text-xs">{{ old('about_text', $tenant->about_text) }}</textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1">Address</label>
                        <input type="text" name="footer_address" value="{{ old('footer_address', $tenant->footer_address) }}" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1">Phone</label>
                        <input type="text" name="contact_phone" value="{{ old('contact_phone', $tenant->contact_phone) }}" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-muted mb-1">Email</label>
                        <input type="email" name="contact_email" value="{{ old('contact_email', $tenant->contact_email) }}" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                    </div>
                </div>
            </div>

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
                <h3 class="text-base font-bold text-ink">Social Links</h3>
                <p class="text-xs text-muted">Only filled-in links show as icons on your storefront. Your WhatsApp number is under <a href="{{ route('client.settings.index') }}#whatsapp" class="font-semibold text-accent-text hover:text-ink">Settings → General</a>.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach(['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'youtube_url' => 'YouTube', 'tiktok_url' => 'TikTok'] as $field => $label)
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1">{{ $label }}</label>
                            <input type="text" name="{{ $field }}" value="{{ old($field, $tenant->$field) }}" placeholder="https://" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8">
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="hidden" name="newsletter_enabled" value="0">
                    <input type="checkbox" name="newsletter_enabled" value="1" {{ $tenant->newsletter_enabled ? 'checked' : '' }}
                        class="h-4 w-4 text-accent-text border-field rounded focus:ring-accent-deep">
                    <span class="text-sm font-medium text-ink">Show newsletter signup on homepage</span>
                </label>
            </div>

            <div class="flex items-center justify-end">
                <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Save Footer &amp; Social
                </button>
            </div>
        </form>
    </div>

    <!-- ===================== SEO CONTENT ===================== -->
    <div id="tab-seo" class="appearance-tab-panel space-y-6 hidden">
        <form action="{{ route('client.appearance.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
                <h3 class="text-base font-bold text-ink">SEO Content Block</h3>
                <p class="text-xs text-muted">An optional content block for search-engine-friendly copy about your store. Add it to your homepage via Homepage Sections &rarr; Add Section &rarr; SEO block.</p>

                <div>
                    <label class="block text-xs font-semibold text-muted mb-1">Heading</label>
                    <input type="text" name="seo_heading" value="{{ old('seo_heading', $tenant->seo_heading) }}" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1">Subheading</label>
                    <input type="text" name="seo_subheading" value="{{ old('seo_subheading', $tenant->seo_subheading) }}" class="w-full px-3 py-2 border border-field rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1">Body</label>
                    <textarea name="seo_body" rows="5" class="w-full px-3 py-2 border border-field rounded-lg text-xs">{{ old('seo_body', $tenant->seo_body) }}</textarea>
                </div>
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="hidden" name="seo_cta_enabled" value="0">
                    <input type="checkbox" name="seo_cta_enabled" value="1" {{ $tenant->seo_cta_enabled ? 'checked' : '' }}
                        class="h-4 w-4 text-accent-text border-field rounded focus:ring-accent-deep">
                    <span class="text-sm font-medium text-ink">Show "Read More" expand/collapse</span>
                </label>

                <div class="flex items-center justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                        Save
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ===================== CUSTOM CODE ===================== -->
    <div id="tab-code" class="appearance-tab-panel hidden">
        <form action="{{ route('client.appearance.code') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')
            <div class="space-y-2">
                <div>
                    <label for="custom_css" class="block text-base font-bold text-ink">Custom CSS</label>
                    <p class="text-xs text-muted">For changes to the look that the settings don't have. It is added to every page of your storefront, after the theme's own styles.</p>
                </div>
                <textarea name="custom_css" id="custom_css" rows="12" maxlength="{{ \App\Support\StoreCode::MAX_LENGTH }}" spellcheck="false" placeholder=".product-card { border-radius: 0; }" class="w-full px-3 py-2 border border-field rounded-lg text-xs font-mono">{{ old('custom_css', $tenant->custom_css) }}</textarea>
                @error('custom_css')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-2">
                <div>
                    <label for="custom_js" class="block text-base font-bold text-ink">Custom JavaScript</label>
                    <p class="text-xs text-muted">Runs on every page of your storefront, just before the end of the page. Write it without &lt;script&gt; tags.</p>
                </div>
                <p class="p-3 bg-amber-50 border-l-4 border-amber-500 rounded-md text-xs font-medium text-amber-900">This code is your own responsibility: wrong code can break your store, also its checkout. It runs for everyone who opens your storefront, you included while you are signed in here, so only paste code from people you trust. If your store breaks, empty this field and save. This dashboard keeps working.</p>
                <textarea name="custom_js" id="custom_js" rows="12" maxlength="{{ \App\Support\StoreCode::MAX_LENGTH }}" spellcheck="false" placeholder="document.addEventListener('DOMContentLoaded', () => { … });" class="w-full px-3 py-2 border border-field rounded-lg text-xs font-mono">{{ old('custom_js', $tenant->custom_js) }}</textarea>
                @error('custom_js')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3">
                <button type="submit" formaction="{{ route('client.appearance.code.preview') }}" formtarget="_blank" class="px-6 py-2.5 border border-line hover:bg-surface text-ink text-sm font-bold rounded-xl">Preview before saving</button>
                <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">Save Code</button>
            </div>
        </form>
    </div>
</div>


<script>
    function showAppearanceTab(key) {
        document.querySelectorAll('.appearance-tab-panel').forEach(p => p.classList.add('hidden'));
        document.getElementById('tab-' + key).classList.remove('hidden');
        document.querySelectorAll('.appearance-tab-btn').forEach(b => {
            const active = b.dataset.tab === key;
            b.classList.toggle('text-accent-text', active);
            b.classList.toggle('border-accent-deep', active);
            b.classList.toggle('border-transparent', !active);
            b.classList.toggle('text-muted', !active);
        });
        if (history.replaceState) {
            history.replaceState(null, '', '#' + key);
        }
    }

    // Restore active tab from URL hash, e.g. after a form redirect-back.
    document.addEventListener('DOMContentLoaded', function() {
        const hash = window.location.hash.replace('#', '');
        if (hash && document.getElementById('tab-' + hash)) {
            showAppearanceTab(hash);
        }
    });

    // A chosen logo or favicon shows before it is saved.
    document.querySelectorAll('[data-image-preview]').forEach((preview) => {
        document.getElementById(preview.dataset.imagePreview).addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
            preview.nextElementSibling?.remove(); // "No Logo"
        });
    });

    function updateSwatchPreview() {
        const get = (field) => document.getElementById(field + '_text')?.value ?? '';
        document.getElementById('swatch-preview').style.backgroundColor = get('background_color');
        document.getElementById('swatch-preview-text').style.color = get('text_color');
        const btn = document.getElementById('swatch-preview-btn');
        btn.style.backgroundColor = get('button_color');
        btn.style.color = get('button_text_color');
    }
</script>
@endsection
