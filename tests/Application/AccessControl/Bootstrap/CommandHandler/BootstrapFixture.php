<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\Bootstrap\CommandHandler;

use Fight\AccessControl\Application\AccessControl\ActivationGrant\QueryHandler\FindInvitationDeliveryStatusHandler;
use Fight\AccessControl\Application\AccessControl\Bootstrap\CommandHandler\BootstrapSuperAdminHandler;
use Fight\AccessControl\Application\AccessControl\User\QueryHandler\GetUserByIdHandler;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\Audit\SystemId;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEligibility;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEvidence;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEvidenceRepository;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\Command\BootstrapSuperAdmin;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPermissionDefinition;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedRoleDefinition;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionId;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionName;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionTier;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\Role\RoleName;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\Common\Adapter\Messaging\Command\Sync\Routing\InMemoryCommandRouter;
use Fight\Common\Adapter\Messaging\Command\Sync\RoutingCommandBus;
use Fight\Common\Adapter\Messaging\Query\Routing\InMemoryQueryRouter;
use Fight\Common\Adapter\Messaging\Query\RoutingQueryBus;
use Fight\Common\Domain\Value\Internet\EmailAddress;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Repository\InMemoryActivationGrantRepository;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\FixedCredentialGenerator;
use Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Service\PrefixInvitationDeliveryCipher;
use Fight\Test\AccessControl\Application\AccessControl\Permission\Repository\InMemoryPermissionRepository;
use Fight\Test\AccessControl\Application\AccessControl\Role\Repository\InMemoryRoleRepository;
use Fight\Test\AccessControl\Application\AccessControl\Timing\Service\FixedClock;
use Fight\Test\AccessControl\Application\AccessControl\User\InMemoryUnitOfWork;
use Fight\Test\AccessControl\Application\AccessControl\User\Repository\InMemoryUserRepository;
use PHPUnit\Framework\Assert;
use RuntimeException;

final class BootstrapFixture implements BootstrapEvidenceRepository
{
    public const string NOW = '2030-01-01T00:00:00Z';

    public readonly InMemoryUnitOfWork $unitOfWork;
    public readonly InMemoryUserRepository $users;
    public readonly InMemoryRoleRepository $roles;
    public readonly InMemoryPermissionRepository $permissions;
    public readonly InMemoryActivationGrantRepository $grants;
    public readonly ManagedPolicy $policy;
    public readonly ManagedRoleDefinition $userRole;
    public readonly ManagedRoleDefinition $superAdminRole;
    public readonly ManagedPermissionDefinition $baselinePermission;
    public readonly RoutingQueryBus $queries;

    public BootstrapEligibility $eligibility = BootstrapEligibility::ELIGIBLE;
    public ?BootstrapEvidence $evidence = null;
    public bool $failEvidenceWrite = false;
    public bool $guardHeld = false;

    public function __construct()
    {
        $this->unitOfWork = new InMemoryUnitOfWork();
        $this->users = new InMemoryUserRepository($this->unitOfWork);
        $this->roles = new InMemoryRoleRepository($this->unitOfWork);
        $this->permissions = new InMemoryPermissionRepository($this->unitOfWork);
        $this->grants = new InMemoryActivationGrantRepository($this->unitOfWork, clock: new FixedClock(self::NOW));
        $this->baselinePermission = new ManagedPermissionDefinition(
            PermissionId::generate(),
            PermissionName::fromString('READ_OWN_SESSIONS'),
            PermissionTier::ADMIN_SAFE
        );
        $unrelated = new ManagedPermissionDefinition(
            PermissionId::generate(),
            PermissionName::fromString('VIEW_DASHBOARD'),
            PermissionTier::ADMIN_SAFE
        );
        $this->userRole = new ManagedRoleDefinition(
            RoleId::generate(),
            RoleName::fromString('ROLE_USER'),
            [$this->baselinePermission->getId()]
        );
        $this->superAdminRole = new ManagedRoleDefinition(
            RoleId::generate(),
            RoleName::fromString('ROLE_SUPER_ADMIN'),
            []
        );
        $this->policy = new ManagedPolicy([$this->baselinePermission, $unrelated], [
            $this->userRole,
            $this->superAdminRole,
            new ManagedRoleDefinition(RoleId::generate(), RoleName::fromString('ROLE_CUSTOMER'), [$unrelated->getId()])
        ]);

        $queryRouter = new InMemoryQueryRouter();
        $queryRouter->registerHandler(GetUserByIdHandler::queryRegistration(), new GetUserByIdHandler($this->users));
        $statusHandler = new FindInvitationDeliveryStatusHandler($this->grants);
        $queryRouter->registerHandler($statusHandler::queryRegistration(), $statusHandler);
        $this->queries = new RoutingQueryBus($queryRouter);
    }

    public function getEligibilityUnderGuard(): BootstrapEligibility
    {
        Assert::assertTrue($this->unitOfWork->transactionActive);
        Assert::assertFalse($this->guardHeld);
        $this->guardHeld = true;
        $this->unitOfWork->onCompletion(function (): void {
            $this->guardHeld = false;
        });

        return $this->evidence === null ? $this->eligibility : BootstrapEligibility::COMMITTED;
    }

    public function add(BootstrapEvidence $evidence): void
    {
        Assert::assertTrue($this->guardHeld);
        Assert::assertNull($this->evidence);
        $this->evidence = $evidence;
        $this->unitOfWork->onRollback(function (): void {
            $this->evidence = null;
        });
        if ($this->failEvidenceWrite) {
            throw new RuntimeException('Injected evidence write failure.');
        }
    }

    public function command(string $email = 'first-admin@example.test'): BootstrapSuperAdmin
    {
        return new BootstrapSuperAdmin(SystemId::generate(), UserId::generate(), EmailAddress::fromString($email));
    }

    public function bus(
        ?ManagedPolicy $policy = null,
        ?UserRepository $users = null,
        ?ActivationGrantRepository $grants = null
    ): RoutingCommandBus {
        $handler = new BootstrapSuperAdminHandler(
            $policy ?? $this->policy,
            $this,
            $users ?? $this->users,
            $this->roles,
            $this->permissions,
            $grants ?? $this->grants,
            $this->unitOfWork,
            new FixedCredentialGenerator('bootstrap-test-credential'),
            new PrefixInvitationDeliveryCipher(),
            new FixedClock(self::NOW)
        );
        $router = new InMemoryCommandRouter();
        $router->registerHandler($handler::commandRegistration(), $handler);

        return new RoutingCommandBus($router);
    }
}
