<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\ManagedPolicy\CommandHandler;

use DateTimeImmutable;
use Fiber;
use Fight\AccessControl\Application\AccessControl\ManagedPolicy\CommandHandler\ReconcileManagedPolicyHandler;
use Fight\AccessControl\Application\AccessControl\ManagedPolicy\QueryHandler\PreviewManagedPolicyHandler;
use Fight\AccessControl\Application\AccessControl\ManagedPolicy\Service\ManagedPolicyPlanner;
use Fight\AccessControl\Application\AccessControl\Timing\Service\Clock;
use Fight\AccessControl\Domain\AccessControl\Agent\Agent;
use Fight\AccessControl\Domain\AccessControl\Agent\AgentCredentialId;
use Fight\AccessControl\Domain\AccessControl\Agent\AgentId;
use Fight\AccessControl\Domain\AccessControl\Agent\AgentName;
use Fight\AccessControl\Domain\AccessControl\Audit\SystemId;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\Command\ReconcileManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\Event\ManagedPolicyReconciled;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\Exception\ManagedPolicyDefinitionException;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPermissionDefinition;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedPolicyPlan;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\ManagedRoleDefinition;
use Fight\AccessControl\Domain\AccessControl\ManagedPolicy\Query\PreviewManagedPolicy;
use Fight\AccessControl\Domain\AccessControl\Permission\Permission;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionId;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionName;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionRepository;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionTier;
use Fight\AccessControl\Domain\AccessControl\Role\Role;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\Role\RoleName;
use Fight\AccessControl\Domain\AccessControl\Role\RoleRepository;
use Fight\Common\Application\Error\Exception\RuleViolation;
use Fight\Common\Application\Error\Exception\StateConflict;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Common\Domain\Messaging\Command\CommandMessage;
use Fight\Common\Domain\Messaging\Event\CommandFailedEvent;
use Fight\Common\Domain\Messaging\Query\QueryMessage;
use Fight\Common\Domain\Repository\Pagination;
use Fight\Test\AccessControl\Application\AccessControl\Agent\Repository\InMemoryAgentRepository;
use Fight\Test\AccessControl\Application\AccessControl\Audit\Repository\InMemoryAuditEvidenceRepository;
use Fight\Test\AccessControl\Application\AccessControl\Event\InMemoryEventDispatcher;
use Fight\Test\AccessControl\Application\AccessControl\Permission\Repository\InMemoryPermissionRepository;
use Fight\Test\AccessControl\Application\AccessControl\Role\Repository\InMemoryRoleRepository;
use Fight\Test\AccessControl\Application\AccessControl\Timing\Service\FixedClock;
use Fight\Test\AccessControl\Application\AccessControl\User\InMemoryUnitOfWork;
use Fight\Test\AccessControl\Application\AccessControl\User\Repository\InMemoryUserRepository;
use Fight\Test\AccessControl\Domain\AccessControl\User\UserFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

#[CoversClass(ReconcileManagedPolicyHandler::class)]
#[CoversClass(ManagedPolicyPlanner::class)]
#[CoversClass(ReconcileManagedPolicy::class)]
#[CoversClass(ManagedPolicyReconciled::class)]
#[CoversClass(ManagedPolicyPlan::class)]
#[CoversClass(Permission::class)]
#[CoversClass(PreviewManagedPolicy::class)]
#[CoversClass(Role::class)]
final class ReconcileManagedPolicyHandlerTest extends TestCase
{
    public function test_command_accepts_the_policy_value_without_a_query_in_its_handler_seam(): void
    {
        $policy = new ManagedPolicy([], [], []);
        $command = new ReconcileManagedPolicy($policy);
        $constructor = new ReflectionClass($command)->getConstructor();
        self::assertNotNull($constructor);
        $parameters = $constructor->getParameters();
        self::assertCount(2, $parameters);
        $type = $parameters[0]->getType();
        self::assertInstanceOf(ReflectionNamedType::class, $type);
        self::assertSame(ManagedPolicy::class, $type->getName());
        self::assertSame($policy, $command->getPolicy());

        $unitOfWork = new InMemoryUnitOfWork();
        $permissionRepository = new InMemoryPermissionRepository($unitOfWork);
        $roleRepository = new InMemoryRoleRepository($unitOfWork);
        $handler = new ReconcileManagedPolicyHandler(
            $permissionRepository,
            $roleRepository,
            new ManagedPolicyPlanner(
                $permissionRepository,
                $roleRepository,
                new InMemoryUserRepository($unitOfWork),
                new InMemoryAgentRepository($unitOfWork)
            ),
            $unitOfWork,
            new InMemoryEventDispatcher(),
            new FixedClock(new DateTimeImmutable('2026-08-23T12:00:00+00:00'))
        );

        $handler->handle(CommandMessage::create($command));

        self::assertTrue($unitOfWork->transactionCompleted);
    }

