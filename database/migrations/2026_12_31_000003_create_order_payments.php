<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The store's own keys at the payment gateway, encrypted.
        Schema::table('tenants', fn (Blueprint $table) => $table->text('payment_keys')->nullable()->after('timezone'));

        // Every try to pay an order online.
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->string('reference')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->string('status', 20)->default('pending');
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->string('problem', 500)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payments');
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('payment_keys'));
    }
};
