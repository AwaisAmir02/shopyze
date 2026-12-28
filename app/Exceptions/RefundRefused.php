<?php

namespace App\Exceptions;

use RuntimeException;

/** The gateway did not, or not certainly, give the money back. The message is for the super admin. */
class RefundRefused extends RuntimeException
{
}