    public function test_overlapping_applies_cannot_commit_a_mixed_policy(): void
    {
        $unit = new InMemoryUnitOfWork();
        $permissions = new InMemoryPermissionRepository($unit);
        $roles = new InMemoryRoleRepository($unit);
        $audit = new InMemoryAuditEvidenceRepository($unit);
        $planner = new ManagedPolicyPlanner(
            $permissions,
            $roles,
            new InMemoryUserRepository($unit),
            new InMemoryAgentRepository($unit)
        );
        $winnerEvents = new InMemoryEventDispatcher(static function () use ($unit): void {
            self::assertTrue($unit->transactionCompleted);
            self::assertFalse($unit->transactionActive);
        });
        $otherEvents = new InMemoryEventDispatcher();
        $now = new DateTimeImmutable('2026-08-23T12:00:00+00:00');
        $pausingClock = $this->createStub(Clock::class);
        $pausingClock->method('now')->willReturnCallback(static function () use ($unit, $now): DateTimeImmutable {
            $unit->suspendBeforeFirstWrite();

            return $now;
        });
        $winner = new ReconcileManagedPolicyHandler(
            $permissions,
            $roles,
            $planner,
            $unit,
            $winnerEvents,
            $pausingClock,
            $audit
        );
        $other = new ReconcileManagedPolicyHandler(
            $permissions,
            $roles,
            $planner,
            $unit,
            $otherEvents,
            new FixedClock($now),
            $audit
        );
        $winnerPermission = $this->permissionId(101);
        $winnerRole = $this->roleId(201);
        $otherPermission = $this->permissionId(102);
        $otherRole = $this->roleId(202);
        $winnerPolicy = new ManagedPolicy([
            new ManagedPermissionDefinition(
                $winnerPermission,
                PermissionName::fromString('VIEW_REPORTS'),
                PermissionTier::ADMIN_SAFE
            )
        ], [new ManagedRoleDefinition($winnerRole, RoleName::fromString('ROLE_REPORT_VIEWER'), [$winnerPermission])]);
        $otherPolicy = new ManagedPolicy([
            new ManagedPermissionDefinition(
                $otherPermission,
                PermissionName::fromString('EDIT_REPORTS'),
                PermissionTier::ADMIN_SAFE
            )
        ], [new ManagedRoleDefinition($otherRole, RoleName::fromString('ROLE_REPORT_EDITOR'), [$otherPermission])]);
        $winnerMessage = CommandMessage::create(new ReconcileManagedPolicy($winnerPolicy, SystemId::generate()));
        $otherMessage = CommandMessage::create(new ReconcileManagedPolicy($otherPolicy, SystemId::generate()));

        $firstApply = new Fiber(static fn () => $winner->handle($winnerMessage));
        $firstApply->start();
        self::assertTrue($firstApply->isSuspended());
        self::assertSame([], $permissions->getManaged());
        self::assertSame([], $roles->getManaged());
        $stateConflict = null;
        try {
            $other->handle($otherMessage);
        } catch (StateConflict $stateConflict) {
            self::assertSame([], $permissions->getManaged());
            self::assertSame([], $roles->getManaged());
            self::assertSame([], $audit->all());
        } finally {
            $firstApply->resume();
        }

        self::assertEquals([$winnerPermission], array_map(
            static fn (Permission $permission): PermissionId => $permission->getId(),
            $permissions->getManaged()
        ));
        self::assertEquals([$winnerRole], array_map(
            static fn (Role $role): RoleId => $role->getId(),
            $roles->getManaged()
        ));
        self::assertEquals([$winnerPermission], $roles->getById($winnerRole)?->getPermissionIds());
        self::assertInstanceOf(StateConflict::class, $stateConflict);
        self::assertCount(2, $audit->all());
        self::assertCount(1, $otherEvents->events());
        self::assertInstanceOf(CommandFailedEvent::class, $otherEvents->events()[0]);
        self::assertCount(1, $winnerEvents->events());
        self::assertInstanceOf(ManagedPolicyReconciled::class, $winnerEvents->events()[0]);
    }

