<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when tenant domains would be written while CENTRAL_DOMAIN is unset.
 * A dedicated type so callers can catch exactly this (QueryException is also
 * a RuntimeException and must not be swallowed the same way).
 */
class CentralDomainNotConfigured extends RuntimeException
{
}
