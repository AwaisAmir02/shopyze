<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The seeded plans promised things the app doesn't have (analytics, phone and
 * priority support) and repeated the limits the website now shows by itself.
 * Lines the super admin wrote stay.
 */
return new class extends Migration
{
    private const UNTRUE = ['Advanced Analytics', 'Priority Support', '24/7 Dedicated Phone Support', 'Unlimited Invoices'];
    private const REPEATED = ['Up to 15 Products', 'Up to 150 Products', 'Up to 1000 Products', 'Custom Domain Integration', 'Standard Storefront', 'Email Support'];

    public function up(): void
    {
        foreach (DB::table('plans')->whereNotNull('features')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features, true) ?: [];
            $kept = array_values(array_diff($features, self::UNTRUE, self::REPEATED));
            if ($kept !== $features) {
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode($kept)]);
            }
        }
    }

    public function down(): void
    {
        // Nothing to put back: the lines weren't true.
    }
};
