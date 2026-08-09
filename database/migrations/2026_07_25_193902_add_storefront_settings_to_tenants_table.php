<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('promo_text')->nullable()->after('subheadline');
            $table->json('banner_images')->nullable()->after('promo_text');
            $table->text('about_text')->nullable()->after('banner_images');
            $table->string('facebook_url')->nullable()->after('about_text');
            $table->string('instagram_url')->nullable()->after('facebook_url');
            $table->string('whatsapp_url')->nullable()->after('instagram_url');
            $table->string('contact_phone')->nullable()->after('whatsapp_url');
            $table->string('contact_email')->nullable()->after('contact_phone');
            $table->string('trust_badge_1')->nullable()->after('contact_email');
            $table->string('trust_badge_2')->nullable()->after('trust_badge_1');
            $table->string('trust_badge_3')->nullable()->after('trust_badge_2');
            $table->string('trust_badge_4')->nullable()->after('trust_badge_3');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'promo_text', 'banner_images', 'about_text',
                'facebook_url', 'instagram_url', 'whatsapp_url',
                'contact_phone', 'contact_email',
                'trust_badge_1', 'trust_badge_2', 'trust_badge_3', 'trust_badge_4',
            ]);
        });
    }
};
