<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\Bootstrap;

use Exception;

/**
 * Interface BootstrapEvidenceRepository
 *
 * Stores a permanent once-per-installation record in the same transaction as bootstrap.
 */
interface BootstrapEvidenceRepository
{
    /**
     * Acquires the installation guard and determines eligibility without durable writes
     *
     * Hold the guard through transaction completion, including against writers that can affect eligibility
     * or the relevant managed catalog. Check the permanent record, existing Super Admin membership, and
     * any pending bootstrap. Return ELIGIBLE only when all three are conclusively absent under the guard.
     * An uninitialized or ambiguous installation must not be mistaken for a new installation.
     *
     * @throws Exception When acquiring the guard or reading eligibility fails
     */
    public function getEligibilityUnderGuard(): BootstrapEligibility;

    /**
     * Adds the unique permanent record under the same guard
     *
     * Join the caller's transaction and throw on failure or conflict. Never overwrite or cascade-delete the record.
     *
     * @throws Exception When the record cannot be inserted
     */
    public function add(BootstrapEvidence $evidence): void;
}
