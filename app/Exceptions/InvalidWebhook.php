<?php

namespace App\Exceptions;

use RuntimeException;

/** A webhook call that isn't signed by the gateway, or that makes no sense. */
class InvalidWebhook extends RuntimeException
{
}
