<?php

declare(strict_types=1);

use Fight\AccessControl\Application\AccessControl\Role\CommandHandler\CreateCustomRoleHandler;
use Fight\AccessControl\Application\AccessControl\Role\CommandHandler\GrantPermissionToCustomRoleHandler;
use Fight\AccessControl\Application\AccessControl\Role\CommandHandler\RemoveCustomRoleHandler;
use Fight\AccessControl\Application\AccessControl\Role\CommandHandler\RenameCustomRoleHandler;
use Fight\AccessControl\Application\AccessControl\Role\CommandHandler\RevokePermissionFromCustomRoleHandler;
use Fight\AccessControl\Application\AccessControl\User\CommandHandler\AssignRoleToUserHandler;
use Fight\AccessControl\Application\AccessControl\User\CommandHandler\RemoveRoleFromUserHandler;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionId;
use Fight\AccessControl\Domain\AccessControl\Role\Command\GrantPermissionToCustomRole;
use Fight\AccessControl\Domain\AccessControl\Role\Command\RevokePermissionFromCustomRole;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\Role\RoleRevision;
use Fight\AccessControl\Domain\AccessControl\User\UserId;

return static function (
    CreateCustomRoleHandler $create,
    RenameCustomRoleHandler $rename,
    RemoveCustomRoleHandler $remove,
    GrantPermissionToCustomRoleHandler $grant,
    RevokePermissionFromCustomRoleHandler $revoke,
    AssignRoleToUserHandler $assign,
    RemoveRoleFromUserHandler $unassign,
    UserId $actorId,
    RoleId $roleId,
    PermissionId $permissionId,
    RoleRevision $revision
): void {
    PHPStan\dumpType($create->handle(...));
    PHPStan\dumpType($rename->handle(...));
    PHPStan\dumpType($remove->handle(...));
    PHPStan\dumpType($grant->handle(...));
    PHPStan\dumpType($revoke->handle(...));
    PHPStan\dumpType($assign->handle(...));
    PHPStan\dumpType($unassign->handle(...));
    $grantCommand = new GrantPermissionToCustomRole($actorId, $roleId, $permissionId, $revision);
    $revokeCommand = new RevokePermissionFromCustomRole($actorId, $roleId, $permissionId, $revision);
    PHPStan\dumpType($grantCommand->getExpectedRevision());
    PHPStan\dumpType($revokeCommand->getExpectedRevision());
};
