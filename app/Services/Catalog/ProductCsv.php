<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Media\MediaLibrary;
use App\Support\Csv;
use App\Support\RichText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Products as a CSV file and back. One row per product, found again by its
 * SKU; every further option (variant) has a row of its own with the same SKU.
 * An import is checked as a whole first: with one mistake nothing is saved.
 * Descriptions go out as plain text, and come in as that or as HTML.
 */
class ProductCsv
{
    public const COLUMNS = [
        'sku' => 'SKU', 'name' => 'Name', 'slug' => 'URL', 'category' => 'Category', 'status' => 'Status', 'price' => 'Price',
        'compare_at_price' => 'Compare-at price', 'stock_qty' => 'Stock', 'is_featured' => 'Featured', 'tags' => 'Tags',
        'short_description' => 'Short description', 'description' => 'Description', 'images' => 'Images', 'option_name' => 'Option name', 'option_value' => 'Option value',
        'option_price' => 'Option price difference', 'option_stock' => 'Option stock',
    ];

    public const MAX_ROWS = 2000;
    private const MAX_ERRORS = 20;
    private const MAX_IMAGES = 20;

    /** What an empty cell clears; any other empty cell changes nothing. */
    private const CLEARABLE = ['compare_at_price', 'tags', 'short_description', 'description'];

    /** @var array<int, string> */
    private array $errors = [];

    /** @var array<string, int> category label in lower case => id (0 when several have that name) */
    private array $categories = [];

    /** @param iterable<Product> $products with category.parent, images and variants */
    public function rows(iterable $products): \Generator
    {
        foreach ($products as $product) {
            $row = [
                $product->sku, $product->name, $product->slug, $this->categoryLabel($product->category), $product->status, $product->price,
                $product->compare_at_price, $product->stock_qty, $product->is_featured ? 'yes' : 'no', $product->tags,
                RichText::toLines($product->short_description), RichText::toLines($product->description), $product->images->pluck('path')->join("\n"),
            ];
            $options = $product->variants->map(fn ($v) => [$v->name, $v->value, $v->price_adjustment, $v->stock_qty])->all() ?: [['', '', '', '']];
            foreach ($options as $i => $option) {
                yield [...($i === 0 ? $row : [$product->sku, ...array_fill(0, count($row) - 1, '')]), ...$option];
            }
        }
    }

    /**
     * @return array{added: int, updated: int}
     *
     * @throws ValidationException with a line for each mistake
     */
    public function import(string $path, bool $createCategories, int $maxProducts): array
    {
        $this->errors = [];
        $groups = $this->read($path);
        $this->stopOnErrors();

        return DB::transaction(function () use ($groups, $createCategories, $maxProducts) {
            $this->loadCategories();
            $existing = Product::with('variants')->whereIn('sku', array_column($groups, 'sku'))->get()->keyBy(fn ($p) => mb_strtolower($p->sku));
            $new = count($groups) - $existing->count();
            $count = Product::count();
            if ($new > 0 && $count + $new > $maxProducts) {
                $this->errors[] = "Your plan allows {$maxProducts} products. The store has {$count} and this file would add {$new}.";
            }

            $slugs = [];
            foreach ($groups as $key => &$group) {
                $this->check($group, $existing->get($key), $createCategories, $slugs);
            }
            unset($group);
            $this->stopOnErrors();

            foreach ($groups as $key => $group) {
                $this->save($group, $existing->get($key));
            }

            return ['added' => $new, 'updated' => $existing->count()];
        });
    }

    /** @return array<string, array{row: int, sku: string, data: array<string, string>, options: array}> by SKU in lower case */
    private function read(string $path): array
    {
        $rows = Csv::rows($path);
        $names = array_flip(array_map(mb_strtolower(...), self::COLUMNS));
        $columns = array_map(fn ($title) => $names[mb_strtolower(trim($title))] ?? null, $rows->current() ?? []);
        if (! in_array('sku', $columns, true)) {
            $this->errors[] = 'The first row must hold the column names, and one of them must be SKU.';

            return [];
        }
        $known = array_filter($columns);
        if (count($known) !== count(array_unique($known))) {
            $this->errors[] = 'Two columns have the same name.';

            return [];
        }

        $groups = [];
        for ($rows->next(); $rows->valid(); $rows->next()) {
            [$row, $cells] = [$rows->key(), $rows->current()];
            if (trim(implode('', $cells)) === '') {
                continue;
            }
            if ($row > self::MAX_ROWS + 1) {
                $this->errors[] = 'The file has more than ' . number_format(self::MAX_ROWS) . ' rows. Split it into smaller files.';
                break;
            }
            $data = [];
            foreach ($known as $i => $column) {
                $data[$column] = Csv::plain(trim($cells[$i] ?? ''));
            }
            $this->addRow($groups, $data, $row);
        }
        if (! $groups && ! $this->errors) {
            $this->errors[] = 'The file has no products.';
        }

        return $groups;
    }

