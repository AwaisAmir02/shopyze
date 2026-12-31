<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** What products have as their description stays the long one. */
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->string('short_description', 300)->nullable()->after('name'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('short_description'));
    }
};
