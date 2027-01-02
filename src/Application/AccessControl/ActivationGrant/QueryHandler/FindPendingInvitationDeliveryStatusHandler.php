<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\ActivationGrant\QueryHandler;

use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationOrigin;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\FindPendingInvitationDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\InvitationDeliveryStatusView;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\Query\CredentialDeliveryAbsent;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\AccessControl\Domain\AccessControl\User\UserState;
use Fight\Common\Application\Messaging\Query\QueryHandler;
use Fight\Common\Domain\Messaging\Query\QueryMessage;
use LogicException;

/**
 * Class FindPendingInvitationDeliveryStatusHandler
 */
final readonly class FindPendingInvitationDeliveryStatusHandler implements QueryHandler
{
    /**
     * Constructs FindPendingInvitationDeliveryStatusHandler
     */
    public function __construct(
        private UserRepository $userRepository,
        private ActivationGrantRepository $activationGrantRepository
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function queryRegistration(): string
    {
        return FindPendingInvitationDeliveryStatus::class;
    }

    /**
     * @inheritDoc
     */
    public function handle(QueryMessage $queryMessage): InvitationDeliveryStatusView|CredentialDeliveryAbsent
    {
        /** @var FindPendingInvitationDeliveryStatus $query */
        $query = $queryMessage->payload();
        $userId = $query->getUserId();
        $user = $this->userRepository->getById($userId);
        if ($user === null) {
            return new CredentialDeliveryAbsent();
        }

        if (!$user->getId()->equals($userId)) {
            throw new LogicException('The User repository returned an unrelated identity.');
        }

        if ($user->getState() !== UserState::PENDING_ACTIVATION) {
            return new CredentialDeliveryAbsent();
        }

        $activationGrant = $this->activationGrantRepository->getLatestByUserId($userId);
        if ($activationGrant === null) {
            return new CredentialDeliveryAbsent();
        }

        $delivery = $activationGrant->getDelivery();
        if (
            $activationGrant->purpose() !== 'activation'
            || !$activationGrant->ownsDelivery($delivery->getId(), $userId)
        ) {
            throw new LogicException('Invalid invitation status repository result.');
        }

        $origin = $activationGrant->getOrigin();
        if (
            !$activationGrant->isIssued()
            || $activationGrant->isBootstrap()
            || $origin !== ActivationOrigin::PRIVATE_INVITATION
            || $delivery->getEmail()->canonical() !== $user->getEmail()->canonical()
        ) {
            return new CredentialDeliveryAbsent();
        }

        return InvitationDeliveryStatusView::fromWork($delivery, $origin);
    }
}
