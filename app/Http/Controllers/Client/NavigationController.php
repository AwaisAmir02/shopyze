<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Support\DefaultNavigation;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The store owner's menu builder, one menu at a time (?menu=footer). Items
 * target a page, category, product or post of this store (by id), or a custom
 * link, or are a heading. Items are ordered and nest up to Menu::MAX_DEPTH
 * levels. Nothing is added automatically: the owner curates the menus.
 *
 * Every id that comes in (item, parent, page, category, product, post) is checked
 * against the current store: route model binding and TenantRule apply the
 * tenant scope, so another store's records are a 404 or a validation error.
 */
class NavigationController extends Controller
{
    public function index(Request $request)
    {
        $location = $request->query('menu', Menu::LOCATION_HEADER);
        abort_unless(is_string($location) && isset(Menu::LOCATIONS[$location]), 404);
        $menu = Menu::forLocation($location);

        return view('client.navigation.index', $this->formData($menu) + ['menu' => $menu]);
    }

    public function store(Request $request)
    {
        $menu = $this->menu($request);
        $data = $this->validated($request, $menu);

        $data['sort_order'] = (int) (MenuItem::where('menu_id', $menu->id)->where('parent_id', $data['parent_id'])->max('sort_order') ?? -1) + 1;
        $item = MenuItem::create($data + ['menu_id' => $menu->id]);

        ActivityLog::log('menu_item.created', "Added \"{$item->displayLabel()}\" to the {$this->nameOf($menu)}", $item);

        return $this->backTo($menu)->with('success', "Added \"{$item->displayLabel()}\" to the menu.");
    }

    public function edit(MenuItem $item)
    {
        $item->load('page', 'category', 'product', 'post');

        return view('client.navigation.edit', $this->formData($item->menu, $item) + ['item' => $item]);
    }

    public function update(Request $request, MenuItem $item)
    {
        $data = $this->validated($request, $item->menu, $item);

        if ($data['parent_id'] !== $item->parent_id) {
            $data['sort_order'] = (int) (MenuItem::where('menu_id', $item->menu_id)->where('parent_id', $data['parent_id'])->max('sort_order') ?? -1) + 1;
        }

        $item->update($data);
        ActivityLog::log('menu_item.updated', "Updated menu item \"{$item->displayLabel()}\"", $item);

        return $this->backTo($item->menu)->with('success', 'Menu item saved.');
    }

    /** Fill the empty footer menu with the links the footer shows without one. */
    public function footerDefaults()
    {
        $menu = Menu::forLocation(Menu::LOCATION_FOOTER);

        if (! DefaultNavigation::seedFooter($menu)) {
            return $this->backTo($menu)->with('error', 'The footer menu already has items.');
        }
        ActivityLog::log('menu.filled', 'Filled the footer menu with the standard links', $menu);

        return $this->backTo($menu)->with('success', 'The standard footer links are now in the menu, ready to change.');
    }

    /** "Nest under ___": move an item to the top level or under another item. */
    public function move(Request $request, MenuItem $item)
    {
        $request->validate(['parent_id' => $this->parentRules($item->menu, $item)]);
        $parentId = $request->filled('parent_id') ? $request->integer('parent_id') : null;

        if ($parentId !== $item->parent_id) {
            $item->update([
                'parent_id' => $parentId,
                'sort_order' => (int) (MenuItem::where('menu_id', $item->menu_id)->where('parent_id', $parentId)->max('sort_order') ?? -1) + 1,
            ]);
        }

        return $this->backTo($item->menu)->with('success', $parentId
            ? "Moved \"{$item->displayLabel()}\" under \"{$item->parent->displayLabel()}\"."
            : "Moved \"{$item->displayLabel()}\" to the top level.");
    }

    public function destroy(MenuItem $item)
    {
        $label = $item->displayLabel();
        $children = $item->countBelow();
        $item->delete(); // the items below it go with it (FK cascade)

        ActivityLog::log('menu_item.deleted', "Removed \"{$label}\" from the {$this->nameOf($item->menu)}");

        return $this->backTo($item->menu)->with('success', "Removed \"{$label}\"" . ($children ? " and the {$children} item(s) below it." : '.'));
    }

