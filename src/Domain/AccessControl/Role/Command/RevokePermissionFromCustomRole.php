<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Role\Command;

use Fight\AccessControl\Domain\AccessControl\Permission\PermissionId;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\Role\RoleRevision;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Common\Domain\Messaging\Command\Command;

/**
 * Class RevokePermissionFromCustomRole
 *
 * Requests revoking an existing permission from a custom role.
 */
final readonly class RevokePermissionFromCustomRole implements Command
{
    /**
     * Constructs RevokePermissionFromCustomRole
     *
     * Creates the custom-role permission-revocation command.
     */
    public function __construct(
        private UserId $actorId,
        private RoleId $roleId,
        private PermissionId $permissionId,
        private RoleRevision $expectedRevision
    ) {
    }

    /** @inheritDoc */
    public static function fromArray(array $data): static
    {
        foreach (['actor_id', 'role_id', 'permission_id', 'expected_revision'] as $key) {
            if (!array_key_exists($key, $data)) {
                throw new DomainException(sprintf('Missing required key "%s" in data array', $key));
            }

            if ($key !== 'expected_revision' && (!is_string($data[$key]) || $data[$key] === '')) {
                throw new DomainException(sprintf('Required key "%s" must be a nonempty string.', $key));
            }
        }

        return new static(
            UserId::fromString($data['actor_id']),
            RoleId::fromString($data['role_id']),
            PermissionId::fromString($data['permission_id']),
            RoleRevision::fromString($data['expected_revision'])
        );
    }

    /**
     * Returns the canonical command payload
     *
     * @return array{actor_id: string, role_id: string, permission_id: string, expected_revision: string}
     */
    public function toArray(): array
    {
        return [
            'actor_id'          => $this->actorId->toString(),
            'role_id'           => $this->roleId->toString(),
            'permission_id'     => $this->permissionId->toString(),
            'expected_revision' => $this->expectedRevision->toString()
        ];
    }

    /**
     * Returns the revision of the Role displayed to the caller
     */
    public function getExpectedRevision(): RoleRevision
    {
        return $this->expectedRevision;
    }

    /**
     * Returns the administrative actor
     */
    public function getActorId(): UserId
    {
        return $this->actorId;
    }

    /**
     * Returns the custom role
     */
    public function getRoleId(): RoleId
    {
        return $this->roleId;
    }

    /**
     * Returns the permission to revoke
     */
    public function getPermissionId(): PermissionId
    {
        return $this->permissionId;
    }
}
