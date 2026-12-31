<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Support\TenantUploads;
use App\Support\VideoEmbed;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * The video of a product: a YouTube or Vimeo link, or a file of the store.
 * Never both; the form's video_source says which one it is.
 */
class ProductVideo
{
    public const LINK = 'link';
    public const FILE = 'file';

    /** What every browser plays. An iPhone's .mov often doesn't outside Safari. */
    public const TYPES = ['mp4', 'webm'];

    private const MAX_MB = 30;

    /** In megabytes: 30, or less where PHP takes no larger files. */
    public static function maxMb(): int
    {
        return max(1, (int) min(self::MAX_MB, UploadedFile::getMaxFilesize() / 1024 / 1024));
    }

    /** @param ?Product $product the one being edited */
    public static function rules(?Product $product): array
    {
        return [
            'video_source' => 'nullable|in:' . self::LINK . ',' . self::FILE,
            'video_url' => ['exclude_unless:video_source,' . self::LINK, 'required', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (! VideoEmbed::parse($value)) {
                    $fail('Enter the link of a YouTube or Vimeo video, e.g. https://www.youtube.com/watch?v=… or https://vimeo.com/123456.');
                }
            }],
            // A saved file stays until another one is chosen.
            'video_file' => ['exclude_unless:video_source,' . self::FILE, $product?->video_path ? 'nullable' : 'required', 'file',
                'mimes:' . implode(',', self::TYPES), 'max:' . self::maxMb() * 1024],
        ];
    }

    public static function messages(): array
    {
        $max = self::maxMb();

        return [
            'video_url.required' => 'Paste the YouTube or Vimeo link of the video, or choose “No video”.',
            'video_file.required' => 'Choose the video file, or choose “No video”.',
            'video_file.mimes' => 'The video must be an MP4 or WebM file. Save or export a .mov video as MP4 first.',
            'video_file.max' => "The video can be at most {$max} MB. Make it shorter or smaller, or use a YouTube or Vimeo link.",
            'video_file.uploaded' => "The video could not be uploaded. It can be at most {$max} MB.",
        ];
    }

    /** Saves what the (checked) form says, once the product itself is saved. */
    public static function save(Product $product, Request $request): void
    {
        if (! $request->has('video_source')) {
            return;
        }
        $source = $request->input('video_source');
        $file = $source === self::FILE ? $request->file('video_file') : null;
        $old = $product->video_path;

        $product->update([
            'video_url' => $source === self::LINK ? trim($request->input('video_url')) : null,
            'video_path' => $file ? TenantUploads::store($file, 'videos') : ($source === self::FILE ? $old : null),
        ]);
        if ($old !== $product->video_path) {
            Product::deleteVideoFile($old);
        }
    }
}
