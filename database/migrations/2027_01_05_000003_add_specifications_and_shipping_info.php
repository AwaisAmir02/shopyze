<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Both stay empty until the store writes something: then a product's page has a tab for it. */
    public function up(): void
    {
        // [{"name": "Voltage", "value": "12 V"}, …]
        Schema::table('products', fn (Blueprint $table) => $table->json('specifications')->nullable()->after('description'));
        Schema::table('tenants', fn (Blueprint $table) => $table->text('shipping_info')->nullable()->after('return_days'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('specifications'));
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('shipping_info'));
    }
};
