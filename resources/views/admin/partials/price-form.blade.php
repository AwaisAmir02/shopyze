{{-- Price and "For sale" of one product. Needs $action, $name, $listing and $failed (its own error bag). --}}
<form action="{{ $action }}" method="POST">
    @csrf
    @method('PUT')
    <div class="flex flex-wrap items-center gap-4">
        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
            {{ $listing->currency }}
            <input type="number" name="price" min="0" max="99999999.99" step="0.01" required aria-label="Price of {{ $name }}"
                value="{{ $failed->any() ? old('price') : $listing->price }}"
                class="w-32 px-3 py-2 border {{ $failed->any() ? 'border-rose-400' : 'border-slate-200' }} rounded-lg text-sm font-normal focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </label>
        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
            <input type="hidden" name="is_for_sale" value="0">
            <input type="checkbox" name="is_for_sale" value="1" @checked($failed->any() ? old('is_for_sale') : $listing->is_for_sale) class="w-4 h-4 accent-indigo-600">
            For sale
        </label>
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg transition-colors">Save</button>
    </div>
    @foreach($failed->all() as $error)
        <p class="text-xs font-medium text-rose-600 mt-2">{{ $error }}</p>
    @endforeach
</form>
