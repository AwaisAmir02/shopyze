<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SEO Tools: where old addresses lead now, and the addresses visitors asked for that lead nowhere. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_redirects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('from_path', 500);
            // A path on the store or a full address elsewhere.
            $table->string('to_url', 2048);
            // Added by the app when a page's address changed, not typed by the owner.
            $table->boolean('is_automatic')->default(false);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'from_path']);
        });

        Schema::create('seo_broken_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('path', 500);
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('last_seen_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_broken_links');
        Schema::dropIfExists('seo_redirects');
    }
};
