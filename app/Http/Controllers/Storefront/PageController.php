<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Storefront\SectionRenderer;

/**
 * Renders a store's CMS page at /pages/{slug}: its enabled sections, in
 * order, through the same SectionRenderer as the homepage. Draft pages 404
 * for shoppers; the store's own signed-in staff see a preview.
 */
class PageController extends Controller
{
    public function show(string $page, SectionRenderer $renderer)
    {
        $model = Page::where('slug', $page)->with('sections')->first();

        $isPreview = $model && ! $model->isPublished() && auth('client')->check();

        abort_unless($model && ($model->isPublished() || $isPreview), 404);

        return view('storefront.pages.show', [
            'page' => $model,
            'tenant' => app('tenant'),
            'resolvedSections' => $renderer->resolveMany($model->sections->where('is_enabled', true)->values()),
            'isPreview' => $isPreview,
        ]);
    }
}
