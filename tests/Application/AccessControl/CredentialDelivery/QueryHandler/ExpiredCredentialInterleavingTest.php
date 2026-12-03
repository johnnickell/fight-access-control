<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\CredentialDelivery\QueryHandler;

use Closure;
use Fiber;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\CommandHandler\ExpireInvitationDeliveryHandler;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\CommandHandler\ResendInvitationDeliveryHandler;
use Fight\AccessControl\Application\AccessControl\EmailChangeGrant\CommandHandler\CancelEmailChangeHandler;
use Fight\AccessControl\Application\AccessControl\EmailChangeGrant\CommandHandler\ExpireEmailChangeHandler;
use Fight\AccessControl\Application\AccessControl\EmailChangeGrant\CommandHandler\RequestEmailChangeHandler;
use Fight\AccessControl\Application\AccessControl\EmailChangeGrant\EmailChangeConfirmation;
use Fight\AccessControl\Application\AccessControl\EmailChangeGrant\EmailChangeTransitionStage;
use Fight\AccessControl\Application\AccessControl\PasswordResetGrant\CommandHandler\ExpirePasswordResetDeliveryHandler;
use Fight\AccessControl\Application\AccessControl\PasswordResetGrant\CommandHandler\RequestPasswordResetHandler;
use Fight\AccessControl\Application\AccessControl\RefreshSession\Service\SessionRevocationService;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Command\ResendInvitationDelivery;
use Fight\AccessControl\Domain\AccessControl\Audit\AnonymousId;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryFailure;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\Query\FindExpiredCredentialDeliveries;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\Command\CancelEmailChange;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\Command\RequestEmailChange;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeGrant;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\EmailChangeGrantRepository;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\Event\EmailChangeExpired;
use Fight\AccessControl\Domain\AccessControl\PasswordResetGrant\Command\RequestPasswordReset;
use Fight\AccessControl\Domain\AccessControl\PasswordResetGrant\PasswordResetGrantRepository;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\User\Event\RedactedCommandFailed;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\Common\Application\Error\Exception\AuthenticationRequired as EmailChangeConfirmationRejectedException;
use Fight\Common\Application\Error\Exception\StateConflict;
use Fight\Common\Application\Messaging\Command\CommandHandler;
use Fight\Common\Domain\Messaging\Command\CommandMessage;
use Fight\Common\Domain\Messaging\Event\CommandFailedEvent;
use Fight\Common\Domain\Messaging\Query\QueryMessage;
use Fight\Common\Domain\Value\Internet\EmailAddress;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\FixedCredentialGenerator;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\PrefixInvitationDeliveryCipher;
use Fight\Test\AccessControl\Application\AccessControl\Audit\Repository\InMemoryAuditEvidenceRepository;
use Fight\Test\AccessControl\Application\AccessControl\EmailChangeGrant\InMemoryEmailChangeTransitionParticipant;
use Fight\Test\AccessControl\Application\AccessControl\EmailChangeGrant\Service as EmailChangeService;
use Fight\Test\AccessControl\Application\AccessControl\Event\InMemoryEventDispatcher;
use Fight\Test\AccessControl\Application\AccessControl\PasswordResetGrant\Service\FixedPasswordResetCredentialGenerator;
use Fight\Test\AccessControl\Application\AccessControl\PasswordResetGrant\Service\PrefixPasswordResetDeliveryCipher;
use Fight\Test\AccessControl\Application\AccessControl\RefreshSession\Repository\InMemoryRefreshSessionRepository;
use Fight\Test\AccessControl\Application\AccessControl\Timing\Service\FixedClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

