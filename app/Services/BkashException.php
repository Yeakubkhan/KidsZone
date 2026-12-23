<?php

namespace App\Services;

use RuntimeException;

/**
 * A bKash API call failed (network, HTTP error, or bKash error response).
 * The message is safe to show to the customer/admin - it never contains
 * credentials or tokens.
 */
class BkashException extends RuntimeException
{
}
