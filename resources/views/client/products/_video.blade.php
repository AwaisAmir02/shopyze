{{-- The product's video: none, a link, or a file (ProductVideo). --}}
@php
    $maxMb = \App\Services\Catalog\ProductVideo::maxMb();
    $source = old('_token') ? old('video_source') : ($product?->video_url ? 'link' : ($product?->video_path ? 'file' : ''));
@endphp
<div class="sm:col-span-2 space-y-3">
    <div>
        <label for="video_source" class="block text-sm font-semibold text-ink">Video <span class="font-normal text-muted">(optional)</span></label>
        <select name="video_source" id="video_source" aria-describedby="video-help" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
            <option value="">No video</option>
            <option value="link" @selected($source === 'link')>A YouTube or Vimeo link</option>
            <option value="file" @selected($source === 'file')>My own video file</option>
        </select>
        <p id="video-help" class="mt-1 text-xs text-muted">Shown in a tab of its own on the product's page.</p>
    </div>
    <div data-show-when="video_source=link" class="[&[hidden]]:hidden">
        <label for="video_url" class="block text-xs font-semibold text-muted">Link of the video</label>
        <input type="url" name="video_url" id="video_url" required maxlength="500" value="{{ old('video_url', $product?->video_url) }}" placeholder="https://www.youtube.com/watch?v=…"
            class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
    </div>
    <div data-show-when="video_source=file" class="space-y-2 [&[hidden]]:hidden">
        @if($product?->video_path)
            <video src="{{ $product->video_path }}" controls playsinline preload="metadata" class="w-full max-w-sm max-h-64 rounded-xl bg-ink"></video>
        @endif
        <label for="video_file" class="block text-xs font-semibold text-muted">{{ $product?->video_path ? 'Replace it with another file' : 'Video file' }}</label>
        <input type="file" name="video_file" id="video_file" accept="video/mp4,video/webm,.mp4,.webm" @required(! $product?->video_path) data-max-mb="{{ $maxMb }}" aria-describedby="video-file-help"
            class="block w-full text-xs text-muted file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface file:text-ink hover:file:bg-line">
        <p id="video-file-help" class="text-xs text-muted">MP4 or WebM, up to {{ $maxMb }} MB. A short one of about half a minute opens fastest.</p>
    </div>
</div>
<script>
    // Too large a file is said at once, not after a long upload.
    document.getElementById('video_file').addEventListener('change', function () {
        const max = this.dataset.maxMb * 1024 * 1024;
        this.setCustomValidity(this.files[0]?.size > max ? `This video is ${Math.ceil(this.files[0].size / 1024 / 1024)} MB. It can be at most ${this.dataset.maxMb} MB.` : '');
        this.reportValidity();
    });
</script>