    private function addRow(array &$groups, array $data, int $row): void
    {
        $sku = $data['sku'];
        if ($sku === '') {
            $this->errors[] = "Row {$row}: the SKU is missing.";

            return;
        }
        $option = [];
        foreach (['name', 'value', 'price', 'stock'] as $field) {
            $option[$field] = $data["option_{$field}"] ?? '';
        }
        $hasOption = implode('', $option) !== '';
        $key = mb_strtolower($sku);

        if (! isset($groups[$key])) {
            $groups[$key] = ['row' => $row, 'sku' => $sku, 'data' => $data, 'options' => []];
        } elseif (! $hasOption || (($data['name'] ?? '') !== '' && $data['name'] !== ($groups[$key]['data']['name'] ?? ''))) {
            $this->errors[] = "Row {$row}: the SKU {$sku} is already used in row {$groups[$key]['row']}.";

            return;
        }
        if ($hasOption) {
            $groups[$key]['options'][] = $option + ['row' => $row];
        }
    }

    /** Checks one product and turns its cells into what save() needs. */
    private function check(array &$group, ?Product $product, bool $createCategories, array &$slugs): void
    {
        $data = array_filter($group['data'], fn ($value, $column) => $value !== '' || ($product && in_array($column, self::CLEARABLE, true)), ARRAY_FILTER_USE_BOTH);
        foreach (['price', 'compare_at_price', 'stock_qty'] as $column) {
            if (isset($data[$column])) {
                $data[$column] = $this->number($data[$column]) ?: null;
            }
        }
        if (array_key_exists('price', $data) && $data['price'] === null) {
            $data['price'] = '0';
        }
        if (array_key_exists('stock_qty', $data) && $data['stock_qty'] === null) {
            $data['stock_qty'] = '0';
        }
        foreach (['slug', 'status', 'is_featured'] as $column) {
            if (isset($data[$column])) {
                $data[$column] = mb_strtolower($data[$column]);
            }
        }
        $images = isset($data['images']) ? array_values(array_unique(preg_split('/\s+/', $data['images'], -1, PREG_SPLIT_NO_EMPTY))) : null;

        $price = $data['price'] ?? $product?->price;
        $validator = Validator::make($data, [
            'sku' => 'max:255',
            'name' => [$product ? 'sometimes' : 'required', 'max:255'],
            'slug' => ['max:255', 'regex:/^' . Product::SLUG_PATTERN . '$/'],
            'price' => [$product ? 'sometimes' : 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'compare_at_price' => ['nullable', 'numeric', 'max:99999999.99', function ($attribute, $value, $fail) use ($price) {
                if (is_numeric($value) && is_numeric($price) && $value <= $price) {
                    $fail('The compare-at price must be higher than the price.');
                }
            }],
            'stock_qty' => 'integer|min:0|max:2000000000',
            'status' => 'in:active,inactive',
            'is_featured' => 'in:yes,no,1,0,true,false',
            'category' => $product ? '' : 'required',
            'tags' => Product::tagRules(),
            'short_description' => ['bail', 'max:20000', Product::shortDescriptionRule()],
            'description' => 'max:' . RichText::MAX_LENGTH,
        ], [
            'slug.regex' => 'The URL may only contain lowercase letters, numbers and single hyphens.',
            'status.in' => 'The status must be active or inactive.',
            'is_featured.in' => 'Featured must be yes or no.',
        ], ['slug' => 'URL', 'stock_qty' => 'stock', 'sku' => 'SKU']);
        foreach ($validator->errors()->all() as $message) {
            $this->errors[] = "Row {$group['row']}: {$message}";
        }

        if (isset($data['slug']) && $data['slug'] !== $product?->slug) {
            $taken = isset($slugs[$data['slug']]) || Product::where('slug', $data['slug'])->when($product, fn ($q) => $q->whereKeyNot($product->id))->exists();
            if ($taken) {
                $this->errors[] = "Row {$group['row']}: another product already uses the URL {$data['slug']}.";
            }
        }
        if (isset($data['slug'])) {
            $slugs[$data['slug']] = true;
        }

        if (count($images ?? []) > self::MAX_IMAGES) {
            $this->errors[] = "Row {$group['row']}: a product can have at most " . self::MAX_IMAGES . ' images.';
        }
        foreach ($images ?? [] as $image) {
            if (strlen($image) > 2048 || ! MediaLibrary::isAcceptableImageUrl($image)) {
                $this->errors[] = "Row {$group['row']}: images must come from your media library or be full https:// addresses.";
                break;
            }
        }

        if (isset($data['category'])) {
            $this->checkCategory($data['category'], $group['row'], $createCategories);
        }
        if ($group['options'] && $product && ! $product->isPhysical()) {
            $this->errors[] = "Row {$group['row']}: {$product->name} is a " . $product->product_type . ', and those have no options.';
        }
        foreach ($group['options'] as &$option) {
            $this->checkOption($option);
        }
        unset($option);

        $group['data'] = $data;
        $group['images'] = $images;
    }

    private function checkCategory(string $label, int $row, bool $create): void
    {
        $id = $this->categories[mb_strtolower($label)] ?? null;
        if ($id === 0) {
            $this->errors[] = "Row {$row}: several categories are called {$label}. Write it as Parent > {$label}.";
        } elseif ($id === null && ! $create) {
            $this->errors[] = "Row {$row}: there is no category {$label}.";
        } elseif ($id === null && (str_contains($label, '>') || mb_strlen($label) > 255)) {
            $this->errors[] = "Row {$row}: there is no category {$label}. Only a main category can be made from the file.";
        }
    }

    private function checkOption(array &$option): void
    {
        $option['price'] = $this->number($option['price']) ?: '0';
        $option['stock'] = $this->number($option['stock']) ?: '0';
        $validator = Validator::make($option, [
            'name' => 'required|max:255',
            'value' => 'required|max:255',
            'price' => 'numeric|between:-99999999.99,99999999.99',
            'stock' => 'integer|min:0|max:2000000000',
        ], [], ['name' => 'option name', 'value' => 'option value', 'price' => 'option price difference', 'stock' => 'option stock']);
        foreach ($validator->errors()->all() as $message) {
            $this->errors[] = "Row {$option['row']}: {$message}";
        }
    }

    private function save(array $group, ?Product $product): void
    {
        $data = $group['data'];
        $attributes = array_intersect_key($data, array_flip(['name', 'price', 'compare_at_price', 'stock_qty', 'status']));
        foreach (['short_description', 'description'] as $column) {
            if (array_key_exists($column, $data)) {
                // The file has them without their formatting: one that was not changed there keeps it.
                $isSame = $product && RichText::toLines($product->$column) === preg_replace('/\R/u', "\n", (string) $data[$column]);
                $attributes[$column] = $isSame ? $product->$column : (RichText::fromText($data[$column]) ?: null);
            }
        }
        if (array_key_exists('compare_at_price', $data)) {
            $attributes['compare_at_price'] = $data['compare_at_price'] ?: null;
        }
        if (array_key_exists('tags', $data)) {
            $attributes['tags'] = Product::cleanTags($data['tags']);
        }
        if (isset($data['is_featured'])) {
            $attributes['is_featured'] = in_array($data['is_featured'], ['yes', '1', 'true'], true);
        }
        if (isset($data['category'])) {
            $attributes['category_id'] = $this->categories[mb_strtolower($data['category'])] ??= Category::create(['name' => $data['category']])->id;
        }
        if (isset($data['slug'])) {
            $attributes['slug'] = $data['slug'];
        }

        if ($product) {
            $product->update($attributes);
        } else {
            $product = Product::create($attributes + ['sku' => $group['sku'], 'slug' => Product::uniqueSlug($data['name']), 'status' => 'inactive', 'stock_qty' => 0]);
        }

        if ($group['images']) {
            $product->images()->delete();
            foreach ($group['images'] as $i => $path) {
                $product->images()->create(['path' => $path, 'sort_order' => $i + 1]);
            }
        }
        foreach ($group['options'] as $option) {
            $this->saveOption($product, $option);
        }
    }

    /** Found by name and value, so that carts and orders keep pointing at it. Options not in the file stay. */
    private function saveOption(Product $product, array $option): void
    {
        $numbers = ['price_adjustment' => $option['price'], 'stock_qty' => $option['stock']];
        $same = fn ($a, $b) => mb_strtolower($a) === mb_strtolower($b);
        $variant = $product->variants->first(fn ($v) => $same($v->name, $option['name']) && $same($v->value, $option['value']));
        if ($variant) {
            $variant->update($numbers);

            return;
        }
        $isColor = preg_match('/^#[0-9a-f]{6}$/i', $option['value']);
        $product->variants->push($product->variants()->create($numbers + [
            'name' => $option['name'],
            'value' => $isColor ? strtolower($option['value']) : $option['value'],
            'option_type' => $isColor ? ProductVariant::TYPE_COLOR : ProductVariant::TYPE_TEXT,
        ]));
    }

    /** "1,250.00" as a spreadsheet may write it => "1250.00"; anything else as it is. */
    private function number(string $value): string
    {
        return preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $value) ? str_replace(',', '', $value) : $value;
    }

    private function categoryLabel(?Category $category): string
    {
        return $category ? ($category->parent ? $category->parent->name . ' > ' : '') . $category->name : '';
    }

    private function loadCategories(): void
    {
        $this->categories = [];
        $all = Category::with('parent:id,name')->get();
        foreach ($all as $category) {
            $name = mb_strtolower($category->name);
            $this->categories[$name] = isset($this->categories[$name]) ? 0 : $category->id;
        }
        // The full label wins; for a main category that is its name.
        foreach ($all->groupBy(fn ($c) => mb_strtolower($this->categoryLabel($c))) as $label => $same) {
            $this->categories[$label] = $same->count() === 1 ? $same->first()->id : 0;
        }
    }

    private function stopOnErrors(): void
    {
        if (! $this->errors) {
            return;
        }
        $more = count($this->errors) - self::MAX_ERRORS;

        throw ValidationException::withMessages(['file' => [
            ...array_slice($this->errors, 0, self::MAX_ERRORS),
            ...($more > 0 ? ["…and {$more} more."] : []),
        ]]);
    }
}
