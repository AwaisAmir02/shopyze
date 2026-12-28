<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Services\Media\MediaLibrary;
use App\Support\RichText;
use App\Support\VideoEmbed;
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
    /**
     * Display the tenant's homepage section list, in display order.
     */
    public function index()
    {
        $sections = StorefrontSection::whereNull('page_id')->orderBy('sort_order')->get();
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

        $request->validate([
            'section_type' => 'required|in:' . implode(',', $this->typesFor($page)),
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
        ] + $this->configRules(), $this->configMessages());

        $nextOrder = (int) (StorefrontSection::where('page_id', $page?->id)->max('sort_order') ?? -1) + 1;

        $section = StorefrontSection::create([
            'page_id' => $page?->id,
            'section_type' => $request->section_type,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'is_enabled' => $request->boolean('is_enabled', true),
            'sort_order' => $nextOrder,
            'config' => $this->buildConfig($request),
        ]);

        ActivityLog::log('storefront_section.created', "Created section \"{$section->title}\" ({$section->section_type})" . ($page ? " on page \"{$page->title}\"" : ''), $section);

        return $this->backToList($page, $page ? 'Section added to the page.' : 'Section added to your homepage.');
    }

    /**
     * Show the form for editing a section.
     */
    public function edit(StorefrontSection $section)
    {
        $categories = Category::orderBy('name')->get();
        $page = $section->page;

        return view('client.appearance.sections.edit', ['section' => $section, 'categories' => $categories, 'types' => $this->typesFor($page), 'page' => $page]);
    }

    /**
     * Update a section.
     */
    public function update(Request $request, StorefrontSection $section)
    {
        $page = $section->page;

        $request->validate([
            'section_type' => 'required|in:' . implode(',', $this->typesFor($page)),
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
        ] + $this->configRules(), $this->configMessages());

        $section->update([
            'section_type' => $request->section_type,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'is_enabled' => $request->boolean('is_enabled', true),
            'config' => $this->buildConfig($request),
        ]);

        ActivityLog::log('storefront_section.updated', "Updated section \"{$section->title}\" ({$section->section_type})", $section);

        return $this->backToList($page, 'Section updated.');
    }

    /**
     * Delete a section.
     */
    public function destroy(StorefrontSection $section)
    {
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
            ->where('page_id', $request->filled('page_id') ? $request->integer('page_id') : null)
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
        // The SEO block shows the homepage's SEO text (Appearance > SEO), so it only belongs there.
        return $page ? array_values(array_diff(StorefrontSection::TYPES, ['seo_block'])) : StorefrontSection::TYPES;
    }

    private function backToList(?Page $page, string $message)
    {
        return $page
            ? redirect()->to(route('client.pages.edit', $page) . '#content')->with('success', $message)
            : redirect()->route('client.appearance.sections.index')->with('success', $message);
    }

    /** Validation for the type-specific fields; each applies only to its own type. */
    private function configRules(): array
    {
        $only = fn (string $type) => 'exclude_unless:section_type,' . $type;

        return [
            'slide_image_url' => [$only('hero_slider'), 'nullable', 'array'],
            'slide_image_url.*' => array_merge([$only('hero_slider')], MediaLibrary::urlRules()),
            'slide_cta_link' => [$only('hero_slider'), 'nullable', 'array'],
            'slide_cta_link.*' => [$only('hero_slider'), 'nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],

            'gallery_image_url' => [$only('image_gallery'), 'nullable', 'array'],
            'gallery_image_url.*' => array_merge([$only('image_gallery')], MediaLibrary::urlRules()),

            'text_block_html' => 'nullable|string|max:' . RichText::MAX_LENGTH,

            'image_text_image' => array_merge([$only('image_text'), 'required'], MediaLibrary::urlRules()),
            'image_text_alt' => [$only('image_text'), 'nullable', 'string', 'max:255'],
            'image_text_html' => [$only('image_text'), 'nullable', 'string', 'max:' . RichText::MAX_LENGTH],
            'image_text_button_label' => [$only('image_text'), 'nullable', 'string', 'max:60', 'required_with:image_text_button_url'],
            'image_text_button_url' => [$only('image_text'), 'nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN, 'required_with:image_text_button_label'],
            'image_text_position' => [$only('image_text'), 'required', 'in:left,right'],

            'video_url' => [$only('video'), 'required', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (! VideoEmbed::parse($value)) {
                    $fail('Enter a YouTube or Vimeo video link, e.g. https://www.youtube.com/watch?v=… or https://vimeo.com/123456. Other sites and embed code are not accepted.');
                }
            }],
            'video_caption' => [$only('video'), 'nullable', 'string', 'max:255'],

            'divider_style' => [$only('divider'), 'required', 'in:line,space'],
            'divider_size' => [$only('divider'), 'required', 'in:sm,md,lg'],
        ];
    }

    private function configMessages(): array
    {
        return [
            'slide_cta_link.*.regex' => 'Slide links must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
            'image_text_image.required' => 'Choose an image for the image-with-text section.',
            'image_text_button_label.required_with' => 'Give the button a label, or clear its link.',
            'image_text_button_url.required_with' => 'Give the button a link, or clear its label.',
            'image_text_button_url.regex' => 'The button link must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
            'video_url.required' => 'Paste the YouTube or Vimeo link of the video.',
        ];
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
            'image_text' => [
                'image_url' => trim((string) $request->input('image_text_image')),
                'alt' => trim((string) $request->input('image_text_alt')),
                'html' => RichText::sanitize($request->input('image_text_html')),
                'button_label' => trim((string) $request->input('image_text_button_label')),
                'button_url' => trim((string) $request->input('image_text_button_url')),
                'image_position' => $request->input('image_text_position') === 'right' ? 'right' : 'left',
            ],
            // Only the provider and id are kept for the embed; the URL is
            // stored so the form can show what the merchant pasted.
            'video' => (VideoEmbed::parse($request->input('video_url')) ?? []) + [
                'url' => trim((string) $request->input('video_url')),
                'caption' => trim((string) $request->input('video_caption')),
            ],
            'divider' => [
                'style' => $request->input('divider_style') === 'space' ? 'space' : 'line',
                'size' => in_array($request->input('divider_size'), ['sm', 'md', 'lg'], true) ? $request->input('divider_size') : 'md',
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
