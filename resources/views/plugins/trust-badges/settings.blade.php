<p class="text-sm text-muted">Promise only what your store really does. A badge without a text is left out. To show the badges, add the “Trust badges” block in the page builder.</p>
@foreach(range(1, \App\Plugins\TrustBadges\TrustBadgesPlugin::MAX_BADGES) as $n)
    <fieldset class="grid grid-cols-[9rem_1fr] gap-3">
        <legend class="mb-1 text-sm font-semibold text-ink">Badge {{ $n }}</legend>
        <select name="icon_{{ $n }}" aria-label="Icon of badge {{ $n }}" class="px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep">
            @foreach(\App\Support\BlockIcons::options() as $icon => $label)
                <option value="{{ $icon }}" @selected(old("icon_{$n}", $settings["icon_{$n}"]) === $icon)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="text" name="text_{{ $n }}" aria-label="Text of badge {{ $n }}" value="{{ old("text_{$n}", $settings["text_{$n}"]) }}" maxlength="60"
            class="w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
    </fieldset>
@endforeach
