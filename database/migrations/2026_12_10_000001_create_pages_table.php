<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Merchant-editable CMS pages. A page's body is an ordered list of
 * storefront_sections rows with its page_id; rows with page_id NULL are the
 * homepage, as before. Default pages for existing stores are created by
 * `php artisan pages:seed-defaults` (see DEPLOYMENT.md), not here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug', 100);
            $table->string('status', 20)->default('draft');
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
        });

        Schema::table('storefront_sections', function (Blueprint $table) {
            $table->foreignId('page_id')->nullable()->after('tenant_id')->constrained('pages')->cascadeOnDelete();
            $table->index(['tenant_id', 'page_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('storefront_sections', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'page_id', 'sort_order']);
            $table->dropConstrainedForeignId('page_id');
        });

        Schema::dropIfExists('pages');
    }
};
