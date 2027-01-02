<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Agent;

use DateTimeImmutable;
use Fight\AccessControl\Domain\AccessControl\Agent\Exception\AgentCredentialException;
use Fight\AccessControl\Domain\AccessControl\Agent\Exception\AgentNameUpdateConflictException;
use Fight\AccessControl\Domain\AccessControl\Agent\Exception\AgentPermissionAssignmentException;
use Fight\AccessControl\Domain\AccessControl\Agent\Exception\AgentPermissionRevisionMismatchException;
use Fight\AccessControl\Domain\AccessControl\Agent\Exception\AgentUnavailableException;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionId;
use SensitiveParameter;

/**
 * Class Agent
 *
 * Represents one machine authority with its current HMAC credential.
 *
 * @phpstan-consistent-constructor
 */
class Agent
{
    /**
     * Constructs Agent
     *
     * Creates an Agent identity with its initial active credential.
     */
    protected function __construct(
        private readonly AgentId $id,
        private readonly AgentName $name,
        private readonly AgentState $state,
        private readonly AgentCredentialId $credentialId,
        private readonly int $credentialRevision,
        private readonly string $encryptedHmacSharedSecretEnvelope,
        /** @var list<PermissionId> */
        private readonly array $permissionIds,
        private readonly int $permissionAssignmentRevision,
        private readonly DateTimeImmutable $createdAt,
        private readonly DateTimeImmutable $updatedAt
    ) {
    }

    /**
     * Provisions an active Agent with one initial encrypted HMAC credential
     */
    public static function provision(
        AgentId $id,
        AgentName $name,
        AgentCredentialId $credentialId,
        #[SensitiveParameter] string $encryptedHmacSharedSecretEnvelope,
        DateTimeImmutable $provisionedAt
    ): static {
        if ($encryptedHmacSharedSecretEnvelope === '') {
            throw new AgentCredentialException('The Agent credential envelope is invalid.');
        }

        return new static(
            $id,
            $name,
            AgentState::ACTIVE,
            $credentialId,
            0,
            $encryptedHmacSharedSecretEnvelope,
            [],
            1,
            $provisionedAt,
            $provisionedAt
        );
    }

    /**
     * Reconstitutes persisted authority without issuing credentials
     *
     * Repositories validate current operation correlation under the shared credential fence.
     *
     * @phpstan-param array<array-key, PermissionId> $permissionIds
     */
    public static function reconstitute(
        AgentId $id,
        AgentName $name,
        AgentState $state,
        AgentCredentialId $credentialId,
        int $credentialRevision,
        #[SensitiveParameter] string $encryptedHmacSharedSecretEnvelope,
        array $permissionIds,
        int $permissionAssignmentRevision,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt
    ): static {
        $permissionKeys = array_map(static fn(PermissionId $id): string => $id->toString(), $permissionIds);
        if (
            $credentialRevision < 0
            || $permissionAssignmentRevision < 1
            || $encryptedHmacSharedSecretEnvelope === ''
            || $updatedAt < $createdAt
            || !array_is_list($permissionIds)
            || count($permissionKeys) !== count(array_unique($permissionKeys))
        ) {
            throw new AgentCredentialException('The persisted Agent authority is invalid.');
        }

        return new static(
            $id,
            $name,
            $state,
            $credentialId,
            $credentialRevision,
            $encryptedHmacSharedSecretEnvelope,
            $permissionIds,
            $permissionAssignmentRevision,
            $createdAt,
            $updatedAt
        );
    }

    /**
     * Returns the stable Agent identifier
     */
    public function getId(): AgentId
    {
        return $this->id;
    }

    /**
     * Returns the required operator-facing name
     */
    public function getName(): AgentName
    {
        return $this->name;
    }

    /**
     * Returns the Agent lifecycle state
     */
    public function getState(): AgentState
    {
        return $this->state;
    }

    /**
     * Returns the public current credential identifier
     */
    public function getCredentialId(): AgentCredentialId
    {
        return $this->credentialId;
    }

    /**
     * Returns the monotonic current credential revision
     */
    public function getCredentialRevision(): int
    {
        return $this->credentialRevision;
    }

    /**
     * Determines whether the original credential still identifies this active authority
     */
    public function hasActiveCredential(AgentCredentialId $credentialId, int $credentialRevision): bool
    {
        return $this->state === AgentState::ACTIVE
            && $this->credentialId->equals($credentialId)
            && $this->credentialRevision === $credentialRevision;
    }

