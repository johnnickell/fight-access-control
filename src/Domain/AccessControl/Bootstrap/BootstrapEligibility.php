<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Bootstrap;

/**
 * Enum BootstrapEligibility
 *
 * Describes installation state under the host's bootstrap guard.
 */
enum BootstrapEligibility: string
{
    case ELIGIBLE = 'eligible';
    case COMMITTED = 'committed';
    case OCCUPIED = 'occupied';
    case PENDING = 'pending';
    case UNKNOWN = 'unknown';
}
