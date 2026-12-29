<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when an order can't be paid with the gift card it was asked with. The message is customer-facing. */
class GiftCardRefused extends RuntimeException
{
}
