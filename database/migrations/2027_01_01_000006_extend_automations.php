<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', function (Blueprint $table) {
            // Only for these; all that are set have to be true.
            $table->decimal('min_total', 12, 2)->nullable()->after('days');
            $table->string('customer_tag', 40)->nullable()->after('min_total');
            // What it does: an email, a tag for the customer, or both.
            $table->boolean('sends_email')->default(true)->after('customer_tag');
            $table->string('add_tag', 40)->nullable()->after('sends_email');
            $table->string('subject', 150)->nullable()->change();
            $table->longText('body')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Without an email or without days there is nothing left of them.
        DB::table('automations')->where('sends_email', false)->orWhere('days', 0)->orWhere('trigger', 'order_placed')->delete();
        Schema::table('automations', function (Blueprint $table) {
            $table->string('subject', 150)->nullable(false)->change();
            $table->longText('body')->nullable(false)->change();
            $table->dropColumn(['min_total', 'customer_tag', 'sends_email', 'add_tag']);
        });
    }
};
