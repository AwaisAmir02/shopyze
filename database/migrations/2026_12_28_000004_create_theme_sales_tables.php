<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Selling themes (keys of config/themes.php). A theme without a listing is
 * free, so nothing changes for any store until the super admin lists one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_listings', function (Blueprint $table) {
            $table->id();
            $table->string('theme_key')->unique();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('PKR');
            $table->boolean('is_for_sale')->default(false);
            $table->timestamps();
        });

        Schema::create('theme_purchases', function (Blueprint $table) {
            $table->id();
            // A payment stays on record when its store is deleted; the slug says whose it was.
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tenant_slug');
            $table->string('theme_key');
            $table->decimal('price_paid', 10, 2);
            $table->string('currency', 3);
            $table->string('status')->default('pending'); // App\Services\Payments\PaymentStatus
            $table->string('gateway');
            $table->string('gateway_reference')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'theme_key', 'status']);
            $table->unique(['gateway', 'gateway_reference']);
        });

        // Every event a gateway sends; the unique id makes a repeated one harmless.
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway');
            $table->string('event_id')->unique();
            $table->string('type');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('theme_purchases');
        Schema::dropIfExists('theme_listings');
    }
};
