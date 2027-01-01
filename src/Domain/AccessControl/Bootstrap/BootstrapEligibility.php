<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Bootstrap;

/**
 * Enum BootstrapEligibility
 *
 * Describes installation state under the host's bootstrap guard.
 * OCCUPIED means the authoritative store contains a User, not that the User has any particular Role.
 * A permanent record, pending bootstrap or unknown installation state still prevents eligibility.
 */
enum BootstrapEligibility: string
{
    case ELIGIBLE = 'eligible';
    case COMMITTED = 'committed';
    case OCCUPIED = 'occupied';
    case PENDING = 'pending';
    case UNKNOWN = 'unknown';
}
