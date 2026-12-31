<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected static function booted(): void
    {
        static::created(fn (self $tenant) => Location::defaultOf($tenant->id));
        static::updated(function (self $tenant) {
            if ($tenant->organization_id && $tenant->wasChanged('plan_id')) {
                Organization::find($tenant->organization_id)?->storeChangedPlan($tenant, Plan::find($tenant->getOriginal('plan_id')), Plan::find($tenant->plan_id));
            }
        });
        static::deleted(function (self $tenant) {
            if ($tenant->organization_id) {
                Organization::find($tenant->organization_id)?->storeWasDeleted();
            }
        });
    }

    /** Never part of what is sent to a browser. */
    protected $hidden = ['payment_keys'];

    protected $fillable = [
        'name',
        'currency_code',
        'currencies',
        'timezone',
        'slug',
        'status',
        'plan_id',
        'organization_id',
        'owner_name',
        'owner_email',
        'logo_path',
        'banner_path',
        'accent_color',
        'tagline',
        'subheadline',
        'promo_text',
        'banner_images',
        'about_text',
        'facebook_url',
        'instagram_url',
        'whatsapp_url',
        'return_days',
        'shipping_info',
        'language',
        'second_language',
        'contact_phone',
        'contact_email',
        'trust_badge_1',
        'trust_badge_2',
        'trust_badge_3',
        'trust_badge_4',
        'primary_color',
        'background_color',
        'button_color',
        'button_text_color',
        'text_color',
        'theme',
        'theme_settings',
        'custom_css',
        'custom_js',
        'favicon_path',
        'announcement_bar_enabled',
        'announcement_bar_text',
        'offer_marquee_enabled',
        'offer_marquee_text',
        'seo_heading',
        'seo_subheading',
        'seo_body',
        'seo_cta_enabled',
        'footer_address',
        'youtube_url',
        'tiktok_url',
        'newsletter_enabled',
        'auto_checkout_reminder',
        'review_request_days',
        'auto_approve_reviews',
    ];

    protected $casts = [
        'banner_images' => 'array',
        'currencies' => 'array',
        'payment_keys' => 'encrypted:array',
        'theme_settings' => 'array',
        'look_chosen_at' => 'datetime',
        'setup_hidden_at' => 'datetime',
        'announcement_bar_enabled' => 'boolean',
        'offer_marquee_enabled' => 'boolean',
        'seo_cta_enabled' => 'boolean',
        'newsletter_enabled' => 'boolean',
        'auto_checkout_reminder' => 'boolean',
        'review_request_days' => 'integer',
        'auto_approve_reviews' => 'boolean',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** The owner's group of stores, if they have more than this one. */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** The homepage's whole <title>. */
    public function seoTitle(): string
    {
        return $this->name . ($this->tagline ? ' - ' . $this->tagline : '');
    }

    /** The homepage's <meta name="description">. */
    public function seoDescription(): ?string
    {
        return $this->tagline ?: ($this->about_text ?: $this->seo_body);
    }

    /**
     * The subscription currently granting access (status active, not past its
     * end date), or null.
     */
    public function activeSubscription(): ?Subscription
    {
        // Loaded for a list of stores
        if ($this->relationLoaded('subscriptions')) {
            return $this->subscriptions->where('status', 'active')->where('ends_at', '>=', now())->sortByDesc('ends_at')->first();
        }

        return $this->subscriptions()
            ->where('status', 'active')
            ->where('ends_at', '>=', now())
            ->latest('ends_at')
            ->first();
    }

    /**
     * Whether the store is usable: not suspended and holding an active
     * subscription. Single definition shared by CheckSubscriptionStatus and
     * the billing page so they can never disagree.
     */
    public function isOperational(): bool
    {
        return $this->status !== 'suspended' && $this->activeSubscription() !== null;
    }

    public function markets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Market::class)->orderBy('id');
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    /** Its own, also when it is asked in another store of the organization. */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->withoutGlobalScope(TenantScope::class);
    }

    public function clientUsers(): HasMany
    {
        return $this->hasMany(ClientUser::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    public function shippingMethods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class);
    }

    public function taxSettings(): HasMany
    {
        return $this->hasMany(TaxSetting::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function storefrontSections(): HasMany
    {
        // Homepage sections only; a CMS page's sections carry its page_id.
        return $this->hasMany(StorefrontSection::class)->onHomepage()->orderBy('sort_order');
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }
}
