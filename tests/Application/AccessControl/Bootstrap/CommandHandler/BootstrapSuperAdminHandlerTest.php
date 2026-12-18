<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\Bootstrap\CommandHandler;

use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\Bootstrap\CommandHandler\BootstrapSuperAdminHandler;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationOrigin;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\FindInvitationDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Query\InvitationDeliveryStatusView;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEligibility;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEvidence;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\Command\BootstrapSuperAdmin;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\Exception\BootstrapCommitUncertainException;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\Permission\Permission;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionTier;
use Fight\AccessControl\Domain\AccessControl\Role\Role;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\User\Query\GetUserById;
use Fight\AccessControl\Domain\AccessControl\User\Query\UserView;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\AccessControl\Domain\AccessControl\User\UserState;
use Fight\Common\Application\Error\Exception\StateConflict;
use Fight\Common\Domain\Exception\DomainException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(BootstrapSuperAdmin::class)]
#[CoversClass(BootstrapSuperAdminHandler::class)]
#[CoversClass(BootstrapEvidence::class)]
#[CoversClass(BootstrapCommitUncertainException::class)]
#[CoversClass(InvitationDeliveryStatusView::class)]
final class BootstrapSuperAdminHandlerTest extends TestCase
{
    public function test_one_dispatch_commits_pending_state_and_required_evidence_without_optional_audit(): void
    {
        $fixture = new BootstrapFixture();
        $command = $fixture->command();
        $fixture->unitOfWork->beforeCommit = static function () use ($fixture): void {
            self::assertTrue($fixture->guardHeld);
            self::assertNotNull($fixture->evidence);
        };

        $fixture->bus()->execute(BootstrapSuperAdmin::fromArray($command->toArray()));

        self::assertSame(BootstrapSuperAdmin::class, BootstrapSuperAdminHandler::commandRegistration());
        self::assertSame(1, $fixture->unitOfWork->transactions);
        self::assertFalse($fixture->guardHeld);
        $user = $fixture->queries->fetch(new GetUserById($command->getUserId()));
        self::assertInstanceOf(UserView::class, $user);
        self::assertSame(UserState::PENDING_ACTIVATION, $user->getState());
        self::assertEqualsCanonicalizing(
            [$fixture->userRole->getId(), $fixture->superAdminRole->getId()],
            $user->getRoleIds()
        );
        self::assertCount(2, $fixture->roles->getManaged());
        self::assertCount(1, $fixture->permissions->getManaged());
        self::assertSame($fixture->baselinePermission->getTier(), $fixture->permissions->getManaged()[0]->getTier());
        self::assertCount(1, $fixture->grants->findDue(new DateTimeImmutable(BootstrapFixture::NOW), 10));
        $status = $fixture->queries->fetch(new FindInvitationDeliveryStatus($command->getUserId()));
        self::assertInstanceOf(InvitationDeliveryStatusView::class, $status);
        self::assertSame(ActivationOrigin::PRIVATE_INVITATION, $status->getOrigin());
        self::assertTrue($status->isBootstrap());
        self::assertSame(CredentialDeliveryStatus::PENDING, $status->getStatus());
        self::assertEquals(new BootstrapEvidence(
            $command->getSystemId(),
            $command->getUserId(),
            $status->getActivationDeliveryId(),
            new DateTimeImmutable(BootstrapFixture::NOW)
        ), $fixture->evidence);
    }

    public function test_matches_existing_definitions_without_reconciling_them(): void
    {
        $fixture = new BootstrapFixture();
        $createdAt = new DateTimeImmutable('2029-01-01T00:00:00Z');
        $role = Role::defineManaged(
            $fixture->userRole->getId(),
            $fixture->userRole->getName(),
            $fixture->userRole->getPermissionIds(),
            $createdAt
        );
        $permission = Permission::defineManaged(
            $fixture->baselinePermission->getId(),
            $fixture->baselinePermission->getName(),
            $fixture->baselinePermission->getTier(),
            $createdAt
        );
        $fixture->permissions->add($permission);
        $fixture->roles->add($role);

        $fixture->bus()->execute($fixture->command());

        self::assertEquals($role, $fixture->roles->getById($role->getId()));
        self::assertEquals($permission, $fixture->permissions->getById($permission->getId()));
        self::assertCount(2, $fixture->roles->getManaged());
        self::assertNotNull($fixture->evidence);
    }

