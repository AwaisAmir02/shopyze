<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name');
            $table->string('address', 500)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('locations')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->onDelete('cascade');
            // A unique index lets null in as often as it likes, so it needs a number for "no variant".
            $table->unsignedBigInteger('variant_key')->virtualAs('ifnull(variant_id, 0)');
            $table->integer('qty')->default(0);
            $table->unique(['product_id', 'variant_key', 'location_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            // Names as they were: the record stays when a product, place or person goes.
            $table->string('item');
            $table->string('from_name');
            $table->string('to_name');
            $table->unsignedInteger('qty');
            $table->string('by_name');
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::statement("insert into locations (tenant_id, name, is_default, created_at, updated_at) select id, 'Main location', 1, now(), now() from tenants");
        DB::statement('insert into stock_levels (location_id, product_id, variant_id, qty)
            select l.id, p.id, null, p.stock_qty from products p join locations l on l.tenant_id = p.tenant_id');
        DB::statement('insert into stock_levels (location_id, product_id, variant_id, qty)
            select l.id, p.id, v.id, v.stock_qty from product_variants v join products p on p.id = v.product_id join locations l on l.tenant_id = p.tenant_id');

        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('stock_qty'));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('stock_qty'));
    }

    /** Goes back to one number for each product: what is at the default location. */
    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->integer('stock_qty')->default(0));
        Schema::table('product_variants', fn (Blueprint $table) => $table->integer('stock_qty')->default(0));
        DB::statement('update products p join stock_levels s on s.product_id = p.id and s.variant_id is null join locations l on l.id = s.location_id and l.is_default = 1 set p.stock_qty = s.qty');
        DB::statement('update product_variants v join stock_levels s on s.variant_id = v.id join locations l on l.id = s.location_id and l.is_default = 1 set v.stock_qty = s.qty');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('locations');
    }
};
