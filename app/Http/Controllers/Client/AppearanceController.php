<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\CatalogController;
use App\Models\ActivityLog;
use App\Models\StorefrontSection;
use App\Models\Testimonial;
use App\Services\Storefront\Seo;
use App\Services\Theme\ThemeStyle;
use App\Services\Theme\ThemeSwitcher;
use App\Support\StoreCode;
use App\Support\TenantUploads;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppearanceController extends Controller
{
    public const FAVICON_TYPES = ['ico', 'png', 'jpg', 'jpeg', 'gif', 'webp'];

    private const CODE = ['custom_css' => 'nullable|string|max:' . StoreCode::MAX_LENGTH, 'custom_js' => 'nullable|string|max:' . StoreCode::MAX_LENGTH];

    /**
     * Show the tabbed appearance customization page.
     */
    public function edit()
    {
        $tenant = app('tenant');
        $sections = StorefrontSection::onHomepage()->orderBy('sort_order')->get();
        $testimonials = Testimonial::with('product')->latest()->take(5)->get();

        return view('client.settings.appearance', compact('tenant', 'sections', 'testimonials'));
    }

    /** Text sizes, buttons and page width, for the theme in use. */
    public function style(Request $request, ThemeSwitcher $themes)
    {
        $style = $request->validate(array_map(fn ($field) => ['nullable', Rule::in(array_keys($field['options']))], ThemeStyle::FIELDS));

        $themes->saveStyle(app('tenant'), array_filter($style));
        ActivityLog::log('appearance.updated', 'Updated the theme style', app('tenant'));

        return redirect()->to(route('client.appearance.edit') . '#style')->with('success', 'Theme style saved.');
    }

    /** The owner's own code on the storefront. */
    public function code(Request $request)
    {
        app('tenant')->update($request->validate(self::CODE));
        ActivityLog::log('appearance.code', 'Changed the custom code of the storefront', app('tenant'));

        return redirect()->to(route('client.appearance.edit') . '#code')->with('success', 'Custom code saved.');
    }

    /** The homepage with the code as it is in the form. Only the owner sees it, and nothing is saved. */
    public function previewCode(Request $request, CatalogController $catalog, Seo $seo)
    {
        $code = $request->validate(self::CODE);
        $view = $catalog->index(new Request());
        $seo->noindex();

        return $view->with('customCode', array_map(strval(...), $code) + ['custom_css' => '', 'custom_js' => '']);
    }

    /**
     * Update the appearance customization settings.
     *
     * Each tab in the Appearance UI (branding, header/nav, offer strip,
     * footer/social, SEO) posts here independently, so every field is
     * validated as optional and only written when actually present in the
     * request - a "Branding" tab submission must never wipe SEO fields
     * it didn't include, etc. Boolean toggles are read with
     * Request::boolean() and only touched when their form was the one
     * submitted (checked via a same-named hidden input the form emits
     * alongside the checkbox, so the field is always present when that
     * tab is the one being saved).
     */
    public function update(Request $request)
    {
        $tenant = app('tenant');

        $hexColor = 'nullable|string|max:10|regex:/^#[0-9a-fA-F]{6}$/';

        $validated = $request->validate([
            'logo_path' => 'nullable|string|max:500',
            'banner_path' => 'nullable|string|max:500',
            'favicon_path' => 'nullable|string|max:500',
            'accent_color' => $hexColor,
            'primary_color' => $hexColor,
            'background_color' => $hexColor,
            'button_color' => $hexColor,
            'button_text_color' => $hexColor,
            'text_color' => $hexColor,
            'tagline' => 'nullable|string|max:255',
            'about_text' => 'nullable|string|max:2000',
            'logo_file' => 'nullable|image|max:2048',
            'banner_file' => 'nullable|image|max:4096',
            // Not the 'image' rule: it refuses .ico. No SVG, which can carry scripts.
            'favicon_file' => 'nullable|file|mimes:' . implode(',', self::FAVICON_TYPES) . '|max:512',

            'announcement_bar_enabled' => 'nullable|boolean',
            'announcement_bar_text' => 'nullable|string|max:255',
            'offer_marquee_enabled' => 'nullable|boolean',
            'offer_marquee_text' => 'nullable|string|max:255',

            'seo_heading' => 'nullable|string|max:255',
            'seo_subheading' => 'nullable|string|max:255',
            'seo_body' => 'nullable|string|max:10000',
            'seo_cta_enabled' => 'nullable|boolean',

            'footer_address' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'contact_email' => 'nullable|email|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'tiktok_url' => 'nullable|url|max:255',
            'newsletter_enabled' => 'nullable|boolean',
        ], [
            'favicon_file.mimes' => 'The favicon must be an ICO, PNG, JPG, GIF or WebP file.',
            'favicon_file.max' => 'The favicon can be at most 512 KB.',
        ]);

        // File uploads override the corresponding *_path field, if provided.
        // Each lands in this store's own uploads folder; the file it
        // replaces is deleted (after saving) when it was one of this store's uploads.
        $replaced = [];
        foreach (['logo' => 'logo_path', 'banner' => 'banner_path', 'favicon' => 'favicon_path'] as $input => $column) {
            if ($request->hasFile($input . '_file')) {
                $replaced[] = $tenant->{$column};
                $validated[$column] = TenantUploads::store($request->file($input . '_file'), 'branding');
            }
        }
        unset($validated['logo_file'], $validated['banner_file'], $validated['favicon_file']);

        // Only persist a boolean toggle when its tab actually submitted it.
        // Request::validate() already omits any optional field the request
        // didn't send at all, so $validated only ever contains what this
        // particular tab's form actually posted.
        foreach (['announcement_bar_enabled', 'offer_marquee_enabled', 'seo_cta_enabled', 'newsletter_enabled'] as $flag) {
            if ($request->has($flag)) {
                $validated[$flag] = $request->boolean($flag);
            }
        }

        $tenant->update($validated);

        foreach ($replaced as $oldFile) {
            TenantUploads::delete($oldFile);
        }

        ActivityLog::log('appearance.updated', 'Updated store branding/appearance settings', $tenant);

        return redirect()->back()->with('success', 'Store theme appearance settings updated successfully!');
    }
}
