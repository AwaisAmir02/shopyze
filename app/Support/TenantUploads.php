<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The one place store files are written. Every upload lands on the public
 * disk under its own store's folder:
 *
 *     storage/app/public/uploads/{tenant_id}/{folder}/{random 40 chars}.{ext}
 *
 * and is returned as a root-relative URL ("/storage/uploads/..."), the same
 * form older uploads were saved in, so it works on any of the store's hosts
 * (subdomain or custom domain). It's served through the public/storage
 * link, so `php artisan storage:link` must have run (see DEPLOYMENT.md).
 *
 * File names stay Laravel's random hash, so paths can't be guessed. The
 * per-store folder keeps one store's files apart from another's, so they can
 * be listed, measured or deleted per store.
 */
class TenantUploads
{
    public const DISK = 'public';
    public const ROOT = 'uploads';

    /** Store an uploaded file for the current (or given) store; returns its URL path. */
    public static function store(UploadedFile $file, string $folder = '', ?Tenant $tenant = null): string
    {
        $path = $file->store(self::directory($folder, $tenant), self::DISK);

        return '/storage/' . $path;
    }

    /** Disk-relative directory for a store's uploads, e.g. "uploads/18/branding". */
    public static function directory(string $folder = '', ?Tenant $tenant = null): string
    {
        $tenant ??= app('tenant');
        $folder = trim(preg_replace('/[^a-z0-9_\/-]/', '', strtolower($folder)), '/');

        return self::ROOT . '/' . $tenant->id . ($folder !== '' ? '/' . $folder : '');
    }

    /**
     * Delete a file previously returned by store(), but only if it belongs
     * to this store's folder. URLs, legacy shared-folder files and other
     * stores' files are left alone.
     */
    public static function delete(?string $url, ?Tenant $tenant = null): void
    {
        $prefix = '/storage/' . self::directory('', $tenant) . '/';

        if (! $url || ! str_starts_with($url, $prefix) || str_contains($url, '..')) {
            return;
        }

        Storage::disk(self::DISK)->delete(substr($url, strlen('/storage/')));
    }
}
