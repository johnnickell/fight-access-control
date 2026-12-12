<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\User\Repository;

use Closure;
use Fight\AccessControl\Domain\AccessControl\RefreshSession\RefreshSession;
use Fight\AccessControl\Domain\AccessControl\Role\Role;
use Fight\AccessControl\Domain\AccessControl\Role\RoleId;
use Fight\AccessControl\Domain\AccessControl\User\Exception\DuplicateEmailException;
use Fight\AccessControl\Domain\AccessControl\User\PasswordHash;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\AccessControl\Domain\AccessControl\User\UserState;
use Fight\Common\Domain\Collection\ArrayList;
use Fight\Common\Domain\Repository\Pagination;
use Fight\Common\Domain\Repository\ResultSet;
use Fight\Common\Domain\Value\Internet\EmailAddress;
use Fight\Test\AccessControl\Application\AccessControl\RefreshSession\Repository\InMemoryRefreshSessionRepository;
use Fight\Test\AccessControl\Application\AccessControl\User\InMemoryUnitOfWork;
use RuntimeException;
use stdClass;
use Throwable;

final class InMemoryUserRepository implements UserRepository
{
    private readonly InMemoryUserRepositoryState $state;

    private ?InMemoryRefreshSessionRepository $refreshSessionRepository = null;

    private readonly object $authenticationAuthorityFenceOwner;

    private readonly InMemoryAuthorizationReferenceState $authorizationReferences;

    /** @var array<string, true> */
    private array $registeredAuthenticationAuthorityFenceReleases = [];

    public function __construct(
        private readonly ?InMemoryUnitOfWork $unitOfWork = null,
        private readonly ?Closure $beforeGetByEmail = null,
        private readonly bool $replaceAuthenticationAuthoritySucceeds = true,
        ?InMemoryUserRepositoryState $state = null,
        private readonly ?Closure $afterReplaceAuthenticationAuthority = null,
        private readonly bool $replaceEmailChangeReservationSucceeds = true,
        private readonly bool $replacePendingInvitationEmailSucceeds = true,
        private readonly bool $replaceEmailChangeConfirmationSucceeds = true,
        private readonly bool $replaceLifecycleStateSucceeds = true,
        private readonly bool $replaceRoleAssignmentsSucceeds = true,
        private readonly ?Throwable $getByIdFailure = null,
        private readonly ?Closure $beforeHasRoleAssignment = null,
        ?InMemoryAuthorizationReferenceState $authorizationReferences = null,
        private readonly ?Closure $beforeReplaceRoleAssignments = null,
        private readonly ?Closure $beforeValidateRoleAssignmentReference = null,
        private readonly ?Closure $beforeAddWithRoleAssignments = null,
        private readonly ?Closure $afterAddWithRoleAssignments = null,
        private readonly ?Closure $beforeReplacePendingRegistration = null,
        private readonly ?Closure $beforeValidateRecoveryAuthority = null,
        private readonly ?Closure $beforeReplaceLifecycleState = null,
        private readonly ?Closure $beforeReplaceAuthenticationAuthorityAndAddRefreshSession = null
    ) {
        $this->state = $state ?? new InMemoryUserRepositoryState();
        $this->authenticationAuthorityFenceOwner = $unitOfWork ?? new stdClass();
        $resolvedAuthorizationReferences = $authorizationReferences ?? new InMemoryAuthorizationReferenceState();
        if (
            $unitOfWork instanceof InMemoryUnitOfWork
            && !$authorizationReferences instanceof InMemoryAuthorizationReferenceState
        ) {
            $resolvedAuthorizationReferences = $unitOfWork->authorizationReferenceState();
        }

        $this->authorizationReferences = $resolvedAuthorizationReferences;
    }

