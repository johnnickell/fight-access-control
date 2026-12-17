<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\ActivationGrant\CommandHandler;

use DateInterval;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\Service\ActivationCredentialGenerator;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\Service\InvitationDeliveryCipher;
use Fight\AccessControl\Application\AccessControl\Timing\Service\Clock;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationDeliveryId;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrant;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Command\ResendInvitationDelivery;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Event\InvitationDeliveryResent;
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
 * Class ResendInvitationDeliveryHandler
 *
 * Atomically replaces an activation grant and stages its recoverable replacement delivery work.
 */
final readonly class ResendInvitationDeliveryHandler implements CommandHandler
{
    /**
     * Constructs ResendInvitationDeliveryHandler
     *
     * Creates the activation-delivery resend handler.
     */
    public function __construct(
        private ActivationGrantRepository $activationGrantRepository,
        private TransactionalUnitOfWork $unitOfWork,
        private ActivationCredentialGenerator $activationCredentialGenerator,
        private InvitationDeliveryCipher $invitationDeliveryCipher,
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
        return ResendInvitationDelivery::class;
    }

    /**
     * @inheritDoc
     */
    public function handle(CommandMessage $commandMessage): void
    {
        /** @var ResendInvitationDelivery $command */
        $command = $commandMessage->payload();

        try {
            $issuedAt = $this->clock->now();
            /** @var ActivationDeliveryId $activationDeliveryId */
            $activationDeliveryId = $this->unitOfWork->commitTransactional(function () use (
                $command,
                $commandMessage,
                $issuedAt
            ): ActivationDeliveryId {
                $predecessor = $this->activationGrantRepository->getLatestByUserId($command->getUserId());
                if (
                    $predecessor instanceof ActivationGrant
                    && !$predecessor->getUserId()->equals($command->getUserId())
                ) {
                    throw new LogicException("The credential repository returned another User's generation.");
                }

                if (
                    !$predecessor instanceof ActivationGrant
                    || !$predecessor->matchesRecoveryTarget($command->getExpectedActivationDeliveryId())
                    || !$predecessor->canResendAt($issuedAt)
                ) {
                    throw new StateConflict(
                        'The activation delivery cannot be resent.'
                    );
                }

                $credential = $this->activationCredentialGenerator->generate();
                $revokedPredecessor = $predecessor->revoke($issuedAt);
                $replacement = ActivationGrant::issue(
                    $predecessor->getOrigin(),
                    $command->getUserId(),
                    $credential,
                    $issuedAt,
                    $issuedAt->add(new DateInterval('P7D')),
                    $predecessor->getDelivery()->getEmail(),
                    $this->invitationDeliveryCipher->encrypt($credential->toString()),
                    bootstrap: $predecessor->isBootstrap()
                );
                if (
                    !$this->activationGrantRepository->replaceWithSuccessor(
                        $predecessor,
                        $revokedPredecessor,
                        $replacement
                    )
                ) {
                    throw new StateConflict('The activation grant changed concurrently.');
                }

                $this->auditEvidenceRepository?->add(AuditEvidence::record(
                    $command->getActorId(),
                    new AuditSubject($command->getUserId()),
                    AuditAction::INVITATION_RESENT,
                    $issuedAt,
                    new AuditGrantOutcome(
                        AuditGrantState::fromGrant($predecessor),
                        AuditGrantState::fromGrant($replacement),
                        replacedPredecessor: AuditGrantState::fromGrant($revokedPredecessor)
                    ),
                    new AuditCorrelation($commandMessage->id(), null)
                ));

                return $replacement->getDelivery()->getId();
            });

            $this->eventDispatcher->trigger(new InvitationDeliveryResent(
                $command->getActorId(),
                $command->getUserId(),
                $activationDeliveryId
            ));
        } catch (Throwable $throwable) {
            try {
                $this->eventDispatcher->trigger(new CommandFailedEvent($command, 'Invitation resend failed.'));
            } catch (Throwable) {
                // Notification failure must not replace the original operation failure.
            }

            throw $throwable;
        }
    }
}