    public function test_it_applies_the_literal_preview_plan_atomically_and_preserves_custom_state(): void
    {
        $unitOfWork = new InMemoryUnitOfWork();
        $permissionRepository = new InMemoryPermissionRepository($unitOfWork);
        $roleRepository = new InMemoryRoleRepository($unitOfWork);
        $userRepository = new InMemoryUserRepository($unitOfWork);
        $createdAt = new DateTimeImmutable('2026-08-01T00:00:00+00:00');
        $permissionRepository->add(Permission::defineManaged(
            $this->permissionId(101),
            PermissionName::fromString('VIEW_USERS'),
            PermissionTier::ADMIN_SAFE,
            $createdAt
        ));
        $permissionRepository->add(Permission::defineManaged(
            $this->permissionId(102),
            PermissionName::fromString('OLD_MANAGE_USERS'),
            PermissionTier::ADMIN_SAFE,
            $createdAt
        ));
        $permissionRepository->add(Permission::defineManaged(
            $this->permissionId(104),
            PermissionName::fromString('OBSOLETE'),
            PermissionTier::ADMIN_SAFE,
            $createdAt
        ));
        $permissionRepository->add(Permission::define(
            $this->permissionId(190),
            PermissionName::fromString('CUSTOM_PERMISSION'),
            $createdAt
        ));
        $roleRepository->add(Role::defineManaged(
            $this->roleId(201),
            RoleName::fromString('ROLE_VIEWER'),
            [$this->permissionId(101)],
            $createdAt
        ));
        $roleRepository->add(Role::defineManaged(
            $this->roleId(202),
            RoleName::fromString('ROLE_EDITOR'),
            [$this->permissionId(101), $this->permissionId(104)],
            $createdAt
        ));
        $roleRepository->add(Role::defineManaged(
            $this->roleId(204),
            RoleName::fromString('ROLE_OBSOLETE'),
            [$this->permissionId(104)],
            $createdAt
        ));
        $roleRepository->add(Role::define(
            $this->roleId(290),
            RoleName::fromString('ROLE_CUSTOM'),
            [$this->permissionId(190)],
            $createdAt
        ));
        $command = $this->command();
        $preview = new PreviewManagedPolicyHandler(
            new ManagedPolicyPlanner(
                $permissionRepository,
                $roleRepository,
                $userRepository,
                new InMemoryAgentRepository($unitOfWork)
            )
        )->handle(QueryMessage::create(
            new PreviewManagedPolicy($command->getPolicy())
        ));
        $expectedPlan = [
            'permissions' => [
                $this->permissionPlan(103, 'ARCHIVE_USERS', 'ADMIN_SAFE', 'CREATE'),
                $this->permissionPlan(102, 'MANAGE_USERS', 'SUPER_ADMIN_ONLY', 'RECONCILE'),
                $this->permissionPlan(104, 'OBSOLETE', 'ADMIN_SAFE', 'REMOVE'),
                $this->permissionPlan(101, 'VIEW_USERS', 'ADMIN_SAFE', 'UNCHANGED')
            ],
            'roles'       => [
                $this->rolePlan(202, 'ROLE_EDITOR', [103], 'RECONCILE'),
                $this->rolePlan(204, 'ROLE_OBSOLETE', [104], 'REMOVE'),
                $this->rolePlan(203, 'ROLE_SUPER_ADMIN', [102, 103], 'CREATE'),
                $this->rolePlan(201, 'ROLE_VIEWER', [101], 'UNCHANGED')
            ]
        ];
        self::assertSame($expectedPlan, $preview->toArray());
        $unchangedRole = $roleRepository->getById($this->roleId(201));
        $changingRole = $roleRepository->getById($this->roleId(202));
        $customRole = $roleRepository->getById($this->roleId(290));
        self::assertInstanceOf(Role::class, $unchangedRole);
        self::assertInstanceOf(Role::class, $changingRole);
        self::assertInstanceOf(Role::class, $customRole);
        $eventDispatcher = new InMemoryEventDispatcher(static function () use ($unitOfWork): void {
            self::assertTrue($unitOfWork->transactionCompleted);
            self::assertFalse($unitOfWork->transactionActive);
        });
        $handler = new ReconcileManagedPolicyHandler(
            $permissionRepository,
            $roleRepository,
            new ManagedPolicyPlanner(
                $permissionRepository,
                $roleRepository,
                $userRepository,
                new InMemoryAgentRepository($unitOfWork)
            ),
            $unitOfWork,
            $eventDispatcher,
            new FixedClock(new DateTimeImmutable('2026-08-23T12:00:00+00:00'))
        );

        $handler->handle(CommandMessage::create($command));

        self::assertSame(ReconcileManagedPolicy::class, ReconcileManagedPolicyHandler::commandRegistration());
        self::assertSame(1, $unitOfWork->transactions);
        self::assertCount(1, $eventDispatcher->events());
        self::assertInstanceOf(ManagedPolicyReconciled::class, $eventDispatcher->events()[0]);
        self::assertSame($expectedPlan, $eventDispatcher->events()[0]->getPlan());
        self::assertSame(
            '2026-08-23T12:00:00+00:00',
            $eventDispatcher->events()[0]->getOccurredAt()->format(DATE_ATOM)
        );
        self::assertEquals(
            $eventDispatcher->events()[0],
            ManagedPolicyReconciled::fromArray($eventDispatcher->events()[0]->toArray())
        );
        self::assertEquals($command, ReconcileManagedPolicy::fromArray($command->toArray()));
        $managedPermission = $permissionRepository->getById($this->permissionId(102));
        self::assertInstanceOf(Permission::class, $managedPermission);
        self::assertSame('MANAGE_USERS', $managedPermission->getName()->toString());
        self::assertSame(PermissionTier::SUPER_ADMIN_ONLY, $managedPermission->getTier());
        self::assertNull($permissionRepository->getById($this->permissionId(104)));
        self::assertSame(
            'CUSTOM_PERMISSION',
            $permissionRepository->getById($this->permissionId(190))?->getName()->toString()
        );
        self::assertNull($roleRepository->getById($this->roleId(204)));
        self::assertSame(
            'ROLE_CUSTOM',
            $roleRepository->getById($this->roleId(290))?->getName()->toString()
        );
        self::assertSame(
            [$this->permissionId(103)->toString()],
            array_map(
                static fn(PermissionId $id): string => $id->toString(),
                $roleRepository->getById($this->roleId(202))?->getPermissionIds() ?? []
            )
        );
        self::assertSame(4, $permissionRepository->getAll(new Pagination())->totalRecords());
        self::assertSame(4, $roleRepository->getAll(new Pagination())->totalRecords());
        self::assertSame($unchangedRole, $roleRepository->getById($this->roleId(201)));
        self::assertSame($customRole, $roleRepository->getById($this->roleId(290)));
        $changedRole = $roleRepository->getById($this->roleId(202));
        self::assertInstanceOf(Role::class, $changedRole);
        self::assertTrue($changingRole->getRevision()->next()->equals($changedRole->getRevision()));
        $newRole = $roleRepository->getById($this->roleId(203));
        self::assertInstanceOf(Role::class, $newRole);
        self::assertStringEndsWith(':1', $newRole->getRevision()->toString());
        // Reapplying the exact desired policy leaves every managed Role revision untouched.
        $handler->handle(CommandMessage::create($command));
        self::assertSame($changedRole, $roleRepository->getById($this->roleId(202)));
        self::assertSame($unchangedRole, $roleRepository->getById($this->roleId(201)));
        self::assertSame($newRole, $roleRepository->getById($this->roleId(203)));
    }

    public function test_it_rejects_code_and_live_role_references_without_persisting_changes(): void
    {
        $createdAt = new DateTimeImmutable('2026-08-01T00:00:00+00:00');
        $rejections = 0;
        foreach ([true, false] as $codeReference) {
            $unitOfWork = new InMemoryUnitOfWork();
            $permissionRepository = new InMemoryPermissionRepository($unitOfWork);
            $roleRepository = new InMemoryRoleRepository($unitOfWork);
            $userRepository = new InMemoryUserRepository($unitOfWork);
            $permissionRepository->add(Permission::defineManaged(
                $this->permissionId(104),
                PermissionName::fromString('OBSOLETE'),
                PermissionTier::ADMIN_SAFE,
                $createdAt
            ));
            if (!$codeReference) {
                $roleRepository->add(Role::define(
                    $this->roleId(290),
                    RoleName::fromString('ROLE_CUSTOM'),
                    [$this->permissionId(104)],
                    $createdAt
                ));
            }

            $eventDispatcher = new InMemoryEventDispatcher();
            $handler = new ReconcileManagedPolicyHandler(
                $permissionRepository,
                $roleRepository,
                new ManagedPolicyPlanner(
                    $permissionRepository,
                    $roleRepository,
                    $userRepository,
                    new InMemoryAgentRepository($unitOfWork)
                ),
                $unitOfWork,
                $eventDispatcher,
                new FixedClock($createdAt)
            );
            $command = new ReconcileManagedPolicy(new ManagedPolicy(
                [],
                [],
                $codeReference ? [$this->permissionId(104)] : []
            ));

            try {
                $handler->handle(CommandMessage::create($command));
                self::fail('Referenced managed permissions must not be removed.');
            } catch (RuleViolation) {
                ++$rejections;
            }

            self::assertInstanceOf(Permission::class, $permissionRepository->getById($this->permissionId(104)));
            self::assertCount(1, $eventDispatcher->events());
            self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        }

        self::assertSame(2, $rejections);
    }

