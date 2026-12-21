<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\EmailChangeGrant;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\Agent\AgentId;
use Fight\AccessControl\Domain\AccessControl\Audit\AnonymousId;
use Fight\AccessControl\Domain\AccessControl\Audit\SystemId;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeGrantId;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeRequestOrigin;
use Fight\AccessControl\Domain\AccessControl\User\UserId;

/**
 * Class EmailChangeTransition
 *
 * Protected in-process facts for staged notification intent, not a message or a committed outcome.
 * CONFIRMED means valid mailbox credential proof, not proof of the holder's identity. Confirmation attribution,
 * when supplied, comes from the trusted caller separately and is never inferred from the requester or target.
 */
final readonly class EmailChangeTransition
{
    /**
     * Constructs EmailChangeTransition
     */
    public function __construct(
        private EmailChangeTransitionStage $stage,
        private UserId $userId,
        private EmailChangeGrantId $grantId,
        private int $reservationRevision,
        private EmailChangeRequestOrigin $origin,
        private DateTimeImmutable $occurredAt,
        private UserId|AgentId|SystemId|AnonymousId|null $confirmationActorId
    ) {
    }

    /**
     * Returns the notification intent stage
     */
    public function getStage(): EmailChangeTransitionStage
    {
        return $this->stage;
    }

    /**
     * Returns the target User identifier
     */
    public function getUserId(): UserId
    {
        return $this->userId;
    }

    /**
     * Returns the exact email change grant identifier
     */
    public function getGrantId(): EmailChangeGrantId
    {
        return $this->grantId;
    }

    /**
     * Returns the accepted reservation revision
     */
    public function getReservationRevision(): int
    {
        return $this->reservationRevision;
    }

    /**
     * Returns the original request facts
     */
    public function getOrigin(): EmailChangeRequestOrigin
    {
        return $this->origin;
    }

    /**
     * Returns the trusted time of the transition
     */
    public function getOccurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    /**
     * Returns separately supplied confirmation attribution
     */
    public function getConfirmationActorId(): UserId|AgentId|SystemId|AnonymousId|null
    {
        return $this->confirmationActorId;
    }
}
