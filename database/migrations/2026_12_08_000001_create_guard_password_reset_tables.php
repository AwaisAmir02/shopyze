<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One reset-token table per login type (super-admin, store staff, shoppers),
 * so a token issued for one portal can never be redeemed on another.
 */
return new class extends Migration
{
    private array $tables = [
        'admin_password_reset_tokens',
        'client_password_reset_tokens',
        'customer_password_reset_tokens',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::create($table, function (Blueprint $table) {
                // For customers this holds "<tenant_id>|<email>" (see
                // Customer::getEmailForPasswordReset) since emails are only
                // unique per store.
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::dropIfExists($table);
        }
    }
};