    public function add(User $user): void
    {
        if (
            $user->getRoleIds() !== []
            && (
                !$this->authorizationReferences->holdRoleCreationFence($this->unitOfWork ?? $this, $this->unitOfWork)
                || !$this->authorizationReferences->rolesAreAuthoritative($user->getRoleIds())
            )
        ) {
            throw new RuntimeException('Initial User Role references are not authoritative.');
        }

        $canonical = $user->getEmail()->canonical();
        if (
            array_any(
                $this->state->users,
                static fn(User $reserved): bool =>
                    $reserved->getEmail()->canonical() === $canonical
                    || $reserved->getPendingEmailChange()?->canonical() === $canonical
            )
        ) {
            throw new DuplicateEmailException('The email address is already reserved.');
        }

        if (
            array_any(
                $this->state->users,
                static fn(User $current): bool => $current->getId()->equals($user->getId())
            )
        ) {
            throw new RuntimeException('The User identity is already claimed.');
        }

        $this->state->users[] = $user;
        $this->authorizationReferences->retainUser($user);
        $this->unitOfWork?->onRollback(function () use ($user): void {
            array_pop($this->state->users);
            $this->authorizationReferences->removeUser($user);
        });
    }

    /** @param list<Role> $expectedRoles */
    public function addWithRoleAssignments(User $user, array $expectedRoles): bool
    {
        $this->beforeAddWithRoleAssignments?->__invoke();
        if (
            !$this->authorizationReferences->holdRoleCreationFence($this->unitOfWork ?? $this, $this->unitOfWork)
            || !$this->authorizationReferences->roleSnapshotsAreAuthoritative($expectedRoles)
            || $user->getState() !== UserState::PENDING_ACTIVATION
        ) {
            return false;
        }

        $assigned = array_map(static fn(RoleId $id): string => $id->toString(), $user->getRoleIds());
        $expected = array_map(static fn(Role $role): string => $role->getId()->toString(), $expectedRoles);
        sort($assigned);
        sort($expected);
        if ($assigned !== $expected) {
            return false;
        }

        $this->add($user);
        $this->afterAddWithRoleAssignments?->__invoke();

        return true;
    }

    public function hasRoleAssignment(RoleId $roleId): bool
    {
        $controlledResult = $this->beforeHasRoleAssignment?->__invoke($roleId);
        if (is_bool($controlledResult)) {
            return $controlledResult;
        }

        return array_any(
            $this->state->users,
            static fn(User $user): bool => $user->hasRole($roleId)
        );
    }

    public function getById(UserId $id): ?User
    {
        if ($this->getByIdFailure instanceof Throwable) {
            throw $this->getByIdFailure;
        }

        foreach ($this->state->users as $user) {
            if ($user->getId()->equals($id)) {
                return $user;
            }
        }

        return null;
    }

    public function getByEmail(EmailAddress $email): ?User
    {
        $this->beforeGetByEmail?->__invoke();

        foreach ($this->state->users as $user) {
            if ($user->getEmail()->canonical() === $email->canonical()) {
                return $user;
            }
        }

        return null;
    }

    /** @return ResultSet<User> */
    public function getAll(Pagination $pagination): ResultSet
    {
        $records = ArrayList::of(User::class)->replace(array_slice(
            $this->state->users,
            $pagination->offset(),
            $pagination->limit()
        ));

        return new ResultSet(
            $pagination->page(),
            $pagination->perPage(),
            count($this->state->users),
            $records
        );
    }

    public function validateRecoveryAuthority(User $expected): bool
    {
        $this->beforeValidateRecoveryAuthority?->__invoke();
        if ($expected->getState() !== UserState::ACTIVE || !$this->acquireAuthenticationAuthorityFence($expected)) {
            return false;
        }

        $releaseAfterOperation = $this->holdAuthenticationAuthorityFenceThroughCompletion($expected->getId());
        try {
            $current = $this->getById($expected->getId());

            return $current instanceof User && $this->sameUserState($current, $expected);
        } finally {
            if ($releaseAfterOperation) {
                $this->releaseAuthenticationAuthorityFence($expected->getId());
            }
        }
    }

    public function replaceAuthenticationAuthority(User $expected, User $replacement): bool
    {
        if (!$this->acquireAuthenticationAuthorityFence($expected)) {
            return false;
        }

        $index = $this->replacementIndex($expected, $replacement);
        if ($index === null) {
            $this->releaseAuthenticationAuthorityFence($expected->getId());

            return false;
        }

        $releaseAfterOperation = $this->holdAuthenticationAuthorityFenceThroughCompletion($expected->getId());
        try {
            $this->replaceAt($index, $replacement);
            $this->afterReplaceAuthenticationAuthority?->__invoke();
        } finally {
            if ($releaseAfterOperation) {
                $this->releaseAuthenticationAuthorityFence($expected->getId());
            }
        }

        return true;
    }

