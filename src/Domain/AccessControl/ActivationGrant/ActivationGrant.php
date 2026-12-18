<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\ActivationGrant;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Exception\ActivationDeliveryNotRetryableException;
use Fight\AccessControl\Domain\AccessControl\ActivationGrant\Exception\ActivationGrantException;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryClaimToken;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryFailure;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryStatus;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\Exception\CredentialDeliveryTransitionException;
use Fight\AccessControl\Domain\AccessControl\User\Exception\RegistrationRecoveryException;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Value\Internet\EmailAddress;

/**
 * Class ActivationGrant
 *
 * Owns one generation of activation authority and its delivery work.
 *
 * @phpstan-consistent-constructor
 */
class ActivationGrant
{
    /**
     * Constructs ActivationGrant
     *
     * Creates one immutable activation aggregate generation.
     */
    protected function __construct(
        private readonly ActivationOrigin $origin,
        private readonly ActivationGrantId $id,
        private readonly UserId $userId,
        private readonly string $credentialHash,
        private readonly DateTimeImmutable $expiresAt,
        private readonly ActivationDelivery $delivery,
        private readonly ?DateTimeImmutable $consumedAt = null,
        private readonly ?DateTimeImmutable $revokedAt = null,
        private readonly int $revision = 0,
        private readonly bool $bootstrap = false
    ) {
        if ($bootstrap && $origin !== ActivationOrigin::PRIVATE_INVITATION) {
            throw new ActivationGrantException('Bootstrap requires private invitation delivery.');
        }
    }

    /**
     * Issues activation authority and its owned delivery work
     */
    public static function issue(
        ActivationOrigin $origin,
        UserId $userId,
        ActivationCredential $credential,
        DateTimeImmutable $issuedAt,
        DateTimeImmutable $expiresAt,
        EmailAddress $email,
        string $ciphertext,
        bool $bootstrap = false
    ): static {
        if ($expiresAt <= $issuedAt) {
            throw new ActivationGrantException(
                'The activation grant expiry must be later than its issuance time.'
            );
        }

        return new static(
            $origin,
            ActivationGrantId::generate(),
            $userId,
            hash('sha256', $credential->toString()),
            $expiresAt,
            ActivationDelivery::create(
                ActivationDeliveryId::generate(),
                $userId,
                $email,
                $ciphertext,
                $expiresAt,
                $issuedAt
            ),
            bootstrap: $bootstrap
        );
    }

    /**
     * Returns whether every persisted grant field matches
     */
    final public function sameStateAs(self $other): bool
    {
        return $this->id->equals($other->id)
            && $this->userId->equals($other->userId)
            && hash_equals($this->credentialHash, $other->credentialHash)
            && $this->expiresAt == $other->expiresAt
            && $this->origin === $other->origin
            && $this->bootstrap === $other->bootstrap
            && $this->consumedAt == $other->consumedAt
            && $this->revokedAt == $other->revokedAt
            && $this->revision === $other->revision
            && $this->delivery->sameStateAs($other->delivery);
    }

    /**
     * Returns the immutable activation journey for this grant and delivery generation
     */
    public function getOrigin(): ActivationOrigin
    {
        return $this->origin;
    }

    /**
     * Returns whether bootstrap recovery restrictions apply to this generation
     */
    public function isBootstrap(): bool
    {
        return $this->bootstrap;
    }

    /**
     * Returns the aggregate-generation identifier
     */
    public function getId(): ActivationGrantId
    {
        return $this->id;
    }

    /**
     * Returns the owning user identifier
     */
    public function getUserId(): UserId
    {
        return $this->userId;
    }

    /**
     * Returns the monotonic state revision used for compare-and-set persistence
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * Returns the one-way credential hash
     */
    public function getCredentialHash(): string
    {
        return $this->credentialHash;
    }

    /**
     * Checks a raw credential without retaining it
     */
    public function matchesCredential(ActivationCredential $credential): bool
    {
        return hash_equals($this->credentialHash, hash('sha256', $credential->toString()));
    }

    /**
     * Returns the credential expiry
     */
    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    /**
     * Returns the owned delivery entity
     */
    public function getDelivery(): ActivationDelivery
    {
        return $this->delivery;
    }

    /**
     * Returns whether this generation owns an exact delivery identity
     */
    public function ownsDelivery(ActivationDeliveryId $deliveryId, UserId $userId): bool
    {
        return $this->userId->equals($userId)
            && $this->delivery->getUserId()->equals($userId)
            && $this->delivery->getId()->equals($deliveryId)
            && $this->delivery->getExpiresAt() == $this->expiresAt;
    }

    /**
     * Matches the intended recovery target, requiring an exact delivery for bootstrap
     */
    public function matchesRecoveryTarget(?ActivationDeliveryId $expectedActivationDeliveryId): bool
    {
        if ($expectedActivationDeliveryId === null) {
            return !$this->bootstrap;
        }

        return $this->ownsDelivery($expectedActivationDeliveryId, $this->userId);
    }

    /**
     * Returns whether this invitation can be replaced
     */
    public function canResendAt(DateTimeImmutable $at): bool
    {
        return $this->isIssued() && (
            !$this->bootstrap
            || ($at < $this->expiresAt && $this->delivery->getStatus() === CredentialDeliveryStatus::PERMANENT_FAILURE)
        );
    }

    /**
     * Returns whether authority remains issued
     */
    public function isIssued(): bool
    {
        return !$this->consumedAt instanceof DateTimeImmutable && !$this->revokedAt instanceof DateTimeImmutable;
    }

