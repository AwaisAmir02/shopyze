<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <label for="customer_name" class="block text-sm font-semibold text-slate-700">Customer Name</label>
        <input type="text" name="customer_name" id="customer_name" required value="{{ old('customer_name', $testimonial->customer_name ?? '') }}"
            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
    </div>
    <div>
        <label for="rating" class="block text-sm font-semibold text-slate-700">Rating (Optional)</label>
        <select name="rating" id="rating" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
            <option value="">No rating</option>
            @for($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" {{ old('rating', $testimonial->rating ?? null) == $i ? 'selected' : '' }}>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
            @endfor
        </select>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <label for="product_id" class="block text-sm font-semibold text-slate-700">Related Product (Optional)</label>
        <select name="product_id" id="product_id" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
            <option value="">None</option>
            @foreach($products as $p)
                <option value="{{ $p->id }}" {{ old('product_id', $testimonial->product_id ?? null) == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="image_url" class="block text-sm font-semibold text-slate-700">Customer Photo URL (Optional)</label>
        <input type="text" name="image_url" id="image_url" value="{{ old('image_url', $testimonial->image_url ?? '') }}"
            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
    </div>
</div>

<div>
    <label for="title" class="block text-sm font-semibold text-slate-700">Title (Optional)</label>
    <input type="text" name="title" id="title" value="{{ old('title', $testimonial->title ?? '') }}" placeholder="e.g. Excellent quality"
        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
</div>

<div>
    <label for="body" class="block text-sm font-semibold text-slate-700">Review Text</label>
    <textarea name="body" id="body" required rows="4" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">{{ old('body', $testimonial->body ?? '') }}</textarea>
</div>

<label class="flex items-center gap-2.5 cursor-pointer">
    <input type="checkbox" name="verified" value="1" {{ old('verified', $testimonial->verified ?? false) ? 'checked' : '' }}
        class="h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
    <span class="text-sm font-medium text-slate-700">Mark as verified purchase</span>
</label>
