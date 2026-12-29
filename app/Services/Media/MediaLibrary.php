<?php

namespace App\Services\Media;

use App\Models\BuilderDraft;
use App\Models\Category;
use App\Models\ClientUser;
use App\Models\MediaAsset;
use App\Models\ProductImage;
use App\Models\SeoMeta;
use App\Models\StorefrontSection;
use App\Models\Tenant;
use App\Models\TenantPlugin;
use App\Plugins\PluginRegistry;
use App\Plugins\SeoTools\SearchAppearance;
use App\Services\Builder\BuilderContext;
use App\Support\TenantUploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Upload, find usages of, and delete a store's media library images.
 *
 * Accepted: JPEG, PNG, GIF, WebP, checked by file CONTENT (Laravel's
 * image/mimes rules guess the type from the bytes, not the name) and by
 * getimagesize() actually decoding dimensions. SVG is deliberately
 * excluded, as in the existing branding upload rule ('image' without
 * allow_svg): an SVG served from the store's own domain can carry script.
 */
class MediaLibrary
{
    public const MIMES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    public const MAX_KB = 5120;
    public const MAX_FILES = 20;
    public const FOLDER = 'library';

    /**
     * Validation rules for an image URL field filled by the picker or by
     * hand: a full http(s) URL, or a path under this store's own uploads
     * (what the library hands back, e.g. /storage/uploads/7/library/x.jpg).
     */
    public static function urlRules(): array
    {
        return ['nullable', 'string', 'max:2048', function ($attribute, $value, $fail) {
            if (! static::isAcceptableImageUrl((string) $value)) {
                $fail('The image must be chosen from the media library or be a full https:// address.');
            }
        }];
    }

    public static function isAcceptableImageUrl(string $value): bool
    {
        $value = trim($value);
        if (preg_match('#^https?://[^\s"\'<>]+$#i', $value)) {
            return filter_var($value, FILTER_VALIDATE_URL) !== false;
        }

        return static::isOwnUploadPath($value);
    }

    /** A /storage/uploads/{this store}/... path with no traversal or odd characters. */
    public static function isOwnUploadPath(string $value, ?int $tenantId = null): bool
    {
        $tenantId ??= app()->bound('tenant') ? app('tenant')->id : null;

        return $tenantId !== null
            && ! str_contains($value, '..')
            && preg_match('#^/storage/uploads/' . $tenantId . '/[A-Za-z0-9/_.\-]+$#', $value) === 1;
    }

    /** Validation rules for one uploaded file. */
    public static function fileRules(): array
    {
        return [
            'file', 'image', 'mimes:' . implode(',', self::MIMES), 'max:' . self::MAX_KB,
            function ($attribute, $value, $fail) {
                if ($value instanceof UploadedFile && @getimagesize($value->getRealPath()) === false) {
                    $fail('This file is not a readable image.');
                }
            },
        ];
    }

    /** Store an already-validated upload for the current store. */
    public function store(UploadedFile $file, ?ClientUser $user): MediaAsset
    {
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [null, null];
        $url = TenantUploads::store($file, self::FOLDER);

        return MediaAsset::create([
            'path' => substr($url, strlen('/storage/')),
            'url' => $url,
            'original_name' => mb_substr($file->getClientOriginalName() ?: 'image', 0, 255),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'width' => $width,
            'height' => $height,
            'uploaded_by' => $user?->id,
            'uploaded_by_name' => $user ? $user->name . ($user->hasRole('Owner') ? ' (owner)' : ' (staff)') : null,
        ]);
    }

    /**
     * Where this store still uses the image, as human-readable labels. A
     * cheap URL search of the places images are referenced; links in
     * unrelated free text are not tracked.
     *
     * @return list<string>
     */
    public function usages(MediaAsset $asset): array
    {
        $url = $asset->url;
        // JSON config columns escape "/" as "\/".
        $jsonUrl = str_replace('/', '\\/', $url);
        $like = fn (string $s) => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s) . '%';

        $uses = [];

        StorefrontSection::with('page:id,title')
            ->where(fn ($q) => $q->where('config', 'like', $like($url))->orWhere('config', 'like', $like($jsonUrl)))
            ->get()
            ->each(function ($s) use (&$uses) {
                $uses[] = ($s->page ? "Page “{$s->page->title}”" : BuilderContext::forSection($s)->name()) . ' section' . ($s->title ? " “{$s->title}”" : " ({$s->section_type})");
            });

        BuilderDraft::where(fn ($q) => $q->where('blocks', 'like', $like($url))->orWhere('blocks', 'like', $like($jsonUrl)))
            ->pluck('context')
            ->each(function ($context) use (&$uses) {
                $uses[] = 'Page builder draft of “' . BuilderContext::fromKey($context)->name() . '”';
            });

        foreach (\App\Models\Post::where(fn ($q) => $q->where('featured_image', $url)->orWhere('body', 'like', $like($url)))->pluck('title') as $title) {
            $uses[] = "Blog post “{$title}”";
        }

        foreach (Category::where('image_path', $url)->pluck('name') as $name) {
            $uses[] = "Category “{$name}”";
        }

        foreach (ProductImage::where('path', $url)->whereHas('product')->with('product:id,name')->get() as $image) {
            $uses[] = "Product “{$image->product->name}”";
        }

        $tenant = app('tenant');
        foreach (['logo_path' => 'Store logo', 'banner_path' => 'Store banner', 'favicon_path' => 'Favicon'] as $col => $label) {
            if ($tenant->{$col} === $url) {
                $uses[] = $label;
            }
        }

        foreach (SeoMeta::where('image', $url)->get() as $meta) {
            if ($subject = app(SearchAppearance::class)->find($meta->subject_type, $meta->subject_id)) {
                $uses[] = 'Share image of “' . ($subject->title ?? $subject->name) . '”';
            }
        }

        foreach (TenantPlugin::where(fn ($q) => $q->where('settings', 'like', $like($url))->orWhere('settings', 'like', $like($jsonUrl)))->pluck('plugin_key') as $key) {
            $uses[] = (app(PluginRegistry::class)->find($key)?->name() ?? $key) . ' settings';
        }

        return array_values(array_unique($uses));
    }

    public function delete(MediaAsset $asset): void
    {
        $asset->delete();
        Storage::disk(TenantUploads::DISK)->delete($asset->path);
    }
}
