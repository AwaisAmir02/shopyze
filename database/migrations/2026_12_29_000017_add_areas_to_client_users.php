<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The parts of the admin a member of staff may open (ClientUser::AREAS).
 * Null, as for everyone who was staff before this, is all of them. Not named
 * "permissions": that is a relation of the roles package.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_users', fn (Blueprint $table) => $table->json('areas')->nullable()->after('invited_at'));
    }

    public function down(): void
    {
        Schema::table('client_users', fn (Blueprint $table) => $table->dropColumn('areas'));
    }
};
