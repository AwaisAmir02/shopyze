<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\RichText;
use App\Support\TenantRule;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\StorefrontSection;
use Illuminate\Http\Request;

class StorefrontSectionController extends Controller
{
    /**
     * Display the tenant's homepage section list, in display order.
     */
    public function index()
    {
        $sections = StorefrontSection::orderBy('sort_order')->get();
        return view('client.appearance.sections.index', compact('sections'));
    }

    /**
     * Show the form for adding a new section.
     */
    public function create()
    {
        $categories = Category::orderBy('name')->get();
        return view('client.appearance.sections.create', ['categories' => $categories, 'types' => StorefrontSection::TYPES]);
    }

    /**
     * Store a newly created section.
     */
    public function store(Request $request)
    {
        $request->validate([
            'section_type' => 'required|in:' . implode(',', StorefrontSection::TYPES),
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'text_block_html' => 'nullable|string|max:' . RichText::MAX_LENGTH,
        ]);

        $nextOrder = (int) (StorefrontSection::max('sort_order') ?? -1) + 1;

        $section = StorefrontSection::create([
            'section_type' => $request->section_type,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'is_enabled' => $request->boolean('is_enabled', true),
            'sort_order' => $nextOrder,
            'config' => $this->buildConfig($request),
        ]);

        ActivityLog::log('storefront_section.created', "Created section \"{$section->title}\" ({$section->section_type})", $section);

        return redirect()->route('client.appearance.sections.index')->with('success', 'Section added to your homepage.');
    }

    /**
     * Show the form for editing a section.
     */
    public function edit(StorefrontSection $section)
    {
        $categories = Category::orderBy('name')->get();
        return view('client.appearance.sections.edit', ['section' => $section, 'categories' => $categories, 'types' => StorefrontSection::TYPES]);
    }

    /**
     * Update a section.
     */
    public function update(Request $request, StorefrontSection $section)
    {
        $request->validate([
            'section_type' => 'required|in:' . implode(',', StorefrontSection::TYPES),
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'text_block_html' => 'nullable|string|max:' . RichText::MAX_LENGTH,
        ]);

        $section->update([
            'section_type' => $request->section_type,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'is_enabled' => $request->boolean('is_enabled', true),
            'config' => $this->buildConfig($request),
        ]);

        ActivityLog::log('storefront_section.updated', "Updated section \"{$section->title}\" ({$section->section_type})", $section);

        return redirect()->route('client.appearance.sections.index')->with('success', 'Section updated.');
    }

    /**
     * Delete a section.
     */
    public function destroy(StorefrontSection $section)
    {
        $title = $section->title;
        $section->delete();

        ActivityLog::log('storefront_section.deleted', "Deleted section \"{$title}\"");

        return redirect()->route('client.appearance.sections.index')->with('success', 'Section removed.');
    }

    /**
     * Persist a new section display order.
     * Expects order[] = an array of section IDs in the desired sequence.
     */
    public function reorder(Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*' => ['integer', TenantRule::exists('storefront_sections')],
        ]);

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

    /**
     * Translate the type-specific request fields into the section's config shape.
     */
    private function buildConfig(Request $request): array
    {
        return match ($request->input('section_type')) {
            'hero_slider' => [
                'slides' => $this->zipRows($request, [
                    'slide_image_url' => 'image_url',
                    'slide_heading' => 'heading',
                    'slide_subheading' => 'subheading',
                    'slide_cta_text' => 'cta_text',
                    'slide_cta_link' => 'cta_link',
                ]),
            ],
            'product_carousel' => [
                'source' => $request->input('carousel_source', 'new_arrivals'),
                'category_id' => $request->filled('carousel_category_id') ? (int) $request->input('carousel_category_id') : null,
                'limit' => (int) $request->input('carousel_limit', 8),
            ],
            'category_showcase' => [
                'items' => $this->zipRows($request, [
                    'showcase_category_id' => 'category_id',
                    'showcase_override_label' => 'override_label',
                    'showcase_override_image_url' => 'override_image_url',
                ], intKeys: ['category_id']),
            ],
            'tabbed_product_group' => [
                'tabs' => $this->zipRows($request, [
                    'tab_label' => 'tab_label',
                    'tab_category_id' => 'category_id',
                    'tab_limit' => 'limit',
                ], intKeys: ['category_id', 'limit']),
            ],
            'testimonials' => [
                'limit' => (int) $request->input('testimonials_limit', 6),
            ],
            'image_gallery' => [
                'images' => $this->zipRows($request, [
                    'gallery_image_url' => 'image_url',
                    'gallery_caption' => 'caption',
                ]),
            ],
            'text_block' => [
                'html' => RichText::sanitize($request->input('text_block_html')),
            ],
            'seo_block' => [],
            default => [],
        };
    }

    /**
     * Zip a set of same-length request array inputs (one per repeatable row
     * in the admin form) into a list of associative rows, dropping any row
     * whose first field is empty.
     *
     * @param  array<string,string>  $fieldMap  request input name => output key
     * @param  array<int,string>  $intKeys  output keys to cast to int
     */
    private function zipRows(Request $request, array $fieldMap, array $intKeys = []): array
    {
        $columns = [];
        foreach ($fieldMap as $inputName => $outputKey) {
            $columns[$outputKey] = $request->input($inputName, []);
        }

        $rowCount = max(array_map('count', $columns) ?: [0]);
        $rows = [];

        for ($i = 0; $i < $rowCount; $i++) {
            $row = [];
            foreach ($columns as $outputKey => $values) {
                $value = $values[$i] ?? null;
                $row[$outputKey] = in_array($outputKey, $intKeys, true) && $value !== null && $value !== ''
                    ? (int) $value
                    : $value;
            }

            $firstValue = reset($row);
            if ($firstValue !== null && $firstValue !== '') {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
