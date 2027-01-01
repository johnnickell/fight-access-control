<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\User\CommandHandler;

use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\User\CommandHandler\InvitePendingUserHandler;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrant;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationOrigin;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditAction;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditEvidence;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPermissionDefinition;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedRoleDefinition;
use Fight\AccessControl\Domain\AccessControl\Permission\Permission;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionId;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionName;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionTier;
use Fight\AccessControl\Domain\AccessControl\User\Command\InvitePendingUser;
use Fight\AccessControl\Domain\AccessControl\User\Event\UserInvited;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\AccessControl\Domain\AccessControl\User\UserState;
use Fight\Common\Application\Error\Exception\StateConflict;
use Fight\Common\Domain\Messaging\Command\CommandMessage;
use Fight\Common\Domain\Messaging\Event\CommandFailedEvent;
use Fight\Common\Domain\Value\Internet\EmailAddress;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Repository\InMemoryActivationGrantRepository;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\FixedCredentialGenerator;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\PrefixInvitationDeliveryCipher;
use Fight\Test\AccessControl\Application\AccessControl\Audit\Repository\InMemoryAuditEvidenceRepository;
use Fight\Test\AccessControl\Application\AccessControl\Event\InMemoryEventDispatcher;
use Fight\Test\AccessControl\Application\AccessControl\Permission\Repository\InMemoryPermissionRepository;
use Fight\Test\AccessControl\Application\AccessControl\Role\Repository\InMemoryRoleRepository;
use Fight\Test\AccessControl\Application\AccessControl\Timing\Service\FixedClock;
use Fight\Test\AccessControl\Application\AccessControl\User\InMemoryUnitOfWork;
use Fight\Test\AccessControl\Application\AccessControl\User\Repository\InMemoryUserRepository;
use Fight\Test\AccessControl\Domain\AccessControl\User\UserFixture;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(InvitePendingUserHandler::class)]
#[CoversClass(ActivationGrant::class)]
#[CoversClass(AuditEvidence::class)]
#[CoversClass(InvitePendingUser::class)]
#[CoversClass(UserInvited::class)]
#[CoversClass(User::class)]
final class InvitePendingUserHandlerTest extends TestCase
{
    private InMemoryUnitOfWork $unitOfWork;

    private InMemoryRoleRepository $roleRepository;

    private InvitationPolicyFixture $baseline;

    protected function setUp(): void
    {
        $this->unitOfWork = new InMemoryUnitOfWork();
        $this->roleRepository = new InMemoryRoleRepository($this->unitOfWork);
        $this->baseline = new InvitationPolicyFixture($this->roleRepository, $this->managedPermission('VIEW_PROFILE'));
    }

    /**
     * @return iterable<string, array{UserState}>
     */
    public static function reservingUserStates(): iterable
    {
        yield 'pending activation' => [UserState::PENDING_ACTIVATION];
        yield 'active' => [UserState::ACTIVE];
        yield 'disabled' => [UserState::DISABLED];
        yield 'deleted' => [UserState::DELETED];
    }

    public function test_it_records_an_invitation_and_emits_a_domain_event_after_commit(): void
    {
        $userRepository = new InMemoryUserRepository($this->unitOfWork);
        $activationGrantRepository = new InMemoryActivationGrantRepository($this->unitOfWork);
        $auditEvidenceRepository = new InMemoryAuditEvidenceRepository($this->unitOfWork);
        $eventDispatcher = new InMemoryEventDispatcher(function (): void {
            self::assertTrue($this->unitOfWork->transactionCompleted);
            self::assertFalse($this->unitOfWork->transactionActive);
        });
        $handler = $this->handler(
            $userRepository,
            $activationGrantRepository,
            $auditEvidenceRepository,
            $eventDispatcher
        );
        $userId = UserId::generate();
        $actorId = UserId::generate();

        $message = CommandMessage::create(new InvitePendingUser(
            $actorId,
            $userId,
            EmailAddress::fromString('Alice@example.test')
        ));
        $handler->handle($message);

        self::assertSame(InvitePendingUser::class, InvitePendingUserHandler::commandRegistration());
        self::assertSame(1, $this->unitOfWork->transactions);
        self::assertCount(1, $userRepository->all());
        self::assertCount(1, $activationGrantRepository->all());
        self::assertCount(1, $auditEvidenceRepository->all());
        self::assertCount(1, $eventDispatcher->events());
        self::assertSame($userId, $userRepository->all()[0]->getId());
        self::assertSame('alice@example.test', $userRepository->all()[0]->getEmail()->canonical());
        self::assertSame(UserState::PENDING_ACTIVATION, $userRepository->all()[0]->getState());
        self::assertCount(1, $userRepository->all()[0]->getRoleIds());
        self::assertTrue($userRepository->all()[0]->hasRole($this->baseline->role->getId()));
        self::assertSame($userId, $activationGrantRepository->all()[0]->getUserId());
        self::assertSame(ActivationOrigin::PRIVATE_INVITATION, $activationGrantRepository->all()[0]->getOrigin());
        self::assertSame($userId, $activationGrantRepository->all()[0]->getDelivery()->getUserId());
        self::assertTrue($activationGrantRepository->all()[0]->getDelivery()->hasRecoverableMaterial());
        self::assertSame(AuditAction::USER_INVITED, $auditEvidenceRepository->all()[0]->action());
        self::assertSame(
            $message->id()->toString(),
            $auditEvidenceRepository->all()[0]->toArray()['correlation']['message_id']
        );
        self::assertSame($userId, $auditEvidenceRepository->all()[0]->getSubject()->getId());
        self::assertSame($actorId, $auditEvidenceRepository->all()[0]->actorId());
        self::assertInstanceOf(UserInvited::class, $eventDispatcher->events()[0]);
    }