#[CoversClass(ExpireInvitationDeliveryHandler::class)]
#[CoversClass(ExpirePasswordResetDeliveryHandler::class)]
#[CoversClass(ExpireEmailChangeHandler::class)]
#[CoversClass(ResendInvitationDeliveryHandler::class)]
#[CoversClass(RequestPasswordResetHandler::class)]
#[CoversClass(CancelEmailChangeHandler::class)]
#[CoversClass(RequestEmailChangeHandler::class)]
#[CoversClass(EmailChangeConfirmation::class)]
final class ExpiredCredentialInterleavingTest extends TestCase
{
    #[DataProvider('cleanupWorkers')]
    public function test_two_transactions_read_the_same_predecessor_and_only_the_winning_worker_publishes(
        string $purpose,
        string $winner
    ): void {
        $fixture = new ExpiredCredentialFixture($purpose);
        $before = $fixture->stage('reclaimed');
        $loser = $winner === 'worker:a' ? 'worker:b' : 'worker:a';
        $winner = UserId::generate()->toString();
        $loser = UserId::generate()->toString();

        $loserEventDispatcher = new InMemoryEventDispatcher();
        $handler = $this->pausedCleanup($fixture, $loserEventDispatcher);
        $fiber = new Fiber(static fn () => $handler->handle(CommandMessage::create(
            $fixture->command(actor: $loser)
        )));
        $fiber->start();
        self::assertTrue($fiber->isSuspended());
        self::assertSame($before, $fixture->current());
        self::assertCount(0, $fixture->eventDispatcher->events());
        $fixture->handler()->handle(CommandMessage::create($fixture->command(actor: $winner)));
        $persisted = $fixture->current();
        $persistedUser = $fixture->userRepository->getById($fixture->user->getId());
        self::assertInstanceOf(User::class, $persistedUser);
        $userState = self::userState($persistedUser);
        $failure = $this->resume($fiber);
        if ($purpose === 'email_change') {
            self::assertInstanceOf(StateConflict::class, $failure);
            self::assertSame('The email-change reservation changed concurrently.', $failure->getMessage());
        } else {
            self::assertNull($failure);
        }

        self::assertSame($persisted, $fixture->current());
        self::assertSame($userState, self::userState($fixture->userRepository->getById($fixture->user->getId())));
        self::assertFalse($persisted->getDelivery()->hasRecoverableMaterial());
        self::assertNull($persisted->getDelivery()->getClaimToken());
        self::assertNull($persisted->getDelivery()->getClaimedAt());
        self::assertNull($persisted->getDelivery()->getLeaseUntil());
        self::assertSame($before->getDelivery()->getAttemptCount(), $persisted->getDelivery()->getAttemptCount());
        self::assertEquals($before->getDelivery()->getLastOutcomeAt(), $persisted->getDelivery()->getLastOutcomeAt());
        self::assertSame($before->getDelivery()->getLastFailure(), $persisted->getDelivery()->getLastFailure());
        self::assertCount(1, $fixture->eventDispatcher->events());
        self::assertSame($winner, $fixture->eventDispatcher->events()[0]->toArray()['actor_id']);
        self::assertNoSuccess($loserEventDispatcher);
        $fixture->handler()->handle(CommandMessage::create($fixture->command(actor: $loser)));
        self::assertSame($persisted, $fixture->current());
        self::assertCount(1, $fixture->eventDispatcher->events());
        if ($purpose === 'email_change') {
            self::assertNull($persistedUser->getPendingEmailChange());
            self::assertSame(2, $persistedUser->getEmailChangeReservationRevision());
        }
    }

