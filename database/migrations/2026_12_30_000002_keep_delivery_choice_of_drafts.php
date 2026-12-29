<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saving the delivery options replaces their rows, and with the foreign key
 * that quietly turned a draft to be delivered into one to be collected. The
 * draft now keeps the old number, so the form can ask again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draft_orders', fn (Blueprint $table) => $table->dropForeign(['shipping_method_id']));
    }

    public function down(): void
    {
        DB::table('draft_orders')->whereNotIn('shipping_method_id', DB::table('shipping_methods')->select('id'))->update(['shipping_method_id' => null]);
        Schema::table('draft_orders', fn (Blueprint $table) => $table->foreign('shipping_method_id')->references('id')->on('shipping_methods')->nullOnDelete());
    }
};
