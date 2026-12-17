<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\Bootstrap\CommandHandler;

use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\CommandHandler\DeliverUserInvitationHandler;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\CommandHandler\ResendInvitationDeliveryHandler;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\CommandHandler\RetryInvitationDeliveryHandler;
use Fight\AccessControl\Application\AccessControl\CredentialDelivery\Service\CredentialDeliveryInvocation;
use Fight\AccessControl\Application\AccessControl\CredentialDelivery\Service\CredentialDeliveryOutcome;
use Fight\AccessControl\Application\AccessControl\Timing\Service\Clock;
use Fight\AccessControl\Application\AccessControl\User\CommandHandler\CorrectPendingInvitationHandler;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationCredential;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationDeliveryId;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrant;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationOrigin;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Command\DeliverUserInvitation;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Command\ResendInvitationDelivery;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Command\RetryInvitationDelivery;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Exception\ActivationGrantException;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\FindInvitationDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\InvitationDeliveryStatusView;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\User\Command\CorrectPendingInvitation;
use Fight\AccessControl\Domain\AccessControl\User\Query\GetUserById;
use Fight\Common\Application\Error\Exception\StateConflict;
use Fight\Common\Application\Repository\TransactionalUnitOfWork;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Common\Domain\Messaging\Command\CommandMessage;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Repository\InMemoryActivationGrantRepository;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\FixedCredentialGenerator;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\PrefixInvitationDeliveryCipher;
use Fight\Test\AccessControl\Application\AccessControl\CredentialDelivery\Service\RecordingCredentialDeliveryProvider;
use Fight\Test\AccessControl\Application\AccessControl\Event\InMemoryEventDispatcher;
use Fight\Test\AccessControl\Application\AccessControl\Timing\Service\FixedClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ActivationGrant::class)]
#[CoversClass(CorrectPendingInvitationHandler::class)]
#[CoversClass(ResendInvitationDelivery::class)]
#[CoversClass(ResendInvitationDeliveryHandler::class)]
#[CoversClass(RetryInvitationDelivery::class)]
#[CoversClass(RetryInvitationDeliveryHandler::class)]
final class BootstrapInvitationRecoveryTest extends TestCase
{
    public function test_post_commit_delivery_retry_and_replacement_are_bound_to_the_exact_invitation(): void
    {
        $fixture = new BootstrapFixture();
        $command = $fixture->command();
        $generation = null;
        $provider = new RecordingCredentialDeliveryProvider([
            CredentialDeliveryOutcome::RETRYABLE_FAILURE,
            CredentialDeliveryOutcome::PERMANENT_FAILURE
        ], onDeliver: static function (CredentialDeliveryInvocation $invocation) use ($fixture, &$generation): void {
            self::assertFalse($fixture->unitOfWork->transactionActive);
            self::assertFalse($fixture->guardHeld);
            self::assertNotNull($fixture->evidence);
            self::assertSame($generation->toString(), $invocation->getIdempotencyId());
        });
        $fixture->bus()->execute($command);
        self::assertCount(0, $provider->invocations());
        $before = $fixture->queries->fetch(new GetUserById($command->getUserId()));
        $evidence = $fixture->evidence;
        $generation = $evidence->activationDeliveryId;
        $worker = $this->worker($fixture, $provider);
        $delivery = new DeliverUserInvitation($command->getSystemId(), $command->getUserId(), $generation);
        $worker->handle(CommandMessage::create($delivery));
        $retry = new RetryInvitationDeliveryHandler(
            $fixture->grants,
            $fixture->unitOfWork,
            new FixedClock(BootstrapFixture::NOW),
            new InMemoryEventDispatcher()
        );
        foreach ([null, ActivationDeliveryId::generate()] as $wrongTarget) {
            $this->assertRefused(static fn() => $retry->handle(CommandMessage::create(new RetryInvitationDelivery(
                $command->getSystemId(),
                $command->getUserId(),
                $wrongTarget
            ))));
        }

        $exactRetry = new RetryInvitationDelivery($command->getSystemId(), $command->getUserId(), $generation);
        $retry->handle(CommandMessage::create(RetryInvitationDelivery::fromArray($exactRetry->toArray())));
        self::assertSame(
            CredentialDeliveryStatus::PENDING,
            $fixture->grants->getByDeliveryId($generation)?->getDelivery()->getStatus()
        );
        $resend = $this->resend($fixture, BootstrapFixture::NOW);
        $exactResend = new ResendInvitationDelivery($command->getSystemId(), $command->getUserId(), $generation);
        $this->assertRefused(static fn() => $resend->handle(CommandMessage::create($exactResend)));

        $worker->handle(CommandMessage::create($delivery));
        self::assertCount(2, $provider->invocations());
        $failed = $fixture->queries->fetch(new FindInvitationDeliveryStatus($command->getUserId()));
        self::assertInstanceOf(InvitationDeliveryStatusView::class, $failed);
        self::assertSame(CredentialDeliveryStatus::PERMANENT_FAILURE, $failed->getStatus());
        self::assertEquals($generation, $failed->getActivationDeliveryId());
        self::assertStringNotContainsString('bootstrap-test-credential', json_encode($failed->toArray()));
        $this->assertRefused(static fn() => $retry->handle(CommandMessage::create($exactRetry)));
        $this->assertRefused(static fn() => $resend->handle(CommandMessage::create(new ResendInvitationDelivery(
            $command->getSystemId(),
            $command->getUserId()
        ))));
        $expired = $this->resend($fixture, '2030-01-08T00:00:00Z');
        $this->assertRefused(static fn() => $expired->handle(CommandMessage::create($exactResend)));

        $resend->handle(CommandMessage::create(ResendInvitationDelivery::fromArray($exactResend->toArray())));

        $original = $fixture->grants->getByDeliveryId($generation);
        self::assertTrue($original?->isRevoked());
        $replacement = $fixture->grants->getLatestByUserId($command->getUserId());
        self::assertTrue($replacement?->isBootstrap());
        self::assertTrue($fixture->grants->restart()->getLatestByUserId($command->getUserId())?->isBootstrap());
        self::assertFalse($generation->equals($replacement->getDelivery()->getId()));
        self::assertEquals($command->getEmail(), $replacement->getDelivery()->getEmail());
        self::assertEquals($before, $fixture->queries->fetch(new GetUserById($command->getUserId())));
        self::assertSame($evidence, $fixture->evidence);
        $this->assertRefused(static fn() => $resend->handle(CommandMessage::create($exactResend)));
        $this->assertRefused(static fn() => $retry->handle(CommandMessage::create($exactRetry)));
        self::assertCount(2, $fixture->grants->all());

        $user = $fixture->users->getById($command->getUserId());
        $withoutSuperAdmin = clone $user;
        $withoutSuperAdmin->removeRole($fixture->superAdminRole->getId(), new DateTimeImmutable(BootstrapFixture::NOW));
        self::assertTrue($fixture->users->replaceRoleAssignments($user, $withoutSuperAdmin));
        self::assertFalse($fixture->users->hasRoleAssignment($fixture->superAdminRole->getId()));
        $this->assertRefused(static fn() => $fixture->bus()->execute($fixture->command('second@example.test')));
        self::assertCount(1, $fixture->users->all());
    }