    #[DataProvider('reservingUserStates')]
    public function test_it_rejects_every_existing_lifecycle_email_reservation(UserState $state): void
    {
        $userRepository = new InMemoryUserRepository($this->unitOfWork);
        $userRepository->add(UserFixture::withState('alice@example.test', $state));
        $grants = new InMemoryActivationGrantRepository($this->unitOfWork);
        $audit = new InMemoryAuditEvidenceRepository($this->unitOfWork);

        $eventDispatcher = new InMemoryEventDispatcher();
        $handler = $this->handler(
            $userRepository,
            $grants,
            $audit,
            $eventDispatcher
        );

        $this->expectException(StateConflict::class);
        try {
            $handler->handle(CommandMessage::create(new InvitePendingUser(
                UserId::generate(),
                UserId::generate(),
                EmailAddress::fromString('ALICE@example.test')
            )));
        } finally {
            self::assertCount(1, $userRepository->all());
            self::assertSame([], $grants->all());
            self::assertSame([], $audit->all());
            self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        }
    }

    public function test_it_refuses_to_create_an_invitation_without_the_configured_managed_role(): void
    {
        $otherBaseline = new InvitationPolicyFixture(new InMemoryRoleRepository());
        $users = new InMemoryUserRepository($this->unitOfWork);
        $grants = new InMemoryActivationGrantRepository($this->unitOfWork);
        $audit = new InMemoryAuditEvidenceRepository($this->unitOfWork);
        $events = new InMemoryEventDispatcher();
        $message = CommandMessage::create(new InvitePendingUser(
            UserId::generate(),
            UserId::generate(),
            EmailAddress::fromString('alice@example.test')
        ));

        foreach ([new ManagedPolicy([], []), $otherBaseline->policy] as $policy) {
            try {
                $this->handler($users, $grants, $audit, $events, $policy)->handle($message);
                self::fail('A similarly named or unconfigured Role is not the configured baseline.');
            } catch (LogicException) {
                self::assertFalse($this->unitOfWork->transactionCompleted);
                self::assertSame([], $users->all());
                self::assertSame([], $grants->all());
                self::assertSame([], $audit->all());
                self::assertNull($this->roleRepository->getById($otherBaseline->role->getId()));
            }
        }
    }

    public function test_it_refuses_an_invitation_when_the_managed_role_has_a_substituted_permission(): void
    {
        $configuredPermission = $this->managedPermission('VIEW_HELP');
        $storedRole = $this->baseline->role;
        $policy = new ManagedPolicy(
            [...$this->baseline->policy->getPermissions(), $configuredPermission],
            [new ManagedRoleDefinition($storedRole->getId(), $storedRole->getName(), [$configuredPermission->getId()])]
        );
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::never())->method('addWithRoleAssignments');
        $grants = new InMemoryActivationGrantRepository($this->unitOfWork);
        $audit = new InMemoryAuditEvidenceRepository($this->unitOfWork);
        $events = new InMemoryEventDispatcher();