    #[DataProvider('replacementOrders')]
    public function test_replacement_between_authoritative_read_and_CAS_preserves_the_winner_and_allows_retry(
        string $purpose,
        bool $cleanupWins
    ): void {
        $fixture = new ExpiredCredentialFixture($purpose);
        $before = $fixture->stage('reclaimed');
        $loserEventDispatcher = new InMemoryEventDispatcher();
        $cleanup = $fixture->handler(eventDispatcher: $cleanupWins ? $fixture->eventDispatcher : $loserEventDispatcher);
        $replacement = $this->replacement(
            $fixture,
            $cleanupWins,
            $cleanupWins ? $loserEventDispatcher : $fixture->eventDispatcher
        );
        if (!$cleanupWins) {
            $cleanup = $this->pausedCleanup($fixture, $loserEventDispatcher);
        }

        $cleanupCall = static fn () => $cleanup->handle(CommandMessage::create($fixture->command()));
        $fiber = new Fiber($cleanupWins ? $replacement : $cleanupCall);
        $fiber->start();
        self::assertTrue($fiber->isSuspended());
        self::assertSame($before, $fixture->current());
        ($cleanupWins ? $cleanupCall : $replacement)();
        $persisted = $fixture->current();
        $failure = $this->resume($fiber);
        if ($cleanupWins) {
            self::assertInstanceOf(StateConflict::class, $failure);
            $message = 'Password-reset authority changed concurrently.';
            if ($purpose === 'activation') {
                $message = 'The activation grant changed concurrently.';
            }

            self::assertSame($message, $failure->getMessage());
        } else {
            self::assertNull($failure);
        }

        self::assertSame($persisted, $fixture->current());
        self::assertNoSuccess($loserEventDispatcher);
        self::assertCount(1, $fixture->eventDispatcher->events());
        if ($cleanupWins) {
            self::assertTrue($persisted->getId()->equals($before->getId()));
            self::assertSame(CredentialDeliveryStatus::EXPIRED, $persisted->getDelivery()->getStatus());
            self::assertSame($before->getDelivery()->getLastFailure(), $persisted->getDelivery()->getLastFailure());
            // Replacement may retry from the cleaned, still-issued delivery-only generation.
            ($this->replacement($fixture, false, $fixture->eventDispatcher))();
            $persisted = $fixture->current();
        }

        self::assertFalse($persisted->getId()->equals($before->getId()));
        self::assertFalse($persisted->getDelivery()->getId()->equals($before->getDelivery()->getId()));
        self::assertTrue($persisted->isIssued());
        self::assertTrue($persisted->getDelivery()->hasRecoverableMaterial());
        self::assertSame(0, $persisted->getDelivery()->getAttemptCount());
        self::assertNull($persisted->getDelivery()->getLastFailure());
        if ($purpose === 'activation') {
            $old = $fixture->activationGrantRepository->all()[0];
        } else {
            $old = $fixture->passwordResetGrantRepository->all()[0];
        }

        self::assertTrue($old->isRevoked());
        self::assertFalse($old->getDelivery()->hasRecoverableMaterial());
        self::assertSame($before->getDelivery()->getAttemptCount(), $old->getDelivery()->getAttemptCount());
        self::assertSame($before->getDelivery()->getLastFailure(), $old->getDelivery()->getLastFailure());
        $count = count($fixture->eventDispatcher->events());
        $fixture->handler()->handle(CommandMessage::create($fixture->command($persisted->getExpiresAt())));
        self::assertSame($persisted, $fixture->current());
        self::assertCount($count, $fixture->eventDispatcher->events());
        self::assertSame([], $fixture->discovery()->handle(QueryMessage::create(
            new FindExpiredCredentialDeliveries($fixture->expiresAt, 50)
        )));
    }