    /**
     * Returns the consumer-encrypted current HMAC shared-secret envelope
     */
    public function getEncryptedHmacSharedSecretEnvelope(): string
    {
        return $this->encryptedHmacSharedSecretEnvelope;
    }

    /**
     * Returns the directly assigned Permission identities
     *
     * @return list<PermissionId>
     */
    public function getPermissionIds(): array
    {
        return $this->permissionIds;
    }

    /**
     * Returns the monotonic Permission-assignment revision
     */
    public function getPermissionAssignmentRevision(): int
    {
        return $this->permissionAssignmentRevision;
    }

    /**
     * Returns whether the Permission is directly assigned
     */
    public function hasPermission(PermissionId $permissionId): bool
    {
        return array_any(
            $this->permissionIds,
            static fn(PermissionId $assigned): bool => $assigned->equals($permissionId)
        );
    }

    /**
     * Renames an active Agent without changing its authority
     */
    public function rename(AgentName $name, DateTimeImmutable $renamedAt): static
    {
        if ($this->state !== AgentState::ACTIVE) {
            throw new AgentUnavailableException('The Agent is unavailable for a name update.');
        }

        if ($this->name->equals($name)) {
            return $this;
        }

        if ($renamedAt < $this->updatedAt) {
            throw new AgentNameUpdateConflictException('The Agent name update time is stale.');
        }

        return new static(
            $this->id,
            $name,
            $this->state,
            $this->credentialId,
            $this->credentialRevision,
            $this->encryptedHmacSharedSecretEnvelope,
            $this->permissionIds,
            $this->permissionAssignmentRevision,
            $this->createdAt,
            $renamedAt
        );
    }

    /**
     * Returns the immutable successor with one newly assigned Permission
     */
    public function grantPermission(PermissionId $permissionId, DateTimeImmutable $grantedAt): static
    {
        if ($this->hasPermission($permissionId)) {
            return $this;
        }

        return new static(
            $this->id,
            $this->name,
            $this->state,
            $this->credentialId,
            $this->credentialRevision,
            $this->encryptedHmacSharedSecretEnvelope,
            [...$this->permissionIds, $permissionId],
            $this->nextPermissionAssignmentRevision(),
            $this->createdAt,
            $grantedAt
        );
    }

    /**
     * Returns the immutable successor without one directly assigned Permission
     */
    public function revokePermission(PermissionId $permissionId, DateTimeImmutable $revokedAt): static
    {
        if (!$this->hasPermission($permissionId)) {
            return $this;
        }

        return new static(
            $this->id,
            $this->name,
            $this->state,
            $this->credentialId,
            $this->credentialRevision,
            $this->encryptedHmacSharedSecretEnvelope,
            array_values(array_filter(
                $this->permissionIds,
                static fn(PermissionId $assigned): bool => !$assigned->equals($permissionId)
            )),
            $this->nextPermissionAssignmentRevision(),
            $this->createdAt,
            $revokedAt
        );
    }

    /**
     * Returns the immutable successor with the complete direct-Permission assignment set
     *
     * @phpstan-param iterable<PermissionId> $permissionIds
     */
    public function replacePermissions(
        iterable $permissionIds,
        int $expectedPermissionAssignmentRevision,
        DateTimeImmutable $replacedAt
    ): static {
        $replacementIds = self::normalizePermissionIds($permissionIds);

        if ($expectedPermissionAssignmentRevision !== $this->permissionAssignmentRevision) {
            throw new AgentPermissionRevisionMismatchException('The Agent Permission assignment revision is stale.');
        }

        if (
            count($replacementIds) === count($this->permissionIds)
            && array_all($replacementIds, fn(PermissionId $id): bool => $this->hasPermission($id))
        ) {
            return $this;
        }

        return new static(
            $this->id,
            $this->name,
            $this->state,
            $this->credentialId,
            $this->credentialRevision,
            $this->encryptedHmacSharedSecretEnvelope,
            $replacementIds,
            $this->nextPermissionAssignmentRevision(),
            $this->createdAt,
            $replacedAt
        );
    }

    /**
     * Returns the provisioning timestamp
     */
    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Returns the last-update timestamp
     */
    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * Validates the predecessor for a new recoverable rotation before generating any material
     */
    public function assertRecoverableRotation(AgentCredentialId $expectedCredentialId, int $expectedRevision): void
    {
        if (
            $this->state !== AgentState::ACTIVE
            || !$this->credentialId->equals($expectedCredentialId)
            || $this->credentialRevision !== $expectedRevision
            || $expectedRevision === PHP_INT_MAX
        ) {
            throw new AgentCredentialException('The expected Agent credential is no longer active.');
        }
    }

