<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Apart from orders until they become one: a draft takes no stock and is in no report.
        Schema::create('draft_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name');
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->string('address', 1000)->nullable();
            $table->char('country_code', 2);
            $table->json('cart'); // like the bag of a shopper (App\Services\Checkout\Bag), with the agreed prices
            $table->decimal('discount', 12, 2)->default(0);
            $table->foreignId('shipping_method_id')->nullable()->constrained('shipping_methods')->nullOnDelete();
            $table->decimal('total', 12, 2);
            $table->char('currency_code', 3);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('source', 20)->default('online')->after('order_number');
            // Money given back in cash, and credit put back on the gift card.
            $table->decimal('refunded_amount', 10, 2)->default(0)->after('gift_card_returned_at');
            $table->decimal('gift_card_refunded', 10, 2)->default(0)->after('refunded_amount');
        });

        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->string('status', 20)->default('requested');
            $table->string('requested_by', 20); // customer or staff
            $table->json('items'); // [{order_item_id, qty}, ...]
            $table->string('reason', 1000);
            $table->string('note', 1000)->nullable(); // the store's answer, sent to the customer
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->boolean('restocked')->default(false);
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_returns');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['source', 'refunded_amount', 'gift_card_refunded']));
        Schema::dropIfExists('draft_orders');
    }
};
