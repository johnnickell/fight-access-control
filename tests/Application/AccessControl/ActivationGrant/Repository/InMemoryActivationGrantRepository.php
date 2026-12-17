<?php

declare(strict_types=1);

namespace Fight\Test\AccessControl\Application\AccessControl\ActivationGrant\Repository;

use Closure;
use DateTimeImmutable;
use Fight\AccessControl\Application\AccessControl\Timing\Service\Clock;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationDeliveryId;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrant;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantId;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationGrantRepository;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\ActivationOrigin;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Exception\ActivationGrantException;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\DueCredentialDelivery;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\ExpiredCredentialDelivery;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Exception\DomainException;
use Fight\Test\AccessControl\Application\AccessControl\User\InMemoryUnitOfWork;
use Fight\Test\AccessControl\Domain\AccessControl\ActivationGrant\ExtensibleActivationGrant;
use Throwable;

final class InMemoryActivationGrantRepository implements ActivationGrantRepository
{
    /** @var list<ActivationGrant> */
    private array $activationGrants = [];

    private bool $beforeReplaceCalled = false;

    private int $replaceCalls = 0;

    /** @var array<string, InMemoryUnitOfWork> */
    private array $writers = [];

    public function __construct(
        private readonly ?InMemoryUnitOfWork $unitOfWork = null,
        private readonly bool $addSucceeds = true,
        private readonly bool $replaceSucceeds = true,
        private readonly bool $replaceWithSuccessorSucceeds = true,
        private readonly ?Closure $beforeReplace = null,
        private readonly ?int $replaceFailureOnCall = null,
        private readonly int $beforeReplaceOnCall = 1,
        private readonly bool $addSuccessorSucceeds = true,
        ?self $activationGrantRepository = null,
        private readonly ?Closure $beforeSuccessor = null,
        private readonly ?Clock $clock = null
    ) {
        if ($activationGrantRepository instanceof self) {
            $this->activationGrants =& $activationGrantRepository->activationGrants;
            $this->writers =& $activationGrantRepository->writers;
        }
    }

    public function findDue(DateTimeImmutable $at, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }

        $due = [];
        foreach ($this->activationGrants as $activationGrant) {
            $latest = $this->getLatestByUserId($activationGrant->getUserId());
            $delivery = $activationGrant->getDelivery();
            if (
                !$latest instanceof ActivationGrant
                || !$latest->getId()->equals($activationGrant->getId())
                || !$delivery->isDueAt($at)
            ) {
                continue;
            }

            $due[] = new DueCredentialDelivery(
                $activationGrant->purpose(),
                $delivery->getId(),
                $activationGrant->getUserId(),
                $delivery->getNextAttemptAt(),
                $activationGrant->getRevision(),
                $delivery->getStatus()
            );
        }

        usort($due, $this->compareDue(...));

