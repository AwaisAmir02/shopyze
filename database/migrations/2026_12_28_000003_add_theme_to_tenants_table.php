<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The store's theme, a key of config/themes.php. Every existing store gets
 * Classic, which looks exactly as before. theme_settings keeps the colors the
 * store had in its other themes, to restore them when it switches back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('theme')->default('classic')->after('text_color');
            $table->json('theme_settings')->nullable()->after('theme');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['theme', 'theme_settings']);
        });
    }
};
