<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query;

use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Common\Domain\Messaging\Query\Query;

/**
 * Class FindPendingInvitationDeliveryStatus
 *
 * Queries the latest delivery status of an ordinary pending invitation.
 */
final readonly class FindPendingInvitationDeliveryStatus implements Query
{
    /**
     * Constructs FindPendingInvitationDeliveryStatus
     */
    public function __construct(private UserId $userId)
    {
    }

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): static
    {
        if (!is_string($data['user_id'] ?? null)) {
            throw new DomainException('Expected a string "user_id" in data array');
        }

        return new static(UserId::fromString($data['user_id']));
    }

    /**
     * Returns the canonical pending invitation status query payload
     *
     * @phpstan-return array{user_id: string}
     */
    public function toArray(): array
    {
        return ['user_id' => $this->userId->toString()];
    }

    /**
     * Returns the user whose pending invitation is requested
     */
    public function getUserId(): UserId
    {
        return $this->userId;
    }
}
