<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;

/**
 * Standard informational pages linked from every storefront footer. Content is
 * a sensible default built from the store's own name/contact details; making
 * it merchant-editable is a future appearance-panel feature.
 */
class PageController extends Controller
{
    public const PAGES = [
        'about' => 'About Us',
        'faq' => 'Frequently Asked Questions',
        'returns' => 'Returns & Refunds Policy',
        'privacy' => 'Privacy Policy',
        'terms' => 'Terms & Conditions',
    ];

    public function show(string $page)
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        return view('storefront.pages.show', [
            'page' => $page,
            'pageTitle' => self::PAGES[$page],
            'tenant' => app('tenant'),
        ]);
    }
}