    public function replaceAuthenticationAuthorityAndAddRefreshSession(
        User $expected,
        User $replacement,
        RefreshSession $refreshSession
    ): bool {
        $this->beforeReplaceAuthenticationAuthorityAndAddRefreshSession?->__invoke();
        if (!$this->acquireAuthenticationAuthorityFence($expected)) {
            return false;
        }

        $index = $this->replacementIndex($expected, $replacement);
        if (
            $index === null
            || !$this->refreshSessionRepository instanceof InMemoryRefreshSessionRepository
            || !$refreshSession->getUserId()->equals($replacement->getId())
            || $refreshSession->getAuthenticationVersion() !== $replacement->getAuthenticationVersion()
        ) {
            $this->releaseAuthenticationAuthorityFence($expected->getId());

            return false;
        }

        $releaseAfterOperation = $this->holdAuthenticationAuthorityFenceThroughCompletion($expected->getId());
        try {
            if (!$this->refreshSessionRepository->addAsPartOfAuthenticationAuthorityReplacement($refreshSession)) {
                return false;
            }

            $this->replaceAt($index, $replacement);
        } finally {
            if ($releaseAfterOperation) {
                $this->releaseAuthenticationAuthorityFence($expected->getId());
            }
        }

        return true;
    }

    public function replaceRoleAssignments(User $expected, User $replacement): bool
    {
        if (!$this->authorizationReferences->holdRoleCreationFence($this->unitOfWork ?? $this, $this->unitOfWork)) {
            return false;
        }

        $this->authorizationReferences->holdThroughCompletion();
        $this->beforeReplaceRoleAssignments?->__invoke();
        if (!$this->replaceRoleAssignmentsSucceeds) {
            return false;
        }

        if (
            !$this->authorizationReferences->rolesAreAuthoritative([
                ...$expected->getRoleIds(),
                ...$replacement->getRoleIds()
            ])
        ) {
            return false;
        }

        $index = $this->roleAssignmentReplacementIndex($expected, $replacement);
        if ($index === null) {
            return false;
        }

        if (!$this->replaceAt($index, $replacement)) {
            return false;
        }

        $this->authorizationReferences->retainUser($replacement);
        $this->unitOfWork?->onRollback(function () use ($expected): void {
            $this->authorizationReferences->retainUser($expected);
        });

        return true;
    }

    public function validateRoleAssignmentReference(RoleId $roleId): bool
    {
        if (!$this->authorizationReferences->holdRoleCreationFence($this->unitOfWork ?? $this, $this->unitOfWork)) {
            return false;
        }

        $this->authorizationReferences->holdThroughCompletion();
        $this->beforeValidateRoleAssignmentReference?->__invoke();

        return $this->authorizationReferences->rolesAreAuthoritative([$roleId]);
    }

    public function replaceEmailChangeReservation(User $expected, User $replacement): bool
    {
        if (!$this->replaceEmailChangeReservationSucceeds) {
            return false;
        }

        $index = $this->emailChangeReservationReplacementIndex($expected, $replacement);
        if ($index === null) {
            return false;
        }

        $destination = $replacement->getPendingEmailChange();
        if ($destination instanceof EmailAddress) {
            foreach ($this->state->users as $reserved) {
                if ($reserved->getId()->equals($expected->getId())) {
                    continue;
                }

                if (
                    $reserved->getEmail()->canonical() === $destination->canonical()
                    || $reserved->getPendingEmailChange()?->canonical() === $destination->canonical()
                ) {
                    return false;
                }
            }
        }

        return $this->replaceAt($index, $replacement);
    }

    public function replacePendingInvitationEmail(User $expected, User $replacement): bool
    {
        if (!$this->replacePendingInvitationEmailSucceeds) {
            return false;
        }

        $index = $this->pendingInvitationEmailReplacementIndex($expected, $replacement);
        if ($index === null) {
            return false;
        }

        $destination = $replacement->getEmail()->canonical();
        foreach ($this->state->users as $reserved) {
            if ($reserved->getId()->equals($expected->getId())) {
                continue;
            }

            if (
                $reserved->getEmail()->canonical() === $destination
                || $reserved->getPendingEmailChange()?->canonical() === $destination
            ) {
                return false;
            }
        }

        return $this->replaceAt($index, $replacement);
    }

