<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\User\Exception;

use Fight\Common\Domain\Exception\DomainException;

/**
 * Class CurrentPasswordMismatch
 *
 * Indicates a wrong current password for an authenticated User whose expected authority is still current.
 */
final class CurrentPasswordMismatch extends DomainException
{
}
