<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What an owner chose for one storefront page in the SEO Tools plugin. No row: nothing chosen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            // home, product, category, page or post, and that record's id (home: the store's own).
            $table->string('subject_type', 20);
            $table->unsignedBigInteger('subject_id');
            $table->string('title')->nullable();
            $table->string('description', 320)->nullable();
            $table->string('image', 2048)->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
