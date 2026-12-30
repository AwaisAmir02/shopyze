<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // The storefront speaks this one; the second one has addresses of its own ("/ur/...").
            $table->string('language', 5)->default('en');
            $table->string('second_language', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['language', 'second_language']));
    }
};