    #[DataProvider('emailOrders')]
    public function test_coupled_email_cancel_consume_and_same_email_replacement_interleave_with_expiry(
        string $competitor,
        bool $cleanupWins
    ): void {
        $fixture = new ExpiredCredentialFixture('email_change');
        $before = $fixture->stage('reclaimed');
        self::assertInstanceOf(EmailChangeGrant::class, $before);
        $loserEventDispatcher = new InMemoryEventDispatcher();
        $cleanup = $fixture->handler(eventDispatcher: $cleanupWins ? $fixture->eventDispatcher : $loserEventDispatcher);
        $participant = new InMemoryEmailChangeTransitionParticipant($fixture->unitOfWork);
        $other = $this->emailCompetitor(
            $fixture,
            $competitor,
            $cleanupWins,
            $cleanupWins ? $loserEventDispatcher : $fixture->eventDispatcher,
            $participant
        );
        if (!$cleanupWins) {
            $cleanup = $this->pausedCleanup($fixture, $loserEventDispatcher);
        }

        $cleanupCall = static fn () => $cleanup->handle(CommandMessage::create($fixture->command()));
        $fiber = new Fiber($cleanupWins ? $other : $cleanupCall);
        $fiber->start();
        self::assertTrue($fiber->isSuspended());
        self::assertSame($before, $fixture->current());
        self::assertNotNull($fixture->userRepository->getById($fixture->user->getId())?->getPendingEmailChange());
        ($cleanupWins ? $cleanupCall : $other)();
        $persisted = $fixture->current();
        $persistedUser = $fixture->userRepository->getById($fixture->user->getId());
        self::assertInstanceOf(User::class, $persistedUser);
        $userState = self::userState($persistedUser);
        $failure = $this->resume($fiber);
        if ($cleanupWins && $competitor === 'consume') {
            self::assertInstanceOf(EmailChangeConfirmationRejectedException::class, $failure);
            self::assertSame('Email change confirmation rejected.', $failure->getMessage());
        } else {
            self::assertInstanceOf(StateConflict::class, $failure);
            self::assertSame('The email-change reservation changed concurrently.', $failure->getMessage());
        }

        self::assertSame($persisted, $fixture->current());
        self::assertSame($userState, self::userState($fixture->userRepository->getById($fixture->user->getId())));
        self::assertSame((int) (!$cleanupWins && $competitor !== 'cancel'), $participant->invocations);
        if (!$cleanupWins && $competitor !== 'cancel') {
            $stage = match ($competitor) {
                'consume' => EmailChangeTransitionStage::CONFIRMED,
                default   => EmailChangeTransitionStage::REQUESTED
            };
            self::assertSame([$persisted->getId()->toString().':'.$stage->value], array_keys($participant->intents));
        } else {
            self::assertSame([], $participant->intents);
        }

        self::assertNoSuccess($loserEventDispatcher);
        self::assertCount(!$cleanupWins && $competitor === 'replacement' ? 2 : 1, $fixture->eventDispatcher->events());
        self::assertSame($fixture->user->getState(), $persistedUser->getState());
        self::assertEquals($fixture->user->getPasswordHash(), $persistedUser->getPasswordHash());
        self::assertEquals($fixture->user->getRoleIds(), $persistedUser->getRoleIds());
        self::assertSame(
            $fixture->user->getAuthorizationAssignmentRevision(),
            $persistedUser->getAuthorizationAssignmentRevision()
        );
        $old = $fixture->emailChangeGrantRepository->all()[0];
        self::assertFalse($old->getDelivery()->hasRecoverableMaterial());
        self::assertNull($old->getDelivery()->getClaimToken());
        self::assertNull($old->getDelivery()->getClaimedAt());
        self::assertNull($old->getDelivery()->getLeaseUntil());
        self::assertSame($before->getDelivery()->getAttemptCount(), $old->getDelivery()->getAttemptCount());
        self::assertSame($before->getDelivery()->getLastFailure(), $old->getDelivery()->getLastFailure());
        self::assertEquals($before->getDelivery()->getLastOutcomeAt(), $old->getDelivery()->getLastOutcomeAt());
        if (!$cleanupWins && $competitor === 'consume') {
            self::assertTrue($persisted->isConsumed());
            self::assertSame('next@example.test', $persistedUser->getEmail()->canonical());
            self::assertSame(
                $fixture->user->getAuthenticationVersion() + 1,
                $persistedUser->getAuthenticationVersion()
            );
            self::assertSame(
                $fixture->user->getAuthenticationAuthorityRevision() + 1,
                $persistedUser->getAuthenticationAuthorityRevision()
            );
        } else {
            self::assertSame($fixture->user->getEmail()->canonical(), $persistedUser->getEmail()->canonical());
            self::assertSame($fixture->user->getAuthenticationVersion(), $persistedUser->getAuthenticationVersion());
            self::assertSame(
                $fixture->user->getAuthenticationAuthorityRevision(),
                $persistedUser->getAuthenticationAuthorityRevision()
            );
        }

        if (!$cleanupWins && $competitor === 'replacement') {
            self::assertFalse($persisted->getId()->equals($before->getId()));
            self::assertTrue($persisted->isIssued());
            self::assertTrue($persisted->getDelivery()->hasRecoverableMaterial());
            self::assertSame(3, $persistedUser->getEmailChangeReservationRevision());
            self::assertSame(3, $persisted->getEmailChangeReservationRevision());
            self::assertSame('next@example.test', $persistedUser->getPendingEmailChange()?->canonical());
            self::assertTrue($fixture->emailChangeGrantRepository->all()[0]->isRevoked());
        } else {
            self::assertFalse($persisted->getDelivery()->hasRecoverableMaterial());
            self::assertNull($persistedUser->getPendingEmailChange());
            self::assertSame(2, $persistedUser->getEmailChangeReservationRevision());
            self::assertSame($before->getDelivery()->getAttemptCount(), $persisted->getDelivery()->getAttemptCount());
            self::assertSame($before->getDelivery()->getLastFailure(), $persisted->getDelivery()->getLastFailure());
            self::assertEquals(
                $before->getDelivery()->getLastOutcomeAt(),
                $persisted->getDelivery()->getLastOutcomeAt()
            );
            self::assertSame($cleanupWins, $persisted->isExpired());
            self::assertSame(!$cleanupWins && $competitor === 'cancel', $persisted->isRevoked());
        }

        // Replaying the old exact command cannot affect either terminal authority or an ABA successor.
        $count = count($fixture->eventDispatcher->events());
        $fixture->handler()->handle(CommandMessage::create($fixture->command($fixture->expiresAt->modify('+2 hours'))));
        self::assertSame($persisted, $fixture->current());
        self::assertSame($userState, self::userState($fixture->userRepository->getById($fixture->user->getId())));
        self::assertCount($count, $fixture->eventDispatcher->events());
        if ($cleanupWins && $competitor === 'replacement') {
            $this->requestEmail($fixture);
            $successor = $fixture->current();
            self::assertInstanceOf(EmailChangeGrant::class, $successor);
            self::assertSame(3, $successor->getEmailChangeReservationRevision());
            $fixture->handler()->handle(CommandMessage::create($fixture->command($successor->getExpiresAt())));
            self::assertSame($successor, $fixture->current());
            self::assertSame(
                'next@example.test',
                $fixture->userRepository->getById($fixture->user->getId())?->getPendingEmailChange()?->canonical()
            );
        }
    }

