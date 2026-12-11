<?php

declare(strict_types=1);

namespace Fight\AccessControl\Application\AccessControl\User;

use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\PasswordResetGrant\Service\PasswordResetRevocationService;
use Fight\AccessControl\Application\AccessControl\RefreshSession\Service\SessionRevocationService;
use Fight\AccessControl\Application\AccessControl\Timing\Service\Clock;
use Fight\AccessControl\Domain\AccessControl\Agent\AgentId;
use Fight\AccessControl\Domain\AccessControl\Audit\AnonymousId;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditAction;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditEvidence;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditEvidenceRepository;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditGrantState;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditSubject;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditUserOutcome;
use Fight\AccessControl\Domain\AccessControl\Audit\AuditUserRevisions;
use Fight\AccessControl\Domain\AccessControl\Audit\SystemId;
use Fight\AccessControl\Domain\AccessControl\PasswordResetGrant\PasswordResetCredential;
use Fight\AccessControl\Domain\AccessControl\PasswordResetGrant\PasswordResetGrant;
use Fight\AccessControl\Domain\AccessControl\PasswordResetGrant\PasswordResetGrantRepository;
use Fight\AccessControl\Domain\AccessControl\User\Event\PasswordChanged;
use Fight\AccessControl\Domain\AccessControl\User\Event\PasswordResetCompleted;
use Fight\AccessControl\Domain\AccessControl\User\Event\RedactedCommandFailed;
use Fight\AccessControl\Domain\AccessControl\User\Exception\CurrentPasswordMismatch;
use Fight\AccessControl\Domain\AccessControl\User\PasswordHash;
use Fight\AccessControl\Domain\AccessControl\User\User;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\AccessControl\Domain\AccessControl\User\UserRepository;
use Fight\AccessControl\Domain\AccessControl\User\UserState;
use Fight\Common\Application\Auth\Security\PasswordHasher;
use Fight\Common\Application\Auth\Security\PasswordValidator;
use Fight\Common\Application\Error\Exception\AuthenticationRequired;
use Fight\Common\Application\Messaging\Event\EventDispatcher;
use Fight\Common\Application\Repository\TransactionalUnitOfWork;
use Fight\Common\Domain\Exception\DomainException;
use LogicException;
use SensitiveParameter;
use Throwable;

/**
 * Class PasswordManagement
 *
 * Coordinates verified password changes and single-use reset redemption atomically.
 */