    public function replacePendingRegistration(User $expected, User $replacement): bool
    {
        $this->beforeReplacePendingRegistration?->__invoke();
        $valid = clone $expected;
        try {
            $valid->recoverPendingRegistrationEmail($replacement->getEmail(), $replacement->getUpdatedAt());
        } catch (Throwable) {
            return false;
        }

        foreach ($this->state->users as $index => $stored) {
            if (
                $this->sameUserState($stored, $expected)
                && $this->sameUserState($valid, $replacement)
                && !$this->emailIsClaimedByAnotherUser($expected, $replacement->getEmail())
            ) {
                return $this->replaceAt($index, $replacement);
            }
        }

        return false;
    }

    public function replaceEmailChangeConfirmation(User $expected, User $replacement): bool
    {
        if (
            !$this->replaceEmailChangeConfirmationSucceeds
            || !$this->acquireAuthenticationAuthorityFence($expected)
        ) {
            return false;
        }

        $index = $this->emailChangeConfirmationReplacementIndex($expected, $replacement);
        if ($index === null || $this->emailIsClaimedByAnotherUser($expected, $replacement->getEmail())) {
            $this->releaseAuthenticationAuthorityFence($expected->getId());

            return false;
        }

        $releaseAfterOperation = $this->holdAuthenticationAuthorityFenceThroughCompletion($expected->getId());
        try {
            $this->replaceAt($index, $replacement);
        } finally {
            if ($releaseAfterOperation) {
                $this->releaseAuthenticationAuthorityFence($expected->getId());
            }
        }

        return true;
    }

    public function replaceLifecycleState(User $expected, User $replacement): bool
    {
        $this->beforeReplaceLifecycleState?->__invoke();
        if (!$this->replaceLifecycleStateSucceeds) {
            return false;
        }

        $index = $this->lifecycleStateReplacementIndex($expected, $replacement);
        if ($index === null) {
            return false;
        }

        return $this->replaceAt($index, $replacement);
    }

    public function transactionIdentity(): ?InMemoryUnitOfWork
    {
        return $this->unitOfWork;
    }

    public function bindRefreshSessionRepository(InMemoryRefreshSessionRepository $refreshSessionRepository): void
    {
        $this->refreshSessionRepository = $refreshSessionRepository;
    }

    /** @return list<User> */
    public function all(): array
    {
        return $this->state->users;
    }

    private function sameUserState(User $left, User $right): bool
    {
        return $left->getId()->equals($right->getId())
            && $left->getEmail()->toString() === $right->getEmail()->toString()
            && $this->emailStateMatches($left, $right)
            && $left->getState() === $right->getState()
            && $this->passwordHashesMatch($left->getPasswordHash(), $right->getPasswordHash())
            && $left->getAuthenticationVersion() === $right->getAuthenticationVersion()
            && $left->getAuthenticationAuthorityRevision() === $right->getAuthenticationAuthorityRevision()
            && $left->getAuthorizationAssignmentRevision() === $right->getAuthorizationAssignmentRevision()
            && $this->roleAssignmentsMatch($left, $right)
            && $left->getCreatedAt() == $right->getCreatedAt()
            && $left->getUpdatedAt() == $right->getUpdatedAt();
    }

    private function passwordHashesMatch(?PasswordHash $left, ?PasswordHash $right): bool
    {
        if (!$left instanceof PasswordHash || !$right instanceof PasswordHash) {
            return $left === $right;
        }

        return hash_equals($left->toString(), $right->toString());
    }

