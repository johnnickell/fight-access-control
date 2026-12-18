<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\Bootstrap\CommandHandler;

use DateInterval;
use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\Service\ActivationCredentialGenerator;
use Fight\AccessControl\Application\AccessControl\ActivationGrant\Service\InvitationDeliveryCipher;
use Fight\AccessControl\Application\AccessControl\Timing\Service\Clock;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrant;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationOrigin;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEligibility;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEvidence;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\BootstrapEvidenceRepository;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\Command\BootstrapSuperAdmin;
use Fight\AccessControl\Domain\AccessControl\Bootstrap\Exception\BootstrapCommitUncertainException;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedRoleDefinition;
use Fight\AccessControl\Domain\AccessControl\Permission\Permission;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionRepository;
use Fight\AccessControl\Domain\AccessControl\Role\Role;
use Fight\AccessControl\Domain\AccessControl\Role\RoleRepository;
use Fight\AccessControl\Domain\AccessControl\User\Exception\DuplicateEmailException;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\Common\Application\Error\Exception\StateConflict;
use Fight\Common\Application\Messaging\Command\CommandHandler;
use Fight\Common\Application\Repository\TransactionalUnitOfWork;
use Fight\Common\Domain\Messaging\Command\CommandMessage;
use Throwable;

/**
 * Class BootstrapSuperAdminHandler
 *
 * Prepares the pending account and its durable delivery work in one guarded transaction.
 */
