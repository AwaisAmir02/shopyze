<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** For screens with a price form (admin/partials/price-form) per product. */
trait ValidatesPrice
{
    /**
     * @param string $key the product's key: every product has its own form on the screen, so its own error bag
     * @param string $kind what it is, for the message
     * @return array{price: string, is_for_sale: bool}
     */
    private function validatePrice(Request $request, string $key, string $kind): array
    {
        $data = $request->validateWithBag($key, [
            'is_for_sale' => 'required|boolean',
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99', Rule::when($request->boolean('is_for_sale'), 'gt:0')],
        ], ['price.gt' => "A {$kind} for sale needs a price above 0."]);

        return ['price' => $data['price'], 'is_for_sale' => (bool) $data['is_for_sale']];
    }
}