    /**
     * Creates one recoverable successor for atomic persistence with its operation and predecessor cancellation
     */
    public function rotateRecoverableCredential(
        AgentCredentialId $expectedCredentialId,
        int $expectedRevision,
        AgentCredentialId $successorCredentialId,
        #[SensitiveParameter] string $encryptedHmacSharedSecretEnvelope,
        DateTimeImmutable $rotatedAt
    ): static {
        $this->assertRecoverableRotation($expectedCredentialId, $expectedRevision);
        if (
            $successorCredentialId->equals($this->credentialId)
            || $rotatedAt < $this->updatedAt
            || $encryptedHmacSharedSecretEnvelope === ''
        ) {
            throw new AgentCredentialException('The Agent credential successor is invalid.');
        }

        return new static(
            $this->id,
            $this->name,
            $this->state,
            $successorCredentialId,
            $this->credentialRevision + 1,
            $encryptedHmacSharedSecretEnvelope,
            $this->permissionIds,
            $this->permissionAssignmentRevision,
            $this->createdAt,
            $rotatedAt
        );
    }

    /**
     * Returns the terminally revoked Agent authority
     */
    public function revoke(DateTimeImmutable $revokedAt): static
    {
        if ($this->state !== AgentState::ACTIVE) {
            throw new AgentCredentialException('The Agent credential is no longer active.');
        }

        return new static(
            $this->id,
            $this->name,
            AgentState::REVOKED,
            $this->credentialId,
            $this->credentialRevision,
            $this->encryptedHmacSharedSecretEnvelope,
            $this->permissionIds,
            $this->permissionAssignmentRevision,
            $this->createdAt,
            $revokedAt
        );
    }

    /**
     * Returns whether a proposed persisted successor retires exactly this credential authority
     *
     * Repositories apply this invariant under their authoritative expected-state fence, including direct writes.
     * Every rotation and revocation requires atomic operation correlation and predecessor cancellation.
     */
    public function canReplaceCredentialWith(#[SensitiveParameter] self $replacement): bool
    {
        if (
            $this->state !== AgentState::ACTIVE
            || !$replacement->id->equals($this->id)
            || !$replacement->name->equals($this->name)
            || $replacement->createdAt != $this->createdAt
            || $replacement->updatedAt < $this->updatedAt
            || $replacement->permissionAssignmentRevision !== $this->permissionAssignmentRevision
            || count($replacement->permissionIds) !== count($this->permissionIds)
            || !array_all($replacement->permissionIds, fn(PermissionId $id): bool => $this->hasPermission($id))
            || !array_all($this->permissionIds, fn(PermissionId $id): bool => $replacement->hasPermission($id))
        ) {
            return false;
        }

        if ($replacement->state === AgentState::REVOKED) {
            return $replacement->credentialId->equals($this->credentialId)
                && $replacement->credentialRevision === $this->credentialRevision
                && $replacement->encryptedHmacSharedSecretEnvelope === $this->encryptedHmacSharedSecretEnvelope;
        }

        return $replacement->state === AgentState::ACTIVE
            && !$replacement->credentialId->equals($this->credentialId)
            && $replacement->credentialRevision === $this->credentialRevision + 1
            && $replacement->encryptedHmacSharedSecretEnvelope !== '';
    }

    /**
     * Validates iterable members before retaining each Permission identity's first occurrence
     *
     * @phpstan-param iterable<mixed> $permissionIds
     * @phpstan-return list<PermissionId>
     */
    private static function normalizePermissionIds(iterable $permissionIds): array
    {
        $replacementIds = [];
        $seen = [];
        foreach ($permissionIds as $permissionId) {
            if (!$permissionId instanceof PermissionId) {
                throw new AgentPermissionAssignmentException(
                    'Agent Permission identities must be PermissionId values.'
                );
            }

            $key = $permissionId->toString();
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $replacementIds[] = $permissionId;
        }

        return $replacementIds;
    }

    /**
     * Returns the next representable Permission-assignment revision
     */
    private function nextPermissionAssignmentRevision(): int
    {
        if ($this->permissionAssignmentRevision === PHP_INT_MAX) {
            throw new AgentPermissionAssignmentException('The Agent Permission assignment revision is exhausted.');
        }

        return $this->permissionAssignmentRevision + 1;
    }
}
