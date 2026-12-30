<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The number of the company's own purchase order.
        Schema::table('orders', fn (Blueprint $table) => $table->string('po_number', 50)->nullable()->after('company_name'));
        // From how many of the product on this price counts.
        Schema::table('company_prices', function (Blueprint $table) {
            $table->unsignedInteger('min_qty')->default(1)->after('product_id');
            $table->unique(['company_id', 'product_id', 'min_qty']);
        });
        // The new one serves the foreign key on company_id now.
        Schema::table('company_prices', fn (Blueprint $table) => $table->dropUnique(['company_id', 'product_id']));
    }

    public function down(): void
    {
        DB::table('company_prices')->where('min_qty', '>', 1)->delete();
        Schema::table('company_prices', fn (Blueprint $table) => $table->unique(['company_id', 'product_id']));
        Schema::table('company_prices', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'product_id', 'min_qty']);
            $table->dropColumn('min_qty');
        });
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('po_number'));
    }
};