    #[DataProvider('emailDeliveryOrders')]
    public function test_email_delivery_winner_rolls_back_partial_expiry_and_fresh_cleanup_drains(
        string $outcome,
        bool $cleanupWins
    ): void {
        $fixture = new ExpiredCredentialFixture('email_change');
        $before = $fixture->stage('reclaimed');
        self::assertInstanceOf(EmailChangeGrant::class, $before);
        $token = $before->getDelivery()->getClaimToken();
        self::assertNotNull($token);
        $at = $fixture->issuedAt->modify('+121 seconds');
        $delivery = match ($outcome) {
            'delivered' => $before->confirmDelivery($token, $at),
            'retry' => $before->failDelivery($token, $at, CredentialDeliveryFailure::RETRYABLE_PROVIDER),
            'permanent' => $before->failDeliveryPermanently($token, $at),
            default => $before->expireDeliveryAt($fixture->expiresAt),
        };
        $emailChangeGrantRepository = $fixture->emailChangeGrantRepository;
        if ($cleanupWins) {
            $emailChangeGrantRepository = $this->proxy(
                EmailChangeGrantRepository::class,
                $emailChangeGrantRepository,
                'replace',
                $fixture
            );
        }

        // A recorded delivery outcome competes through the repository transaction seam;
        // no provider is invoked and no worker success publication is claimed here.
        $deliveryCall = static fn (): mixed => $fixture->unitOfWork->commitTransactional(
            static fn (): bool => $emailChangeGrantRepository->replace($before, $delivery)
        );
        $loserEventDispatcher = new InMemoryEventDispatcher();
        $cleanup = $fixture->handler();
        if (!$cleanupWins) {
            $cleanup = $this->pausedCleanup($fixture, $loserEventDispatcher);
        }

        $cleanupCall = static fn () => $cleanup->handle(CommandMessage::create($fixture->command()));
        $fiber = new Fiber($cleanupWins ? $deliveryCall : $cleanupCall);
        $fiber->start();
        self::assertTrue($fiber->isSuspended());
        ($cleanupWins ? $cleanupCall : $deliveryCall)();
        $persisted = $fixture->current();
        $userState = self::userState($fixture->userRepository->getById($fixture->user->getId()));
        $failure = $this->resume($fiber);
        self::assertSame($persisted, $fixture->current());
        self::assertSame($userState, self::userState($fixture->userRepository->getById($fixture->user->getId())));
        if ($cleanupWins) {
            self::assertNull($failure);
            self::assertFalse($fiber->getReturn());
            self::assertTrue($persisted->isExpired());
            self::assertNull($fixture->userRepository->getById($fixture->user->getId())?->getPendingEmailChange());
        } else {
            self::assertInstanceOf(StateConflict::class, $failure);
            self::assertSame('Email-change authority changed concurrently.', $failure->getMessage());
            self::assertSame($delivery, $persisted);
            self::assertSame(self::userState($fixture->user), $userState);
            self::assertCount(0, $fixture->eventDispatcher->events());
            self::assertNoSuccess($loserEventDispatcher);
            $fixture->handler()->handle(CommandMessage::create($fixture->command()));
        }

        $expired = $fixture->current();
        self::assertTrue($expired->isExpired());
        self::assertFalse($expired->getDelivery()->hasRecoverableMaterial());
        self::assertNull($expired->getDelivery()->getClaimToken());
        self::assertNull($fixture->userRepository->getById($fixture->user->getId())?->getPendingEmailChange());
        self::assertSame(
            2,
            $fixture->userRepository->getById($fixture->user->getId())?->getEmailChangeReservationRevision()
        );
        $expectedStatus = $delivery->getDelivery()->getStatus();
        if ($cleanupWins || $outcome === 'retry') {
            $expectedStatus = CredentialDeliveryStatus::INVALIDATED;
        }

        self::assertSame($expectedStatus, $expired->getDelivery()->getStatus());
        self::assertEquals(
            ($cleanupWins ? $before : $delivery)->getDelivery()->getLastOutcomeAt(),
            $expired->getDelivery()->getLastOutcomeAt()
        );
        self::assertSame(
            ($cleanupWins ? $before : $delivery)->getDelivery()->getLastFailure(),
            $expired->getDelivery()->getLastFailure()
        );
        self::assertCount(1, $fixture->eventDispatcher->events());
        $fixture->handler()->handle(CommandMessage::create($fixture->command()));
        self::assertSame($expired, $fixture->current());
        self::assertCount(1, $fixture->eventDispatcher->events());
        self::assertInstanceOf(EmailChangeExpired::class, $fixture->eventDispatcher->events()[0]);
    }