    #[DataProvider('resendDelays')]
    public function test_resend_crossing_expiry_leaves_bootstrap_generation_unchanged(bool $delayAtWriteFence): void
    {
        $fixture = new BootstrapFixture();
        $command = $fixture->command();
        $fixture->bus()->execute($command);
        $deliveryId = $fixture->evidence->activationDeliveryId;
        $this->worker($fixture, new RecordingCredentialDeliveryProvider([
            CredentialDeliveryOutcome::PERMANENT_FAILURE
        ]))->handle(CommandMessage::create(new DeliverUserInvitation(
            $command->getSystemId(),
            $command->getUserId(),
            $deliveryId
        )));
        $predecessor = $fixture->grants->getByDeliveryId($deliveryId);
        self::assertSame(CredentialDeliveryStatus::PERMANENT_FAILURE, $predecessor->getDelivery()->getStatus());
        $expiry = $predecessor->getExpiresAt();
        $now = $expiry->modify('-1 second');
        $clock = $this->createStub(Clock::class);
        $clock->method('now')->willReturnCallback(static function () use (&$now): DateTimeImmutable {
            return $now;
        });
        $advanceToExpiry = static function () use (&$now, $expiry): void {
            $now = $expiry;
        };
        $grants = new InMemoryActivationGrantRepository(
            $fixture->unitOfWork,
            activationGrantRepository: $fixture->grants,
            beforeSuccessor: $delayAtWriteFence ? $advanceToExpiry : null,
            clock: $clock
        );
        $unitOfWork = $this->createStub(TransactionalUnitOfWork::class);
        $unitOfWork->method('commitTransactional')->willReturnCallback(static function (callable $operation) use (
            $fixture,
            $delayAtWriteFence,
            $advanceToExpiry
        ): mixed {
            if (!$delayAtWriteFence) {
                $advanceToExpiry();
            }

            return $fixture->unitOfWork->commitTransactional($operation);
        });
        $handler = new ResendInvitationDeliveryHandler(
            $grants,
            $unitOfWork,
            new FixedCredentialGenerator('replacement-test-credential'),
            new PrefixInvitationDeliveryCipher(),
            $clock,
            new InMemoryEventDispatcher()
        );
        $request = new ResendInvitationDelivery($command->getSystemId(), $command->getUserId(), $deliveryId);

        $this->assertRefused(static fn() => $handler->handle(CommandMessage::create($request)));

        self::assertSame($expiry, $now);
        self::assertSame([$predecessor], $fixture->grants->all());
    }

