<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * A rule the user could fix but which is not a form-validation error:
 * a ticket already accepted by someone else, a ticket no longer in progress.
 */
final class BusinessException extends RuntimeException
{
}
