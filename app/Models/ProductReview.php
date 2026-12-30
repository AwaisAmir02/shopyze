<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * What a customer says of a product they bought: one for each product. Not to
 * be confused with Testimonial, which the store writes down itself. Shoppers
 * see the approved ones, and only those count in Product::$rating_avg.
 */
class ProductReview extends Model
{
    use BelongsToTenant;

    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const HIDDEN = 'hidden';
    public const STATUSES = [self::PENDING => 'To approve', self::APPROVED => 'Shown', self::HIDDEN => 'Hidden'];

    protected $fillable = ['tenant_id', 'product_id', 'customer_id', 'order_id', 'name', 'rating', 'body', 'status'];

    protected $casts = ['rating' => 'integer'];

    protected static function booted(): void
    {
        $count = fn (self $review) => $review->countForProduct();
        static::saved($count);
        static::deleted($count);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', self::APPROVED);
    }

    /** Not a change of the product itself, so its updated_at stays. */
    private function countForProduct(): void
    {
        $approved = "FROM product_reviews r WHERE r.product_id = products.id AND r.status = 'approved'";
        DB::table('products')->where('id', $this->product_id)->update([
            'rating_avg' => DB::raw("(SELECT AVG(r.rating) {$approved})"),
            'rating_count' => DB::raw("(SELECT COUNT(*) {$approved})"),
        ]);
    }
}