        return array_slice($due, 0, $limit);
    }

    public function findExpired(DateTimeImmutable $at, int $limit): array
    {
        if ($limit < 1 || $limit > 100) {
            throw new DomainException('The expired credential-work limit must be between 1 and 100.');
        }

        $expired = [];
        foreach ($this->activationGrants as $grant) {
            $latest = $this->getLatestByUserId($grant->getUserId());
            if (
                !$latest instanceof ActivationGrant
                || !$latest->getId()->equals($grant->getId())
                || !$grant->isIssued()
                || !$grant->getDelivery()->isExpirableAt($at)
            ) {
                continue;
            }

            $expired[] = new ExpiredCredentialDelivery(
                $grant->purpose(),
                $grant->getDelivery()->getId(),
                $grant->getUserId(),
                null,
                $grant->getExpiresAt(),
                $grant->getRevision(),
                $grant->getDelivery()->getStatus()
            );
        }

        usort($expired, static fn(ExpiredCredentialDelivery $left, ExpiredCredentialDelivery $right): int =>
            [
                $left->getExpiresAt(),
                $left->getDeliveryId()->toString(),
                $left->getPurpose()
            ] <=> [
                $right->getExpiresAt(),
                $right->getDeliveryId()->toString(),
                $right->getPurpose()
            ]);

        return array_slice($expired, 0, $limit);
    }

    public function add(ActivationGrant $activationGrant): bool
    {
        if (
            !$this->addSucceeds
            || !$this->holdWriteFence($activationGrant->getUserId())
            || $this->getLatestByUserId($activationGrant->getUserId()) instanceof ActivationGrant
            || !$this->isPristine($activationGrant)
            || $this->hasGrantId($activationGrant->getId())
            || $this->hasDeliveryId($activationGrant->getDelivery()->getId())
            || $this->hasCredentialHash($activationGrant->getUserId(), $activationGrant->getCredentialHash())
        ) {
            return false;
        }

        $this->activationGrants[] = $activationGrant;
        $this->recordRollback();

        return true;
    }

    public function getByDeliveryId(ActivationDeliveryId $activationDeliveryId): ?ActivationGrant
    {
        foreach ($this->activationGrants as $activationGrant) {
            if ($activationGrant->getDelivery()->getId()->equals($activationDeliveryId)) {
                return $activationGrant;
            }
        }

        return null;
    }

    public function getById(ActivationGrantId $activationGrantId): ?ActivationGrant
    {
        foreach ($this->activationGrants as $activationGrant) {
            if ($activationGrant->getId()->equals($activationGrantId)) {
                return $activationGrant;
            }
        }

        return null;
    }

    public function getLatestByUserId(UserId $userId): ?ActivationGrant
    {
        foreach (array_reverse($this->activationGrants) as $activationGrant) {
            if ($activationGrant->getUserId()->equals($userId)) {
                return $activationGrant;
            }
        }

        return null;
    }

    public function replace(ActivationGrant $predecessor, ActivationGrant $replacement): bool
    {
        ++$this->replaceCalls;
        if (
            !$this->beforeReplaceCalled
            && $this->beforeReplace instanceof Closure
            && $this->replaceCalls === $this->beforeReplaceOnCall
        ) {
            $this->beforeReplaceCalled = true;
            ($this->beforeReplace)($this, $predecessor);
        }

        $current = $this->getLatestByUserId($predecessor->getUserId());
        if (
            !$this->replaceSucceeds
            || !$this->holdWriteFence($predecessor->getUserId())
            || $this->replaceFailureOnCall === $this->replaceCalls
            || !$current instanceof ActivationGrant
            || !$this->sameState($current, $predecessor)
            || !$this->sameGeneration($current, $replacement)
            || $replacement->getRevision() !== $current->getRevision() + 1
            || !$this->isAllowedReplacement($current, $replacement)
        ) {
            return false;
        }

        return $this->replaceCurrent($current, $replacement);
    }

    public function replaceWithSuccessor(
        ActivationGrant $predecessor,
        ActivationGrant $terminalPredecessor,
        ActivationGrant $successor
    ): bool {
        $this->beforeSuccessor?->__invoke();
        if (!$this->holdWriteFence($predecessor->getUserId())) {
            return false;
        }

        $current = $this->getLatestByUserId($predecessor->getUserId());
        if (
            !$this->replaceWithSuccessorSucceeds
            || !$current instanceof ActivationGrant
            || !$this->sameState($current, $predecessor)
            || $terminalPredecessor->isIssued()
            || $terminalPredecessor->getDelivery()->isRetryable()
            || !$this->sameGeneration($current, $terminalPredecessor)
            || $terminalPredecessor->getRevision() !== $current->getRevision() + 1
            || !$this->isAllowedReplacement($current, $terminalPredecessor)
            || !$this->validSuccessor($current, $successor)
            || $current->isBootstrap() !== $successor->isBootstrap()
        ) {
            return false;
        }

        $revokedAt = $terminalPredecessor->getRevokedAt();
        $destination = $current->getDelivery()->getEmail()->canonical();
        if (
            $current->isBootstrap()
            && (
                $revokedAt === null
                || !$current->canResendAt($revokedAt)
                || $destination !== $successor->getDelivery()->getEmail()->canonical()
                || $this->clock === null
                || !$current->canResendAt($this->clock->now())
            )
        ) {
            return false;
        }

        $snapshot = $this->activationGrants;
        foreach ($this->activationGrants as $index => $activationGrant) {
            if ($this->sameRevision($activationGrant, $current)) {
                $this->activationGrants[$index] = $terminalPredecessor;
                $this->activationGrants[] = $successor;
                $this->unitOfWork?->onRollback(function () use ($snapshot): void {
                    $this->activationGrants = $snapshot;
                });

                return true;
            }
        }

        return false;
    }

    public function addSuccessor(ActivationGrant $successor): bool
    {
        $current = $this->getLatestByUserId($successor->getUserId());
        if (
            !$this->addSuccessorSucceeds
            || !$this->holdWriteFence($successor->getUserId())
            || !$current instanceof ActivationGrant
            || $current->isIssued()
            || $current->getDelivery()->isRetryable()
            || !$this->validSuccessor($current, $successor)
        ) {
            return false;
        }

        $this->activationGrants[] = $successor;
        $this->recordRollback();

        return true;
    }

    public function restart(): self
    {
        $restartedActivationGrantRepository = new self($this->unitOfWork, clock: $this->clock);
        foreach ($this->activationGrants as $grant) {
            $restartedActivationGrantRepository->activationGrants[] = ExtensibleActivationGrant::reconstitute(
                ActivationOrigin::from($grant->getOrigin()->value),
                $grant->getId(),
                $grant->getUserId(),
                $grant->getCredentialHash(),
                $grant->getExpiresAt(),
                clone $grant->getDelivery(),
                $grant->getConsumedAt(),
                $grant->getRevokedAt(),
                $grant->getRevision(),
                $grant->isBootstrap()
            );
        }

        return $restartedActivationGrantRepository;
    }

    /** @return list<ActivationGrant> */
    public function all(): array
    {
        return $this->activationGrants;
    }

    private function holdWriteFence(UserId $userId): bool
    {
        $key = $userId->toString();
        if (!$this->unitOfWork instanceof InMemoryUnitOfWork || !$this->unitOfWork->transactionActive) {
            return !isset($this->writers[$key]);
        }

        if (isset($this->writers[$key]) && $this->writers[$key] !== $this->unitOfWork) {
            return false;
        }

        if (!isset($this->writers[$key])) {
            $this->writers[$key] = $this->unitOfWork;
            $this->unitOfWork->onCompletion(function () use ($key): void {
                unset($this->writers[$key]);
            });
        }

        return true;
    }

    private function hasCredentialHash(UserId $userId, string $credentialHash): bool
    {
        return array_any(
            $this->activationGrants,
            fn(ActivationGrant $activationGrant): bool =>
                $activationGrant->getUserId()->equals($userId)
                && $activationGrant->getCredentialHash() === $credentialHash
        );
    }

    private function hasDeliveryId(ActivationDeliveryId $activationDeliveryId): bool
    {
        return array_any(
            $this->activationGrants,
            fn(ActivationGrant $activationGrant): bool =>
                $activationGrant->getDelivery()->getId()->equals($activationDeliveryId)
        );
    }

    private function hasGrantId(ActivationGrantId $activationGrantId): bool
    {
        return array_any(
            $this->activationGrants,
            fn(ActivationGrant $activationGrant): bool => $activationGrant->getId()->equals($activationGrantId)
        );
    }

    private function compareDue(DueCredentialDelivery $left, DueCredentialDelivery $right): int
    {
        return [$left->getDueAt()->format('U.u'), $left->getDeliveryId()->toString()] <=> [
            $right->getDueAt()->format('U.u'),
            $right->getDeliveryId()->toString()
        ];
    }

    private function isAllowedReplacement(ActivationGrant $predecessor, ActivationGrant $replacement): bool
    {
        $predecessorDelivery = $predecessor->getDelivery();
        $replacementDelivery = $replacement->getDelivery();
        $deliveryOwnershipIsUnchanged = $replacementDelivery->getUserId()->equals($predecessorDelivery->getUserId())
            && $replacementDelivery->getEmail()->canonical() === $predecessorDelivery->getEmail()->canonical()
            && $replacementDelivery->getExpiresAt() == $predecessorDelivery->getExpiresAt();

        if (!$deliveryOwnershipIsUnchanged) {
            return false;
        }

        if ($predecessor->isIssued() && $replacement->isIssued()) {
            return $this->isAllowedDeliveryTransition($predecessor, $replacement);
        }

        if (!$predecessor->isIssued() || !($replacement->isConsumed() xor $replacement->isRevoked())) {
            return false;
        }

        $transitionedAt = $replacement->getRevokedAt();
        if ($replacement->isConsumed()) {
            $transitionedAt = $replacement->getConsumedAt();
        }

        if (!$transitionedAt instanceof DateTimeImmutable) {
            return false;
        }

        try {
            if ($replacement->isConsumed()) {
                $expected = $predecessor->consume($transitionedAt);
            } else {
                $expected = $predecessor->revoke($transitionedAt);
            }
        } catch (ActivationGrantException) {
            return false;
        }

        return $this->sameState($expected, $replacement);
    }

    private function isAllowedDeliveryTransition(ActivationGrant $predecessor, ActivationGrant $replacement): bool
    {
        $before = $predecessor->getDelivery();
        $after = $replacement->getDelivery();

        try {
            $expected = match ($after->getStatus()) {
                CredentialDeliveryStatus::CLAIMED => $predecessor->claimDelivery(
                    $after->getClaimToken(),
                    $after->getClaimedAt(),
                    $after->getLeaseUntil()
                ),
                CredentialDeliveryStatus::RETRY_PENDING => $predecessor->failDelivery(
                    $before->getClaimToken(),
                    $after->getLastOutcomeAt(),
                    $after->getLastFailure()
                ),
                CredentialDeliveryStatus::PENDING => $predecessor->requestDeliveryRetry(),
                CredentialDeliveryStatus::DELIVERED => $predecessor->confirmDelivery(
                    $before->getClaimToken(),
                    $after->getLastOutcomeAt()
                ),
                CredentialDeliveryStatus::PERMANENT_FAILURE => $predecessor->failDeliveryPermanently(
                    $before->getClaimToken(),
                    $after->getLastOutcomeAt()
                ),
                CredentialDeliveryStatus::EXPIRED => $this->expiredTransition($predecessor, $replacement),
                CredentialDeliveryStatus::INVALIDATED => null,
            };
        } catch (Throwable) {
            return false;
        }

        return $expected instanceof ActivationGrant && $this->sameState($expected, $replacement);
    }

    private function expiredTransition(
        ActivationGrant $predecessor,
        ActivationGrant $replacement
    ): ActivationGrant {
        $before = $predecessor->getDelivery();
        $after = $replacement->getDelivery();
        $expired = $predecessor->expireDeliveryAt($after->getExpiresAt());
        if ($this->sameState($expired, $replacement)) {
            return $expired;
        }

        if (
            $before->getStatus() === CredentialDeliveryStatus::CLAIMED
            && $after->getLastOutcomeAt() instanceof DateTimeImmutable
            && $after->getLastFailure() !== null
        ) {
            return $predecessor->failDelivery(
                $before->getClaimToken(),
                $after->getLastOutcomeAt(),
                $after->getLastFailure()
            );
        }

        return $expired;
    }

    private function isPristine(ActivationGrant $activationGrant): bool
    {
        $delivery = $activationGrant->getDelivery();

        return $activationGrant->getRevision() === 0
            && $activationGrant->isIssued()
            && $delivery->isPristine()
            && $delivery->getUserId()->equals($activationGrant->getUserId())
            && $delivery->getExpiresAt() == $activationGrant->getExpiresAt();
    }

    private function recordRollback(): void
    {
        $this->unitOfWork?->onRollback(function (): void {
            array_pop($this->activationGrants);
        });
    }

    private function replaceCurrent(ActivationGrant $predecessor, ActivationGrant $replacement): bool
    {
        $snapshot = $this->activationGrants;
        foreach ($this->activationGrants as $index => $activationGrant) {
            if ($this->sameRevision($activationGrant, $predecessor)) {
                $this->activationGrants[$index] = $replacement;
                $this->unitOfWork?->onRollback(function () use ($snapshot): void {
                    $this->activationGrants = $snapshot;
                });

                return true;
            }
        }

        return false;
    }

    private function sameGeneration(ActivationGrant $predecessor, ActivationGrant $replacement): bool
    {
        return $replacement->getId()->equals($predecessor->getId())
            && $replacement->getUserId()->equals($predecessor->getUserId())
            && $replacement->getOrigin() === $predecessor->getOrigin()
            && $replacement->isBootstrap() === $predecessor->isBootstrap()
            && $replacement->getCredentialHash() === $predecessor->getCredentialHash()
            && $replacement->getExpiresAt() == $predecessor->getExpiresAt()
            && $replacement->getDelivery()->getId()->equals($predecessor->getDelivery()->getId())
            && $predecessor->getDelivery()->getUserId()->equals($predecessor->getUserId())
            && $replacement->getDelivery()->getUserId()->equals($replacement->getUserId());
    }

    private function sameRevision(ActivationGrant $current, ActivationGrant $predecessor): bool
    {
        return $current->getId()->equals($predecessor->getId())
            && $current->getRevision() === $predecessor->getRevision();
    }

    private function sameState(ActivationGrant $current, ActivationGrant $predecessor): bool
    {
        $currentDelivery = $current->getDelivery();
        $predecessorDelivery = $predecessor->getDelivery();

        return $this->sameRevision($current, $predecessor)
            && $current->getUserId()->equals($predecessor->getUserId())
            && $current->getOrigin() === $predecessor->getOrigin()
            && $current->isBootstrap() === $predecessor->isBootstrap()
            && $current->getCredentialHash() === $predecessor->getCredentialHash()
            && $current->getExpiresAt() == $predecessor->getExpiresAt()
            && $current->getConsumedAt() == $predecessor->getConsumedAt()
            && $current->getRevokedAt() == $predecessor->getRevokedAt()
            && $currentDelivery->getId()->equals($predecessorDelivery->getId())
            && $currentDelivery->getUserId()->equals($predecessorDelivery->getUserId())
            && $currentDelivery->sameStateAs($predecessorDelivery);
    }

    private function validSuccessor(ActivationGrant $predecessor, ActivationGrant $successor): bool
    {
        return $this->isPristine($successor)
            && $successor->getUserId()->equals($predecessor->getUserId())
            && !$successor->getId()->equals($predecessor->getId())
            && !$successor->getDelivery()->getId()->equals($predecessor->getDelivery()->getId())
            && !$this->hasGrantId($successor->getId())
            && !$this->hasDeliveryId($successor->getDelivery()->getId())
            && !$this->hasCredentialHash($predecessor->getUserId(), $successor->getCredentialHash());
    }
}