    private function replacementIsValid(User $expected, User $replacement): bool
    {
        $stateIsValid = $replacement->getState() === $expected->getState()
            || (
                $expected->getState() === UserState::PENDING_ACTIVATION
                && $replacement->getState() === UserState::ACTIVE
            );
        $authenticationVersionIsValid = (
            $replacement->getAuthenticationVersion() === $expected->getAuthenticationVersion()
            || $replacement->getAuthenticationVersion() === $expected->getAuthenticationVersion() + 1
        );
        $replacementRevision = $replacement->getAuthenticationAuthorityRevision();
        $expectedRevision = $expected->getAuthenticationAuthorityRevision();
        $authenticationAuthorityRevisionIsValid = $replacementRevision === $expectedRevision + 1;

        return $stateIsValid
            && $authenticationVersionIsValid
            && $authenticationAuthorityRevisionIsValid
            && $replacement->getAuthorizationAssignmentRevision() === $expected->getAuthorizationAssignmentRevision()
            && $this->roleAssignmentsMatch($replacement, $expected)
            && $this->emailStateMatches($replacement, $expected)
            && $replacement->getCreatedAt() == $expected->getCreatedAt()
            && $replacement->getPasswordHash() instanceof PasswordHash;
    }

    private function replacementIndex(User $expected, User $replacement): ?int
    {
        if (!$this->replaceAuthenticationAuthoritySucceeds) {
            return null;
        }

        foreach ($this->state->users as $index => $user) {
            if (
                $user->getId()->equals($expected->getId())
                && $replacement->getId()->equals($expected->getId())
                && $this->emailStateMatches($user, $expected)
                && $user->getState() === $expected->getState()
                && $user->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $user->getAuthenticationAuthorityRevision() === $expected->getAuthenticationAuthorityRevision()
                && $user->getAuthorizationAssignmentRevision() === $expected->getAuthorizationAssignmentRevision()
                && $this->passwordHashesMatch($user->getPasswordHash(), $expected->getPasswordHash())
                && $this->roleAssignmentsMatch($user, $expected)
                && $user->getCreatedAt() == $expected->getCreatedAt()
                && $user->getUpdatedAt() == $expected->getUpdatedAt()
                && $this->replacementIsValid($expected, $replacement)
            ) {
                return $index;
            }
        }

        return null;
    }

    private function roleAssignmentReplacementIndex(User $expected, User $replacement): ?int
    {
        $expectedAuthenticationAuthorityRevision = $expected->getAuthenticationAuthorityRevision();
        $expectedAuthorizationAssignmentRevision = $expected->getAuthorizationAssignmentRevision();

        foreach ($this->state->users as $index => $user) {
            if (
                $user->getId()->equals($expected->getId())
                && $replacement->getId()->equals($expected->getId())
                && $user->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $replacement->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $user->getState() === $expected->getState()
                && $replacement->getState() === $expected->getState()
                && $user->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $replacement->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $user->getAuthenticationAuthorityRevision() === $expectedAuthenticationAuthorityRevision
                && $replacement->getAuthenticationAuthorityRevision() === $expectedAuthenticationAuthorityRevision
                && $user->getAuthorizationAssignmentRevision() === $expectedAuthorizationAssignmentRevision
                && $replacement->getAuthorizationAssignmentRevision() === $expectedAuthorizationAssignmentRevision + 1
                && $this->passwordHashesMatch($user->getPasswordHash(), $expected->getPasswordHash())
                && $this->passwordHashesMatch($replacement->getPasswordHash(), $expected->getPasswordHash())
                && $this->roleAssignmentsMatch($user, $expected)
                && !$this->roleAssignmentsMatch($replacement, $expected)
                && $this->emailStateMatches($user, $expected)
                && $this->emailStateMatches($replacement, $expected)
                && $user->getCreatedAt() == $expected->getCreatedAt()
                && $user->getUpdatedAt() == $expected->getUpdatedAt()
                && $replacement->getCreatedAt() == $expected->getCreatedAt()
            ) {
                return $index;
            }
        }

        return null;
    }

