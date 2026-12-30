<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Code that the owner adds to their own storefront (Appearance → Custom Code).
 * It is printed as it was written. Only what would end the element it is in is
 * escaped, in a way that means the same in the code itself, so that a comment
 * or a string can't break the page.
 */
final class StoreCode
{
    public const MAX_LENGTH = 50000;

    public static function css(?string $code): HtmlString
    {
        return new HtmlString(preg_replace('#</(?=style)#i', '<\/', (string) $code));
    }
}