    /**
     * Save a new order for one level: the top level (no parent_id) or the
     * items directly below one item. Same contract as section reordering, used by
     * resources/js/sortable-list.js.
     */
    public function reorder(Request $request)
    {
        $menu = $this->menu($request);

        $request->validate([
            'parent_id' => ['nullable', 'integer', TenantRule::exists('menu_items')->where('menu_id', $menu->id)],
            'order' => 'required|array',
            'order.*' => ['integer', 'distinct', TenantRule::exists('menu_items')],
        ]);

        $ids = $request->input('order');
        $parentId = $request->filled('parent_id') ? $request->integer('parent_id') : null;

        // All ids must be siblings in this menu, so a reorder can't re-parent
        // items or touch another level.
        if (MenuItem::where('menu_id', $menu->id)->where('parent_id', $parentId)->whereIn('id', $ids)->count() !== count($ids)) {
            abort(422, 'Those menu items are not all at the same level.');
        }

        foreach ($ids as $index => $id) {
            MenuItem::where('id', $id)->update(['sort_order' => $index]);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Menu order saved.');
    }

    /** Validate an item form; returns columns with only the chosen target set. */
    private function validated(Request $request, Menu $menu, ?MenuItem $item = null): array
    {
        $request->merge([
            'label' => trim((string) $request->input('label')) ?: null,
            'url' => trim((string) $request->input('url')) ?: null,
        ]);

        $type = $request->input('type');

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(MenuItem::TYPES))],
            'label' => [in_array($type, MenuItem::WITHOUT_TARGET, true) ? 'required' : 'nullable', 'string', 'max:100'],
            'page_id' => ['exclude_unless:type,page', 'required', 'integer', TenantRule::exists('pages')],
            'category_id' => ['exclude_unless:type,category', 'required', 'integer', TenantRule::exists('categories')],
            'show_subcategories' => ['exclude_unless:type,category', 'boolean'],
            'product_id' => ['exclude_unless:type,product', 'required', 'integer', TenantRule::exists('products')],
            'post_id' => ['exclude_unless:type,blog_post', 'required', 'integer', TenantRule::exists('posts')],
            'url' => ['exclude_unless:type,url', 'required', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],
            'parent_id' => $this->parentRules($menu, $item),
        ], [
            'label.required' => 'Give it a label.',
            'page_id.required' => 'Choose a page.',
            'category_id.required' => 'Choose a category.',
            'product_id.required' => 'Choose a product.',
            'post_id.required' => 'Choose a blog post.',
            'url.regex' => 'Enter a full web address (https://…), a path on your store starting with / (e.g. /cart), #anchor, mailto: or tel: link.',
        ]);

        return [
            'type' => $data['type'],
            'label' => $data['label'] ?? null,
            'page_id' => $data['page_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'show_subcategories' => (bool) ($data['show_subcategories'] ?? false),
            'product_id' => $data['product_id'] ?? null,
            'post_id' => $data['post_id'] ?? null,
            'url' => $data['url'] ?? null,
            'parent_id' => isset($data['parent_id']) ? (int) $data['parent_id'] : null,
        ];
    }

    /**
     * A parent must be an item of the same menu that is not the item itself or
     * below it, with room for the item and everything below it.
     */
    private function parentRules(Menu $menu, ?MenuItem $item): array
    {
        return ['nullable', 'integer', function ($attribute, $value, $fail) use ($menu, $item) {
            $tree = $menu->tree();
            if (! collect($this->parentChoices($tree))->contains('id', (int) $value)) {
                $fail('Choose an item of this menu that is above the last level.');
            } elseif ($item && ! collect(self::choicesFor($this->parentChoices($tree), self::find($tree, $item->id)))->contains('id', (int) $value)) {
                $fail((int) $value === $item->id ? 'An item can’t be nested under itself.'
                    : 'It doesn’t fit there: a menu has at most ' . Menu::MAX_DEPTH . ' levels, counting the items below this one.');
            }
        }];
    }

    /** @return list<array{id: int, level: int, path: list<int>, label: string}> items that others may go under, in menu order */
    private function parentChoices(iterable $items, array $path = [], string $prefix = ''): array
    {
        $choices = [];
        foreach ($items as $item) {
            $here = [...$path, $item->id];
            if (count($here) >= Menu::MAX_DEPTH) {
                continue;
            }
            $label = $prefix . $item->displayLabel();
            $choices[] = ['id' => $item->id, 'level' => count($here), 'path' => $here, 'label' => $label];
            array_push($choices, ...$this->parentChoices($item->children, $here, $label . ' › '));
        }

        return $choices;
    }

    /** The choices that $item (from Menu::tree()) fits under with everything below it. */
    public static function choicesFor(array $choices, MenuItem $item): array
    {
        return array_values(array_filter($choices, fn ($choice) => ! in_array($item->id, $choice['path'], true)
            && $choice['level'] + $item->height() <= Menu::MAX_DEPTH));
    }

    private static function find(iterable $items, int $id): ?MenuItem
    {
        foreach ($items as $item) {
            if ($found = $item->id === $id ? $item : self::find($item->children, $id)) {
                return $found;
            }
        }

        return null;
    }

    /** The menu a form or a reorder is about; the header menu when it doesn't say. */
    private function menu(Request $request): Menu
    {
        $request->validate(['menu' => ['nullable', Rule::in(array_keys(Menu::LOCATIONS))]]);

        return Menu::forLocation($request->input('menu') ?: Menu::LOCATION_HEADER);
    }

    private function nameOf(Menu $menu): string
    {
        return lcfirst(Menu::LOCATIONS[$menu->location] ?? $menu->name);
    }

    private function backTo(Menu $menu)
    {
        return redirect()->route('client.navigation.index', $menu->location === Menu::LOCATION_HEADER ? [] : ['menu' => $menu->location]);
    }

    private function formData(Menu $menu, ?MenuItem $except = null): array
    {
        $tree = $menu->tree();
        $choices = $this->parentChoices($tree);

        return [
            'items' => $tree,
            'pages' => Page::orderBy('title')->get(['id', 'title', 'slug', 'status']),
            'categories' => Category::with('parent:id,name')->orderBy('name')->withCount('children')->get(),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'status']),
            'posts' => Post::orderByDesc('published_at')->orderByDesc('id')->get(['id', 'title', 'slug', 'status']),
            'parents' => $except ? self::choicesFor($choices, self::find($tree, $except->id)) : $choices,
        ];
    }
}
