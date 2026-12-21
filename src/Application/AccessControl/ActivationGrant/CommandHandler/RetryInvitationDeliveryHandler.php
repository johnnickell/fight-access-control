<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\ActivationGrant\CommandHandler;

use Fight\AccessControl\Application\AccessControl\Timing\Service\Clock;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationDeliveryId;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrant;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Command\RetryInvitationDelivery;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Event\InvitationDeliveryRetryRequested;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Exception\ActivationDeliveryNotRetryableException;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditAction;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditCorrelation;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditEvidence;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditEvidenceRepository;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditGrantOutcome;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditGrantState;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditSubject;
use Fight\Common\Application\Error\Exception\StateConflict;
use Fight\Common\Application\Messaging\Command\CommandHandler;
use Fight\Common\Application\Messaging\Event\EventDispatcher;
use Fight\Common\Application\Repository\TransactionalUnitOfWork;
use Fight\Common\Domain\Messaging\Command\CommandMessage;
use Fight\Common\Domain\Messaging\Event\CommandFailedEvent;
use LogicException;
use Throwable;

/**
 * Class RetryInvitationDeliveryHandler
 *
 * Dispatches a durable request to retry existing activation delivery work.
 */
final readonly class RetryInvitationDeliveryHandler implements CommandHandler
{
    /**
     * Constructs RetryInvitationDeliveryHandler
     *
     * Creates the activation-delivery retry handler.
     */
    public function __construct(
        private ActivationGrantRepository $activationGrantRepository,
        private TransactionalUnitOfWork $unitOfWork,
        private Clock $clock,
        private EventDispatcher $eventDispatcher,
        private ?AuditEvidenceRepository $auditEvidenceRepository = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function commandRegistration(): string
    {
        return RetryInvitationDelivery::class;
    }

    /**
     * @inheritDoc
     */
    public function handle(CommandMessage $commandMessage): void
    {
        /** @var RetryInvitationDelivery $command */
        $command = $commandMessage->payload();

        try {
            /** @var ActivationDeliveryId $activationDeliveryId */
            $activationDeliveryId = $this->unitOfWork->commitTransactional(function () use (
                $command,
                $commandMessage
            ): ActivationDeliveryId {
                $activationGrant = $this->activationGrantRepository->getLatestByUserId($command->getUserId());
                if (
                    $activationGrant instanceof ActivationGrant
                    && !$activationGrant->getUserId()->equals($command->getUserId())
                ) {
                    throw new LogicException("The credential repository returned another User's generation.");
                }

                $occurredAt = $this->clock->now();
                if (
                    !$activationGrant instanceof ActivationGrant
                    || !$activationGrant->matchesRecoveryTarget($command->getExpectedActivationDeliveryId())
                    || !$activationGrant->isUsableAt($occurredAt)
                ) {
                    throw new StateConflict(
                        'The activation delivery work is no longer retryable.'
                    );
                }

                try {
                    $retryRequested = $activationGrant->requestDeliveryRetry();
                } catch (ActivationDeliveryNotRetryableException $activationDeliveryNotRetryableException) {
                    throw new StateConflict(
                        'The activation delivery work is no longer retryable.',
                        previous: $activationDeliveryNotRetryableException
                    );
                }

                if (!$this->activationGrantRepository->replace($activationGrant, $retryRequested)) {
                    throw new StateConflict(
                        'The activation delivery generation changed concurrently.'
                    );
                }

                $this->auditEvidenceRepository?->add(AuditEvidence::record(
                    $command->getActorId(),
                    new AuditSubject($command->getUserId()),
                    AuditAction::INVITATION_RETRY_REQUESTED,
                    $occurredAt,
                    new AuditGrantOutcome(
                        AuditGrantState::fromGrant($activationGrant),
                        AuditGrantState::fromGrant($retryRequested)
                    ),
                    new AuditCorrelation($commandMessage->id(), null)
                ));

                return $retryRequested->getDelivery()->getId();
            });

            $this->eventDispatcher->trigger(new InvitationDeliveryRetryRequested(
                $command->getActorId(),
                $command->getUserId(),
                $activationDeliveryId
            ));
        } catch (Throwable $throwable) {
            try {
                $this->eventDispatcher->trigger(new CommandFailedEvent($command, 'Invitation delivery retry failed.'));
            } catch (Throwable) {
                // Failure notification must not conceal the original rejection or failure.
            }

            throw $throwable;
        }
    }
}
