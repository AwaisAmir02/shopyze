<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A store's currency (App\Support\Currency), and the currency each order
     * was placed in, so changing the store's currency later doesn't relabel
     * past orders. Existing stores and orders get USD: that is what the
     * storefront showed ("$") until now, so nothing changes until an owner
     * picks another currency.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('USD')->after('name');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('currency_code', 3)->nullable()->after('total');
        });

        DB::table('orders')->whereNull('currency_code')->update(['currency_code' => 'USD']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('currency_code');
        });
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('currency_code');
        });
    }
};