    private function pausedCleanup(
        ExpiredCredentialFixture $fixture,
        InMemoryEventDispatcher $eventDispatcher
    ): CommandHandler {
        return match ($fixture->purpose) {
            'activation' => new ExpireInvitationDeliveryHandler(
                $this->proxy(
                    ActivationGrantRepository::class,
                    $fixture->activationGrantRepository,
                    'replace',
                    $fixture
                ),
                $fixture->unitOfWork,
                $eventDispatcher
            ),
            'password_reset' => new ExpirePasswordResetDeliveryHandler(
                $this->proxy(
                    PasswordResetGrantRepository::class,
                    $fixture->passwordResetGrantRepository,
                    'replace',
                    $fixture
                ),
                $fixture->unitOfWork,
                $eventDispatcher
            ),
            default => new ExpireEmailChangeHandler(
                $this->proxy(
                    UserRepository::class,
                    $fixture->userRepository,
                    'replaceEmailChangeReservation',
                    $fixture
                ),
                $fixture->emailChangeGrantRepository,
                $fixture->unitOfWork,
                $eventDispatcher
            ),
        };
    }

    private function replacement(
        ExpiredCredentialFixture $fixture,
        bool $pause,
        InMemoryEventDispatcher $eventDispatcher
    ): Closure {
        $auditEvidenceRepository = new InMemoryAuditEvidenceRepository($fixture->unitOfWork);
        $clock = new FixedClock($fixture->expiresAt->format('c'));
        if ($fixture->purpose === 'activation') {
            $passwordResetGrantRepository = $fixture->activationGrantRepository;
            if ($pause) {
                $passwordResetGrantRepository = $this->proxy(
                    ActivationGrantRepository::class,
                    $passwordResetGrantRepository,
                    'replaceWithSuccessor',
                    $fixture
                );
            }

            $handler = new ResendInvitationDeliveryHandler(
                $passwordResetGrantRepository,
                $fixture->unitOfWork,
                new FixedCredentialGenerator('replacement'),
                new PrefixInvitationDeliveryCipher(),
                $clock,
                $eventDispatcher,
                $auditEvidenceRepository
            );

            return static fn () => $handler->handle(CommandMessage::create(new ResendInvitationDelivery(
                UserId::generate(),
                $fixture->user->getId()
            )));
        }

        $passwordResetGrantRepository = $fixture->passwordResetGrantRepository;
        if ($pause) {
            $passwordResetGrantRepository = $this->proxy(
                PasswordResetGrantRepository::class,
                $passwordResetGrantRepository,
                'replaceWithSuccessor',
                $fixture
            );
        }

        $handler = new RequestPasswordResetHandler(
            $fixture->userRepository,
            $passwordResetGrantRepository,
            $fixture->unitOfWork,
            new FixedPasswordResetCredentialGenerator('replacement'),
            new PrefixPasswordResetDeliveryCipher(),
            $clock,
            $eventDispatcher,
            $auditEvidenceRepository
        );

        return static fn () => $handler->handle(CommandMessage::create(new RequestPasswordReset(
            $fixture->user->getEmail()
        )));
    }

