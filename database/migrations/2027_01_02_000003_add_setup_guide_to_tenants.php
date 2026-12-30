<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The first steps of a new store (App\Support\SetupGuide). Stores that are there already are past them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->timestamp('look_chosen_at')->nullable();
            $table->timestamp('setup_hidden_at')->nullable();
        });
        DB::table('tenants')->update(['look_chosen_at' => now(), 'setup_hidden_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['look_chosen_at', 'setup_hidden_at']));
    }
};