final readonly class PasswordManagement
{
    /**
     * Constructs PasswordManagement
     */
    public function __construct(
        private UserRepository $userRepository,
        private PasswordResetGrantRepository $passwordResetGrantRepository,
        private SessionRevocationService $sessionRevocationService,
        private TransactionalUnitOfWork $unitOfWork,
        private Clock $clock,
        private PasswordHasher $passwordHasher,
        private PasswordValidator $passwordValidator,
        private PasswordHash $dummyPasswordHash,
        private EventDispatcher $eventDispatcher,
        private ?AuditEvidenceRepository $auditEvidenceRepository = null
    ) {
    }

    /**
     * Verifies the authenticated owner before changing their established password
     *
     * A wrong password is correctable only when the expected User authority is still current. Missing, ineligible,
     * stale or lost authority requires authentication instead.
     *
     * @throws CurrentPasswordMismatch|AuthenticationRequired When the current password or User authority is rejected
     */
    public function changePassword(
        UserId $authenticatedUserId,
        #[SensitiveParameter] string $currentPassword,
        #[SensitiveParameter] string $newPassword
    ): void {
        try {
            /** @var DateTimeImmutable $changedAt */
            $changedAt = $this->unitOfWork->commitTransactional(function () use (
                $authenticatedUserId,
                $currentPassword,
                $newPassword
            ): DateTimeImmutable {
                $user = $this->userRepository->getById($authenticatedUserId);
                if ($user !== null && !$user->getId()->equals($authenticatedUserId)) {
                    throw new LogicException('The User lookup returned a different identity.');
                }

                $passwordHash = $user?->getPasswordHash();
                $isActiveUser = $user instanceof User
                    && $user->getState() === UserState::ACTIVE
                    && $passwordHash instanceof PasswordHash;
                $verificationHash = $this->dummyPasswordHash;
                if ($isActiveUser) {
                    $verificationHash = $passwordHash;
                }

                $credentialsMatch = $this->passwordValidator->validate(
                    $currentPassword,
                    $verificationHash->toString()
                );
                if (!$isActiveUser) {
                    throw new AuthenticationRequired('Password change rejected.');
                }

                if (!$credentialsMatch) {
                    if (!$this->userRepository->validateRecoveryAuthority($user)) {
                        throw new AuthenticationRequired('Password change rejected.');
                    }

                    throw new CurrentPasswordMismatch('The current password is incorrect.');
                }

                $changedAt = $this->clock->now();
                $replacementUser = clone $user;
                $replacementUser->changePassword(
                    PasswordHash::fromString($this->passwordHasher->hash($newPassword)),
                    $changedAt
                );
                if (!$this->userRepository->replaceAuthenticationAuthority($user, $replacementUser)) {
                    throw new AuthenticationRequired('Password change rejected.');
                }

                new PasswordResetRevocationService($this->passwordResetGrantRepository)->revokeFor(
                    $authenticatedUserId,
                    $changedAt
                );
                $this->sessionRevocationService->revokeAllActiveFor($authenticatedUserId, $changedAt);

                $this->auditEvidenceRepository?->add(AuditEvidence::record(
                    $authenticatedUserId,
                    new AuditSubject($authenticatedUserId),
                    AuditAction::PASSWORD_CHANGED,
                    $changedAt,
                    new AuditUserOutcome(
                        AuditUserRevisions::fromUser($user),
                        AuditUserRevisions::fromUser($replacementUser)
                    ),
                    null
                ));

                return $changedAt;
            });

            $this->eventDispatcher->trigger(new PasswordChanged($authenticatedUserId, $changedAt));
        } catch (Throwable $throwable) {
            $this->publishFailure(
                'changePassword',
                ['user_id' => $authenticatedUserId->toString()],
                'Password change failed.'
            );
            throw $throwable;
        }
    }

    /**
     * Uses a password-reset credential and invalidates all prior authentication authority
     */
    public function resetPassword(
        UserId $userId,
        #[SensitiveParameter] string $resetCredential,
        #[SensitiveParameter] string $plainPassword,
        UserId|AgentId|SystemId|AnonymousId|null $actorId = null
    ): void {
        try {
            /** @var DateTimeImmutable $completedAt */
            $completedAt = $this->unitOfWork->commitTransactional(function () use (
                $userId,
                $resetCredential,
                $plainPassword,
                $actorId
            ): DateTimeImmutable {
                $user = $this->userRepository->getById($userId);
                if ($user !== null && !$user->getId()->equals($userId)) {
                    throw new LogicException('The User lookup returned a different identity.');
                }

                if (!$user instanceof User || !$this->userRepository->validateRecoveryAuthority($user)) {
                    throw new AuthenticationRequired('Password reset rejected.');
                }

                $passwordResetGrant = $this->passwordResetGrantRepository->getLatestByUserId($userId);
                if (
                    $passwordResetGrant !== null
                    && (
                        !$passwordResetGrant->getUserId()->equals($userId)
                        || $passwordResetGrant->purpose() !== 'password_reset'
                    )
                ) {
                    throw new LogicException('The reset lookup returned unrelated authority.');
                }

                try {
                    $credential = PasswordResetCredential::fromString($resetCredential);
                } catch (DomainException) {
                    throw new AuthenticationRequired('Password reset rejected.');
                }

                $completedAt = $this->clock->now();
                if (
                    $user->getState() !== UserState::ACTIVE
                    || !$user->getPasswordHash() instanceof PasswordHash
                    || !$passwordResetGrant instanceof PasswordResetGrant
                    || !$passwordResetGrant->isAuthorizedBy($user)
                    || !$passwordResetGrant->isUsableAt($completedAt)
                    || !$passwordResetGrant->matchesCredential($credential)
                ) {
                    throw new AuthenticationRequired('Password reset rejected.');
                }

                if ($this->auditEvidenceRepository !== null && $actorId === null) {
                    throw new AuthenticationRequired('Password reset rejected.');
                }

                $passwordHash = PasswordHash::fromString($this->passwordHasher->hash($plainPassword));
                $replacementUser = clone $user;
                $replacementUser->resetPassword($passwordHash, $completedAt);

                $consumedGrant = $passwordResetGrant->consume($completedAt);
                if (
                    !$this->passwordResetGrantRepository->replace(
                        $passwordResetGrant,
                        $consumedGrant
                    )
                ) {
                    throw new AuthenticationRequired('Password reset rejected.');
                }

                if (!$this->userRepository->replaceAuthenticationAuthority($user, $replacementUser)) {
                    throw new AuthenticationRequired('Password reset rejected.');
                }

                $this->sessionRevocationService->revokeAllActiveFor($userId, $completedAt);

                if ($actorId !== null) {
                    $this->auditEvidenceRepository?->add(AuditEvidence::record(
                        $actorId,
                        new AuditSubject($userId),
                        AuditAction::PASSWORD_RESET_COMPLETED,
                        $completedAt,
                        new AuditUserOutcome(
                            AuditUserRevisions::fromUser($user),
                            AuditUserRevisions::fromUser($replacementUser),
                            AuditGrantState::fromGrant($passwordResetGrant),
                            AuditGrantState::fromGrant($consumedGrant)
                        ),
                        null
                    ));
                }

                return $completedAt;
            });

            $this->eventDispatcher->trigger(new PasswordResetCompleted($userId, $completedAt));
        } catch (Throwable $throwable) {
            $this->publishFailure('resetPassword', ['user_id' => $userId->toString()], 'Password reset failed.');
            throw $throwable;
        }
    }

    /**
     * Dispatches only allowlisted operation context after a sensitive failure
     *
     * @phpstan-param array{user_id: string} $safeData
     */
    private function publishFailure(string $operation, array $safeData, string $failureMessage): void
    {
        try {
            $this->eventDispatcher->trigger(new RedactedCommandFailed(
                self::class.'::'.$operation,
                $safeData,
                $failureMessage
            ));
        } catch (Throwable) {
            // Notification failure must not replace the original operation failure.
        }
    }
}
