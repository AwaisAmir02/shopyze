<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown inside the checkout transaction when a cart line asks for more units
 * than are in stock. The message is customer-facing.
 */
class InsufficientStock extends RuntimeException
{
}
