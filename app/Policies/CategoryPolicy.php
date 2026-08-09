<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\ClientUser;

class CategoryPolicy
{
    /**
     * Only the store Owner may remove a category; Staff can still create/update.
     */
    public function delete(ClientUser $clientUser, Category $category): bool
    {
        return $clientUser->hasRole('Owner');
    }
}
