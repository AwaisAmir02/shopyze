{{-- What a member of staff may work on: $id for the ids, $ticked areas, $error. --}}
<fieldset>
    <legend class="text-sm font-semibold text-ink">What may they work on?</legend>
    <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        @foreach(\App\Models\ClientUser::AREAS as $area => [$name, $what])
            <label class="flex items-start gap-3 p-3 border border-line rounded-xl cursor-pointer hover:border-ink">
                <input type="checkbox" name="areas[]" value="{{ $area }}" id="area-{{ $id }}-{{ $area }}" @checked(in_array($area, $ticked, true)) class="mt-0.5 h-4 w-4 accent-ink">
                <span class="min-w-0"><span class="block text-sm font-semibold text-ink">{{ $name }}</span><span class="block text-xs text-muted">{{ $what }}</span></span>
            </label>
        @endforeach
    </div>
    @if($error)<p class="mt-2 text-xs text-rose-600">{{ $error }}</p>@endif
</fieldset>
