<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Custom domains must now prove DNS ownership (TXT record) before they route
 * to a store. verified_at already exists; this adds the token and backfills:
 *
 * - subdomain rows (<slug>.<CENTRAL_DOMAIN>) are platform-issued and trusted:
 *   ensure verified_at is set (created_at, or now()).
 * - custom rows were auto-verified with no proof. They are reset to pending
 *   with a fresh token, so they stop resolving until re-verified. Check
 *   production for such rows before deploying (see DEPLOYMENT.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('domains', 'verification_token')) {
            Schema::table('domains', function (Blueprint $table) {
                $table->string('verification_token', 64)->nullable()->after('is_primary');
            });
        }

        DB::table('domains')
            ->where('type', 'subdomain')
            ->whereNull('verified_at')
            ->update(['verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);

        DB::table('domains')->where('type', 'custom')->orderBy('id')->each(function ($row) {
            DB::table('domains')->where('id', $row->id)->update([
                'verified_at' => null,
                'verification_token' => Str::random(40),
                'is_primary' => false,
            ]);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('domains', 'verification_token')) {
            Schema::table('domains', function (Blueprint $table) {
                $table->dropColumn('verification_token');
            });
        }
    }
};
