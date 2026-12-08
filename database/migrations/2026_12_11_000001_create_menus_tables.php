<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Owner-curated storefront navigation. A store has one menu per location
 * (only "header" exists today); a menu has ordered items, each optionally
 * nested one level under a top-level item (a dropdown).
 *
 * An item targets a page, category or product by id (so renaming a page's
 * slug or a category doesn't break the link) or a raw URL. When the target
 * is deleted, the id becomes NULL and the storefront skips the item; the
 * builder flags it so the owner can fix or remove it. Existing stores'
 * menus are created by `php artisan nav:seed-defaults` (see DEPLOYMENT.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('location', 30);
            $table->string('name');
            $table->timestamps();

            $table->unique(['tenant_id', 'location']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('label', 100)->nullable();
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('url', 2048)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['menu_id', 'parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
    }
};
