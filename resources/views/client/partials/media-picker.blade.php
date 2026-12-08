{{-- The media library picker modal, shared by every client page. Driven by resources/js/media-picker.js. --}}
<dialog id="media-picker" data-index-url="{{ route('client.media.index') }}" data-upload-url="{{ route('client.media.store') }}"
    class="m-auto w-[min(56rem,calc(100vw-2rem))] max-h-[85vh] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50">
    <div class="flex flex-col max-h-[85vh]">
        <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900 mr-auto">Media Library</h2>
            <input type="search" data-picker-search placeholder="Search by file name" class="px-3 py-1.5 border border-slate-200 rounded-lg text-sm w-48">
            <label class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg cursor-pointer">
                Upload
                <input type="file" data-picker-upload multiple accept="image/jpeg,image/png,image/gif,image/webp" class="sr-only">
            </label>
            <button type="button" data-picker-close class="text-slate-400 hover:text-slate-700 text-2xl leading-none px-1" aria-label="Close">&times;</button>
        </div>
        <p data-picker-status class="hidden px-5 pt-3 text-xs"></p>
        <div class="overflow-y-auto px-5 py-4 flex-1">
            <div data-picker-grid class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3"></div>
            <p data-picker-empty class="hidden py-10 text-center text-sm text-slate-400">No images yet. Upload one to get started.</p>
            <div class="text-center pt-4"><button type="button" data-picker-more class="hidden text-sm font-semibold text-indigo-600 hover:underline">Load more</button></div>
        </div>
    </div>
</dialog>
