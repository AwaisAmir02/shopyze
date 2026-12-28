<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\StorefrontSection;
use App\Support\RichText;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Store owner's CMS pages: list, create (with an optional first block of
 * text), edit details/SEO, publish or unpublish, delete. A page's content is
 * its list of sections, managed with the section editor in page context
 * (StorefrontSectionController with ?page=).
 */
class PageController extends Controller
{
    public function index()
    {
        $pages = Page::withCount('sections')->orderBy('title')->get();

        return view('client.pages.index', compact('pages'));
    }

    public function create()
    {
        return view('client.pages.create', ['page' => new Page(['status' => Page::STATUS_DRAFT])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $request->validate(['content' => 'nullable|string|max:' . RichText::MAX_LENGTH]);

        $page = DB::transaction(function () use ($data, $request) {
            $page = Page::create($data);

            $html = RichText::sanitize($request->input('content'));
            if (! RichText::isBlank($html)) {
                StorefrontSection::create([
                    'page_id' => $page->id,
                    'section_type' => 'text_block',
                    'is_enabled' => true,
                    'sort_order' => 0,
                    'config' => ['html' => $html],
                ]);
            }

            return $page;
        });

        ActivityLog::log('page.created', "Created page \"{$page->title}\" (/pages/{$page->slug})", $page);

        return redirect()->route('client.pages.edit', $page)
            ->with('success', $page->isPublished() ? 'Page published.' : 'Page saved as a draft.');
    }

    public function edit(Page $page)
    {
        $page->load('sections');

        return view('client.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $oldSlug = $page->slug;
        $page->update($this->validated($request, $page));

        ActivityLog::log('page.updated', "Updated page \"{$page->title}\"" . ($oldSlug !== $page->slug ? " (URL /pages/{$oldSlug} → /pages/{$page->slug})" : ''), $page);

        return redirect()->route('client.pages.edit', $page)->with('success', 'Page details saved.');
    }

    /** Publish / unpublish without touching anything else. */
    public function status(Request $request, Page $page)
    {
        $request->validate(['status' => 'required|in:' . implode(',', Page::STATUSES)]);
        $page->update(['status' => $request->input('status')]);

        ActivityLog::log('page.' . $page->status, ucfirst($page->status) . " page \"{$page->title}\"", $page);

        return back()->with('success', $page->isPublished()
            ? "\"{$page->title}\" is published."
            : "\"{$page->title}\" is now a draft and hidden from customers.");
    }

    public function destroy(Page $page)
    {
        if ($page->is_system) {
            return back()->with('error', "\"{$page->title}\" is used by the store and can't be deleted. Unpublish it instead.");
        }

        $title = $page->title;
        $page->delete(); // its sections cascade

        ActivityLog::log('page.deleted', "Deleted page \"{$title}\"");

        return redirect()->route('client.pages.index')->with('success', "Deleted \"{$title}\".");
    }

    /**
     * Validate page details. A blank slug is generated from the title; an
     * explicit one must be well-formed and unused within this store.
     */
    private function validated(Request $request, ?Page $page = null): array
    {
        $request->merge(['slug' => strtolower(trim((string) $request->input('slug'))) ?: null]);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^' . Page::SLUG_PATTERN . '$/',
                TenantRule::unique('pages', 'slug')->ignore($page?->id)],
            'status' => 'required|in:' . implode(',', Page::STATUSES),
            'layout' => 'nullable|in:' . implode(',', array_keys(Page::LAYOUTS)),
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:320',
        ], [
            'slug.regex' => 'The URL may only contain lowercase letters, numbers and single hyphens (e.g. shipping-policy).',
            'slug.unique' => 'Another page already uses this URL.',
        ]);

        $data['slug'] ??= Page::uniqueSlug($data['title'], $page?->id);
        $data['layout'] ??= $page?->layout ?? Page::LAYOUT_STANDARD;

        return $data;
    }
}
