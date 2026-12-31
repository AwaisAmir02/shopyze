<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Off for the items there are: their dropdowns stay as the owner made them. */
    public function up(): void
    {
        Schema::table('menu_items', fn (Blueprint $table) => $table->boolean('show_subcategories')->default(false)->after('category_id'));
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $table) => $table->dropColumn('show_subcategories'));
    }
};
