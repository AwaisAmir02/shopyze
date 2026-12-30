<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name');
            // Days to pay an invoice (Company::TERMS); 0: they pay like everybody else.
            $table->unsignedSmallInteger('payment_terms')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('company_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->unique(['company_id', 'product_id']);
        });

        Schema::table('customers', fn (Blueprint $table) => $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->nullOnDelete());

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('customer_id')->constrained('companies')->nullOnDelete();
            $table->string('company_name')->nullable()->after('company_id');
            $table->date('due_on')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn(['company_name', 'due_on']);
        });
        Schema::table('customers', fn (Blueprint $table) => $table->dropConstrainedForeignId('company_id'));
        Schema::dropIfExists('company_prices');
        Schema::dropIfExists('companies');
    }
};
