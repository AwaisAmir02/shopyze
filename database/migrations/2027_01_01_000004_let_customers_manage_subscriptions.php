<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Whether customers choose for themselves how often they order it (Product::REPEATS).
        Schema::table('products', fn (Blueprint $table) => $table->boolean('repeat_is_flexible')->default(false)->after('repeat_months'));
        // Set while the customer wants no reminders for now.
        Schema::table('product_subscriptions', fn (Blueprint $table) => $table->timestamp('paused_at')->nullable()->after('token'));
    }

    public function down(): void
    {
        Schema::table('product_subscriptions', fn (Blueprint $table) => $table->dropColumn('paused_at'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('repeat_is_flexible'));
    }
};