    private function emailCompetitor(
        ExpiredCredentialFixture $fixture,
        string $competitor,
        bool $pause,
        InMemoryEventDispatcher $eventDispatcher,
        InMemoryEmailChangeTransitionParticipant $participant
    ): Closure {
        $userRepository = $fixture->userRepository;
        $emailChangeGrantRepository = $fixture->emailChangeGrantRepository;
        if ($pause) {
            if ($competitor === 'consume') {
                $emailChangeGrantRepository = $this->proxy(
                    EmailChangeGrantRepository::class,
                    $emailChangeGrantRepository,
                    'replace',
                    $fixture
                );
            } else {
                $userRepository = $this->proxy(
                    UserRepository::class,
                    $userRepository,
                    'replaceEmailChangeReservation',
                    $fixture
                );
            }
        }

        $auditEvidenceRepository = new InMemoryAuditEvidenceRepository($fixture->unitOfWork);
        // Confirmation reads a trusted time before expiry, then loses or wins against later cleanup.
        $clock = new FixedClock($fixture->expiresAt->modify('-1 microsecond')->format('Y-m-d\TH:i:s.uP'));
        if ($competitor === 'consume') {
            $refreshSessionRepository = new InMemoryRefreshSessionRepository($fixture->unitOfWork);
            $service = new EmailChangeConfirmation(
                $userRepository,
                $emailChangeGrantRepository,
                $fixture->passwordResetGrantRepository,
                new SessionRevocationService($refreshSessionRepository),
                $fixture->unitOfWork,
                $clock,
                $eventDispatcher,
                $auditEvidenceRepository,
                $participant
            );

            return static fn () => $service->confirmEmail($fixture->user->getId(), 'fixture', AnonymousId::generate());
        }

        $handler = new CancelEmailChangeHandler(
            $userRepository,
            $emailChangeGrantRepository,
            new EmailChangeService\FixedEmailChangeAdministrationAuthorization(true),
            $fixture->unitOfWork,
            $clock,
            $eventDispatcher,
            $auditEvidenceRepository
        );

        return function () use ($fixture, $handler, $competitor, $participant): void {
            $handler->handle(CommandMessage::create(new CancelEmailChange(
                $fixture->user->getId(),
                $fixture->user->getId(),
                $fixture->initial->getId()
            )));
            if ($competitor === 'replacement') {
                $this->requestEmail($fixture, $participant);
            }
        };
    }

