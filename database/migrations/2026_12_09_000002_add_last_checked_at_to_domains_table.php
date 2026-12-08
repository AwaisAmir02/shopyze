<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a custom domain's TXT record was last looked up, so the admin UI can
 * distinguish "never checked" (Verify Domain) from "checked, record not found
 * yet" (Re-check verification).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('domains', 'last_checked_at')) {
            Schema::table('domains', function (Blueprint $table) {
                $table->timestamp('last_checked_at')->nullable()->after('verified_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('domains', 'last_checked_at')) {
            Schema::table('domains', function (Blueprint $table) {
                $table->dropColumn('last_checked_at');
            });
        }
    }
};