    public function test_preview_and_apply_both_preflight_reject_an_assigned_managed_role_removal(): void
    {
        $unitOfWork = new InMemoryUnitOfWork();
        $permissionRepository = new InMemoryPermissionRepository($unitOfWork);
        $roleRepository = new InMemoryRoleRepository($unitOfWork);
        $role = Role::defineManaged(
            $this->roleId(204),
            RoleName::fromString('ROLE_ASSIGNED'),
            [],
            new DateTimeImmutable('2026-08-01T00:00:00+00:00')
        );
        $roleRepository->add($role);
        $userRepository = new InMemoryUserRepository($unitOfWork);
        $userRepository->add(UserFixture::withRoleAssignments([$role->getId()], 1));

        $policy = new ManagedPolicy([], [], []);
        $query = new PreviewManagedPolicy($policy);
        $command = new ReconcileManagedPolicy($policy);
        $eventDispatcher = new InMemoryEventDispatcher();
        $rejections = 0;

        try {
            new PreviewManagedPolicyHandler(
                new ManagedPolicyPlanner(
                    $permissionRepository,
                    $roleRepository,
                    $userRepository,
                    new InMemoryAgentRepository($unitOfWork)
                )
            )->handle(QueryMessage::create($query));
            self::fail('Preview must reject removal of an assigned managed Role.');
        } catch (RuleViolation $ruleViolation) {
            self::assertSame(
                'Managed role "ROLE_ASSIGNED" cannot be removed because a user references it.',
                $ruleViolation->getMessage()
            );
            ++$rejections;
        }

        $handler = new ReconcileManagedPolicyHandler(
            $permissionRepository,
            $roleRepository,
            new ManagedPolicyPlanner(
                $permissionRepository,
                $roleRepository,
                $userRepository,
                new InMemoryAgentRepository($unitOfWork)
            ),
            $unitOfWork,
            $eventDispatcher,
            new FixedClock(new DateTimeImmutable('2026-08-23T12:00:00+00:00'))
        );
        try {
            $handler->handle(CommandMessage::create($command));
            self::fail('Apply must reject the same assigned managed Role snapshot during planning.');
        } catch (RuleViolation $ruleViolation) {
            self::assertSame(
                'Managed role "ROLE_ASSIGNED" cannot be removed because a user references it.',
                $ruleViolation->getMessage()
            );
            ++$rejections;
        }

        self::assertSame(2, $rejections);
        self::assertSame($role, $roleRepository->getById($role->getId()));
        self::assertSame(1, $unitOfWork->transactions);
        self::assertFalse($unitOfWork->transactionCompleted);
        self::assertCount(1, $eventDispatcher->events());
        self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        self::assertSame($command, $eventDispatcher->events()[0]->getCommand());
    }

    public function test_preview_and_apply_reject_an_agent_assignment_on_the_same_persisted_snapshot(): void
    {
        $unitOfWork = new InMemoryUnitOfWork();
        $permissionRepository = new InMemoryPermissionRepository($unitOfWork);
        $roleRepository = new InMemoryRoleRepository($unitOfWork);
        $userRepository = new InMemoryUserRepository($unitOfWork);
        $agentRepository = new InMemoryAgentRepository($unitOfWork);
        $createdAt = new DateTimeImmutable('2026-08-01T00:00:00+00:00');
        $permission = Permission::defineManaged(
            $this->permissionId(104),
            PermissionName::fromString('OBSOLETE'),
            PermissionTier::ADMIN_SAFE,
            $createdAt
        );
        $permissionRepository->add($permission);
        $agent = Agent::provision(
            AgentId::generate(),
            AgentName::fromString('Policy fixture'),
            AgentCredentialId::generate(),
            'fixture-encrypted-envelope',
            $createdAt
        )->grantPermission($permission->getId(), $createdAt);
        $agentRepository->add($agent);
        $planner = new ManagedPolicyPlanner($permissionRepository, $roleRepository, $userRepository, $agentRepository);
        $policy = $this->command()->getPolicy();
        $eventDispatcher = new InMemoryEventDispatcher();

        try {
            new PreviewManagedPolicyHandler($planner)->handle(QueryMessage::create(new PreviewManagedPolicy($policy)));
            self::fail('Preview must reject a currently assigned Permission.');
        } catch (RuleViolation $ruleViolation) {
            self::assertSame(
                'Managed permission "OBSOLETE" cannot be removed because an Agent references it.',
                $ruleViolation->getMessage()
            );
        }

        self::assertSame(0, $unitOfWork->transactions);
        self::assertSame([$permission], $permissionRepository->getManaged());
        self::assertSame([], $roleRepository->getManaged());
        self::assertSame($agent, $agentRepository->getById($agent->getId()));
        $command = new ReconcileManagedPolicy($policy);
        try {
            new ReconcileManagedPolicyHandler(
                $permissionRepository,
                $roleRepository,
                $planner,
                $unitOfWork,
                $eventDispatcher,
                new FixedClock($createdAt)
            )->handle(CommandMessage::create($command));
            self::fail('Apply must reject the same snapshot during planning.');
        } catch (RuleViolation $ruleViolation) {
            self::assertSame(
                'Managed permission "OBSOLETE" cannot be removed because an Agent references it.',
                $ruleViolation->getMessage()
            );
        }

        self::assertSame([$permission], $permissionRepository->getManaged());
        self::assertSame([], $roleRepository->getManaged());
        self::assertSame($agent, $agentRepository->getById($agent->getId()));
        self::assertSame(1, $unitOfWork->transactions);
        self::assertFalse($unitOfWork->transactionCompleted);
        self::assertCount(1, $eventDispatcher->events());
        self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        self::assertSame($command, $eventDispatcher->events()[0]->getCommand());
        self::assertSame('Managed policy reconciliation failed.', $eventDispatcher->events()[0]->getErrorMessage());

        self::assertTrue($unitOfWork->commitTransactional(
            static fn(): bool => $agentRepository->replacePermissionAssignments(
                $agent,
                $agent->revokePermission($permission->getId(), $createdAt)
            )
        ));
        $plan = new PreviewManagedPolicyHandler($planner)->handle(
            QueryMessage::create(new PreviewManagedPolicy($policy))
        );
        $successEventDispatcher = new InMemoryEventDispatcher();
        new ReconcileManagedPolicyHandler(
            $permissionRepository,
            $roleRepository,
            $planner,
            $unitOfWork,
            $successEventDispatcher,
            new FixedClock($createdAt)
        )->handle(CommandMessage::create($command));

        self::assertNull($permissionRepository->getById($permission->getId()));
        self::assertFalse($agentRepository->hasPermissionAssignment($permission->getId()));
        self::assertCount(1, $successEventDispatcher->events());
        self::assertInstanceOf(ManagedPolicyReconciled::class, $successEventDispatcher->events()[0]);
        self::assertSame($plan->toArray(), $successEventDispatcher->events()[0]->getPlan());
    }

