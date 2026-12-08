<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The three authenticatable tables were created without remember_token, so
 * signing in with "Remember me" (and any password reset, which rotates the
 * token) failed with "Unknown column 'remember_token'".
 */
return new class extends Migration
{
    private array $tables = ['admins', 'client_users', 'customers'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'remember_token')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->rememberToken();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'remember_token')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropRememberToken();
                });
            }
        }
    }
};
