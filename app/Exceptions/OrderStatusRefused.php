<?php

namespace App\Exceptions;

use RuntimeException;

/** An order can't have the status the store asked for. The message is for the store. */
class OrderStatusRefused extends RuntimeException
{
}
