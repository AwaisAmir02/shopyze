<?php

namespace App\Http\Controllers\Client\Plugins;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SeoRedirect;
use App\Plugins\PluginRegistry;
use App\Plugins\SeoTools\Redirects;
use App\Plugins\SeoTools\StorePath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** SEO Tools: the store's redirects from old addresses to new ones. */
class RedirectController extends Controller
{
    public function index(Request $request, PluginRegistry $plugins)
    {
        $search = trim((string) $request->string('q'));
        $like = '%' . addcslashes($search, '\\%_') . '%';

        return view('plugins.seo-tools.redirects.index', [
            'plugin' => $plugins->find('seo-tools'),
            'search' => $search,
            // "Create redirect" on the Broken links screen fills this in.
            'from' => (string) $request->string('from'),
            'redirects' => SeoRedirect::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('from_path', 'like', $like)->orWhere('to_url', 'like', $like)))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function store(Request $request, Redirects $redirects)
    {
        $tenant = app('tenant');
        $request->validate(['from' => 'required|string|max:2048', 'to' => 'required|string|max:2048'], [], ['from' => 'old address', 'to' => 'new address']);

        $from = StorePath::normalize(StorePath::fromInput($request->input('from'), $tenant));
        // Spaces and letters outside plain ASCII are written the way browsers send them.
        $to = preg_replace_callback('/[^\x21-\x7e]+/', fn ($m) => rawurlencode($m[0]), StorePath::fromInput($request->input('to'), $tenant));

        Validator::make([], [])->after(function ($validator) use ($from, $to, $redirects) {
            if ($from === null || $from === '/' || preg_match('#^/admin(/|$)#i', $from)) {
                $validator->errors()->add('from', 'The old address must be a page of your store, like /old-page.');
            } elseif (SeoRedirect::where('from_path', $from)->exists()) {
                $validator->errors()->add('from', "There is already a redirect from {$from}. Delete it first to change it.");
            } elseif (! preg_match('#^(/(?![/\\\\])|https?://[^/\s]+)#i', $to) || strlen($to) > 2048) {
                $validator->errors()->add('to', 'The new address must start with / for a page of your store, or with https:// for another website.');
            } elseif ($redirects->leadsBack($from, $to)) {
                $validator->errors()->add('to', 'This would send visitors in circles: the new address leads back to the old one.');
            }
        })->validate();

        $redirect = $redirects->add($from, $to);
        ActivityLog::log('plugin.redirect.created', "Added a redirect from {$from} to {$to}", $redirect);

        return redirect()->route('client.plugins.seo-tools.redirects.index')->with('success', "Visitors to {$from} now go to {$to}.");
    }

    public function destroy(int $redirect)
    {
        $redirect = SeoRedirect::findOrFail($redirect);
        $redirect->delete();
        ActivityLog::log('plugin.redirect.deleted', "Deleted the redirect from {$redirect->from_path}", $redirect);

        return back()->with('success', "The redirect from {$redirect->from_path} is deleted.");
    }
}
