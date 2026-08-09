<?php

namespace App\Policies;

use App\Models\ClientUser;
use App\Models\Product;

class ProductPolicy
{
    /**
     * Only the store Owner may remove a product from the catalog; Staff can
     * still create/update products day-to-day.
     */
    public function delete(ClientUser $clientUser, Product $product): bool
    {
        return $clientUser->hasRole('Owner');
    }
}
