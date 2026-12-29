<?php

namespace App\Plugins\SeoTools;

use App\Models\SeoRedirect;
use App\Plugins\PluginRegistry;
use App\Plugins\StorePlugins;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Old addresses of the current store that lead to new ones (301). They are
 * looked up only when the address asked for has no page, so a redirect can
 * never hide a page that works.
 */
class Redirects
{
    public function __construct(private StorePlugins $plugins, private PluginRegistry $registry, private BrokenLinks $brokenLinks)
    {
    }

    /** Whether a page whose address changes gets a redirect. */
    public function areOn(): bool
    {
        return $this->plugins->isOn($this->registry->find('seo-tools'));
    }

    /** The answer for an address without a page, or null when no redirect covers it. */
    public function follow(Request $request, string $path): ?RedirectResponse
    {
        $redirect = SeoRedirect::where('from_path', $path)->first();
        if (! $redirect) {
            return null;
        }

        $redirect->timestamps = false;
        $redirect->increment('hits', 1, ['last_used_at' => now()]);

        // Keep what came after the address (campaign tags), unless the new one has its own.
        $query = $request->getQueryString();
        $to = $redirect->to_url . ($query && ! preg_match('/[?#]/', $redirect->to_url) ? '?' . $query : '');

        return redirect()->to($to, 301);
    }

    /** $from is a StorePath, $to a path or full address; both already checked. */
    public function add(string $from, string $to, bool $isAutomatic = false): SeoRedirect
    {
        $redirect = SeoRedirect::updateOrCreate(
            ['tenant_id' => app('tenant')->id, 'from_path' => $from],
            ['to_url' => $to, 'is_automatic' => $isAutomatic],
        );
        $this->brokenLinks->forget($from);

        return $redirect;
    }

    /** A page moved: lead its old address, and every address that led there, to the new one. */
    public function pageMoved(Model $subject, string $oldSlug): void
    {
        $to = SearchAppearance::path($subject);
        $from = SearchAppearance::path((clone $subject)->forceFill(['slug' => $oldSlug]));

        // The new address has a page now. A redirect left there would send visitors in circles if that page goes.
        SeoRedirect::where('from_path', $to)->delete();
        SeoRedirect::where('to_url', $from)->update(['to_url' => $to]);
        $this->add($from, $to, isAutomatic: true);
    }

    /** Whether going from $to through the saved redirects ends up at $from again. */
    public function leadsBack(string $from, string $to): bool
    {
        $seen = [];
        while (($path = StorePath::normalize($to)) !== null && ! isset($seen[$path])) {
            if ($this->isSameAddress($path, $from)) {
                return true;
            }
            $seen[$path] = true;
            $to = (string) SeoRedirect::where('from_path', $path)->value('to_url');
        }

        return false;
    }

    /** As the database compares addresses when it looks a redirect up: "/Café" is "/cafe" there. */
    private function isSameAddress(string $a, string $b): bool
    {
        return (bool) DB::scalar('select ? = ?', [$a, $b]);
    }
}
