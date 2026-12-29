<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Sections of the store's header and footer ("header", "footer"); null = in a page, as before. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('storefront_sections', fn (Blueprint $table) => $table->string('region', 10)->nullable()->after('page_id'));
    }

    public function down(): void
    {
        // Without the column these rows would turn up on the homepage.
        DB::table('storefront_sections')->whereNotNull('region')->delete();
        Schema::table('storefront_sections', fn (Blueprint $table) => $table->dropColumn('region'));
    }
};
