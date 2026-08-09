<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aligns coupons/shipping_methods/tax_settings/orders columns with the names
 * every controller and Blade view already reads/writes (checkout, coupon
 * admin, shipping/tax settings admin, order admin) but the original
 * create_saas_tables migration named differently. Existing rows are
 * preserved and backfilled so nothing that already has data breaks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->renameColumn('type', 'discount_type');
            $table->renameColumn('expires_at', 'ends_at');
        });
        Schema::table('coupons', function (Blueprint $table) {
            $table->timestamp('starts_at')->nullable()->after('discount_type');
        });
        DB::table('coupons')->whereNull('starts_at')->update([
            'starts_at' => DB::raw('created_at'),
        ]);

        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->renameColumn('rate', 'cost');
        });
        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->string('estimated_days')->nullable()->after('cost');
        });
        DB::table('shipping_methods')->whereNull('estimated_days')->update([
            'estimated_days' => '3-5 days',
        ]);

        Schema::table('tax_settings', function (Blueprint $table) {
            $table->renameColumn('rate', 'rate_percentage');
            $table->string('name')->nullable()->change();
        });
        Schema::table('tax_settings', function (Blueprint $table) {
            $table->string('country_code', 2)->nullable()->after('name');
            $table->boolean('is_active')->default(true)->after('rate_percentage');
        });
        DB::table('tax_settings')->whereNull('country_code')->update([
            'country_code' => 'US',
        ]);

        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('discount', 'coupon_discount');
            $table->renameColumn('shipping_fee', 'shipping_cost');
            $table->renameColumn('tax', 'tax_cost');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_method')->nullable()->after('order_number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('shipping_method');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('coupon_discount', 'discount');
            $table->renameColumn('shipping_cost', 'shipping_fee');
            $table->renameColumn('tax_cost', 'tax');
        });

        Schema::table('tax_settings', function (Blueprint $table) {
            $table->dropColumn(['country_code', 'is_active']);
        });
        Schema::table('tax_settings', function (Blueprint $table) {
            $table->renameColumn('rate_percentage', 'rate');
            $table->string('name')->nullable(false)->change();
        });

        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->dropColumn('estimated_days');
        });
        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->renameColumn('cost', 'rate');
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('starts_at');
        });
        Schema::table('coupons', function (Blueprint $table) {
            $table->renameColumn('discount_type', 'type');
            $table->renameColumn('ends_at', 'expires_at');
        });
    }
};
