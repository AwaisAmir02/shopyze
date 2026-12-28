<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unpublished page builder work: one draft per store and context ("home" or
 * "page:12"). Created when the builder is first opened, so nothing to backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('context', 50);
            $table->json('blocks');
            // Goes up by one with every change; a save made against an older one is refused.
            $table->unsignedInteger('revision')->default(1);
            // Fingerprint of the live sections the draft started from.
            $table->string('base_hash', 32);
            // The live sections as they were before the last publish, for undo.
            $table->json('previous_blocks')->nullable();
            $table->timestamp('last_published_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('client_users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'context']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_drafts');
    }
};
