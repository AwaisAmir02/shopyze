<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Whether the first reminder of an abandoned checkout goes out by itself.
        Schema::table('tenants', fn (Blueprint $table) => $table->boolean('auto_checkout_reminder')->default(false)->after('newsletter_enabled'));
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('auto_checkout_reminder'));
    }
};
