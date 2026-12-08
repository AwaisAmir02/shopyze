<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use Illuminate\Validation\Rule;
use App\Models\Category;
use App\Services\Media\MediaLibrary;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    private const SLUG_MESSAGES = [
        'slug.regex' => 'The URL may only contain lowercase letters, numbers and single hyphens (e.g. summer-sale).',
        'slug.unique' => 'Another category already uses this URL.',
    ];

    /**
     * Display a listing of categories.
     */
    public function index()
    {
        $categories = Category::with('parent')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('client.categories.index', compact('categories'));
    }

    /**
     * Show form for creating a category.
     */
    public function create()
    {
        $parentCategories = Category::whereNull('parent_id')->get();
        return view('client.categories.create', compact('parentCategories'));
    }

    /**
     * Store category.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            ...$this->slugRules(),
            'parent_id' => ['nullable', TenantRule::exists('categories')],
            'nav_badge' => 'nullable|string|max:20',
            'image_path' => MediaLibrary::urlRules(),
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:320',
        ], self::SLUG_MESSAGES);

        Category::create([
            'name' => $request->name,
            // Blank: generated from the name when the category is created.
            'slug' => $request->slug,
            'parent_id' => $request->parent_id,
            'nav_badge' => $request->nav_badge,
            'image_path' => trim((string) $request->image_path) ?: null,
            'meta_title' => trim((string) $request->meta_title) ?: null,
            'meta_description' => trim((string) $request->meta_description) ?: null,
        ]);

        return redirect()->route('client.categories.index')->with('success', 'Category created successfully.');
    }

    /**
     * Show form for editing category.
     */
    public function edit(Category $category)
    {
        $parentCategories = Category::whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->get();
        return view('client.categories.edit', compact('category', 'parentCategories'));
    }

    /**
     * Update category.
     */
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            // 'different:id' compared against a request field that is never sent,
            // so a category could be made its own parent.
            'parent_id' => ['nullable', TenantRule::exists('categories'), Rule::notIn([$category->id])],
            ...$this->slugRules($category),
            'nav_badge' => 'nullable|string|max:20',
            'image_path' => MediaLibrary::urlRules(),
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:320',
        ], self::SLUG_MESSAGES);

        // Renaming keeps the URL; a blank URL field makes a new one from the name.
        $category->update([
            'name' => $request->name,
            'slug' => $request->slug ?? Category::uniqueSlug($request->name, $category->id),
            'parent_id' => $request->parent_id,
            'nav_badge' => $request->nav_badge,
            'image_path' => trim((string) $request->image_path) ?: null,
            'meta_title' => trim((string) $request->meta_title) ?: null,
            'meta_description' => trim((string) $request->meta_description) ?: null,
        ]);

        return redirect()->route('client.categories.index')->with('success', 'Category updated successfully.');
    }

    /**
     * The URL slug (/category/<slug>): optional, lowercase letters, numbers
     * and single hyphens, unique in the store. Same rules as a page's URL.
     */
    private function slugRules(?Category $category = null): array
    {
        $request = request();
        $request->merge(['slug' => strtolower(trim((string) $request->input('slug'))) ?: null]);

        return [
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^' . Category::SLUG_PATTERN . '$/',
                TenantRule::unique('categories', 'slug')->ignore($category?->id)],
        ];
    }

    /**
     * Delete category.
     */
    public function destroy(Category $category)
    {
        $this->authorizeClient('delete', $category);

        // Nullify parent of children
        Category::where('parent_id', $category->id)->update(['parent_id' => null]);

        $category->delete();

        return redirect()->route('client.categories.index')->with('success', 'Category deleted successfully.');
    }
}