    private function emailChangeReservationReplacementIndex(User $expected, User $replacement): ?int
    {
        $authenticationAuthorityRevision = $expected->getAuthenticationAuthorityRevision();
        $authorizationAssignmentRevision = $expected->getAuthorizationAssignmentRevision();
        $emailChangeReservationRevision = $expected->getEmailChangeReservationRevision();
        $expectedPendingEmailChange = $expected->getPendingEmailChange();
        $replacementPendingEmailChange = $replacement->getPendingEmailChange();
        $reservationTransitionIsValid = (
            !$expectedPendingEmailChange instanceof EmailAddress
            && $replacementPendingEmailChange instanceof EmailAddress
            && $expected->getState() === UserState::ACTIVE
        ) || (
            $expectedPendingEmailChange instanceof EmailAddress
            && !$replacementPendingEmailChange instanceof EmailAddress
        );

        foreach ($this->state->users as $index => $user) {
            if (
                $user->getId()->equals($expected->getId())
                && $replacement->getId()->equals($expected->getId())
                && $user->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $replacement->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $user->getState() === $expected->getState()
                && $replacement->getState() === $expected->getState()
                && $this->passwordHashesMatch($user->getPasswordHash(), $expected->getPasswordHash())
                && $this->passwordHashesMatch($replacement->getPasswordHash(), $expected->getPasswordHash())
                && $user->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $replacement->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $user->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision
                && $replacement->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision
                && $user->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $replacement->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $this->roleAssignmentsMatch($user, $expected)
                && $this->roleAssignmentsMatch($replacement, $expected)
                && $user->getEmailChangeReservationRevision() === $emailChangeReservationRevision
                && $replacement->getEmailChangeReservationRevision() === $emailChangeReservationRevision + 1
                && $user->getCanonicalEmailRevision() === $expected->getCanonicalEmailRevision()
                && $replacement->getCanonicalEmailRevision() === $expected->getCanonicalEmailRevision()
                && $user->getPendingEmailChange()?->canonical() === $expectedPendingEmailChange?->canonical()
                && $reservationTransitionIsValid
                && $user->getCreatedAt() == $expected->getCreatedAt()
                && $user->getUpdatedAt() == $expected->getUpdatedAt()
                && $replacement->getCreatedAt() == $expected->getCreatedAt()
            ) {
                return $index;
            }
        }

        return null;
    }

    private function pendingInvitationEmailReplacementIndex(User $expected, User $replacement): ?int
    {
        $authenticationAuthorityRevision = $expected->getAuthenticationAuthorityRevision();
        $authorizationAssignmentRevision = $expected->getAuthorizationAssignmentRevision();
        $canonicalEmailRevision = $expected->getCanonicalEmailRevision();
        $emailChangeReservationRevision = $expected->getEmailChangeReservationRevision();
        $pendingEmailChange = $expected->getPendingEmailChange()?->canonical();

        foreach ($this->state->users as $index => $user) {
            if (
                $user->getId()->equals($expected->getId())
                && $replacement->getId()->equals($expected->getId())
                && $user->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $replacement->getEmail()->canonical() !== $expected->getEmail()->canonical()
                && $user->getState() === UserState::PENDING_ACTIVATION
                && $expected->getState() === UserState::PENDING_ACTIVATION
                && $replacement->getState() === UserState::PENDING_ACTIVATION
                && $this->passwordHashesMatch($user->getPasswordHash(), $expected->getPasswordHash())
                && $this->passwordHashesMatch($replacement->getPasswordHash(), $expected->getPasswordHash())
                && $user->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $replacement->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $user->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision
                && $replacement->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision
                && $user->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $replacement->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $this->roleAssignmentsMatch($user, $expected)
                && $this->roleAssignmentsMatch($replacement, $expected)
                && $user->getPendingEmailChange()?->canonical() === $pendingEmailChange
                && $replacement->getPendingEmailChange()?->canonical() === $pendingEmailChange
                && $user->getEmailChangeReservationRevision() === $emailChangeReservationRevision
                && $replacement->getEmailChangeReservationRevision() === $emailChangeReservationRevision
                && $user->getCanonicalEmailRevision() === $canonicalEmailRevision
                && $replacement->getCanonicalEmailRevision() === $canonicalEmailRevision + 1
                && $user->getCreatedAt() == $expected->getCreatedAt()
                && $user->getUpdatedAt() == $expected->getUpdatedAt()
                && $replacement->getCreatedAt() == $expected->getCreatedAt()
            ) {
                return $index;
            }
        }

        return null;
    }

