<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 50,000 characters can take more bytes than TEXT holds.
        Schema::table('tenants', fn (Blueprint $table) => $table->mediumText('custom_css')->nullable());
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('custom_css'));
    }
};
