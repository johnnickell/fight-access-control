<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\EmailChangeGrant;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryClaimToken;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\CredentialDeliveryFailure;
use Fight\AccessControl\Domain\AccessControl\EmailChangeGrant\Exception\EmailChangeGrantException;
use Fight\AccessControl\Domain\AccessControl\User\UserId;
use Fight\Common\Domain\Value\Internet\EmailAddress;

/**
 * Class EmailChangeGrant
 *
 * Owns one generation of email-change confirmation authority and delivery work.
 *
 * @phpstan-consistent-constructor
 */
class EmailChangeGrant
{
    /**
     * Constructs EmailChangeGrant
     *
     * Creates an immutable email-change authority generation.
     */
    protected function __construct(
        private readonly EmailChangeGrantId $id,
        private readonly UserId $userId,
        private readonly string $credentialHash,
        private readonly DateTimeImmutable $expiresAt,
        private readonly EmailChangeDelivery $delivery,
        private readonly int $emailChangeReservationRevision,
        private readonly EmailChangeRequestOrigin $requestOrigin,
        private readonly ?DateTimeImmutable $consumedAt = null,
        private readonly ?DateTimeImmutable $revokedAt = null,
        private readonly ?DateTimeImmutable $expiredAt = null,
        private readonly int $revision = 0
    ) {
    }