    public static function resendDelays(): iterable
    {
        yield 'transaction entry reaches expiry' => [false];
        yield 'write fence reaches expiry' => [true];
    }

    public function test_address_correction_does_not_retarget_a_bootstrap_invitation(): void
    {
        $fixture = new BootstrapFixture();
        $command = $fixture->command();
        $fixture->bus()->execute($command);
        $handler = new CorrectPendingInvitationHandler(
            $fixture->users,
            $fixture->grants,
            $fixture->unitOfWork,
            new FixedCredentialGenerator('replacement-test-credential'),
            new PrefixInvitationDeliveryCipher(),
            new FixedClock(BootstrapFixture::NOW),
            new InMemoryEventDispatcher()
        );
        $this->assertRefused(static fn() => $handler->handle(CommandMessage::create(new CorrectPendingInvitation(
            $fixture->command()->getUserId(),
            $command->getUserId(),
            $fixture->command('different@example.test')->getEmail()
        ))));
        self::assertEquals($command->getEmail(), $fixture->users->getById($command->getUserId())?->getEmail());
        self::assertCount(1, $fixture->grants->all());
    }

    public function test_bootstrap_marker_cannot_be_combined_with_public_registration(): void
    {
        $command = new BootstrapFixture()->command();
        $this->expectException(ActivationGrantException::class);
        ActivationGrant::issue(
            ActivationOrigin::REGISTRATION,
            $command->getUserId(),
            ActivationCredential::fromString('test-activation'),
            new DateTimeImmutable(BootstrapFixture::NOW),
            new DateTimeImmutable('2030-01-08T00:00:00Z'),
            $command->getEmail(),
            'ciphertext:test-activation',
            bootstrap: true
        );
    }

    #[DataProvider('recoveryCommands')]
    public function test_expected_invitation_id_when_present_must_be_a_string(string $messageClass): void
    {
        $command = new BootstrapFixture()->command();
        $this->expectException(DomainException::class);
        $messageClass::fromArray([
            'actor_kind'                      => 'system',
            'actor_id'                        => $command->getSystemId()->toString(),
            'user_id'                         => $command->getUserId()->toString(),
            'expected_activation_delivery_id' => null
        ]);
    }

    public static function recoveryCommands(): iterable
    {
        yield 'retry' => [RetryInvitationDelivery::class];
        yield 'resend' => [ResendInvitationDelivery::class];
    }

    private function worker(
        BootstrapFixture $fixture,
        RecordingCredentialDeliveryProvider $provider
    ): DeliverUserInvitationHandler {
        return new DeliverUserInvitationHandler(
            $fixture->grants,
            $fixture->unitOfWork,
            new PrefixInvitationDeliveryCipher(),
            $provider,
            new FixedClock(BootstrapFixture::NOW),
            new InMemoryEventDispatcher()
        );
    }

    private function resend(BootstrapFixture $fixture, string $now): ResendInvitationDeliveryHandler
    {
        return new ResendInvitationDeliveryHandler(
            $fixture->grants,
            $fixture->unitOfWork,
            new FixedCredentialGenerator('replacement-test-credential'),
            new PrefixInvitationDeliveryCipher(),
            new FixedClock($now),
            new InMemoryEventDispatcher()
        );
    }

    private function assertRefused(callable $operation): void
    {
        try {
            $operation();
            self::fail('Expected a state conflict.');
        } catch (StateConflict) {
            $this->addToAssertionCount(1);
        }
    }
}
