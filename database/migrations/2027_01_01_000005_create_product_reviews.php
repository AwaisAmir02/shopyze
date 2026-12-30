<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('name', 60); // as shoppers see it
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->unique(['product_id', 'customer_id']);
            $table->index(['tenant_id', 'status']);
        });
        // Of the approved ones, so that lists of products needn't count.
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('rating_avg', 3, 2)->nullable()->after('is_featured');
            $table->unsignedInteger('rating_count')->default(0)->after('rating_avg');
        });
        Schema::table('tenants', function (Blueprint $table) {
            // Days after an order was completed; null while customers aren't asked.
            $table->unsignedSmallInteger('review_request_days')->nullable()->after('auto_checkout_reminder');
            $table->boolean('auto_approve_reviews')->default(false)->after('review_request_days');
        });
        Schema::table('orders', fn (Blueprint $table) => $table->timestamp('review_asked_at')->nullable()->after('status_since'));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('review_asked_at'));
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['review_request_days', 'auto_approve_reviews']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['rating_avg', 'rating_count']));
        Schema::dropIfExists('product_reviews');
    }
};
