<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when an order can't have the coupon it was asked with. The message is customer-facing. */
class CouponRefused extends RuntimeException
{
}
