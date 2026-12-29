<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The other currencies shoppers can see prices in: {"PKR": {"rate": 278.5, "round": 1}, ...}
        Schema::table('tenants', fn (Blueprint $table) => $table->json('currencies')->nullable()->after('currency_code'));
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('currencies'));
    }
};
