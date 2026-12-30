<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Where its goods were taken from. Null for older orders: the default location, as before.
            $table->foreignId('location_id')->nullable()->after('source')->constrained('locations')->nullOnDelete();
            $table->foreignId('coupon_id')->nullable()->after('coupon_code')->constrained('coupons')->nullOnDelete();
            // Set while a cancelled order's coupon can be used again. Orders cancelled before now didn't give theirs back, so they stay null.
            $table->timestamp('coupon_returned_at')->nullable()->after('coupon_id');
        });
        DB::table('orders')->whereNotNull('coupon_code')->update([
            'coupon_id' => DB::raw('(SELECT MIN(c.id) FROM coupons c WHERE c.tenant_id = orders.tenant_id AND c.code = orders.coupon_code)'),
            'updated_at' => DB::raw('updated_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn('coupon_returned_at');
        });
    }
};