final readonly class BootstrapSuperAdminHandler implements CommandHandler
{
    /** @var list<ManagedRoleDefinition> */
    private array $bootstrapRoles;

    /**
     * Constructs BootstrapSuperAdminHandler
     *
     * @throws StateConflict When the installation policy does not define both required Roles
     */
    public function __construct(
        private ManagedPolicy $managedPolicy,
        private BootstrapEvidenceRepository $bootstrapEvidenceRepository,
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
        private ActivationGrantRepository $activationGrantRepository,
        private TransactionalUnitOfWork $unitOfWork,
        private ActivationCredentialGenerator $activationCredentialGenerator,
        private InvitationDeliveryCipher $invitationDeliveryCipher,
        private Clock $clock
    ) {
        $this->bootstrapRoles = array_values(array_filter(
            $managedPolicy->getRoles(),
            static fn (ManagedRoleDefinition $role): bool => in_array(
                $role->getName()->toString(),
                ['ROLE_USER', Role::SUPER_ADMIN_NAME],
                true
            )
        ));
        if (count($this->bootstrapRoles) !== 2) {
            throw new StateConflict('Bootstrap requires managed ROLE_USER and ROLE_SUPER_ADMIN definitions.');
        }
    }

    /**
     * @inheritDoc
     */
    public static function commandRegistration(): string
    {
        return BootstrapSuperAdmin::class;
    }

    /**
     * @inheritDoc
     */
    public function handle(CommandMessage $commandMessage): void
    {
        /** @var BootstrapSuperAdmin $command */
        $command = $commandMessage->payload();
        $staged = false;
        try {
            $this->unitOfWork->commitTransactional(function () use ($command, &$staged): void {
                if ($this->bootstrapEvidenceRepository->getEligibilityUnderGuard() !== BootstrapEligibility::ELIGIBLE) {
                    throw new StateConflict('This installation is not eligible for bootstrap.');
                }

                $occurredAt = $this->clock->now();
                $roles = $this->prepareCatalog($occurredAt);
                $user = User::invite($command->getUserId(), $command->getEmail(), $occurredAt);
                foreach ($roles as $role) {
                    $user->assignRole($role->getId(), $occurredAt);
                }

                try {
                    $added = $this->userRepository->addWithRoleAssignments($user, $roles);
                } catch (DuplicateEmailException) {
                    throw new StateConflict('The bootstrap email is already claimed.');
                }

                if (!$added) {
                    throw new StateConflict('Bootstrap Role definitions changed concurrently.');
                }

                $this->stageInvitation($command, $occurredAt);
                $staged = true;
            });
        } catch (Throwable $throwable) {
            if ($staged) {
                throw new BootstrapCommitUncertainException($command->getUserId());
            }

            throw $throwable;
        }
    }

    /**
     * Validates the required catalog slice before creating only missing definitions
     *
     * @return list<Role>
     *
     * @throws StateConflict When a required catalog definition conflicts with managed policy
     */
    private function prepareCatalog(DateTimeImmutable $occurredAt): array
    {
        $roles = [];
        $missingRoles = [];
        $requiredPermissionIds = [];
        foreach ($this->bootstrapRoles as $definition) {
            $byId = $this->roleRepository->getById($definition->getId());
            $byName = $this->roleRepository->getByName($definition->getName());
            if ($byId === null && $byName === null) {
                $role = Role::defineManaged(
                    $definition->getId(),
                    $definition->getName(),
                    $definition->getPermissionIds(),
                    $occurredAt
                );
                $missingRoles[] = $role;
            } else {
                if (
                    $byId === null || $byName === null
                    || !$byId->getId()->equals($definition->getId())
                    || !$byName->getId()->equals($definition->getId())
                    || !$byId->getName()->equals($definition->getName())
                    || !$byId->isManaged()
                    || count($byId->getPermissionIds()) !== count($definition->getPermissionIds())
                    || !array_all($definition->getPermissionIds(), $byId->hasPermission(...))
                ) {
                    throw new StateConflict('Bootstrap Role catalog conflicts with managed policy.');
                }

                $role = $byId;
            }

            $roles[] = $role;
            foreach ($definition->getPermissionIds() as $permissionId) {
                $requiredPermissionIds[$permissionId->toString()] = true;
            }
        }

        $missingPermissions = [];
        foreach ($this->managedPolicy->getPermissions() as $definition) {
            if (!isset($requiredPermissionIds[$definition->getId()->toString()])) {
                continue;
            }

            $byId = $this->permissionRepository->getById($definition->getId());
            $byName = $this->permissionRepository->getByName($definition->getName());
            if ($byId === null && $byName === null) {
                $missingPermissions[] = Permission::defineManaged(
                    $definition->getId(),
                    $definition->getName(),
                    $definition->getTier(),
                    $occurredAt
                );
            } elseif (
                $byId === null || $byName === null
                || !$byId->getId()->equals($definition->getId())
                || !$byName->getId()->equals($definition->getId())
                || !$byId->getName()->equals($definition->getName())
                || !$byId->isManaged()
                || $byId->getTier() !== $definition->getTier()
            ) {
                throw new StateConflict('Bootstrap Permission catalog conflicts with managed policy.');
            }
        }

        foreach ($missingPermissions as $permission) {
            $this->permissionRepository->add($permission);
        }

        foreach ($missingRoles as $role) {
            $this->roleRepository->add($role);
        }

        return $roles;
    }

    /**
     * Stages the activation grant and the permanent bootstrap record before commit
     *
     * @throws StateConflict When the activation grant cannot be added
     */
    private function stageInvitation(BootstrapSuperAdmin $command, DateTimeImmutable $occurredAt): void
    {
        $credential = $this->activationCredentialGenerator->generate();
        $grant = ActivationGrant::issue(
            ActivationOrigin::PRIVATE_INVITATION,
            $command->getUserId(),
            $credential,
            $occurredAt,
            $occurredAt->add(new DateInterval('P7D')),
            $command->getEmail(),
            $this->invitationDeliveryCipher->encrypt($credential->toString()),
            bootstrap: true
        );
        if (!$this->activationGrantRepository->add($grant)) {
            throw new StateConflict('The bootstrap activation grant could not be added.');
        }

        $this->bootstrapEvidenceRepository->add(new BootstrapEvidence(
            $command->getSystemId(),
            $command->getUserId(),
            $grant->getDelivery()->getId(),
            $occurredAt
        ));
    }
}
