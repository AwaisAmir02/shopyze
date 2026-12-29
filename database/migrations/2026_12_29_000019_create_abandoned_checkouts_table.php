<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bags of shoppers who gave their email at checkout and have not ordered (App\Services\Checkout\AbandonedCheckouts). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abandoned_checkouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('token', 64)->unique(); // the link back to the bag
            $table->string('email');
            $table->json('cart');
            $table->decimal('value', 12, 2);
            $table->char('currency_code', 3);
            $table->timestamp('last_active_at');
            $table->unsignedTinyInteger('reminders')->default(0);
            $table->timestamp('reminded_at')->nullable();
            // Ordered after a reminder; without one the row is deleted.
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('recovered_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'last_active_at']);
            $table->index(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abandoned_checkouts');
    }
};
