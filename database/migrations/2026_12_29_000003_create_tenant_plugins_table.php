<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The plugins each store has used. No row means the plugin is off, so every
 * store starts with all of them off and there is nothing to backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_plugins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('plugin_key', 50);
            $table->boolean('is_enabled')->default(false);
            // Kept while the plugin is off, for when it is turned on again.
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'plugin_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_plugins');
    }
};
