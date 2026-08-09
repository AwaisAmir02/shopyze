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
            // Color roles. accent_color already exists (reused as one role);
            // logo_path/facebook_url/instagram_url/whatsapp_url/contact_phone/
            // contact_email already exist and are reused rather than duplicated.
            $table->string('primary_color')->default('#4f46e5')->after('accent_color');
            $table->string('background_color')->default('#ffffff')->after('primary_color');
            $table->string('button_color')->default('#4f46e5')->after('background_color');
            $table->string('button_text_color')->default('#ffffff')->after('button_color');
            $table->string('text_color')->default('#1c211d')->after('button_text_color');

            $table->string('favicon_path')->nullable()->after('banner_path');

            $table->boolean('announcement_bar_enabled')->default(true)->after('trust_badge_4');
            $table->string('announcement_bar_text')->nullable()->after('announcement_bar_enabled');

            $table->boolean('offer_marquee_enabled')->default(false)->after('announcement_bar_text');
            $table->string('offer_marquee_text')->nullable()->after('offer_marquee_enabled');

            $table->string('seo_heading')->nullable()->after('offer_marquee_text');
            $table->string('seo_subheading')->nullable()->after('seo_heading');
            $table->text('seo_body')->nullable()->after('seo_subheading');
            $table->boolean('seo_cta_enabled')->default(false)->after('seo_body');

            $table->string('footer_address')->nullable()->after('seo_cta_enabled');
            $table->string('youtube_url')->nullable()->after('footer_address');
            $table->string('tiktok_url')->nullable()->after('youtube_url');
            $table->boolean('newsletter_enabled')->default(true)->after('tiktok_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'primary_color', 'background_color', 'button_color', 'button_text_color', 'text_color',
                'favicon_path',
                'announcement_bar_enabled', 'announcement_bar_text',
                'offer_marquee_enabled', 'offer_marquee_text',
                'seo_heading', 'seo_subheading', 'seo_body', 'seo_cta_enabled',
                'footer_address', 'youtube_url', 'tiktok_url', 'newsletter_enabled',
            ]);
        });
    }
};