    public function test_it_rolls_back_prior_writes_and_rethrows_the_same_later_failure(): void
    {
        $unitOfWork = new InMemoryUnitOfWork();
        $permissionRepository = new InMemoryPermissionRepository($unitOfWork);
        $roleRepository = $this->createStub(RoleRepository::class);
        $roleRepository->method('getManaged')->willReturn([]);
        $roleRepository->method('getById')->willReturn(null);
        $roleRepository->method('getByName')->willReturn(null);
        $failure = new RuntimeException('role persistence unavailable');
        $roleRepository->method('add')->willThrowException($failure);
        $eventDispatcher = new InMemoryEventDispatcher();
        $handler = new ReconcileManagedPolicyHandler(
            $permissionRepository,
            $roleRepository,
            new ManagedPolicyPlanner(
                $permissionRepository,
                $roleRepository,
                new InMemoryUserRepository($unitOfWork),
                new InMemoryAgentRepository($unitOfWork)
            ),
            $unitOfWork,
            $eventDispatcher,
            new FixedClock(new DateTimeImmutable('2026-08-23T12:00:00+00:00'))
        );

        try {
            $handler->handle(CommandMessage::create($this->command()));
            self::fail('The role write failure must escape.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame($failure, $runtimeException);
        }

        self::assertSame(1, $unitOfWork->transactions);
        self::assertSame(0, $permissionRepository->getAll(new Pagination())->totalRecords());
        self::assertFalse($unitOfWork->transactionCompleted);
        self::assertCount(1, $eventDispatcher->events());
        self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
    }

    public function test_command_and_event_serialization_reject_ambiguous_or_missing_data(): void
    {
        $rejections = 0;
        try {
            $invalidCommand = new ReconcileManagedPolicy(new ManagedPolicy(
                [],
                [],
                [$this->permissionId(101), $this->permissionId(101)]
            ));
            self::assertInstanceOf(ReconcileManagedPolicy::class, $invalidCommand);
            self::fail('Duplicate consumer code references must be rejected.');
        } catch (ManagedPolicyDefinitionException) {
            ++$rejections;
        }

        $event = new ManagedPolicyReconciled(
            ['permissions' => [], 'roles' => []],
            new DateTimeImmutable('2026-08-23T12:00:00+00:00')
        );
        foreach (['plan', 'occurred_at'] as $key) {
            $incomplete = $event->toArray();
            unset($incomplete[$key]);

            try {
                ManagedPolicyReconciled::fromArray($incomplete);
                self::fail('Missing event data must be rejected.');
            } catch (DomainException) {
                ++$rejections;
            }
        }

        try {
            ManagedPolicyReconciled::fromArray([
                'plan'        => 'invalid',
                'occurred_at' => '2026-08-23T12:00:00+00:00'
            ]);
            self::fail('A non-array event plan must be rejected.');
        } catch (DomainException) {
            ++$rejections;
        }

        self::assertSame(4, $rejections);
    }

    public function test_reconciliation_event_requires_the_exact_serialized_plan_schema(): void
    {
        $occurredAt = new DateTimeImmutable('2026-08-23T12:00:00+00:00');
        $permission = [
            'id'     => $this->permissionId(101)->toString(),
            'name'   => 'VIEW_USERS',
            'tier'   => 'ADMIN_SAFE',
            'action' => 'CREATE'
        ];
        $role = [
            'id'             => $this->roleId(201)->toString(),
            'name'           => 'ROLE_ADMIN',
            'permission_ids' => [$this->permissionId(101)->toString()],
            'action'         => 'RECONCILE'
        ];
        $validPlan = ['permissions' => [$permission], 'roles' => [$role]];
        $event = new ManagedPolicyReconciled($validPlan, $occurredAt);

        self::assertSame($validPlan, $event->getPlan());
        self::assertEquals($event, ManagedPolicyReconciled::fromArray($event->toArray()));

        $invalidPlans = [
            [],
            ['permissions' => []],
            ['roles' => []],
            ['permissions' => 'invalid', 'roles' => []],
            ['permissions' => [], 'roles' => 'invalid'],
            ['permissions' => ['item' => $permission], 'roles' => []],
            ['permissions' => [], 'roles' => ['item' => $role]],
            ['permissions' => [], 'roles' => [], 'unexpected' => []],
            ['permissions' => [], 'unexpected' => []],
            ['permissions' => ['invalid'], 'roles' => []],
            ['permissions' => [[
                'id'   => $permission['id'],
                'name' => $permission['name'],
                'tier' => $permission['tier']
            ]], 'roles'    => []],
            ['permissions' => [[...$permission, 'unexpected' => true]], 'roles' => []],
            ['permissions' => [array_replace($permission, ['id' => 'invalid'])], 'roles' => []],
            ['permissions' => [array_replace($permission, ['name' => 'invalid'])], 'roles' => []],
            ['permissions' => [array_replace($permission, ['tier' => 'INVALID'])], 'roles' => []],
            ['permissions' => [array_replace($permission, ['action' => 'INVALID'])], 'roles' => []],
            ['permissions' => [array_replace($permission, ['action' => 1])], 'roles' => []],
            ['permissions' => [], 'roles' => ['invalid']],
            ['permissions' => [], 'roles' => [[
                'id'             => $role['id'],
                'name'           => $role['name'],
                'permission_ids' => $role['permission_ids']
            ]]],
            ['permissions' => [], 'roles' => [[...$role, 'unexpected' => true]]],
            ['permissions' => [], 'roles' => [array_replace($role, ['id' => 'invalid'])]],
            ['permissions' => [], 'roles' => [array_replace($role, ['name' => 'invalid'])]],
            ['permissions' => [], 'roles' => [array_replace(
                $role,
                ['permission_ids' => ['id' => $permission['id']]]
            )]],
            ['permissions' => [], 'roles' => [array_replace($role, ['permission_ids' => [1]])]],
            ['permissions' => [], 'roles' => [array_replace($role, ['permission_ids' => ['invalid']])]],
            ['permissions' => [], 'roles' => [array_replace($role, ['action' => 'INVALID'])]],
            ['permissions' => [], 'roles' => [array_replace($role, ['action' => 1])]]
        ];
        $rejections = 0;

        foreach ($invalidPlans as $invalidPlan) {
            foreach (['constructor', 'factory'] as $entryPoint) {
                try {
                    if ($entryPoint === 'constructor') {
                        new ManagedPolicyReconciled($invalidPlan, $occurredAt);
                    } else {
                        ManagedPolicyReconciled::fromArray([
                            'plan'        => $invalidPlan,
                            'occurred_at' => $occurredAt->format(DATE_ATOM)
                        ]);
                    }

                    self::fail('A malformed reconciliation plan must be rejected.');
                } catch (DomainException) {
                    ++$rejections;
                }
            }
        }

        self::assertSame(count($invalidPlans) * 2, $rejections);
    }

    public function test_it_rejects_claiming_custom_records_as_managed(): void
    {
        $createdAt = new DateTimeImmutable('2026-08-01T00:00:00+00:00');
        $rejections = 0;
        foreach (['permission', 'role'] as $type) {
            $permissionRepository = new InMemoryPermissionRepository();
            $roleRepository = new InMemoryRoleRepository();
            if ($type === 'permission') {
                $permissionRepository->add(Permission::define(
                    $this->permissionId(101),
                    PermissionName::fromString('VIEW_USERS'),
                    $createdAt
                ));
            } else {
                $roleRepository->add(Role::define(
                    $this->roleId(201),
                    RoleName::fromString('ROLE_VIEWER'),
                    [],
                    $createdAt
                ));
            }

            $planner = new ManagedPolicyPlanner(
                $permissionRepository,
                $roleRepository,
                new InMemoryUserRepository(),
                new InMemoryAgentRepository()
            );
            try {
                $planner->plan(new ManagedPolicy(
                    $type === 'permission' ? [$this->permission(101, 'VIEW_USERS', PermissionTier::ADMIN_SAFE)] : [],
                    $type === 'role' ? [$this->role(201, 'ROLE_VIEWER', [])] : [],
                    []
                ));
                self::fail('Custom records must not be claimed by managed policy.');
            } catch (RuleViolation) {
                ++$rejections;
            }
        }

        self::assertSame(2, $rejections);
    }

    public function test_it_fails_closed_when_persisted_state_changes_after_preflight(): void
    {
        $occurredAt = new DateTimeImmutable('2026-08-23T12:00:00+00:00');
        $permission = Permission::defineManaged(
            $this->permissionId(101),
            PermissionName::fromString('VIEW_USERS'),
            PermissionTier::ADMIN_SAFE,
            $occurredAt
        );
        $role = Role::defineManaged(
            $this->roleId(201),
            RoleName::fromString('ROLE_VIEWER'),
            [],
            $occurredAt
        );
        $failures = 0;
        foreach (
            [
                'permission_reconcile',
                'role_reconcile',
                'permission_remove',
                'permission_remove_loss',
                'role_remove',
                'role_remove_loss'
            ] as $scenario
        ) {
            $permissionRepository = $this->createStub(PermissionRepository::class);
            $roleRepository = $this->createStub(RoleRepository::class);
            $command = new ReconcileManagedPolicy(new ManagedPolicy([], [], []));

            if ($scenario === 'permission_reconcile') {
                $permissionRepository->method('getManaged')->willReturn([]);
                $roleRepository->method('getManaged')->willReturn([]);
                $permissionRepository->method('getById')->willReturn($permission, null);
                $permissionRepository->method('getByName')->willReturn(null);
                $command = new ReconcileManagedPolicy(new ManagedPolicy(
                    [$this->permission(101, 'RENAMED_PERMISSION', PermissionTier::ADMIN_SAFE)],
                    [],
                    []
                ));
            } elseif ($scenario === 'role_reconcile') {
                $permissionRepository->method('getManaged')->willReturn([]);
                $roleRepository->method('getManaged')->willReturn([]);
                $roleRepository->method('getById')->willReturn($role, null);
                $roleRepository->method('getByName')->willReturn(null);
                $command = new ReconcileManagedPolicy(new ManagedPolicy(
                    [],
                    [$this->role(201, 'ROLE_RENAMED', [])],
                    []
                ));
            } elseif ($scenario === 'permission_remove') {
                $permissionRepository->method('getManaged')->willReturn([$permission]);
                $roleRepository->method('getManaged')->willReturn([]);
                $permissionRepository->method('getById')->willReturn(null);
                $roleRepository->method('getContainingPermission')->willReturn([]);
            } elseif ($scenario === 'permission_remove_loss') {
                $permissionRepository->method('getManaged')->willReturn([$permission]);
                $permissionRepository->method('getById')->willReturn($permission);
                $permissionRepository->method('remove')->willReturn(false);
                $roleRepository->method('getManaged')->willReturn([]);
                $roleRepository->method('getContainingPermission')->willReturn([]);
            } elseif ($scenario === 'role_remove') {
                $permissionRepository->method('getManaged')->willReturn([]);
                $roleRepository->method('getManaged')->willReturn([$role]);
                $roleRepository->method('getById')->willReturn(null);
            } else {
                $permissionRepository->method('getManaged')->willReturn([]);
                $roleRepository->method('getManaged')->willReturn([$role]);
                $roleRepository->method('getById')->willReturn($role);
                $roleRepository->method('remove')->willReturn(false);
            }

            $eventDispatcher = new InMemoryEventDispatcher();
            $handler = new ReconcileManagedPolicyHandler(
                $permissionRepository,
                $roleRepository,
                new ManagedPolicyPlanner(
                    $permissionRepository,
                    $roleRepository,
                    new InMemoryUserRepository(),
                    new InMemoryAgentRepository()
                ),
                new InMemoryUnitOfWork(),
                $eventDispatcher,
                new FixedClock($occurredAt)
            );

            try {
                $handler->handle(CommandMessage::create($command));
                self::fail(sprintf('The %s post-preflight persistence race must fail closed.', $scenario));
            } catch (StateConflict) {
                ++$failures;
            }

            self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        }

        self::assertSame(6, $failures);
    }

    public function test_final_permission_removal_rejects_a_role_reference_added_after_preflight_and_rolls_back(): void
    {
        $unitOfWork = new InMemoryUnitOfWork();
        $roleRepository = new InMemoryRoleRepository($unitOfWork);
        $permission = Permission::defineManaged(
            $this->permissionId(104),
            PermissionName::fromString('OBSOLETE'),
            PermissionTier::ADMIN_SAFE,
            new DateTimeImmutable('2026-08-01T00:00:00+00:00')
        );
        $permissionRepository = null;
        $permissionRepository = new InMemoryPermissionRepository(
            $unitOfWork,
            beforeRemove: static function () use (
                &$permissionRepository,
                $permission,
                $roleRepository,
                $unitOfWork
            ): void {
                self::assertInstanceOf(InMemoryPermissionRepository::class, $permissionRepository);
                self::assertTrue($unitOfWork->authorizationReferenceState()->isReferenceFenceHeld());
                $roleRepository->add(Role::define(
                    RoleId::fromString('018f0000-0000-7000-8000-000000000290'),
                    RoleName::fromString('ROLE_LATE_REFERENCE'),
                    [$permission->getId()],
                    new DateTimeImmutable('2026-08-23T12:00:00+00:00')
                ));
            }
        );
        $permissionRepository->add($permission);

        $eventDispatcher = new InMemoryEventDispatcher();
        $handler = new ReconcileManagedPolicyHandler(
            $permissionRepository,
            $roleRepository,
            new ManagedPolicyPlanner(
                $permissionRepository,
                $roleRepository,
                new InMemoryUserRepository($unitOfWork),
                new InMemoryAgentRepository($unitOfWork)
            ),
            $unitOfWork,
            $eventDispatcher,
            new FixedClock(new DateTimeImmutable('2026-08-23T12:00:00+00:00'))
        );

        try {
            $handler->handle(CommandMessage::create(
                new ReconcileManagedPolicy(new ManagedPolicy([], [], []))
            ));
            self::fail('A newly live Role reference must block final Permission removal.');
        } catch (StateConflict $stateConflict) {
            $failure = $stateConflict;
        }

        self::assertSame(
            'Managed permission changed or became referenced after preflight.',
            $failure->getMessage()
        );
        self::assertSame($permission, $permissionRepository->getById($permission->getId()));
        self::assertNull($roleRepository->getById(RoleId::fromString('018f0000-0000-7000-8000-000000000290')));
        self::assertFalse($unitOfWork->transactionCompleted);
        self::assertCount(1, $eventDispatcher->events());
        self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        self::assertSame('Managed policy reconciliation failed.', $eventDispatcher->events()[0]->getErrorMessage());
    }

    public function test_agent_reference_at_final_removal_rolls_back_every_prior_policy_mutation(): void
    {
        $unitOfWork = new InMemoryUnitOfWork();
        $createdAt = new DateTimeImmutable('2026-08-01T00:00:00+00:00');
        $obsoletePermission = Permission::defineManaged(
            $this->permissionId(104),
            PermissionName::fromString('OBSOLETE'),
            PermissionTier::ADMIN_SAFE,
            $createdAt
        );
        $agentRepository = new InMemoryAgentRepository($unitOfWork);
        $agent = Agent::provision(
            AgentId::generate(),
            AgentName::fromString('Production deployment'),
            AgentCredentialId::generate(),
            'encrypted:current-secret',
            $createdAt
        );
        $agentRepository->add($agent);
        $auditRepository = new InMemoryAuditEvidenceRepository($unitOfWork);
        $permissionRepository = new InMemoryPermissionRepository(
            $unitOfWork,
            beforeRemove: static function () use (
                $agent,
                $agentRepository,
                $obsoletePermission,
                $unitOfWork,
                $auditRepository
            ): void {
                self::assertCount(5, $auditRepository->all());
                self::assertTrue($unitOfWork->authorizationReferenceState()->isReferenceFenceHeld());
                self::assertTrue($agentRepository->replacePermissionAssignments(
                    $agent,
                    $agent->grantPermission(
                        $obsoletePermission->getId(),
                        new DateTimeImmutable('2026-08-23T12:00:00+00:00')
                    )
                ));
            }
        );
        $permissionRepository->add(Permission::defineManaged(
            $this->permissionId(101),
            PermissionName::fromString('VIEW_USERS'),
            PermissionTier::ADMIN_SAFE,
            $createdAt
        ));
        $permissionRepository->add(Permission::defineManaged(
            $this->permissionId(102),
            PermissionName::fromString('OLD_MANAGE_USERS'),
            PermissionTier::ADMIN_SAFE,
            $createdAt
        ));
        $permissionRepository->add($obsoletePermission);

        $roleRepository = new InMemoryRoleRepository($unitOfWork);
        $roleRepository->add(Role::defineManaged(
            $this->roleId(201),
            RoleName::fromString('ROLE_VIEWER'),
            [$this->permissionId(101)],
            $createdAt
        ));
        $roleRepository->add(Role::defineManaged(
            $this->roleId(202),
            RoleName::fromString('ROLE_EDITOR'),
            [$this->permissionId(101), $this->permissionId(104)],
            $createdAt
        ));
        $roleRepository->add(Role::defineManaged(
            $this->roleId(204),
            RoleName::fromString('ROLE_OBSOLETE'),
            [$this->permissionId(104)],
            $createdAt
        ));
        $planner = new ManagedPolicyPlanner(
            $permissionRepository,
            $roleRepository,
            new InMemoryUserRepository($unitOfWork),
            $agentRepository
        );
        $preview = new PreviewManagedPolicyHandler($planner)->handle(
            QueryMessage::create(new PreviewManagedPolicy($this->command()->getPolicy()))
        );
        self::assertSame('REMOVE', $preview->toArray()['permissions'][2]['action']);
        self::assertFalse($agentRepository->hasPermissionAssignment($obsoletePermission->getId()));
        $eventDispatcher = new InMemoryEventDispatcher();
        $handler = new ReconcileManagedPolicyHandler(
            $permissionRepository,
            $roleRepository,
            $planner,
            $unitOfWork,
            $eventDispatcher,
            new FixedClock(new DateTimeImmutable('2026-08-23T12:00:00+00:00')),
            $auditRepository
        );

        try {
            $handler->handle(CommandMessage::create(new ReconcileManagedPolicy(
                $this->command()->getPolicy(),
                SystemId::generate()
            )));
            self::fail('A final Agent reference must fail the complete managed-policy transaction.');
        } catch (StateConflict $stateConflict) {
            self::assertSame(
                'Managed permission changed or became referenced after preflight.',
                $stateConflict->getMessage()
            );
        }

        self::assertSame([], $auditRepository->all());
        self::assertSame(
            'VIEW_USERS',
            $permissionRepository->getById($this->permissionId(101))?->getName()->toString()
        );
        $restoredPermission = $permissionRepository->getById($this->permissionId(102));
        self::assertInstanceOf(Permission::class, $restoredPermission);
        self::assertSame('OLD_MANAGE_USERS', $restoredPermission->getName()->toString());
        self::assertSame(PermissionTier::ADMIN_SAFE, $restoredPermission->getTier());
        self::assertSame($obsoletePermission, $permissionRepository->getById($this->permissionId(104)));
        self::assertNull($permissionRepository->getById($this->permissionId(103)));
        self::assertInstanceOf(Role::class, $roleRepository->getById($this->roleId(201)));
        $restoredRole = $roleRepository->getById($this->roleId(202));
        self::assertInstanceOf(Role::class, $restoredRole);
        self::assertSame(
            [$this->permissionId(101)->toString(), $this->permissionId(104)->toString()],
            array_map(
                static fn(PermissionId $id): string => $id->toString(),
                $restoredRole->getPermissionIds()
            )
        );
        self::assertInstanceOf(Role::class, $roleRepository->getById($this->roleId(204)));
        self::assertNull($roleRepository->getById($this->roleId(203)));
        $restoredAgent = $agentRepository->getById($agent->getId());
        self::assertInstanceOf(Agent::class, $restoredAgent);
        self::assertSame([], $restoredAgent->getPermissionIds());
        self::assertSame(1, $restoredAgent->getPermissionAssignmentRevision());
        self::assertFalse($unitOfWork->transactionCompleted);
        self::assertCount(1, $eventDispatcher->events());
        self::assertInstanceOf(CommandFailedEvent::class, $eventDispatcher->events()[0]);
        self::assertNotInstanceOf(ManagedPolicyReconciled::class, $eventDispatcher->events()[0]);
    }

    private function command(): ReconcileManagedPolicy
    {
        return new ReconcileManagedPolicy(new ManagedPolicy(
            [
                $this->permission(103, 'ARCHIVE_USERS', PermissionTier::ADMIN_SAFE),
                $this->permission(102, 'MANAGE_USERS', PermissionTier::SUPER_ADMIN_ONLY),
                $this->permission(101, 'VIEW_USERS', PermissionTier::ADMIN_SAFE)
            ],
            [
                $this->role(203, 'ROLE_SUPER_ADMIN', [102, 103]),
                $this->role(202, 'ROLE_EDITOR', [103]),
                $this->role(201, 'ROLE_VIEWER', [101])
            ],
            [$this->permissionId(101)]
        ));
    }

    private function permission(int $suffix, string $name, PermissionTier $tier): ManagedPermissionDefinition
    {
        return new ManagedPermissionDefinition(
            $this->permissionId($suffix),
            PermissionName::fromString($name),
            $tier
        );
    }

    /** @phpstan-param list<int> $permissionSuffixes */
    private function role(int $suffix, string $name, array $permissionSuffixes): ManagedRoleDefinition
    {
        return new ManagedRoleDefinition(
            $this->roleId($suffix),
            RoleName::fromString($name),
            array_map(
                $this->permissionId(...),
                $permissionSuffixes
            )
        );
    }

    private function permissionId(int $suffix): PermissionId
    {
        return PermissionId::fromString(sprintf('018f0000-0000-7000-8000-%012d', $suffix));
    }

    /**
     * @return array{id: string, name: string, tier: string, action: string}
     */
    private function permissionPlan(int $suffix, string $name, string $tier, string $action): array
    {
        return [
            'id'     => $this->permissionId($suffix)->toString(),
            'name'   => $name,
            'tier'   => $tier,
            'action' => $action
        ];
    }

    /**
     * @phpstan-param list<int> $permissionSuffixes
     *
     * @return array{id: string, name: string, permission_ids: list<string>, action: string}
     */
    private function rolePlan(int $suffix, string $name, array $permissionSuffixes, string $action): array
    {
        return [
            'id'             => $this->roleId($suffix)->toString(),
            'name'           => $name,
            'permission_ids' => array_map(
                fn(int $permissionSuffix): string => $this->permissionId($permissionSuffix)->toString(),
                $permissionSuffixes
            ),
            'action'         => $action
        ];
    }

    private function roleId(int $suffix): RoleId
    {
        return RoleId::fromString(sprintf('018f0000-0000-7000-9000-%012d', $suffix));
    }
}
