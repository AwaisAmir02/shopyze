<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Credit that a store gives away as a code, and what each order took from one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('code', 40);
            $table->char('currency_code', 3);
            $table->decimal('initial_balance', 10, 2);
            $table->decimal('remaining_balance', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->date('expires_at')->nullable(); // the last day it works
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('gift_card_id')->nullable()->after('total')->constrained('gift_cards')->nullOnDelete();
            $table->decimal('gift_card_amount', 10, 2)->default(0)->after('gift_card_id');
            // Set while a cancelled order's credit is back on the card.
            $table->timestamp('gift_card_returned_at')->nullable()->after('gift_card_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gift_card_id');
            $table->dropColumn(['gift_card_amount', 'gift_card_returned_at']);
        });
        Schema::dropIfExists('gift_cards');
    }
};