    private function emailChangeConfirmationReplacementIndex(User $expected, User $replacement): ?int
    {
        $pendingEmailChange = $expected->getPendingEmailChange();
        if (!$pendingEmailChange instanceof EmailAddress) {
            return null;
        }

        $authenticationAuthorityRevision = $expected->getAuthenticationAuthorityRevision();
        $authorizationAssignmentRevision = $expected->getAuthorizationAssignmentRevision();
        $canonicalEmailRevision = $expected->getCanonicalEmailRevision();
        $emailChangeReservationRevision = $expected->getEmailChangeReservationRevision();

        foreach ($this->state->users as $index => $user) {
            if (
                $user->getId()->equals($expected->getId())
                && $replacement->getId()->equals($expected->getId())
                && $user->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $replacement->getEmail()->canonical() === $pendingEmailChange->canonical()
                && $user->getState() === $expected->getState()
                && $replacement->getState() === UserState::ACTIVE
                && $this->passwordHashesMatch($user->getPasswordHash(), $expected->getPasswordHash())
                && $this->passwordHashesMatch($replacement->getPasswordHash(), $expected->getPasswordHash())
                && $user->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $replacement->getAuthenticationVersion() === $expected->getAuthenticationVersion() + 1
                && $user->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision
                && $replacement->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision + 1
                && $user->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $replacement->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $this->roleAssignmentsMatch($user, $expected)
                && $this->roleAssignmentsMatch($replacement, $expected)
                && $user->getPendingEmailChange()?->canonical() === $pendingEmailChange->canonical()
                && !$replacement->getPendingEmailChange() instanceof EmailAddress
                && $user->getEmailChangeReservationRevision() === $emailChangeReservationRevision
                && $replacement->getEmailChangeReservationRevision() === $emailChangeReservationRevision + 1
                && $user->getCanonicalEmailRevision() === $canonicalEmailRevision
                && $replacement->getCanonicalEmailRevision() === $canonicalEmailRevision + 1
                && $user->getCreatedAt() == $expected->getCreatedAt()
                && $user->getUpdatedAt() == $expected->getUpdatedAt()
                && $replacement->getCreatedAt() == $expected->getCreatedAt()
            ) {
                return $index;
            }
        }

        return null;
    }

    private function lifecycleStateReplacementIndex(User $expected, User $replacement): ?int
    {
        if (!$this->lifecycleTransitionIsValid($expected->getState(), $replacement->getState())) {
            return null;
        }

        if (!$this->lifecyclePasswordTransitionIsValid($expected, $replacement)) {
            return null;
        }

        $authenticationAuthorityRevision = $expected->getAuthenticationAuthorityRevision();
        $authorizationAssignmentRevision = $expected->getAuthorizationAssignmentRevision();
        $emailChangeReservationRevision = $expected->getEmailChangeReservationRevision();
        $canonicalEmailRevision = $expected->getCanonicalEmailRevision();
        $versionAdvance = (int) in_array($replacement->getState(), [UserState::DISABLED, UserState::DELETED], true);
        $pendingEmailChange = $expected->getPendingEmailChange()?->canonical();

        foreach ($this->state->users as $index => $user) {
            if (
                $user->getId()->equals($expected->getId())
                && $replacement->getId()->equals($expected->getId())
                && $user->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $replacement->getEmail()->canonical() === $expected->getEmail()->canonical()
                && $user->getState() === $expected->getState()
                && $this->passwordHashesMatch($user->getPasswordHash(), $expected->getPasswordHash())
                && $user->getAuthenticationVersion() === $expected->getAuthenticationVersion()
                && $replacement->getAuthenticationVersion() === $expected->getAuthenticationVersion() + $versionAdvance
                && $user->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision
                && $replacement->getAuthenticationAuthorityRevision() === $authenticationAuthorityRevision
                && $user->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $replacement->getAuthorizationAssignmentRevision() === $authorizationAssignmentRevision
                && $this->roleAssignmentsMatch($user, $expected)
                && $this->roleAssignmentsMatch($replacement, $expected)
                && $user->getPendingEmailChange()?->canonical() === $pendingEmailChange
                && $replacement->getPendingEmailChange()?->canonical() === $pendingEmailChange
                && $user->getEmailChangeReservationRevision() === $emailChangeReservationRevision
                && $replacement->getEmailChangeReservationRevision() === $emailChangeReservationRevision
                && $user->getCanonicalEmailRevision() === $canonicalEmailRevision
                && $replacement->getCanonicalEmailRevision() === $canonicalEmailRevision
                && $user->getCreatedAt() == $expected->getCreatedAt()
                && $user->getUpdatedAt() == $expected->getUpdatedAt()
                && $replacement->getCreatedAt() == $expected->getCreatedAt()
            ) {
                return $index;
            }
        }

        return null;
    }

