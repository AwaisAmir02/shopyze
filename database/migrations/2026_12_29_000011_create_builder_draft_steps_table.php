<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What a builder draft held before (undo) or after (redo) its latest changes, newest last. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_draft_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('builder_draft_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_redo')->default(false);
            // Changes with the same key right after each other are one step.
            $table->string('merge_key')->nullable();
            $table->json('blocks');
            $table->timestamps();

            $table->index(['builder_draft_id', 'is_redo', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_draft_steps');
    }
};