    private function requestEmail(
        ExpiredCredentialFixture $fixture,
        ?InMemoryEmailChangeTransitionParticipant $participant = null
    ): void {
        $handler = new RequestEmailChangeHandler(
            $fixture->userRepository,
            $fixture->emailChangeGrantRepository,
            new EmailChangeService\FixedEmailChangeAdministrationAuthorization(true),
            $fixture->unitOfWork,
            new EmailChangeService\FixedEmailChangeCredentialGenerator('replacement'),
            new EmailChangeService\PrefixEmailChangeDeliveryCipher(),
            new FixedClock($fixture->expiresAt->format('Y-m-d\TH:i:s.uP')),
            $fixture->eventDispatcher,
            new InMemoryAuditEvidenceRepository($fixture->unitOfWork),
            $participant
        );
        $handler->handle(CommandMessage::create(new RequestEmailChange(
            $fixture->user->getId(),
            $fixture->user->getId(),
            EmailAddress::fromString('next@example.test')
        )));
    }

    /**
     * Delegates the actual repository contract and pauses once before its first CAS write
     *
     * @template T of object
     * @param class-string<T> $interface
     * @param T $targetRepository
     * @return T
     */
    private function proxy(
        string $interface,
        object $targetRepository,
        string $pauseMethod,
        ExpiredCredentialFixture $fixture
    ): object {
        $proxy = $this->createStub($interface);
        $armed = true;
        foreach (get_class_methods($interface) as $method) {
            $proxy->method($method)->willReturnCallback(static function (...$arguments) use (
                $targetRepository,
                $method,
                $pauseMethod,
                $fixture,
                &$armed
            ): mixed {
                if ($armed && $method === $pauseMethod) {
                    $armed = false;
                    $fixture->unitOfWork->suspendBeforeFirstWrite();
                }

                return $targetRepository->{$method}(...$arguments);
            });
        }

        return $proxy;
    }

    /** @param Fiber<mixed, mixed, mixed, mixed> $fiber */
    private function resume(Fiber $fiber): ?Throwable
    {
        try {
            $fiber->resume();

            return null;
        } catch (Throwable $throwable) {
            return $throwable;
        } finally {
            self::assertTrue($fiber->isTerminated());
        }
    }

    /** @return list<mixed> */
    private static function userState(?User $user): array
    {
        self::assertInstanceOf(User::class, $user);

        return [
            $user->getId()->toString(), $user->getEmail()->canonical(), $user->getState(),
            $user->getPasswordHash()?->toString(), $user->getAuthenticationVersion(),
            $user->getAuthenticationAuthorityRevision(), $user->getAuthorizationAssignmentRevision(),
            array_map(static fn (RoleId $id): string => $id->toString(), $user->getRoleIds()),
            $user->getCanonicalEmailRevision(), $user->getPendingEmailChange()?->canonical(),
            $user->getEmailChangeReservationRevision(), $user->getCreatedAt()->format('Y-m-d\\TH:i:s.uP'),
            $user->getUpdatedAt()->format('Y-m-d\\TH:i:s.uP')
        ];
    }

    private static function assertNoSuccess(InMemoryEventDispatcher $eventDispatcher): void
    {
        foreach ($eventDispatcher->events() as $event) {
            self::assertTrue($event instanceof CommandFailedEvent || $event instanceof RedactedCommandFailed);
        }
    }

    /** @return list<array{string, string}> */
    public static function cleanupWorkers(): array
    {
        return [
            ['activation', 'worker:a'], ['activation', 'worker:b'],
            ['password_reset', 'worker:a'], ['password_reset', 'worker:b'],
            ['email_change', 'worker:a'], ['email_change', 'worker:b']
        ];
    }

    /** @return list<array{string, bool}> */
    public static function replacementOrders(): array
    {
        return [['activation', true], ['activation', false], ['password_reset', true], ['password_reset', false]];
    }

    /** @return list<array{string, bool}> */
    public static function emailDeliveryOrders(): array
    {
        return [
            ['delivered', true], ['delivered', false], ['retry', true], ['retry', false],
            ['permanent', true], ['permanent', false], ['delivery-expired', true], ['delivery-expired', false]
        ];
    }

    /** @return list<array{string, bool}> */
    public static function emailOrders(): array
    {
        return [
            ['cancel', true], ['cancel', false],
            ['consume', true], ['consume', false],
            ['replacement', true], ['replacement', false]
        ];
    }
}