    private function lifecycleTransitionIsValid(UserState $expected, UserState $target): bool
    {
        return match (true) {
            $expected === UserState::ACTIVE && $target === UserState::DISABLED,
            $expected === UserState::DISABLED && $target === UserState::ACTIVE,
            $expected === UserState::ACTIVE && $target === UserState::DELETED,
            $expected === UserState::DISABLED && $target === UserState::DELETED,
            $expected === UserState::DELETED && $target === UserState::ACTIVE,
            $expected === UserState::DELETED && $target === UserState::PENDING_ACTIVATION => true,
            default => false,
        };
    }

    private function lifecyclePasswordTransitionIsValid(User $expected, User $replacement): bool
    {
        if ($replacement->getState() === UserState::PENDING_ACTIVATION) {
            return !$replacement->getPasswordHash() instanceof PasswordHash;
        }

        return $this->passwordHashesMatch(
            $expected->getPasswordHash(),
            $replacement->getPasswordHash()
        );
    }

    private function emailIsClaimedByAnotherUser(User $expected, EmailAddress $email): bool
    {
        foreach ($this->state->users as $reserved) {
            if ($reserved->getId()->equals($expected->getId())) {
                continue;
            }

            if (
                $reserved->getEmail()->canonical() === $email->canonical()
                || $reserved->getPendingEmailChange()?->canonical() === $email->canonical()
            ) {
                return true;
            }
        }

        return false;
    }

    private function emailStateMatches(User $left, User $right): bool
    {
        return $left->getEmail()->canonical() === $right->getEmail()->canonical()
            && $left->getPendingEmailChange()?->canonical() === $right->getPendingEmailChange()?->canonical()
            && $left->getEmailChangeReservationRevision() === $right->getEmailChangeReservationRevision()
            && $left->getCanonicalEmailRevision() === $right->getCanonicalEmailRevision();
    }

    private function roleAssignmentsMatch(User $left, User $right): bool
    {
        $leftRoleIds = $left->getRoleIds();
        if (count($leftRoleIds) !== count($right->getRoleIds())) {
            return false;
        }

        return array_all(
            $leftRoleIds,
            static fn(RoleId $roleId): bool => $right->hasRole($roleId)
        );
    }

    private function replaceAt(int $index, User $replacement): bool
    {
        if (!$this->acquireAuthenticationAuthorityFence($replacement)) {
            return false;
        }

        $releaseAfterOperation = $this->holdAuthenticationAuthorityFenceThroughCompletion($replacement->getId());
        $user = $this->state->users[$index];
        $this->state->users[$index] = $replacement;
        $this->unitOfWork?->onRollback(function () use ($index, $replacement, $user): void {
            if (($this->state->users[$index] ?? null) === $replacement) {
                $this->state->users[$index] = $user;
            }
        });
        if ($releaseAfterOperation) {
            $this->releaseAuthenticationAuthorityFence($replacement->getId());
        }

        return true;
    }

    private function acquireAuthenticationAuthorityFence(User $expected): bool
    {
        return $this->state->acquireAuthenticationAuthorityFence(
            $expected->getId(),
            $this->authenticationAuthorityFenceOwner
        );
    }

    private function holdAuthenticationAuthorityFenceThroughCompletion(UserId $userId): bool
    {
        if (
            !$this->unitOfWork instanceof InMemoryUnitOfWork
            || !$this->unitOfWork->transactionActive
        ) {
            return true;
        }

        $key = $userId->toString();
        if (!isset($this->registeredAuthenticationAuthorityFenceReleases[$key])) {
            $this->registeredAuthenticationAuthorityFenceReleases[$key] = true;
            $this->unitOfWork->onCompletion(function () use ($key, $userId): void {
                $this->releaseAuthenticationAuthorityFence($userId);
                unset($this->registeredAuthenticationAuthorityFenceReleases[$key]);
            });
        }

        return false;
    }

    private function releaseAuthenticationAuthorityFence(UserId $userId): void
    {
        $this->state->releaseAuthenticationAuthorityFence(
            $userId,
            $this->authenticationAuthorityFenceOwner
        );
    }
}