    /**
     * Returns whether authority was consumed
     */
    public function isConsumed(): bool
    {
        return $this->consumedAt instanceof DateTimeImmutable;
    }

    /**
     * Returns when authority was consumed
     */
    public function getConsumedAt(): ?DateTimeImmutable
    {
        return $this->consumedAt;
    }

    /**
     * Returns whether authority was revoked
     */
    public function isRevoked(): bool
    {
        return $this->revokedAt instanceof DateTimeImmutable;
    }

    /**
     * Returns when authority was revoked
     */
    public function getRevokedAt(): ?DateTimeImmutable
    {
        return $this->revokedAt;
    }

    /**
     * Returns whether authority can be consumed at the supplied time
     */
    public function isUsableAt(DateTimeImmutable $at): bool
    {
        return $this->isIssued() && $at < $this->expiresAt;
    }

    /**
     * Validates current registration authority and the requested recovery variant
     *
     * Delivery terminality does not imply activation. Expired issued authority may be replaced,
     * but same-address reissue before exact expiry cannot silently become a resend.
     */
    public function assertRegistrationRecovery(
        UserId $userId,
        ActivationDeliveryId $expectedDeliveryId,
        EmailAddress $currentEmail,
        EmailAddress $requestedEmail,
        DateTimeImmutable $at
    ): void {
        if (
            $this->origin !== ActivationOrigin::REGISTRATION
            || !$this->isIssued()
            || !$this->ownsDelivery($expectedDeliveryId, $userId)
            || $this->delivery->getEmail()->canonical() !== $currentEmail->canonical()
            || ($currentEmail->canonical() === $requestedEmail->canonical() && $at < $this->expiresAt)
        ) {
            throw new RegistrationRecoveryException('The pending registration cannot be recovered.');
        }
    }

    /**
     * Uses usable activation authority
     */
    public function consume(DateTimeImmutable $at): static
    {
        if (!$this->isUsableAt($at)) {
            throw new ActivationGrantException('The activation grant is no longer usable.');
        }

        return new static(
            $this->origin,
            $this->id,
            $this->userId,
            $this->credentialHash,
            $this->expiresAt,
            $this->delivery->invalidate(),
            $at,
            $this->revokedAt,
            $this->revision + 1,
            $this->bootstrap
        );
    }

    /**
     * Revokes issued authority and destroys delivery ciphertext
     */
    public function revoke(DateTimeImmutable $at): static
    {
        if (!$this->isIssued()) {
            throw new ActivationGrantException('The activation grant is no longer issued.');
        }

        return new static(
            $this->origin,
            $this->id,
            $this->userId,
            $this->credentialHash,
            $this->expiresAt,
            $this->delivery->invalidate(),
            $this->consumedAt,
            $at,
            $this->revision + 1,
            $this->bootstrap
        );
    }

    /**
     * Acquires the owned delivery before invoking its transport
     */
    public function claimDelivery(
        CredentialDeliveryClaimToken $claimToken,
        DateTimeImmutable $claimedAt,
        DateTimeImmutable $leaseUntil
    ): static {
        return $this->withDelivery($this->delivery->claim($claimToken, $claimedAt, $leaseUntil));
    }

    /**
     * Completes the owned delivery
     */
    public function confirmDelivery(
        CredentialDeliveryClaimToken $claimToken,
        DateTimeImmutable $occurredAt
    ): static {
        return $this->withDelivery($this->delivery->confirm($claimToken, $occurredAt));
    }

    /**
     * Records a retryable owned-delivery outcome
     */
    public function failDelivery(
        CredentialDeliveryClaimToken $claimToken,
        DateTimeImmutable $occurredAt,
        CredentialDeliveryFailure $failure
    ): static {
        return $this->withDelivery($this->delivery->fail($claimToken, $occurredAt, $failure));
    }

    /**
     * Records a permanent owned-delivery outcome
     */
    public function failDeliveryPermanently(
        CredentialDeliveryClaimToken $claimToken,
        DateTimeImmutable $occurredAt
    ): static {
        return $this->withDelivery($this->delivery->failPermanently($claimToken, $occurredAt));
    }

    /**
     * Transitions failed owned delivery work back to pending for a later claim
     */
    public function requestDeliveryRetry(): static
    {
        try {
            return $this->withDelivery($this->delivery->requestRetry());
        } catch (CredentialDeliveryTransitionException $credentialDeliveryTransitionException) {
            throw new ActivationDeliveryNotRetryableException(
                'The activation delivery work is no longer retryable.',
                previous: $credentialDeliveryTransitionException
            );
        }
    }

    /**
     * Marks the owned delivery at its terminal boundary
     */
    public function expireDeliveryAt(DateTimeImmutable $occurredAt): static
    {
        return $this->withDelivery($this->delivery->expireAt($occurredAt));
    }

    /**
     * Returns the fixed grant purpose
     */
    public function purpose(): string
    {
        return 'activation';
    }

    /**
     * Replaces only the owned delivery within this generation
     */
    private function withDelivery(ActivationDelivery $delivery): static
    {
        if (
            $delivery->getId()->equals($this->delivery->getId())
            && $delivery->getUserId()->equals($this->delivery->getUserId())
            && $delivery->sameStateAs($this->delivery)
        ) {
            return $this;
        }

        return new static(
            $this->origin,
            $this->id,
            $this->userId,
            $this->credentialHash,
            $this->expiresAt,
            $delivery,
            $this->consumedAt,
            $this->revokedAt,
            $this->revision + 1,
            $this->bootstrap
        );
    }
}
