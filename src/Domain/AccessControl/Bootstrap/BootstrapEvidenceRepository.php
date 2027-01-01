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
     * Hold the guard through commit or rollback against all writers that can affect eligibility or the
     * relevant managed catalog. Check the authoritative User store under that guard: any User occupies
     * the installation, regardless of email, Role or status. Do not infer occupancy from Role membership.
     * Return ELIGIBLE only when no User, permanent record, pending bootstrap or restore block exists and
     * installation state is known. An empty User store alone does not establish eligibility.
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
