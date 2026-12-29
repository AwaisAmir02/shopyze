<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One table of prices and one of purchases for everything stores can buy,
 * instead of tables for themes alone. Listings and purchases keep their ids:
 * activity logs and payment return addresses refer to them.
 */
return new class extends Migration
{
    private const LISTING = ['id', 'price', 'currency', 'is_for_sale', 'created_at', 'updated_at'];

    private const PURCHASE = [
        'id', 'tenant_id', 'tenant_slug', 'price_paid', 'currency', 'status',
        'gateway', 'gateway_reference', 'created_at', 'updated_at',
    ];

    public function up(): void
    {
        Schema::create('product_listings', function (Blueprint $table) {
            $table->id();
            $table->string('product_type', 20); // App\Services\Sales\ProductType
            $table->string('product_key');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('PKR');
            $table->boolean('is_for_sale')->default(false);
            $table->timestamps();

            $table->unique(['product_type', 'product_key']);
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            // A payment stays on record when its store is deleted; the slug says whose it was.
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tenant_slug');
            $table->string('product_type', 20);
            $table->string('product_key');
            $table->decimal('price_paid', 10, 2);
            $table->string('currency', 3);
            $table->string('status')->default('pending'); // App\Services\Payments\PaymentStatus
            $table->string('gateway');
            $table->string('gateway_reference')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'product_type', 'product_key', 'status']);
            $table->unique(['gateway', 'gateway_reference']);
        });

        $this->copyFromThemes('theme_listings', 'product_listings', self::LISTING);
        $this->copyFromThemes('theme_purchases', 'purchases', self::PURCHASE);

        Schema::drop('theme_purchases');
        Schema::drop('theme_listings');
    }

    public function down(): void
    {
        // The old tables have no place for these, and a payment must not get lost.
        if (DB::table('purchases')->where('product_type', '!=', 'theme')->exists()) {
            throw new RuntimeException('Something other than themes was bought, which the theme tables cannot hold.');
        }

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
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tenant_slug');
            $table->string('theme_key');
            $table->decimal('price_paid', 10, 2);
            $table->string('currency', 3);
            $table->string('status')->default('pending');
            $table->string('gateway');
            $table->string('gateway_reference')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'theme_key', 'status']);
            $table->unique(['gateway', 'gateway_reference']);
        });

        $this->copyToThemes('product_listings', 'theme_listings', self::LISTING);
        $this->copyToThemes('purchases', 'theme_purchases', self::PURCHASE);

        Schema::drop('purchases');
        Schema::drop('product_listings');
    }

    private function copyFromThemes(string $from, string $to, array $columns): void
    {
        DB::table($to)->insertUsing(
            [...$columns, 'product_key', 'product_type'],
            DB::table($from)->select([...$columns, 'theme_key'])->selectRaw("'theme'"),
        );
    }

    private function copyToThemes(string $from, string $to, array $columns): void
    {
        DB::table($to)->insertUsing(
            [...$columns, 'theme_key'],
            DB::table($from)->where('product_type', 'theme')->select([...$columns, 'product_key']),
        );
    }
};
