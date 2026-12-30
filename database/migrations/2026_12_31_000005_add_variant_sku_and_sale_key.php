<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // So that a scanner can tell the sizes of a product apart.
        Schema::table('product_variants', fn (Blueprint $table) => $table->string('sku')->nullable()->index()->after('value'));

        // What the browser calls a sale over the counter: it can be sent twice when the connection drops, and is written down once.
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('sale_key')->nullable()->after('source');
            $table->unique(['tenant_id', 'sale_key']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // MySQL uses the unique index for the foreign key of tenant_id once it is there.
            $table->index('tenant_id');
            $table->dropUnique(['tenant_id', 'sale_key']);
            $table->dropColumn('sale_key');
        });
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('sku'));
    }
};
