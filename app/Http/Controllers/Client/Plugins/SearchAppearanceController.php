<?php

namespace App\Http\Controllers\Client\Plugins;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SeoMeta;
use App\Plugins\PluginRegistry;
use App\Plugins\SeoTools\SearchAppearance;
use App\Services\Media\MediaLibrary;
use App\Services\Storefront\Seo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** SEO Tools: choose how each of the store's pages looks in search results and when shared. */
class SearchAppearanceController extends Controller
{
    /** The lists of the index screen: type => [tab label, column with the name]. */
    private const LISTS = [
        'product' => ['Products', 'name'],
        'category' => ['Categories', 'name'],
        'page' => ['Pages', 'title'],
        'post' => ['Blog posts', 'title'],
    ];

    /** Where the title and description of the other types are typed. */
    private const EDIT_ROUTES = [
        'category' => 'client.categories.edit',
        'page' => 'client.pages.edit',
        'post' => 'client.posts.edit',
    ];

    public function __construct(private SearchAppearance $appearance, private PluginRegistry $plugins)
    {
    }

    public function index(Request $request)
    {
        $type = array_key_exists((string) $request->query('type'), self::LISTS) ? $request->query('type') : 'product';
        $column = self::LISTS[$type][1];
        $search = trim((string) $request->string('q'));

        $subjects = SearchAppearance::TYPES[$type]::query()
            ->when($search !== '', fn ($q) => $q->where($column, 'like', '%' . addcslashes($search, '\\%_') . '%'))
            ->orderBy($column)->orderBy('id')
            ->paginate(25)->withQueryString();

        return view('plugins.seo-tools.search-appearance.index', [
            'plugin' => $this->plugins->find('seo-tools'),
            'home' => app('tenant'),
            'homeMeta' => $this->appearance->for(app('tenant')),
            'tabs' => array_map(fn (array $list) => $list[0], self::LISTS),
            'type' => $type,
            'column' => $column,
            'search' => $search,
            'subjects' => $subjects,
            'meta' => SeoMeta::where('subject_type', $type)->whereIn('subject_id', $subjects->modelKeys())->get()->keyBy('subject_id'),
        ]);
    }

    public function edit(Seo $seo, string $type, int $id)
    {
        $subject = $this->find($type, $id);

        return view('plugins.seo-tools.search-appearance.edit', [
            'plugin' => $this->plugins->find('seo-tools'),
            'type' => $type,
            'subject' => $subject,
            'name' => $this->nameOf($type, $subject),
            'meta' => $this->appearance->for($subject),
            'hasText' => SearchAppearance::hasText($type),
            'textUrl' => isset(self::EDIT_ROUTES[$type]) ? route(self::EDIT_ROUTES[$type], $subject) : null,
            'address' => $seo->url(SearchAppearance::path($subject)),
        ]);
    }

    public function update(Request $request, string $type, int $id)
    {
        $subject = $this->find($type, $id);

        $text = SearchAppearance::hasText($type)
            ? ['title' => 'nullable|string|max:255', 'description' => 'nullable|string|max:320']
            : [];
        $values = $request->validate($text + ['image' => MediaLibrary::urlRules(), 'noindex' => 'required|boolean']);

        $this->appearance->save($subject, $values);
        ActivityLog::log('plugin.seo.updated', "Updated the search appearance of \"{$this->nameOf($type, $subject)}\"", $subject);

        return redirect()->route('client.plugins.seo-tools.search-appearance.edit', [$type, $id])->with('success', 'Search appearance saved.');
    }

    private function find(string $type, int $id): Model
    {
        return $this->appearance->find($type, $id) ?? abort(404);
    }

    private function nameOf(string $type, Model $subject): string
    {
        return $type === SearchAppearance::HOME ? 'Homepage' : $subject->{self::LISTS[$type][1]};
    }
}