    public function test_late_evidence_failure_rolls_back_every_write_and_same_attempt_can_retry(): void
    {
        $fixture = new BootstrapFixture();
        $fixture->failEvidenceWrite = true;
        $command = $fixture->command();
        try {
            $fixture->bus()->execute($command);
            self::fail('Expected the injected evidence write failure.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('Injected evidence write failure.', $runtimeException->getMessage());
            $this->assertNoBootstrapWrites($fixture);
            self::assertSame([], $fixture->permissions->getManaged());
            self::assertSame([], $fixture->roles->getManaged());
            self::assertFalse($fixture->unitOfWork->transactionCompleted);
            self::assertSame([], $fixture->grants->findDue(new DateTimeImmutable(BootstrapFixture::NOW), 10));
        }

        $fixture->failEvidenceWrite = false;
        $fixture->bus()->execute($command);
        self::assertEquals($command->getUserId(), $fixture->evidence?->userId);
        self::assertCount(1, $fixture->grants->all());
    }

    public function test_lost_acknowledgement_preserves_attempt_id_and_does_not_read_as_rollback(): void
    {
        $fixture = new BootstrapFixture();
        $command = $fixture->command();
        $fixture->unitOfWork->afterCommit = static function (): never {
            throw new RuntimeException('Injected lost acknowledgement.');
        };
        try {
            $fixture->bus()->execute($command);
            self::fail('Expected uncertain commit.');
        } catch (BootstrapCommitUncertainException $bootstrapCommitUncertainException) {
            self::assertEquals($command->getUserId(), $bootstrapCommitUncertainException->userId);
            self::assertNull($bootstrapCommitUncertainException->getPrevious());
        }

        $status = $fixture->queries->fetch(new FindInvitationDeliveryStatus($command->getUserId()));
        self::assertInstanceOf(InvitationDeliveryStatusView::class, $status);
        self::assertEquals($fixture->evidence?->activationDeliveryId, $status->getActivationDeliveryId());
        $this->expectException(StateConflict::class);
        $fixture->bus()->execute($fixture->command('another@example.test'));
    }

    #[DataProvider('refusals')]
    public function test_noneligible_guard_result_refuses_without_writes(BootstrapEligibility $eligibility): void
    {
        $fixture = new BootstrapFixture();
        $fixture->eligibility = $eligibility;
        $this->expectException(StateConflict::class);
        try {
            $fixture->bus()->execute($fixture->command());
        } finally {
            $this->assertNoBootstrapWrites($fixture);
            self::assertSame([], $fixture->roles->getManaged());
            self::assertSame([], $fixture->permissions->getManaged());
        }
    }

    public static function refusals(): iterable
    {
        yield 'committed' => [BootstrapEligibility::COMMITTED];
        yield 'occupied' => [BootstrapEligibility::OCCUPIED];
        yield 'pending' => [BootstrapEligibility::PENDING];
        yield 'unknown' => [BootstrapEligibility::UNKNOWN];
    }

    #[DataProvider('catalogConflicts')]
    public function test_catalog_conflict_refuses_before_writing_missing_definitions(string $conflict): void
    {
        $fixture = new BootstrapFixture();
        $now = new DateTimeImmutable(BootstrapFixture::NOW);
        if ($conflict === 'tier') {
            $fixture->permissions->add(Permission::defineManaged(
                $fixture->baselinePermission->getId(),
                $fixture->baselinePermission->getName(),
                PermissionTier::SUPER_ADMIN_ONLY,
                $now
            ));
        } else {
            if ($conflict === 'identity') {
                $fixture->permissions->add(Permission::defineManaged(
                    $fixture->baselinePermission->getId(),
                    $fixture->baselinePermission->getName(),
                    $fixture->baselinePermission->getTier(),
                    $now
                ));
            }

            $fixture->roles->add(Role::defineManaged(
                $conflict === 'identity' ? RoleId::generate() : $fixture->userRole->getId(),
                $fixture->userRole->getName(),
                $conflict === 'identity' ? $fixture->userRole->getPermissionIds() : [],
                $now
            ));
        }

        $this->expectException(StateConflict::class);
        try {
            $fixture->bus()->execute($fixture->command());
        } finally {
            $this->assertNoBootstrapWrites($fixture);
            self::assertNull($fixture->roles->getById($fixture->superAdminRole->getId()));
            self::assertCount($conflict === 'membership' ? 0 : 1, $fixture->permissions->getManaged());
        }
    }

    public static function catalogConflicts(): iterable
    {
        yield 'wrong Role ID' => ['identity'];
        yield 'wrong Role grant list' => ['membership'];
        yield 'wrong Permission tier' => ['tier'];
    }

    public function test_missing_role_configuration_refuses_before_dispatch(): void
    {
        $fixture = new BootstrapFixture();
        $this->expectException(StateConflict::class);
        $fixture->bus(new ManagedPolicy([], [$fixture->superAdminRole]));
    }

    public function test_refused_role_expectations_roll_back_catalog(): void
    {
        $fixture = new BootstrapFixture();
        $users = $this->createStub(UserRepository::class);
        $users->method('addWithRoleAssignments')->willReturn(false);
        $this->expectException(StateConflict::class);
        try {
            $fixture->bus(users: $users)->execute($fixture->command());
        } finally {
            $this->assertNoBootstrapWrites($fixture);
            self::assertSame([], $fixture->roles->getManaged());
            self::assertSame([], $fixture->permissions->getManaged());
        }
    }

    public function test_refused_grant_write_rolls_back_user_and_catalog(): void
    {
        $fixture = new BootstrapFixture();
        $grants = $this->createStub(ActivationGrantRepository::class);
        $grants->method('add')->willReturn(false);
        $this->expectException(StateConflict::class);
        try {
            $fixture->bus(grants: $grants)->execute($fixture->command());
        } finally {
            $this->assertNoBootstrapWrites($fixture);
            self::assertSame([], $fixture->roles->getManaged());
            self::assertSame([], $fixture->permissions->getManaged());
        }
    }

    public function test_duplicate_email_does_not_reassign_the_existing_user(): void
    {
        $fixture = new BootstrapFixture();
        $command = $fixture->command();
        $other = User::invite(
            $fixture->command()->getUserId(),
            $command->getEmail(),
            new DateTimeImmutable(BootstrapFixture::NOW)
        );
        $fixture->users->add($other);
        $this->expectException(StateConflict::class);
        try {
            $fixture->bus()->execute($command);
        } finally {
            self::assertSame([$other], $fixture->users->all());
            self::assertNull($fixture->evidence);
            self::assertSame([], $fixture->grants->all());
            self::assertSame([], $fixture->roles->getManaged());
        }
    }

    public function test_payload_rejects_untrusted_extra_fields(): void
    {
        $command = new BootstrapFixture()->command();
        $this->expectException(DomainException::class);
        BootstrapSuperAdmin::fromArray($command->toArray() + ['role_ids' => []]);
    }

    private function assertNoBootstrapWrites(BootstrapFixture $fixture): void
    {
        self::assertSame([], $fixture->users->all());
        self::assertSame([], $fixture->grants->all());
        self::assertNull($fixture->evidence);
        self::assertFalse($fixture->guardHeld);
    }
}
