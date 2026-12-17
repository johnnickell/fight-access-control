<?php

declare(strict_types=1);

namespace Fight\AccessControl\Domain\AccessControl\ActivationGrant;

use DateTimeImmutable;
use Exception;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\DueCredentialDelivery;
use Fight\AccessControl\Domain\AccessControl\CredentialDelivery\ExpiredCredentialDelivery;
use Fight\AccessControl\Domain\AccessControl\User\UserId;

/**
 * Interface ActivationGrantRepository
 *
 * Persists complete activation aggregate generations under one atomic boundary.
 *
 * A user's latest generation is authoritative. Implementations compare the predecessor's complete security-relevant
 * state with that stored generation, never PHP object identity or identifier and revision alone, and validate the next
 * transition from stored state. Every write returns false without mutation when its latest-generation precondition or
 * state comparison loses. Same-generation replacement is allowed only for a valid next revision of the same grant,
 * credential digest, expiry, user, immutable activation origin and bootstrap marker, and owned delivery generation.
 * Hydrate the origin via ActivationOrigin::from() (unsupported values reject). Persist and hydrate the explicit
 * bootstrap marker alongside it, including after material destruction. Never infer either from events or User history.
 * Credential digests remain unique across the user's complete generation history.
 *
 * Implementations participate in the caller's transactional unit of work: writes are staged until commit and are
 * fully rolled back with the surrounding transaction. All generation writers share a per-User fence held
 * through transaction completion, including claim/outcome, consume/revoke, resend and recovery. A successful
 * expected write cannot be overtaken before commit; failed rollback cannot undo another committed writer.
 * Replacing a predecessor with a successor atomically terminalizes
 * the predecessor and inserts the successor. Stale delivery callbacks and claims must not mutate, invalidate, or
 * invoke ciphertext from a newer generation. The contract fences current work; it does not promise exactly-once
 * transport delivery.
 */
interface ActivationGrantRepository
{
    /**
     * Returns deterministic secret-free due work ordered by eligibility time then delivery identifier
     *
     * Pending and due-retry work is eligible at its due time. Claimed work is eligible at lease expiry. Only the
     * authoritative latest generation for each User participates. Return a list of activation-purpose work with
     * eligibility time <= at, at most one entry per User and delivery ID. Apply the positive limit after filtering
     * and ordering; return no more than limit entries. Reads never mutate. No cross-family snapshot is promised.
     *
     * @return list<DueCredentialDelivery>
     *
     * @throws Exception When an error occurs.
     */
    public function findDue(DateTimeImmutable $at, int $limit): array;

    /**
     * Returns bounded secret-free expired work from latest issued authority
     *
     * Select recoverable pending, retry-pending or claimed delivery at expiry <= at, regardless of due time or lease.
     * Filter before ordering by expiry instant, delivery ID and purpose, then apply the limit (1–100).
     * Exclude terminal authority, obsolete generations and material-free delivery. Return a list of activation-purpose
     * work, no more than limit entries and at most one entry per User and delivery ID. Reads never mutate or publish.
     * Commands revalidate advisory identities and complete stored state inside their transaction.
     *
     * @return list<ExpiredCredentialDelivery>
     *
     * @throws Exception When an error occurs.
     */
    public function findExpired(DateTimeImmutable $at, int $limit): array;

    /**
     * Returns a generation by stable identifier, including historical generations
     *
     * @throws Exception When an error occurs.
     */
    public function getById(ActivationGrantId $activationGrantId): ?ActivationGrant;

    /**
     * Returns the generation owning a stable delivery identifier, including terminal history
     *
     * @throws Exception When an error occurs.
     */
    public function getByDeliveryId(ActivationDeliveryId $activationDeliveryId): ?ActivationGrant;

    /**
     * Returns the newest aggregate generation for the exact requested user, including terminal history
     *
     * @throws Exception When an error occurs.
     */
    public function getLatestByUserId(UserId $userId): ?ActivationGrant;

    /**
     * Adds a pristine first activation-grant generation
     *
     * The generation has revision zero, issued authority, and pending non-empty recoverable
     * ciphertext, matching aggregate ownership, globally fresh grant and delivery identifiers, and a historically
     * unused digest.
     *
     * Returns false when the activation generation is not pristine
     *
     * @throws Exception When an error occurs.
     */
    public function add(ActivationGrant $activationGrant): bool;

    /**
     * Stores one allowed same-generation next revision
     *
     * The predecessor must equal the latest generation's complete security-relevant state. Returns false without
     * mutation for a stale or fabricated predecessor, skipped revision, changed generation identity, or invalid
     * same-generation replacement.
     *
     * @throws Exception When an error occurs.
     */
    public function replace(ActivationGrant $predecessor, ActivationGrant $replacement): bool;

    /**
     * Updates the latest predecessor atomically and inserts one valid successor generation
     *
     * The terminal predecessor must be the predecessor's next revision with no issued authority or retryable delivery.
     * The successor must be a pristine initial generation, belong to the same user, have fresh grant and delivery
     * identifiers, and use a digest absent from all history. Terminalization must be a valid aggregate transition from
     * the authoritative stored predecessor. The successor must preserve the bootstrap marker; a bootstrap successor
     * also preserves the destination and requires a usable, permanently failed predecessor. For bootstrap, check
     * expiry against fresh authoritative time at the atomic replacement decision under the per-User write fence,
     * after any wait that can delay the decision. A caller-supplied transition time or transaction/statement start
     * time is not authoritative. Return false without either write at or after expiry, if fresh time cannot be
     * established, or when any precondition or predecessor state is stale or fabricated.
     *
     * @throws Exception When an error occurs.
     */
    public function replaceWithSuccessor(
        ActivationGrant $predecessor,
        ActivationGrant $terminalPredecessor,
        ActivationGrant $successor
    ): bool;

    /**
     * Adds a pristine successor generation once the user's latest generation is terminal
     *
     * Used when a user with prior activation history must receive fresh activation authority, for example restoring a
     * deleted identity to pending activation. The latest generation must be terminal with no issued authority or
     * retryable delivery. The successor must be a pristine initial generation, belong to the same user, and use fresh
     * grant and delivery identifiers plus a digest absent from all history. Returns false without mutation when the
     * latest generation is not terminal or the successor is invalid.
     *
     * @throws Exception When an error occurs.
     */
    public function addSuccessor(ActivationGrant $successor): bool;
}
