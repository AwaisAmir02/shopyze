<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Several stores of one owner (App\Models\Organization), those after the first at a discount. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('owner_name');
            $table->string('owner_email');
            $table->foreignId('primary_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('tenants', fn (Blueprint $table) => $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete());
        Schema::table('plans', fn (Blueprint $table) => $table->boolean('allows_extra_stores')->default(false)->after('custom_domain_allowed'));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->unsignedTinyInteger('discount_percent')->default(0)->after('is_trial'));

        DB::table('plans')->where('name', 'like', '%enterprise%')->update(['allows_extra_stores' => true]);
        DB::table('platform_settings')->insert(['key' => 'extra_store_discount', 'value' => '20', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('platform_settings')->where('key', 'extra_store_discount')->delete();
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('discount_percent'));
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('allows_extra_stores'));
        Schema::table('tenants', fn (Blueprint $table) => $table->dropConstrainedForeignId('organization_id'));
        Schema::dropIfExists('organizations');
    }
};
