<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\Builder\BlockRegistry;
use App\Services\Builder\BuilderContext;
use App\Services\Builder\LiveSections;
use App\Support\TenantRule;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Page;
use App\Models\StorefrontSection;
use Illuminate\Http\Request;

/**
 * Sections of the homepage (page_id null) or of a CMS page (page_id set).
 * The page context arrives as ?page= on create and as page_id when stored;
 * an existing section keeps the list it was created in.
 */
class StorefrontSectionController extends Controller
{
    public function __construct(private BlockRegistry $blocks)
    {
    }

    /**
     * Display the tenant's homepage section list, in display order.
     */
    public function index()
    {
        $sections = StorefrontSection::onHomepage()->orderBy('sort_order')->get();
        return view('client.appearance.sections.index', compact('sections'));
    }

    /**
     * Show the form for adding a new section.
     */
    public function create(Request $request)
    {
        $page = $request->filled('page') ? Page::findOrFail($request->integer('page')) : null;
        $categories = Category::orderBy('name')->get();

        return view('client.appearance.sections.create', ['categories' => $categories, 'types' => $this->typesFor($page), 'page' => $page]);
    }

    /**
     * Store a newly created section.
     */
    public function store(Request $request)
    {
        $request->validate(['page_id' => ['nullable', 'integer', TenantRule::exists('pages')]]);
        $page = $request->filled('page_id') ? Page::findOrFail($request->integer('page_id')) : null;

        $this->validateSection($request, $page);

        $nextOrder = (int) (StorefrontSection::where('page_id', $page?->id)->whereNull('region')->max('sort_order') ?? -1) + 1;

        $section = StorefrontSection::create([
            'page_id' => $page?->id,
            'section_type' => $request->section_type,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'is_enabled' => $request->boolean('is_enabled', true),
            'sort_order' => $nextOrder,
            'config' => $this->blocks->find($request->section_type)->configFromForm($request),
        ]);

        ActivityLog::log('storefront_section.created', "Created section \"{$section->title}\" ({$section->section_type})" . ($page ? " on page \"{$page->title}\"" : ''), $section);

        return $this->backToList($page, $page ? 'Section added to the page.' : 'Section added to your homepage.');
    }

    /**
     * Show the form for editing a section.
     */
    public function edit(StorefrontSection $section)
    {
        if ($section->region || $this->blocks->find($section->section_type)?->hasForm() === false) {
            return $this->toBuilder($section);
        }

        $categories = Category::orderBy('name')->get();
        $page = $section->page;

        return view('client.appearance.sections.edit', ['section' => $section, 'categories' => $categories, 'types' => $this->typesFor($page), 'page' => $page]);
    }

    /**
     * Update a section.
     */
    public function update(Request $request, StorefrontSection $section)
    {
        if ($section->region || $this->blocks->find($section->section_type)?->hasForm() === false) {
            return $this->toBuilder($section);
        }

        $page = $section->page;

        $this->validateSection($request, $page);

        $section->update([
            'section_type' => $request->section_type,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'is_enabled' => $request->boolean('is_enabled', true),
            'config' => $this->blocks->find($request->section_type)->configFromForm($request),
        ]);

        ActivityLog::log('storefront_section.updated', "Updated section \"{$section->title}\" ({$section->section_type})", $section);

        return $this->backToList($page, 'Section updated.');
    }

    /**
     * Delete a section.
     */
    public function destroy(StorefrontSection $section)
    {
        if ($section->region) {
            return $this->toBuilder($section);
        }

        $title = $section->title;
        $page = $section->page;
        $section->delete();

        ActivityLog::log('storefront_section.deleted', "Deleted section \"{$title}\"");

        return $this->backToList($page, 'Section removed.');
    }

    /**
     * Persist a new section display order.
     * Expects order[] = an array of section IDs in the desired sequence.
     */
    public function reorder(Request $request)
    {
        $request->validate([
            'page_id' => ['nullable', 'integer', TenantRule::exists('pages')],
            'order' => 'required|array',
            'order.*' => ['integer', 'distinct', TenantRule::exists('storefront_sections')],
        ]);

        // Every id must belong to the one list being reordered (the homepage,
        // or the given page), so a reorder can't move sections between lists.
        $inList = StorefrontSection::whereIn('id', $request->input('order'))
            ->where('page_id', $request->filled('page_id') ? $request->integer('page_id') : null)->whereNull('region')
            ->count();
        if ($inList !== count($request->input('order'))) {
            abort(422, 'Those sections are not all in the same list.');
        }

        foreach ($request->input('order') as $index => $id) {
            StorefrontSection::where('id', $id)->update(['sort_order' => $index]);
        }

        // The admin UI saves order in the background (resources/js/sortable-list.js).
        // A plain form post (no JS) goes back to the page instead of a raw JSON body.
        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Section order saved.');
    }

    /** Section types offered for the homepage or for a CMS page. */
    private function typesFor(?Page $page): array
    {
        return array_keys($this->blocks->withForm($page));
    }

    /** For blocks that only the page builder can edit. */
    private function toBuilder(StorefrontSection $section)
    {
        return redirect()->route('client.builder.show', ['context' => BuilderContext::forSection($section)->key, 'block' => LiveSections::uid($section)]);
    }

    private function backToList(?Page $page, string $message)
    {
        return $page
            ? redirect()->to(route('client.pages.edit', $page) . '#content')->with('success', $message)
            : redirect()->route('client.appearance.sections.index')->with('success', $message);
    }

    /**
     * Validate the form. Type-specific rules come from the blocks; each
     * applies only when its own type is chosen.
     */
    private function validateSection(Request $request, ?Page $page): void
    {
        $blocks = collect($this->blocks->withForm($page));

        $request->validate([
            'section_type' => 'required|in:' . $blocks->keys()->implode(','),
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
        ] + $blocks->flatMap->formRules()->all(), $blocks->flatMap->formMessages()->all());
    }
}
