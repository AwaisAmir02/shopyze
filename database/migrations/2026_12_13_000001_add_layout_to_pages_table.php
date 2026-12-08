<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Page width: "standard" (the narrow reading column) or "full" (homepage width). */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('layout', 20)->default('standard')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('layout');
        });
    }
};
