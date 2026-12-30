<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set while a cancelled order's goods are back in stock. Orders cancelled before now didn't give theirs back, so they stay null.
        Schema::table('orders', fn (Blueprint $table) => $table->timestamp('stock_returned_at')->nullable()->after('gift_card_returned_at'));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('stock_returned_at'));
    }
};
