<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Category URLs move from /?category=<id> to /category/<slug>. Every existing
 * category gets a slug from its name, unique within its store ("shoes",
 * "shoes-2"), the same way Category::uniqueSlug() makes them for new ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->after('name');
        });

        $taken = [];
        DB::table('categories')->select('id', 'tenant_id', 'name')->orderBy('id')->each(function ($category) use (&$taken) {
            $base = rtrim(Str::limit(Str::slug($category->name), 90, ''), '-') ?: 'category';
            $slug = $base;
            $n = 2;
            while (isset($taken[$category->tenant_id][$slug])) {
                $slug = $base . '-' . $n++;
            }
            $taken[$category->tenant_id][$slug] = true;

            DB::table('categories')->where('id', $category->id)->update(['slug' => $slug]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('slug', 100)->nullable(false)->change();
            $table->unique(['tenant_id', 'slug']);
        });
    }

    public function down(): void
    {
        // MySQL drops the tenant_id foreign key's own index once the
        // (tenant_id, slug) index can serve it; give it one back first.
        $tenantIndexed = collect(Schema::getIndexes('categories'))
            ->contains(fn ($index) => $index['name'] !== 'categories_tenant_id_slug_unique' && ($index['columns'][0] ?? null) === 'tenant_id');

        Schema::table('categories', function (Blueprint $table) use ($tenantIndexed) {
            if (! $tenantIndexed) {
                $table->index('tenant_id');
            }
            $table->dropUnique(['tenant_id', 'slug']);
            $table->dropColumn('slug');
        });
    }
};
