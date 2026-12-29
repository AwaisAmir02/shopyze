<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Self-signup starts a free trial. Its length is a platform setting the super
 * admin can change. Plans also get a rupee price, typed by the super admin
 * like the dollar one (null = not set yet, so not shown).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->string('value');
            $table->timestamps();
        });
        DB::table('platform_settings')->insert(['key' => 'trial_days', 'value' => '14', 'created_at' => now(), 'updated_at' => now()]);

        Schema::table('plans', function (Blueprint $table) {
            $table->decimal('price_pkr', 12, 2)->nullable()->after('price');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('is_trial')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('is_trial'));
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('price_pkr'));
        Schema::dropIfExists('platform_settings');
    }
};