    /**
     * Issues unrelated expiring confirmation authority
     */
    public static function issue(
        UserId $userId,
        EmailChangeCredential $credential,
        DateTimeImmutable $issuedAt,
        DateTimeImmutable $expiresAt,
        EmailAddress $email,
        string $ciphertext,
        int $emailChangeReservationRevision,
        EmailChangeRequestOrigin $requestOrigin
    ): static {
        if ($expiresAt <= $issuedAt) {
            throw new EmailChangeGrantException('The email-change grant expiry must follow issuance.');
        }

        if ($emailChangeReservationRevision < 1) {
            throw new EmailChangeGrantException('The email-change reservation revision must be positive.');
        }

        return new static(
            EmailChangeGrantId::generate(),
            $userId,
            hash('sha256', $credential->toString()),
            $expiresAt,
            EmailChangeDelivery::create(
                EmailChangeDeliveryId::generate(),
                $userId,
                $email,
                $ciphertext,
                $expiresAt,
                $issuedAt
            ),
            $emailChangeReservationRevision,
            $requestOrigin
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
            && $this->emailChangeReservationRevision === $other->emailChangeReservationRevision
            && $this->requestOrigin->getRequesterId()->equals($other->requestOrigin->getRequesterId())
            && $this->requestOrigin->getOldMailbox() === $other->requestOrigin->getOldMailbox()
            && $this->consumedAt == $other->consumedAt
            && $this->revokedAt == $other->revokedAt
            && $this->expiredAt == $other->expiredAt
            && $this->revision === $other->revision
            && $this->delivery->sameStateAs($other->delivery);
    }

    /**
     * Returns the aggregate-generation identifier
     */
    public function getId(): EmailChangeGrantId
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
     * Returns the exact destination-reservation generation bound at issuance
     */
    public function getEmailChangeReservationRevision(): int
    {
        return $this->emailChangeReservationRevision;
    }

    /**
     * Returns the original requester and protected old mailbox for this generation
     */
    public function getRequestOrigin(): EmailChangeRequestOrigin
    {
        return $this->requestOrigin;
    }

    /**
     * Returns whether an exact User reservation belongs to this authority
     */
    public function matchesReservation(UserId $userId, ?EmailAddress $destination, int $revision): bool
    {
        return $this->userId->equals($userId)
            && $this->delivery->getUserId()->equals($userId)
            && $this->delivery->getExpiresAt() == $this->expiresAt
            && $this->delivery->getEmail()->canonical() === $destination?->canonical()
            && $this->emailChangeReservationRevision === $revision;
    }

    /**
     * Returns the one-way credential hash
     */
    public function getCredentialHash(): string
    {
        return $this->credentialHash;
    }

    /**
     * Checks raw credential input without retaining it
     */
    public function matchesCredential(EmailChangeCredential $credential): bool
    {
        return hash_equals($this->credentialHash, hash('sha256', $credential->toString()));
    }

    /**
     * Returns the confirmation-authority expiry
     */
    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    /**
     * Returns whether confirmation authority is usable at the supplied time
     */
    public function isUsableAt(DateTimeImmutable $at): bool
    {
        return $this->isIssued() && $at < $this->expiresAt;
    }

    /**
     * Uses usable authority and destroys recoverable credential material
     */
    public function consume(DateTimeImmutable $at): static
    {
        if (!$this->isUsableAt($at)) {
            throw new EmailChangeGrantException('The email-change grant is no longer usable.');
        }

        return new static(
            $this->id,
            $this->userId,
            $this->credentialHash,
            $this->expiresAt,
            $this->delivery->invalidate(),
            $this->emailChangeReservationRevision,
            $this->requestOrigin,
            $at,
            $this->revokedAt,
            $this->expiredAt,
            $this->revision + 1
        );
    }

    /**
     * Revokes issued authority and destroys recoverable delivery material
     */
    public function revoke(DateTimeImmutable $at): static
    {
        if (!$this->isIssued()) {
            throw new EmailChangeGrantException('The email-change grant is no longer issued.');
        }

        return new static(
            $this->id,
            $this->userId,
            $this->credentialHash,
            $this->expiresAt,
            $this->delivery->invalidate(),
            $this->emailChangeReservationRevision,
            $this->requestOrigin,
            $this->consumedAt,
            $at,
            $this->expiredAt,
            $this->revision + 1
        );
    }

    /**
     * Ends issued authority once its expiry boundary is reached
     */
    public function expireAt(DateTimeImmutable $at): static
    {
        if (!$this->isIssued() || $at < $this->expiresAt) {
            return $this;
        }

        return new static(
            $this->id,
            $this->userId,
            $this->credentialHash,
            $this->expiresAt,
            $this->delivery->invalidate(),
            $this->emailChangeReservationRevision,
            $this->requestOrigin,
            $this->consumedAt,
            $this->revokedAt,
            $at,
            $this->revision + 1
        );
    }

    /**
     * Returns whether authority remains issued
     */
    public function isIssued(): bool
    {
        return !$this->consumedAt instanceof DateTimeImmutable
            && !$this->revokedAt instanceof DateTimeImmutable
            && !$this->expiredAt instanceof DateTimeImmutable;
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
     * Returns whether authority expired
     */
    public function isExpired(): bool
    {
        return $this->expiredAt instanceof DateTimeImmutable;
    }

    /**
     * Returns when authority was terminalized by expiry
     */
    public function getExpiredAt(): ?DateTimeImmutable
    {
        return $this->expiredAt;
    }

    /**
     * Returns the monotonic aggregate revision
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * Returns the owned recoverable delivery work
     */
    public function getDelivery(): EmailChangeDelivery
    {
        return $this->delivery;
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
     * Completes the owned delivery after successful invocation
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
     * Marks owned delivery at its terminal boundary
     */
    public function expireDeliveryAt(DateTimeImmutable $occurredAt): static
    {
        return $this->withDelivery($this->delivery->expireAt($occurredAt));
    }

    /**
     * Returns retry work to immediate eligibility
     */
    public function requestDeliveryRetry(): static
    {
        return $this->withDelivery($this->delivery->requestRetry());
    }

    /**
     * Returns the fixed grant purpose
     */
    public function purpose(): string
    {
        return 'email_change';
    }

    /**
     * Replaces only the owned delivery within this generation
     */
    private function withDelivery(EmailChangeDelivery $delivery): static
    {
        if ($delivery->sameStateAs($this->delivery)) {
            return $this;
        }

        return new static(
            $this->id,
            $this->userId,
            $this->credentialHash,
            $this->expiresAt,
            $delivery,
            $this->emailChangeReservationRevision,
            $this->requestOrigin,
            $this->consumedAt,
            $this->revokedAt,
            $this->expiredAt,
            $this->revision + 1
        );
    }
}
