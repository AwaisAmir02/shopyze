<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MediaAsset;
use App\Services\Media\MediaLibrary;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The store's media library. The page is for browsing, uploading and
 * deleting; the same endpoints answer JSON for the picker modal
 * (resources/js/media-picker.js). Owner and staff can browse and upload.
 * Deleting is limited to the owner or the person who uploaded the image.
 */
class MediaController extends Controller
{
    public function __construct(private MediaLibrary $library)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        $assets = MediaAsset::query()
            ->when($search !== '', fn ($q) => $q->where('original_name', 'like', '%' . addcslashes($search, '\\%_') . '%'))
            ->latest('id')
            ->paginate($request->expectsJson() ? 24 : 36)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $assets->getCollection()->map->toPickerArray()->values(),
                'next_page_url' => $assets->nextPageUrl(),
            ]);
        }

        // The picker of the product and post forms is open to more people than the library itself.
        abort_unless(auth('client')->user()->mayUse('media'), 403, 'You do not have access to the media library. Ask the store owner.');

        return view('client.media.index', ['assets' => $assets, 'search' => $search]);
    }

    public function store(Request $request)
    {
        $validator = validator($request->all(), [
            'files' => 'required|array|min:1|max:' . MediaLibrary::MAX_FILES,
            'files.*' => MediaLibrary::fileRules(),
        ], [
            'files.required' => 'Choose at least one image to upload.',
            'files.max' => 'Upload at most ' . MediaLibrary::MAX_FILES . ' images at a time.',
            'files.*.image' => ':filename is not an image.',
            'files.*.mimes' => ':filename must be a JPG, PNG, GIF or WebP image.',
            'files.*.max' => ':filename is larger than ' . (MediaLibrary::MAX_KB / 1024) . ' MB.',
            'files.*.uploaded' => ':filename failed to upload (it may be larger than the server allows).',
        ]);

        // Name the offending file in each message instead of "files.3".
        $files = $request->file('files', []);
        $messages = [];
        foreach ($validator->errors()->messages() as $key => $errs) {
            $name = preg_match('/^files\.(\d+)$/', $key, $m) && isset($files[$m[1]]) ? $files[$m[1]]->getClientOriginalName() : null;
            foreach ($errs as $e) {
                $messages[] = $name ? str_replace([':filename', $key], [$name, $name], $e) : $e;
            }
        }

        // Upload the valid files even if some in the batch were rejected.
        $invalid = collect($validator->errors()->keys())
            ->map(fn ($k) => preg_match('/^files\.(\d+)$/', $k, $m) ? (int) $m[1] : null)->filter(fn ($i) => $i !== null)->all();
        if ($validator->errors()->has('files')) {
            throw ValidationException::withMessages(['files' => $messages]);
        }

        $uploaded = [];
        foreach ($files as $i => $file) {
            if (! in_array($i, $invalid, true)) {
                $uploaded[] = $this->library->store($file, auth('client')->user());
            }
        }

        if ($uploaded) {
            ActivityLog::log('media.uploaded', 'Uploaded ' . count($uploaded) . ' image(s) to the media library');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => array_map(fn ($a) => $a->toPickerArray(), $uploaded),
                'errors' => array_values(array_unique($messages)),
            ], $uploaded ? 201 : 422);
        }

        $redirect = redirect()->route('client.media.index');
        if ($uploaded) {
            $redirect->with('success', 'Uploaded ' . count($uploaded) . ' ' . str('image')->plural(count($uploaded)) . '.');
        }

        return $messages ? $redirect->withErrors(['files' => array_values(array_unique($messages))]) : $redirect;
    }

    public function destroy(Request $request, MediaAsset $asset)
    {
        $user = auth('client')->user();
        abort_unless($user->hasRole('Owner') || $asset->uploaded_by === $user->id, 403, 'Only the store owner or the person who uploaded this image can delete it.');

        $uses = $this->library->usages($asset);

        if ($uses && ! $request->boolean('force')) {
            return back()
                ->with('media_in_use', ['id' => $asset->id, 'name' => $asset->original_name, 'uses' => $uses])
                ->with('error', "“{$asset->original_name}” is still used in: " . implode('; ', $uses) . '. Deleting it will leave a broken image there.');
        }

        $name = $asset->original_name;
        $this->library->delete($asset);
        ActivityLog::log('media.deleted', "Deleted “{$name}” from the media library" . ($uses ? ' (was still in use)' : ''));

        return back()->with('success', "Deleted “{$name}”.");
    }
}
