<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Bootstrap;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationDeliveryId;
use Fight\AccessControl\Domain\AccessControl\Audit\SystemId;
use Fight\AccessControl\Domain\AccessControl\User\UserId;

/**
 * Class BootstrapEvidence
 *
 * Records the original completed bootstrap independently of User and grant retention and optional audit.
 */
final readonly class BootstrapEvidence
{
    /**
     * Constructs BootstrapEvidence
     */
    public function __construct(
        public SystemId $systemId,
        public UserId $userId,
        public ActivationDeliveryId $activationDeliveryId,
        public DateTimeImmutable $occurredAt
    ) {
    }
}
