<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A variant's value is plain text ("Large") or a color (a #rrggbb hex shown
 * as a swatch). Every existing variant becomes "text", so it looks and works
 * exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('option_type', 10)->default('text')->after('value');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('option_type');
        });
    }
};
