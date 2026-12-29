<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_type', 20)->default('physical')->after('slug');
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('product_type');
        });

        // Opening hours are times on the clock of the store, so it needs to have one.
        Schema::table('tenants', fn (Blueprint $table) => $table->string('timezone', 64)->nullable()->after('currencies'));

        // Who does which service.
        Schema::create('product_staff', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('client_user_id')->constrained('client_users')->onDelete('cascade');
            $table->primary(['product_id', 'client_user_id']);
        });

        Schema::create('staff_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('client_user_id')->constrained('client_users')->onDelete('cascade');
            $table->unsignedTinyInteger('weekday'); // 1 Monday … 7 Sunday
            $table->time('starts_at');
            $table->time('ends_at');
        });

        Schema::create('staff_time_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('client_user_id')->constrained('client_users')->onDelete('cascade');
            $table->date('from_date');
            $table->date('to_date');
        });

        // One appointment of an order. It is cancelled by cancelling the order.
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('order_id')->unique()->constrained('orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('client_user_id')->nullable()->constrained('client_users')->nullOnDelete();
            $table->string('staff_name'); // stays when the person leaves
            $table->dateTime('starts_at'); // UTC
            $table->dateTime('ends_at');
            $table->timestamps();
            $table->index(['client_user_id', 'starts_at']);
            $table->index(['tenant_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('staff_time_off');
        Schema::dropIfExists('staff_hours');
        Schema::dropIfExists('product_staff');
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('timezone'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['product_type', 'duration_minutes']));
    }
};
