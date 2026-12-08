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
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The store owner's header menu builder. Items target a page, category or
 * product of this store (by id), or a custom link. Items are ordered and
 * nest one level deep. Nothing is added automatically: the owner curates
 * the menu.
 *
 * Every id that comes in (item, parent, page, category, product, post) is checked
 * against the current store: route model binding and TenantRule apply the
 * tenant scope, so another store's records are a 404 or a validation error.
 */
class NavigationController extends Controller
{
    public function index()
    {
        $menu = Menu::forLocation(Menu::LOCATION_HEADER);

        return view('client.navigation.index', $this->formData($menu) + [
            'menu' => $menu,
            'items' => $menu->tree(),
        ]);
    }

    public function store(Request $request)
    {
        $menu = Menu::forLocation(Menu::LOCATION_HEADER);
        $data = $this->validated($request, $menu);

        $data['sort_order'] = (int) (MenuItem::where('menu_id', $menu->id)->where('parent_id', $data['parent_id'])->max('sort_order') ?? -1) + 1;
        $item = MenuItem::create($data + ['menu_id' => $menu->id]);

        ActivityLog::log('menu_item.created', "Added \"{$item->displayLabel()}\" to the header menu", $item);

        return redirect()->route('client.navigation.index')->with('success', "Added \"{$item->displayLabel()}\" to the menu.");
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

        return redirect()->route('client.navigation.index')->with('success', 'Menu item saved.');
    }

    /** "Nest under ___": move an item to the top level or under another top-level item. */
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

        return redirect()->route('client.navigation.index')->with('success', $parentId
            ? "Moved \"{$item->displayLabel()}\" into the \"{$item->parent->displayLabel()}\" dropdown."
            : "Moved \"{$item->displayLabel()}\" to the top level.");
    }

    public function destroy(MenuItem $item)
    {
        $label = $item->displayLabel();
        $children = $item->children()->count();
        $item->delete(); // nested items go with it (FK cascade)

        ActivityLog::log('menu_item.deleted', "Removed \"{$label}\" from the header menu");

        return redirect()->route('client.navigation.index')->with('success', "Removed \"{$label}\"" . ($children ? " and its {$children} dropdown item(s)." : '.'));
    }

    /**
     * Save a new order for one level: the top level (no parent_id) or one
     * dropdown's children. Same contract as section reordering, used by
     * resources/js/sortable-list.js.
     */
    public function reorder(Request $request)
    {
        $menu = Menu::forLocation(Menu::LOCATION_HEADER);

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
            'label' => [$type === MenuItem::TYPE_URL ? 'required' : 'nullable', 'string', 'max:100'],
            'page_id' => ['exclude_unless:type,page', 'required', 'integer', TenantRule::exists('pages')],
            'category_id' => ['exclude_unless:type,category', 'required', 'integer', TenantRule::exists('categories')],
            'product_id' => ['exclude_unless:type,product', 'required', 'integer', TenantRule::exists('products')],
            'post_id' => ['exclude_unless:type,blog_post', 'required', 'integer', TenantRule::exists('posts')],
            'url' => ['exclude_unless:type,url', 'required', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],
            'parent_id' => $this->parentRules($menu, $item),
        ], [
            'label.required' => 'Give the custom link a label.',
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
            'product_id' => $data['product_id'] ?? null,
            'post_id' => $data['post_id'] ?? null,
            'url' => $data['url'] ?? null,
            'parent_id' => isset($data['parent_id']) ? (int) $data['parent_id'] : null,
        ];
    }

    /**
     * A parent must be a top-level item of this store's menu, not the item
     * itself. An item that has its own dropdown can't be nested (one level).
     */
    private function parentRules(Menu $menu, ?MenuItem $item): array
    {
        return [
            'nullable', 'integer',
            TenantRule::exists('menu_items')->where('menu_id', $menu->id)->whereNull('parent_id'),
            function ($attribute, $value, $fail) use ($item) {
                if (! $item || $value === null || $value === '') {
                    return;
                }
                if ((int) $value === $item->id) {
                    $fail('An item can’t be nested under itself.');
                } elseif ($item->children()->exists()) {
                    $fail('This item has its own dropdown, so it can’t be nested. Move its dropdown items out first.');
                }
            },
        ];
    }

    private function formData(Menu $menu, ?MenuItem $except = null): array
    {
        return [
            'pages' => Page::orderBy('title')->get(['id', 'title', 'slug', 'status']),
            'categories' => Category::with('parent:id,name')->orderBy('name')->get(['id', 'name', 'parent_id']),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'status']),
            'posts' => Post::orderByDesc('published_at')->orderByDesc('id')->get(['id', 'title', 'slug', 'status']),
            'parents' => MenuItem::where('menu_id', $menu->id)->whereNull('parent_id')
                ->when($except, fn ($q) => $q->whereKeyNot($except->id))
                ->with('page', 'category', 'product', 'post')->orderBy('sort_order')->get(),
        ];
    }
}
