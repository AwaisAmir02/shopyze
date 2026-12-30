<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Months after which shoppers are reminded to order it again; null for ordinary products.
        Schema::table('products', fn (Blueprint $table) => $table->unsignedTinyInteger('repeat_months')->nullable()->after('duration_minutes'));

        Schema::create('product_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->onDelete('cascade');
            $table->foreignId('last_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedTinyInteger('repeat_months');
            $table->date('next_on');
            // Since the last order.
            $table->unsignedTinyInteger('reminders')->default(0);
            $table->date('reminded_on')->nullable();
            $table->string('token', 48)->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['next_on', 'cancelled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_subscriptions');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('repeat_months'));
    }
};
