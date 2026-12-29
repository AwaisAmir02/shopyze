<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Free delivery, "buy 2, get 1", a minimum order, and coupons for some categories or products only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->decimal('min_purchase_amount', 10, 2)->nullable()->after('value');
            $table->unsignedSmallInteger('buy_qty')->nullable()->after('min_purchase_amount');
            $table->unsignedSmallInteger('get_qty')->nullable()->after('buy_qty');
            // Lists of ids; null in both means the whole store.
            $table->json('category_ids')->nullable()->after('get_qty');
            $table->json('product_ids')->nullable()->after('category_ids');
        });
        // A timestamp column ends in 2038: a coupon "for ever" was an error page.
        Schema::table('coupons', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable()->change();
            $table->dateTime('ends_at')->nullable()->change();
        });
        Schema::table('orders', fn (Blueprint $table) => $table->string('coupon_code', 50)->nullable()->after('coupon_discount'));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('coupon_code'));
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn(['min_purchase_amount', 'buy_qty', 'get_qty', 'category_ids', 'product_ids']));
    }
};
