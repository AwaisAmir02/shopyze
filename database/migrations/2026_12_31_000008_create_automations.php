<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Since when the order has its present status.
        Schema::table('orders', fn (Blueprint $table) => $table->timestamp('status_since')->nullable()->after('status')->index());
        // The log knows it for most orders; the others can't have changed later than they were last saved.
        DB::table('orders')->update(['status_since' => DB::raw("CASE WHEN status = 'pending' THEN created_at ELSE COALESCE((SELECT MAX(l.created_at) FROM activity_logs l WHERE l.action = 'order.status_changed' AND l.subject_type = 'App\\\\Models\\\\Order' AND l.subject_id = orders.id), updated_at) END")]);

        Schema::create('automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('trigger', 20);
            $table->string('order_status', 20)->nullable();
            $table->unsignedSmallInteger('days');
            $table->string('subject', 150);
            $table->longText('body');
            // Null while it is off. Nobody whose day was before this gets the email.
            $table->timestamp('on_since')->nullable();
            $table->timestamps();
        });

        Schema::create('automation_sent_to', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->onDelete('cascade');
            $table->string('record_type', 20);
            $table->unsignedBigInteger('record_id');
            $table->timestamp('sent_at');
            $table->unique(['automation_id', 'record_type', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_sent_to');
        Schema::dropIfExists('automations');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('status_since'));
    }
};
