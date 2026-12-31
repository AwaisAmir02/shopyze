@extends('layouts.client')

@section('title', 'Import Products')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.products.index') }}" class="text-xs font-semibold text-muted hover:text-ink inline-block mb-2">&larr; Back to Products</a>
        <h1 class="text-2xl font-bold text-ink">Import products</h1>
        <p class="text-sm text-muted">Add many products at once, or change the ones you have, from a CSV file.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="p-4 bg-rose-50 border border-rose-200 text-rose-800 text-sm rounded-2xl">
            <p class="font-bold">Nothing was imported. Correct these in the file and upload it again:</p>
            <ul class="mt-2 list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('client.products.import.store') }}" method="POST" enctype="multipart/form-data" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-5">
        @csrf
        <div>
            <label for="file" class="block text-sm font-semibold text-ink">CSV file</label>
            <input type="file" name="file" id="file" required accept=".csv,text/csv" class="mt-1 block w-full border border-field rounded-lg text-sm text-ink file:mr-3 file:px-4 file:py-2 file:border-0 file:bg-surface file:text-ink file:font-semibold">
            <p class="mt-1 text-xs text-muted">Up to {{ number_format(\App\Services\Catalog\ProductCsv::MAX_ROWS) }} rows and 5 MB.</p>
        </div>
        <label class="flex items-start gap-2.5 text-sm text-ink">
            <input type="checkbox" name="create_categories" value="1" @checked(old('create_categories')) class="mt-0.5 h-4 w-4 accent-accent-deep">
            <span>Make categories that don't exist yet</span>
        </label>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Import</button>
            <a href="{{ route('client.products.import.example') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Download an example file</a>
        </div>
    </form>

    <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 text-sm text-ink">
        <h2 class="text-base font-bold">How it works</h2>
        <ul class="mt-3 list-disc pl-5 space-y-2">
            <li>Products are found by their <strong>SKU</strong>. A SKU you already have is updated; a new one becomes a new product and needs a name, a price and a category.</li>
            <li>To change many products, export them, edit the file and import it here. You can delete columns you don't want to change. Delete the Stock and Option stock columns if orders may have come in since the export, or their old numbers come back.</li>
            <li>Descriptions are plain text here. One that you don't change in the file keeps its formatting; a changed one can have simple HTML.</li>
            <li>An empty compare-at price, tags, short description or description clears it. Any other empty cell changes nothing.</li>
            <li>A new product without a status stays inactive until you turn it on.</li>
            <li>A product with several options has one row for each; the extra rows need only the SKU and the option columns. Options that are not in the file stay as they are.</li>
            <li>Images are addresses that start with https:// or come from your media library, separated by a space or a new line.</li>
            <li>If anything in the file is wrong, nothing is imported and you see which rows to correct.</li>
        </ul>
        <p class="mt-4 text-muted">Columns: {{ implode(', ', \App\Services\Catalog\ProductCsv::COLUMNS) }}.</p>
    </div>
</div>
@endsection
