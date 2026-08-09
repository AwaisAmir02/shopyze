<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('owner_email');
            $table->string('banner_path')->nullable()->after('logo_path');
            $table->string('accent_color')->default('#4f46e5')->after('banner_path');
            $table->string('tagline')->nullable()->after('accent_color');
            $table->string('subheadline')->nullable()->after('tagline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'banner_path', 'accent_color', 'tagline', 'subheadline']);
        });
    }
};
