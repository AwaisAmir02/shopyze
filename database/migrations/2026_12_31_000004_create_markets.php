<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('markets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name');
            $table->json('countries');
            $table->string('currency_code', 3);
            // [{name, cost, estimated_days}], the costs in the market's currency.
            $table->json('delivery');
            $table->timestamps();
        });

        // For orders in another currency than the store's: what it was then, and how many of the order's make one of it.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('base_currency', 3)->nullable()->after('currency_code');
            $table->decimal('exchange_rate', 16, 6)->nullable()->after('base_currency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('markets');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['base_currency', 'exchange_rate']));
    }
};
