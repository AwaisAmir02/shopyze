<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('subject', 150);
            $table->mediumText('body');
            // No foreign key: a deleted segment must not turn "VIPs" into "everybody".
            $table->unsignedBigInteger('customer_segment_id')->nullable();
            // Set when it is sent: who that was, and what the segment looked for at that moment.
            $table->string('audience')->nullable();
            $table->json('filters')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedBigInteger('last_customer_id')->default(0); // how far App\Jobs\SendCampaign got
            $table->unsignedInteger('sent_count')->default(0);
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'sent_at']);
        });
        Schema::table('customers', fn (Blueprint $table) => $table->timestamp('unsubscribed_at')->nullable()->after('tags'));
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('unsubscribed_at'));
        Schema::dropIfExists('marketing_campaigns');
    }
};
