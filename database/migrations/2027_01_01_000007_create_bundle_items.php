<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained('products')->cascadeOnDelete();
            // Null when it was deleted: the bundle can't be sold until another is chosen.
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->unsignedInteger('qty');
        });
        // What was in the bundle when it was ordered; null for any other product.
        Schema::table('order_items', fn (Blueprint $table) => $table->json('components')->nullable());
    }

    public function down(): void
    {
        DB::table('products')->where('product_type', 'bundle')->update(['product_type' => 'physical', 'status' => 'inactive']);
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('components'));
        Schema::dropIfExists('bundle_items');
    }
};
