<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** return_days stays empty: only the store itself can promise it. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // One of the two: a YouTube or Vimeo link, or a file in the store's uploads.
            $table->string('video_url', 500)->nullable()->after('description');
            $table->string('video_path')->nullable()->after('video_url');
        });
        Schema::table('tenants', fn (Blueprint $table) => $table->unsignedSmallInteger('return_days')->nullable());
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['video_url', 'video_path']));
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('return_days'));
    }
};
