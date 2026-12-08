<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A store's media library: images uploaded once, reused in sections, pages,
 * categories and products by URL. Files live under the store's own folder,
 * uploads/{tenant_id}/library/ on the public disk (App\Support\TenantUploads).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('path');                 // disk-relative: uploads/18/library/abc.jpg
            $table->string('url');                  // root-relative: /storage/uploads/18/library/abc.jpg
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');        // bytes
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('client_users')->nullOnDelete();
            $table->string('uploaded_by_name')->nullable(); // kept if the user is later deleted
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