        $message = CommandMessage::create(new InvitePendingUser(
            UserId::generate(),
            UserId::generate(),
            EmailAddress::fromString('alice@example.test')
        ));
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The invitation Role catalog does not match managed ROLE_USER.');
        try {
            $this->handler($users, $grants, $audit, $events, $policy)->handle($message);
        } finally {
            self::assertFalse($this->unitOfWork->transactionCompleted);
            self::assertSame([], $grants->all());
            self::assertSame([], $audit->all());
            self::assertCount(1, $events->events());
            self::assertInstanceOf(CommandFailedEvent::class, $events->events()[0]);
        }
    }

    public function test_it_reports_a_role_reference_conflict_without_staging_delivery(): void
    {
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::once())->method('addWithRoleAssignments')->with(
            self::callback(fn(User $user): bool => $user->hasRole($this->baseline->role->getId())),
            [$this->baseline->role]
        )->willReturn(false);
        $grants = new InMemoryActivationGrantRepository($this->unitOfWork);
        $audit = new InMemoryAuditEvidenceRepository($this->unitOfWork);
        $events = new InMemoryEventDispatcher();

        $this->expectException(StateConflict::class);
        try {
            $message = CommandMessage::create(new InvitePendingUser(
                UserId::generate(),
                UserId::generate(),
                EmailAddress::fromString('alice@example.test')
            ));
            $this->handler($users, $grants, $audit, $events)->handle($message);
        } finally {
            self::assertSame([], $grants->all());
            self::assertSame([], $audit->all());
            self::assertInstanceOf(CommandFailedEvent::class, $events->events()[0]);
        }
    }

    public function test_it_rolls_back_every_durable_invitation_record_when_a_late_save_fails(): void
    {
        $userRepository = new InMemoryUserRepository($this->unitOfWork);
        $grants = new InMemoryActivationGrantRepository($this->unitOfWork);
        $audit = new InMemoryAuditEvidenceRepository($this->unitOfWork, failAfterSave: true);
        $eventDispatcher = new InMemoryEventDispatcher();
        $handler = $this->handler($userRepository, $grants, $audit, $eventDispatcher);

        $this->expectException(RuntimeException::class);
        try {
            $handler->handle(CommandMessage::create(new InvitePendingUser(
                UserId::generate(),
                UserId::generate(),
                EmailAddress::fromString('alice@example.test')
            )));
        } finally {
            self::assertSame([], $userRepository->all());
            self::assertFalse($userRepository->hasRoleAssignment($this->baseline->role->getId()));
            self::assertSame([], $grants->all());
            self::assertSame([], $audit->all());
            self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        }
    }

    public function test_it_reads_the_current_time_for_each_invitation(): void
    {
        $activationGrantRepository = new InMemoryActivationGrantRepository();
        $clock = new FixedClock(
            '2026-08-18T12:00:00+00:00',
            '2026-08-19T12:00:00+00:00'
        );
        $handler = new InvitePendingUserHandler(
            new InMemoryUserRepository($this->unitOfWork),
            $activationGrantRepository,
            $this->unitOfWork,
            new FixedCredentialGenerator('activate-once'),
            new PrefixInvitationDeliveryCipher(),
            $clock,
            new InMemoryEventDispatcher(),
            new InMemoryAuditEvidenceRepository(),
            $this->baseline->policy,
            $this->roleRepository
        );

        $handler->handle(CommandMessage::create(new InvitePendingUser(
            UserId::generate(),
            UserId::generate(),
            EmailAddress::fromString('alice@example.test')
        )));
        $handler->handle(CommandMessage::create(new InvitePendingUser(
            UserId::generate(),
            UserId::generate(),
            EmailAddress::fromString('bob@example.test')
        )));

        $activationGrants = $activationGrantRepository->all();

        self::assertSame(2, $clock->calls());
        self::assertSame('2026-08-25T12:00:00+00:00', $activationGrants[0]->getExpiresAt()->format(DATE_ATOM));
        self::assertSame('2026-08-26T12:00:00+00:00', $activationGrants[1]->getExpiresAt()->format(DATE_ATOM));
    }

    public function test_it_rejects_an_initial_activation_generation_race(): void
    {
        $eventDispatcher = new InMemoryEventDispatcher();
        $handler = $this->handler(
            new InMemoryUserRepository($this->unitOfWork),
            new InMemoryActivationGrantRepository($this->unitOfWork, addSucceeds: false),
            new InMemoryAuditEvidenceRepository($this->unitOfWork),
            $eventDispatcher
        );

        $this->expectException(LogicException::class);
        try {
            $handler->handle(CommandMessage::create(new InvitePendingUser(
                UserId::generate(),
                UserId::generate(),
                EmailAddress::fromString('alice@example.test')
            )));
        } finally {
            self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        }
    }

    public function test_notification_failure_preserves_atomic_and_committed_invitation_outcomes(): void
    {
        foreach (['audit', 'commit', 'publication'] as $phase) {
            $this->setUp();
            $unitOfWork = $this->unitOfWork;
            $userRepository = new InMemoryUserRepository($unitOfWork);
            $activationGrantRepository = new InMemoryActivationGrantRepository($unitOfWork);
            $auditEvidenceRepository = new InMemoryAuditEvidenceRepository(
                $unitOfWork,
                failAfterSave: $phase === 'audit'
            );
            $primary = new RuntimeException('Synthetic operation detail. activate-once ciphertext:activate-once');
            if ($phase === 'commit') {
                $unitOfWork->beforeCommit = static fn(): never => throw $primary;
            }

            $attempts = [];
            $eventDispatcher = new InMemoryEventDispatcher(static function ($event) use (&$attempts, $primary): void {
                $attempts[] = $event;
                if ($event instanceof UserInvited) {
                    throw $primary;
                }

                throw new RuntimeException('Synthetic notification failure.');
            });
            $command = new InvitePendingUser(
                UserId::generate(),
                UserId::generate(),
                EmailAddress::fromString('person@example.test')
            );
            $caught = null;
            try {
                $this->handler(
                    $userRepository,
                    $activationGrantRepository,
                    $auditEvidenceRepository,
                    $eventDispatcher
                )->handle(
                    CommandMessage::create($command)
                );
            } catch (RuntimeException $exception) {
                $caught = $exception;
            }

            $expected = $primary;
            if ($phase === 'audit') {
                $expected = $auditEvidenceRepository->failure();
            }

            self::assertSame($expected, $caught);
            $committed = $phase === 'publication';
            self::assertCount((int) $committed, $userRepository->all());
            self::assertCount((int) $committed, $activationGrantRepository->all());
            self::assertCount((int) $committed, $auditEvidenceRepository->all());
            self::assertSame($committed, $unitOfWork->transactionCompleted);
            self::assertFalse($unitOfWork->transactionActive);
            self::assertCount(1 + (int) $committed, $attempts);
            $failure = $attempts[array_key_last($attempts)];
            self::assertInstanceOf(CommandFailedEvent::class, $failure);
            self::assertSame($command, $failure->getCommand());
            self::assertSame('User invitation failed.', $failure->getErrorMessage());
            self::assertStringNotContainsString('activate-once', serialize($failure->toArray()));
            if ($committed) {
                self::assertSame(UserState::PENDING_ACTIVATION, $userRepository->all()[0]->getState());
                self::assertTrue($activationGrantRepository->all()[0]->isIssued());
                self::assertTrue($activationGrantRepository->all()[0]->getDelivery()->hasRecoverableMaterial());
                self::assertSame('user.invited', $auditEvidenceRepository->all()[0]->action()->value);
            }
        }
    }

    private function managedPermission(string $name): ManagedPermissionDefinition
    {
        $id = PermissionId::generate();
        $permissionName = PermissionName::fromString($name);
        $tier = PermissionTier::ADMIN_SAFE;
        new InMemoryPermissionRepository($this->unitOfWork)->add(
            Permission::defineManaged($id, $permissionName, $tier, new DateTimeImmutable('2030-01-01T00:00:00Z'))
        );

        return new ManagedPermissionDefinition($id, $permissionName, $tier);
    }

    private function handler(
        UserRepository $userRepository,
        InMemoryActivationGrantRepository $activationGrantRepository,
        InMemoryAuditEvidenceRepository $auditEvidenceRepository,
        InMemoryEventDispatcher $eventDispatcher,
        ?ManagedPolicy $managedPolicy = null
    ): InvitePendingUserHandler {
        return new InvitePendingUserHandler(
            $userRepository,
            $activationGrantRepository,
            $this->unitOfWork,
            new FixedCredentialGenerator('activate-once'),
            new PrefixInvitationDeliveryCipher(),
            new FixedClock('2026-08-18T12:00:00+00:00'),
            $eventDispatcher,
            $auditEvidenceRepository,
            $managedPolicy ?? $this->baseline->policy,
            $this->roleRepository
        );
    }
}
