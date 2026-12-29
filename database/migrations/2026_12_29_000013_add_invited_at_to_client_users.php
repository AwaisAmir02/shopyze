<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Set while an invited member of staff has not chosen a password yet. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_users', fn (Blueprint $table) => $table->timestamp('invited_at')->nullable()->after('password'));
    }

    public function down(): void
    {
        Schema::table('client_users', fn (Blueprint $table) => $table->dropColumn('invited_at'));
    }
};
