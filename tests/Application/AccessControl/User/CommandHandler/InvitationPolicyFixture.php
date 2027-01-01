<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\User\CommandHandler;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPermissionDefinition;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedRoleDefinition;
use Fight\AccessControl\Domain\AccessControl\Role\Role;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\Role\RoleName;
use Fight\Test\AccessControl\Application\AccessControl\Role\Repository\InMemoryRoleRepository;

final readonly class InvitationPolicyFixture
{
    public Role $role;

    public ManagedPolicy $policy;

    public function __construct(
        InMemoryRoleRepository $roleRepository,
        ?ManagedPermissionDefinition $permission = null
    ) {
        $id = RoleId::generate();
        $name = RoleName::fromString('ROLE_USER');
        $permissionIds = $permission === null ? [] : [$permission->getId()];
        $this->role = Role::defineManaged($id, $name, $permissionIds, new DateTimeImmutable('2030-01-01T00:00:00Z'));
        $this->policy = new ManagedPolicy(
            $permission === null ? [] : [$permission],
            [new ManagedRoleDefinition($id, $name, $permissionIds)]
        );
        $roleRepository->add($this->role);
    }
}
