<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional per-section look (colors, spacing, alignment) set in the page
 * builder. Null, as on every existing row, means the section's own default look.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('storefront_sections', function (Blueprint $table) {
            $table->json('style')->nullable()->after('config');
        });
    }

    public function down(): void
    {
        Schema::table('storefront_sections', function (Blueprint $table) {
            $table->dropColumn('style');
        });
    }
};
